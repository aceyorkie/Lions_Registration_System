<?php

namespace Tests\Feature;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Mail\ParticipantRegistrationConfirmed;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Models\User;
use App\Services\QrCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ParticipantRegistrationAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_participant_can_register_and_upload_payment_proof(): void
    {
        Storage::fake('local');

        $activity = Activity::factory()->create([
            'slug' => 'activity-a',
            'name' => 'Activity A',
        ]);
        $club = Club::factory()->create([
            'slug' => 'club-a',
            'name' => 'Club A',
        ]);

        $proof = UploadedFile::fake()->image('gcash-receipt.png', 600, 800);

        $response = $this->postJson(route('registration.store'), [
            'full_name' => 'Juan Dela Cruz',
            'email' => 'Juan.DelaCruz@Example.com',
            'address' => '142 Rizal Avenue, Makati City',
            'activity' => $activity->id,
            'club' => $club->id,
            'payment_proof' => $proof,
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('registration.full_name', 'Juan Dela Cruz')
            ->assertJsonPath('registration.email', 'juan.delacruz@example.com')
            ->assertJsonPath('registration.activity', 'Activity A')
            ->assertJsonPath('registration.club', 'Club A')
            ->assertJsonPath('registration.payment_proof', 'gcash-receipt.png')
            ->assertJsonPath('registration.payment_status', PaymentStatus::Pending->value);

        $participant = Participant::query()->with(['activity', 'club'])->first();
        $this->assertNotNull($participant);
        $this->assertSame($activity->id, $participant->activity_id);
        $this->assertSame($club->id, $participant->club_id);
        $this->assertSame('Activity A', $participant->activity->name);
        $this->assertSame('Club A', $participant->club->name);
        $this->assertSame(PaymentStatus::Pending, $participant->payment_status);
        $this->assertSame(EmailDeliveryStatus::Pending, $participant->email_status);
        $this->assertNull($participant->qr_token);
        Storage::disk('local')->assertExists($participant->payment_proof_path);
    }

    public function test_registration_rejects_incomplete_or_invalid_submissions(): void
    {
        Storage::fake('local');

        $emptyResponse = $this->postJson(route('registration.store'), []);
        $emptyResponse->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'email',
                'address',
                'activity',
                'club',
                'payment_proof',
                'terms',
            ]);

        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');

        $invalidResponse = $this->postJson(route('registration.store'), [
            'full_name' => 'A',
            'email' => 'invalid-email',
            'address' => '123',
            'activity' => 'unknown-activity',
            'club' => 'unknown-club',
            'payment_proof' => $badFile,
            'terms' => false,
        ]);

        $invalidResponse->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'email',
                'address',
                'activity',
                'club',
                'payment_proof',
                'terms',
            ]);

        $this->assertDatabaseCount('participants', 0);
    }

    public function test_admin_participants_dashboard_displays_database_records_and_streams_proof(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $proofPath = UploadedFile::fake()->image('bank-slip.png')->store('payment-proofs', 'local');

        $participant = Participant::factory()->create([
            'full_name' => 'Maria Clara Mendoza',
            'email' => 'maria@example.com',
            'payment_proof_path' => $proofPath,
            'payment_proof_original_name' => 'bank-slip.png',
            'payment_proof_mime' => 'image/png',
        ]);

        $dashboard = $this->actingAs($admin)->get(route('portal.participants'));
        $dashboard->assertOk()
            ->assertSee('Maria Clara Mendoza')
            ->assertSee($participant->reference);

        $proofResponse = $this->actingAs($admin)->get(route('portal.participants.payment-proof', $participant));
        $proofResponse->assertOk();
    }

    public function test_council_and_guests_cannot_approve_reject_resend_or_view_payment_proofs(): void
    {
        Storage::fake('local');
        $council = User::factory()->council()->create();
        $proofPath = UploadedFile::fake()->image('slip.png')->store('payment-proofs', 'local');
        $participant = Participant::factory()->create(['payment_proof_path' => $proofPath]);

        $this->patchJson(route('portal.participants.payment-status', $participant), ['status' => 'Approved'])
            ->assertUnauthorized();

        $this->actingAs($council)
            ->patchJson(route('portal.participants.payment-status', $participant), ['status' => 'Approved'])
            ->assertForbidden();

        $this->actingAs($council)
            ->postJson(route('portal.participants.resend-email', $participant))
            ->assertForbidden();

        $this->actingAs($council)
            ->putJson(route('portal.participants.update', $participant), [
                'full_name' => 'Hacked Name',
                'email' => 'hacked@example.com',
                'address' => '123 Hack Street',
                'activity' => 'activity-a',
                'club' => 'club-a',
            ])
            ->assertForbidden();

        $this->actingAs($council)
            ->get(route('portal.participants.payment-proof', $participant))
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $participant->fresh()->payment_status);
    }

    public function test_admin_approving_payment_saves_qr_code_and_sends_confirmation_email(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $participant = Participant::factory()->create([
            'full_name' => 'Rafael Bautista',
            'email' => 'rafael@example.com',
        ]);

        $response = $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Approved->value,
            ]);

        $response->assertOk()
            ->assertJsonPath('email_delivered', true)
            ->assertJsonPath('participant.paymentStatus', PaymentStatus::Approved->value)
            ->assertJsonPath('participant.emailConfirmation.status', EmailDeliveryStatus::Sent->value);

        $participant->refresh();
        $this->assertSame(PaymentStatus::Approved, $participant->payment_status);
        $this->assertSame($admin->id, $participant->payment_reviewed_by);
        $this->assertNotNull($participant->payment_reviewed_at);
        $this->assertNotNull($participant->qr_token);
        $this->assertMatchesRegularExpression('/^LCQR-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $participant->qr_token);
        $this->assertSame(EmailDeliveryStatus::Sent, $participant->email_status);
        $this->assertNotNull($participant->email_sent_at);

        Mail::assertSent(ParticipantRegistrationConfirmed::class, function (ParticipantRegistrationConfirmed $mail) use ($participant): bool {
            return $mail->hasTo($participant->email)
                && $mail->participantRecord->is($participant)
                && str_starts_with($mail->qrPngBinary, "\x89PNG\r\n\x1a\n");
        });

        // Approving again must NOT generate a duplicate QR code or send another email.
        $existingToken = $participant->qr_token;

        $repeatResponse = $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Approved->value,
            ]);

        $repeatResponse->assertOk()
            ->assertJsonPath('already_approved', true);

        $this->assertSame($existingToken, $participant->fresh()->qr_token);
        Mail::assertSentCount(1);
    }

    public function test_confirmation_mailable_renders_participant_details_qr_image_and_png_attachment(): void
    {
        $activity = Activity::factory()->create(['name' => 'Activity B']);
        $club = Club::factory()->create(['name' => 'Club C']);
        $participant = Participant::factory()->approved()->create([
            'full_name' => 'Clarissa Villanueva',
            'email' => 'clarissa@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
        ]);

        $qrPng = app(QrCodeGenerator::class)->toPng($participant->qr_token, 240);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $qrPng);

        $mailable = new ParticipantRegistrationConfirmed($participant, $qrPng);

        $mailable->assertHasSubject('Your Event Registration is Confirmed!');
        $mailable->assertSeeInHtml('Clarissa Villanueva');
        $mailable->assertSeeInHtml('clarissa@example.com');
        $mailable->assertSeeInHtml('Activity B');
        $mailable->assertSeeInHtml('Club C');
        $mailable->assertSeeInHtml($participant->reference);
        $mailable->assertSeeInHtml($participant->qr_token);
        $this->assertCount(1, $mailable->attachments());

        // Verify the actual built MIME message uses CID inline images (Gmail-compatible)
        // instead of localhost URLs or data: URIs, while preserving the downloadable PNG attachment.
        Mail::to($participant->email)->send($mailable);
        $sent = app('mailer')->getSymfonyTransport()->messages()->first();
        $this->assertNotNull($sent);

        $rawMessage = $sent->getOriginalMessage()->toString();
        $htmlBody = (string) $sent->getOriginalMessage()->getHtmlBody();

        $this->assertStringContainsString('cid:', $htmlBody);
        $this->assertStringNotContainsString('localhost:8000/images/lions-logo.png', $htmlBody);
        $this->assertStringNotContainsString('data:image/png;base64,', $htmlBody);
        $this->assertStringContainsString('lions-logo.png', $rawMessage);
        $this->assertStringContainsString($participant->reference.'-qr-inline.png', $rawMessage);
        $this->assertStringContainsString($participant->reference.'-qr-code.png', $rawMessage);
    }

    public function test_resending_confirmation_email_reuses_existing_qr_token(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $participant = Participant::factory()->approved()->create([
            'email' => 'patricia@example.com',
        ]);
        $originalToken = $participant->qr_token;

        $response = $this->actingAs($admin)
            ->postJson(route('portal.participants.resend-email', $participant));

        $response->assertOk()
            ->assertJsonPath('email_delivered', true)
            ->assertJsonPath('participant.qr.token', $originalToken)
            ->assertJsonPath('participant.emailConfirmation.status', EmailDeliveryStatus::Sent->value);

        $this->assertSame($originalToken, $participant->fresh()->qr_token);
        Mail::assertSent(ParticipantRegistrationConfirmed::class, 1);
    }

    public function test_rejecting_payment_never_generates_qr_or_sends_confirmation_email(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $participant = Participant::factory()->create();

        $response = $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Rejected->value,
            ]);

        $response->assertOk()
            ->assertJsonPath('participant.paymentStatus', PaymentStatus::Rejected->value);

        $participant->refresh();
        $this->assertSame(PaymentStatus::Rejected, $participant->payment_status);
        $this->assertNull($participant->qr_token);
        $this->assertSame(EmailDeliveryStatus::Pending, $participant->email_status);
        Mail::assertNothingSent();
    }

    public function test_email_delivery_failure_is_recorded_without_reverting_approved_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $participant = Participant::factory()->create([
            'email' => 'bounce@example.com',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($participant->email)
            ->andThrow(new RuntimeException('SMTP connection refused'));

        $response = $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Approved->value,
            ]);

        $response->assertOk()
            ->assertJsonPath('email_delivered', false)
            ->assertJsonPath('participant.paymentStatus', PaymentStatus::Approved->value)
            ->assertJsonPath('participant.emailConfirmation.status', EmailDeliveryStatus::Failed->value);

        $participant->refresh();
        $this->assertSame(PaymentStatus::Approved, $participant->payment_status);
        $this->assertNotNull($participant->qr_token);
        $this->assertSame(EmailDeliveryStatus::Failed, $participant->email_status);
        $this->assertStringContainsString('SMTP connection refused', (string) $participant->email_note);
    }

    public function test_admin_can_update_participant_details(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create([
            'slug' => 'activity-b',
            'name' => 'Activity B',
        ]);
        $club = Club::factory()->create([
            'slug' => 'club-c',
            'name' => 'Club C',
        ]);
        $participant = Participant::factory()->create();

        $response = $this->actingAs($admin)
            ->putJson(route('portal.participants.update', $participant), [
                'full_name' => 'Updated Participant Name',
                'email' => 'updated@example.com',
                'address' => '999 Updated Avenue, Quezon City',
                'activity' => $activity->id,
                'club' => $club->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('participant.fullName', 'Updated Participant Name')
            ->assertJsonPath('participant.email', 'updated@example.com')
            ->assertJsonPath('participant.activityName', 'Activity B')
            ->assertJsonPath('participant.clubName', 'Club C');

        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'full_name' => 'Updated Participant Name',
            'email' => 'updated@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
        ]);
    }
}
