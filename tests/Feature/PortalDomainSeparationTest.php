<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PortalDomainSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_hides_staff_portal_links_and_blocks_portal_paths(): void
    {
        $publicHost = (string) (config('portal.public_domain') ?: parse_url((string) config('app.url'), PHP_URL_HOST));

        $this->get("http://{$publicHost}:8000/")
            ->assertOk()
            ->assertDontSee('Staff Portal')
            ->assertDontSee(route('portal.login'), false);

        if (filled(config('portal.domain'))) {
            $this->get("http://{$publicHost}:8000/login")->assertNotFound();
            $this->get("http://{$publicHost}:8000/portal")->assertNotFound();
            $this->get("http://{$publicHost}:8000/portal/login")->assertNotFound();
            $this->get("http://{$publicHost}:8000/participants")->assertNotFound();
        }
    }

    public function test_portal_domain_serves_staff_login_and_blocks_public_routes(): void
    {
        $portalHost = (string) config('portal.domain');
        if ($portalHost === '') {
            $this->markTestSkipped('PORTAL_DOMAIN is not configured for subdomain mode.');
        }

        $this->get("http://{$portalHost}:8000/")
            ->assertRedirect(route('portal.login'));

        $this->get("http://{$portalHost}:8000/login")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Sign in to Staff Portal');

        $this->post("http://{$portalHost}:8000/register", [])
            ->assertNotFound();

        $this->get("http://{$portalHost}:8000/payment-qr-image")
            ->assertNotFound();
    }

    public function test_authenticated_staff_root_redirects_to_dashboard_on_portal_domain(): void
    {
        $portalHost = (string) config('portal.domain');
        if ($portalHost === '') {
            $this->markTestSkipped('PORTAL_DOMAIN is not configured for subdomain mode.');
        }

        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create();

        $this->actingAs($admin)
            ->get("http://{$portalHost}:8000/")
            ->assertRedirect(route('portal.participants'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->actingAs($council)
            ->get("http://{$portalHost}:8000/")
            ->assertRedirect(route('portal.clubs'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->actingAs($admin)
            ->get(route('portal.participants'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_public_signed_and_payment_urls_keep_public_domain_when_generated_from_portal_host(): void
    {
        $portalHost = (string) config('portal.domain');
        $publicHost = (string) (config('portal.public_domain') ?: parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($portalHost === '') {
            $this->markTestSkipped('PORTAL_DOMAIN is not configured for subdomain mode.');
        }

        $admin = User::factory()->admin()->create();
        $participant = Participant::factory()->create([
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-TEST-9999-AAAA',
        ]);

        // Perform a request against the portal host so URL generator sees portal host as active request
        $this->actingAs($admin)
            ->get("http://{$portalHost}:8000/participants")
            ->assertOk();

        $homeUrl = route('home');
        $qrUrl = URL::signedRoute('registration.qr', ['participant' => $participant]);
        $allocationUrl = route('ticket.allocation.payment', ['reference' => 'sample-token']);

        $this->assertSame($publicHost, parse_url($homeUrl, PHP_URL_HOST));
        $this->assertSame($publicHost, parse_url($qrUrl, PHP_URL_HOST));
        $this->assertSame($publicHost, parse_url($allocationUrl, PHP_URL_HOST));
        $this->assertNotSame($portalHost, parse_url($qrUrl, PHP_URL_HOST));
    }
}
