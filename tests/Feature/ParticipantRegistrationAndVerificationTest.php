<?php

namespace Tests\Feature;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShirtCategory;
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
            'mobile_number' => '0917 123 4567',
            'email' => 'Juan.DelaCruz@Example.com',
            'region' => 'Davao Region (Region XI)',
            'province' => 'Davao Del Sur',
            'city' => 'City of Davao',
            'barangay' => 'Brgy. Poblacion',
            'activity' => $activity->id,
            'club' => $club->id,
            'shirt_category' => ShirtCategory::Male->value,
            'shirt_size' => 'XL',
            'payment_proof' => $proof,
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('registration.full_name', 'Juan Dela Cruz')
            ->assertJsonPath('registration.mobile_number', '0917 123 4567')
            ->assertJsonPath('registration.email', 'juan.delacruz@example.com')
            ->assertJsonPath('registration.region', 'Davao Region (Region XI)')
            ->assertJsonPath('registration.province', 'Davao Del Sur')
            ->assertJsonPath('registration.city', 'City of Davao')
            ->assertJsonPath('registration.barangay', 'Brgy. Poblacion')
            ->assertJsonPath('registration.activity', 'Activity A')
            ->assertJsonPath('registration.club', 'Club A')
            ->assertJsonPath('registration.shirt_category', 'male')
            ->assertJsonPath('registration.shirt_size', 'XL')
            ->assertJsonPath('registration.shirt_display', 'Male — XL')
            ->assertJsonPath('registration.payment_proof', 'gcash-receipt.png')
            ->assertJsonPath('registration.payment_status', PaymentStatus::Pending->value);

        $participant = Participant::query()->with(['activity', 'club'])->first();
        $this->assertNotNull($participant);
        $this->assertSame('0917 123 4567', $participant->mobile_number);
        $this->assertSame('Davao Region (Region XI)', $participant->region);
        $this->assertSame('Davao Del Sur', $participant->province);
        $this->assertSame('City of Davao', $participant->city);
        $this->assertSame('Brgy. Poblacion', $participant->barangay);
        $this->assertSame('Brgy. Poblacion, City of Davao, Davao Del Sur, Davao Region (Region XI)', $participant->address);
        $this->assertSame($activity->id, $participant->activity_id);
        $this->assertSame($club->id, $participant->club_id);
        $this->assertSame(ShirtCategory::Male, $participant->shirt_category);
        $this->assertSame('XL', $participant->shirt_size);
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
                'mobile_number',
                'email',
                'region',
                'province',
                'city',
                'club',
                'shirt_category',
                'shirt_size',
                'payment_proof',
                'terms',
            ])
            ->assertJsonMissingValidationErrors(['activities']);

        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');

        $invalidResponse = $this->postJson(route('registration.store'), [
            'full_name' => 'A',
            'mobile_number' => 'abc',
            'email' => 'invalid-email',
            'region' => 'Davao Region (Region XI)',
            'province' => 'Metro Manila',
            'city' => 'City of Makati',
            'activities' => ['unknown-activity'],
            'club' => 'unknown-club',
            'shirt_category' => 'male',
            'shirt_size' => 'XS',
            'payment_proof' => $badFile,
            'terms' => false,
        ]);

        $invalidResponse->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'mobile_number',
                'email',
                'province',
                'city',
                'activities.0',
                'club',
                'shirt_size',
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
            'shirt_category' => ShirtCategory::Female,
            'shirt_size' => 'M',
            'payment_proof_path' => $proofPath,
            'payment_proof_original_name' => 'bank-slip.png',
            'payment_proof_mime' => 'image/png',
        ]);

        $dashboard = $this->actingAs($admin)->get(route('portal.participants'));
        $dashboard->assertOk()
            ->assertSee('Maria Clara Mendoza')
            ->assertSee($participant->reference)
            ->assertSee('"shirtCategory":"female"', false)
            ->assertSee('"shirtSize":"M"', false);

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
            'shirt_category' => ShirtCategory::Female,
            'shirt_size' => 'S',
        ]);

        $qrPng = app(QrCodeGenerator::class)->toPng($participant->qr_token, 240);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $qrPng);

        $mailable = new ParticipantRegistrationConfirmed($participant, $qrPng);

        $mailable->assertHasSubject('Your Event Registration is Confirmed!');
        $mailable->assertSeeInHtml('Clarissa Villanueva');
        $mailable->assertSeeInHtml('clarissa@example.com');
        $mailable->assertSeeInHtml('Activity B');
        $mailable->assertSeeInHtml('Club C');
        $mailable->assertSeeInHtml('Female — S');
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
                'shirt_category' => ShirtCategory::Female->value,
                'shirt_size' => 'XS',
            ]);

        $response->assertOk()
            ->assertJsonPath('participant.fullName', 'Updated Participant Name')
            ->assertJsonPath('participant.email', 'updated@example.com')
            ->assertJsonPath('participant.activityName', 'Activity B')
            ->assertJsonPath('participant.clubName', 'Club C')
            ->assertJsonPath('participant.shirtCategory', 'female')
            ->assertJsonPath('participant.shirtSize', 'XS')
            ->assertJsonPath('participant.shirtDisplay', 'Female — XS');

        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'full_name' => 'Updated Participant Name',
            'email' => 'updated@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'shirt_category' => ShirtCategory::Female->value,
            'shirt_size' => 'XS',
        ]);
    }

    public function test_participant_can_register_without_selecting_any_activity(): void
    {
        Storage::fake('local');
        $club = Club::factory()->create(['name' => 'Davao Host Lions Club']);

        $response = $this->postJson(route('registration.store'), [
            'full_name' => 'Ana Lim',
            'mobile_number' => '09175551234',
            'email' => 'ana.lim@example.com',
            'region' => 'Davao Region (Region XI)',
            'province' => 'Davao Del Sur',
            'city' => 'City of Davao',
            'club' => $club->id,
            'shirt_category' => ShirtCategory::Female->value,
            'shirt_size' => 'XS',
            'payment_proof' => UploadedFile::fake()->image('receipt.png', 400, 400),
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('registration.full_name', 'Ana Lim')
            ->assertJsonPath('registration.activity', 'None selected')
            ->assertJsonPath('registration.activities', [])
            ->assertJsonPath('registration.shirt_display', 'Female — XS');

        $participant = Participant::query()->with('activities')->where('email', 'ana.lim@example.com')->firstOrFail();
        $this->assertNull($participant->activity_id);
        $this->assertCount(0, $participant->activities);
        $this->assertSame(ShirtCategory::Female, $participant->shirt_category);
        $this->assertSame('XS', $participant->shirt_size);
    }

    public function test_participant_can_select_multiple_activities_and_appears_across_modules(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $activityA = Activity::factory()->create(['code' => 'ACT-M01', 'name' => 'Medical Mission', 'venue' => 'Hall A']);
        $activityB = Activity::factory()->create(['code' => 'ACT-M02', 'name' => 'Tree Planting', 'venue' => 'Park B']);
        $club = Club::factory()->create(['name' => 'Davao Host Lions Club']);

        $response = $this->postJson(route('registration.store'), [
            'full_name' => 'Multi Activity Lion',
            'mobile_number' => '09178889999',
            'email' => 'multi@example.com',
            'region' => 'Davao Region (Region XI)',
            'province' => 'Davao Del Sur',
            'city' => 'City of Davao',
            'barangay' => 'Buhangin',
            'activities' => [$activityA->id, $activityB->id],
            'club' => $club->id,
            'shirt_category' => ShirtCategory::Male->value,
            'shirt_size' => '2XL',
            'payment_proof' => UploadedFile::fake()->image('receipt.png', 400, 400),
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('registration.activity', 'Medical Mission, Tree Planting')
            ->assertJsonPath('registration.activities', ['Medical Mission', 'Tree Planting']);

        $participant = Participant::query()->with('activities')->where('email', 'multi@example.com')->firstOrFail();
        $this->assertCount(2, $participant->activities);

        // Approve payment so QR token is generated
        $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Approved->value,
            ])
            ->assertOk();

        $participant->refresh();

        // Can check in at BOTH selected activities via QR Scanner
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'activity_id' => $activityA->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'activity_id' => $activityB->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated();

        // Appears in Attendance Monitoring for BOTH activities
        $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activityA->code]))
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.checkedIn', 1);

        $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activityB->code]))
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.checkedIn', 1);

        // Appears in Reports when filtering by either activity
        $this->actingAs($admin)
            ->getJson(route('portal.reports', ['activity_id' => $activityB->id]))
            ->assertOk()
            ->assertJsonPath('summary.totalParticipants', 1)
            ->assertJsonFragment(['fullName' => 'Multi Activity Lion']);
    }
}
