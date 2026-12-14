<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Mail\ParticipantRegistrationConfirmed;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Services\QrCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BrevoMailerTest extends TestCase
{
    use RefreshDatabase;

    public function test_brevo_mailer_sends_confirmation_email_over_https_with_public_images_and_qr_attachment(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<brevo-123@relay>'], 201),
        ]);

        config()->set('mail.default', 'brevo');
        config()->set('services.brevo.api_key', 'xkeysib-test-api-key');
        config()->set('mail.from.address', 'sender@lionsclub.org');
        config()->set('mail.from.name', 'Lions Registration System');

        $activity = Activity::factory()->create(['name' => 'Medical Mission']);
        $club = Club::factory()->create(['name' => 'Manila Host Lions Club']);
        $participant = Participant::factory()->create([
            'reference' => 'LC-2026-BRV001',
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-BRV1-2345-6789',
        ]);

        $qrPng = app(QrCodeGenerator::class)->toPng($participant->qr_token, 240);

        Mail::mailer('brevo')
            ->to($participant->email)
            ->send(new ParticipantRegistrationConfirmed($participant, $qrPng));

        Http::assertSent(function (HttpClientRequest $request) use ($participant, $qrPng): bool {
            $data = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-api-key')
                && ($data['sender']['email'] ?? null) === 'sender@lionsclub.org'
                && ($data['to'][0]['email'] ?? null) === 'juan@example.com'
                && ($data['subject'] ?? null) === 'Your Event Registration is Confirmed!'
                && str_contains((string) ($data['htmlContent'] ?? ''), '/images/lions-logo.png')
                && str_contains((string) ($data['htmlContent'] ?? ''), '/registration-qr/'.$participant->id)
                && ($data['attachment'][0]['name'] ?? null) === 'LC-2026-BRV001-qr-code.png'
                && ($data['attachment'][0]['content'] ?? null) === base64_encode($qrPng);
        });
    }

    public function test_signed_registration_qr_route_serves_png_only_for_approved_participants_with_valid_signature(): void
    {
        $approved = Participant::factory()->create([
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-SIGN-1111-2222',
        ]);
        $pending = Participant::factory()->create([
            'payment_status' => PaymentStatus::Pending,
            'qr_token' => null,
        ]);

        // Unsigned request rejected
        $this->get('/registration-qr/'.$approved->id)->assertForbidden();

        // Signed request for approved participant returns PNG
        $signedApprovedUrl = URL::signedRoute('registration.qr', ['participant' => $approved]);
        $response = $this->get($signedApprovedUrl);
        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", (string) $response->getContent());

        // Signed request for unapproved participant returns 404
        $signedPendingUrl = URL::signedRoute('registration.qr', ['participant' => $pending]);
        $this->get($signedPendingUrl)->assertNotFound();
    }
}
