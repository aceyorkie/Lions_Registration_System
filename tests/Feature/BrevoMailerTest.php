<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Mail\ParticipantRegistrationConfirmed;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Services\QrCodeGenerator;
use App\Support\EmailMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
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

        config()->set('app.url', 'https://events.lionsclub.org');
        config()->set('portal.public_domain', 'events.lionsclub.org');
        config()->set('portal.domain', 'adminops.lionsclub.org');
        config()->set('mail.default', 'brevo');
        config()->set('mail.logo_url', null);
        config()->set('services.brevo.api_key', 'xkeysib-test-api-key');
        config()->set('mail.from.address', 'sender@lionsclub.org');
        config()->set('mail.from.name', 'Lions Registration System');

        $qrRoute = Route::getRoutes()->getByName('registration.qr');
        $originalDomain = $qrRoute?->getDomain();
        $qrRoute?->domain('events.lionsclub.org');
        URL::forceRootUrl('https://events.lionsclub.org');
        URL::forceScheme('https');

        try {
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

            $capturedRequest = null;
            Http::assertSent(function (HttpClientRequest $request) use (&$capturedRequest): bool {
                if ($request->url() === 'https://api.brevo.com/v3/smtp/email') {
                    $capturedRequest = $request;

                    return true;
                }

                return false;
            });

            $this->assertNotNull($capturedRequest);
            $data = $capturedRequest->data();
            $html = (string) ($data['htmlContent'] ?? '');

            $this->assertTrue($capturedRequest->hasHeader('api-key', 'xkeysib-test-api-key'));
            $this->assertSame('sender@lionsclub.org', $data['sender']['email'] ?? null);
            $this->assertSame('juan@example.com', $data['to'][0]['email'] ?? null);
            $this->assertSame('Your Event Registration is Confirmed!', $data['subject'] ?? null);
            $this->assertStringContainsString('https://events.lionsclub.org/images/lions-logo.png', $html);
            $this->assertStringNotContainsString('adminops.lionsclub.org', $html);
            $this->assertMatchesRegularExpression(
                '#https://events\.lionsclub\.org(?::\d+)?/registration-qr/'.$participant->id.'\?signature=#',
                $html,
            );
            $this->assertCount(1, $data['attachment'] ?? []);
            $this->assertSame('LC-2026-BRV001-qr-code.png', $data['attachment'][0]['name'] ?? null);
            $this->assertSame(base64_encode($qrPng), $data['attachment'][0]['content'] ?? null);
        } finally {
            if ($qrRoute !== null) {
                $qrRoute->domain($originalDomain);
            }
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }

    public function test_brevo_mailer_embeds_inline_cid_images_when_app_url_is_local(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<brevo-local-123@relay>'], 201),
        ]);

        config()->set('app.url', 'http://localhost:8000');
        config()->set('portal.public_domain', 'localhost');
        config()->set('portal.domain', 'adminops.localhost');
        config()->set('mail.default', 'brevo');
        config()->set('mail.logo_url', null);
        config()->set('services.brevo.api_key', 'xkeysib-test-api-key');
        config()->set('mail.from.address', 'sender@lionsclub.org');
        config()->set('mail.from.name', 'Lions Registration System');

        $activity = Activity::factory()->create(['name' => 'Medical Mission']);
        $club = Club::factory()->create(['name' => 'Manila Host Lions Club']);
        $participant = Participant::factory()->create([
            'reference' => 'LC-2026-LOC001',
            'full_name' => 'Maria Clara',
            'email' => 'maria@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-LOC1-2345-6789',
        ]);

        $qrPng = app(QrCodeGenerator::class)->toPng($participant->qr_token, 240);

        Mail::mailer('brevo')
            ->to($participant->email)
            ->send(new ParticipantRegistrationConfirmed($participant, $qrPng));

        Http::assertSent(function (HttpClientRequest $request) use ($qrPng): bool {
            $data = $request->data();
            $html = (string) ($data['htmlContent'] ?? '');
            $attachmentsByName = collect($data['attachment'] ?? [])->keyBy('name');

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && str_contains($html, 'src="cid:lions-logo.png"')
                && str_contains($html, 'src="cid:LC-2026-LOC001-qr-inline.png"')
                && ! str_contains($html, 'localhost:8000')
                && $attachmentsByName->has('lions-logo.png')
                && $attachmentsByName->has('LC-2026-LOC001-qr-inline.png')
                && ($attachmentsByName->get('LC-2026-LOC001-qr-inline.png')['content'] ?? null) === base64_encode($qrPng)
                && ($attachmentsByName->get('LC-2026-LOC001-qr-code.png')['content'] ?? null) === base64_encode($qrPng);
        });
    }

    public function test_email_media_uses_public_domain_or_configured_logo_url(): void
    {
        config()->set('app.url', 'https://events.lionsclub.org');
        config()->set('portal.public_domain', 'events.lionsclub.org');
        config()->set('portal.domain', 'adminops.lionsclub.org');
        config()->set('mail.default', 'brevo');
        config()->set('mail.logo_url', null);

        $this->assertTrue(EmailMedia::usesPublicUrls());
        $this->assertSame('https://events.lionsclub.org/images/lions-logo.png', EmailMedia::logoSrc());

        config()->set('app.url', 'http://localhost:8000');
        config()->set('portal.public_domain', 'localhost');
        $this->assertFalse(EmailMedia::usesPublicUrls());

        config()->set('mail.logo_url', 'https://cdn.lionsclub.org/brand/logo.png');
        $this->assertSame('https://cdn.lionsclub.org/brand/logo.png', EmailMedia::logoSrc());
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
