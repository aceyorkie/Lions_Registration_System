<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_does_not_expose_staff_portal_entry_links(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertDontSee('Staff Portal')
            ->assertDontSee(route('portal.login'), false);
    }

    public function test_centralized_login_page_renders_without_role_dropdown(): void
    {
        $response = $this->get(route('portal.login'));

        $response->assertOk()
            ->assertSee('Sign in to Staff Portal')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Remember me')
            ->assertSee('Forgot Password?')
            ->assertDontSee('Back to Event Website')
            ->assertDontSee('<select', false);
    }

    public function test_all_portal_module_routes_render_successfully(): void
    {
        $admin = User::factory()->admin()->create();
        $routes = [
            'portal.scanner' => 'QR Code Scanner',
            'portal.participants' => 'Approved Participants',
            'portal.participants.verification' => 'Payment Verification',
            'portal.activities' => 'Activities Management',
            'portal.clubs' => 'Club Management',
            'portal.reports' => 'Reports & Analytics',
            'portal.tickets' => 'Tickets Management',
            'portal.settings' => 'Portal Settings',
        ];

        foreach ($routes as $routeName => $expectedTitle) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee($expectedTitle)
                ->assertSee('images/lions-logo.png', false);
        }
    }

    public function test_admin_only_modules_include_direct_url_access_guard(): void
    {
        $council = User::factory()->council()->create();
        $adminOnlyRoutes = [
            'portal.scanner',
            'portal.participants',
            'portal.activities',
            'portal.reports',
            'portal.settings',
        ];

        foreach ($adminOnlyRoutes as $routeName) {
            $this->actingAs($council)
                ->get(route($routeName))
                ->assertForbidden()
                ->assertSee('Access restricted to Administrators');
        }
    }

    public function test_shared_modules_are_accessible_to_both_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create();

        foreach ([$admin, $council] as $user) {
            foreach (['portal.clubs', 'portal.tickets'] as $routeName) {
                $this->actingAs($user)
                    ->get(route($routeName))
                    ->assertOk()
                    ->assertSee('data-admin-only="false"', false);
            }
        }
    }

    public function test_qr_scanner_renders_activity_based_checkin_and_live_camera_controls(): void
    {
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get(route('portal.scanner'));

        $response->assertOk()
            ->assertSee('id="scanner-overview-view"', false)
            ->assertSee('id="scanner-active-view"', false)
            ->assertSee('id="chk-activity-select"', false)
            ->assertSee('id="chk-selected-venue"', false)
            ->assertSee('Open QR Scanner')
            ->assertSee('Back to Activity Selection')
            ->assertSee('Attendance History')
            ->assertSee('id="scanner-history-tbody"', false)
            ->assertSee('id="qr-video"', false)
            ->assertSee('Start Scanner')
            ->assertSee('Stop Scanner')
            ->assertSee('id="scanner-camera-select"', false)
            ->assertSee('Confirm Check-in')
            ->assertSee('Scan Next Participant')
            ->assertDontSee('Simulate QR Scan Status')
            ->assertDontSee('data-sim-scan', false);
    }

    public function test_participants_page_includes_qr_and_email_confirmation_controls(): void
    {
        $admin = User::factory()->admin()->create();
        $approvedPage = $this->actingAs($admin)->get(route('portal.participants'));

        $approvedPage->assertOk()
            ->assertSee('data-sidebar-group-toggle="participants"', false)
            ->assertSee('Approved Participants')
            ->assertSee('Payment Verification')
            ->assertSee('id="part-panel-approved"', false)
            ->assertDontSee('id="part-panel-verification"', false)
            ->assertSee('QR Code')
            ->assertSee('Email')
            ->assertSee('View QR Code')
            ->assertSee('Preview Email')
            ->assertSee('Resend Confirmation Email')
            ->assertSee('Download PNG')
            ->assertSee('id="qr-code-dialog"', false)
            ->assertSee('id="email-preview-dialog"', false);

        $verificationPage = $this->actingAs($admin)->get(route('portal.participants.verification'));

        $verificationPage->assertOk()
            ->assertSee('Payment Verification')
            ->assertSee('id="part-panel-verification"', false)
            ->assertDontSee('id="part-panel-approved"', false)
            ->assertDontSee('<th>Payment Proof</th>', false)
            ->assertSee('Submission Date')
            ->assertSee('Payment Status')
            ->assertSee('Actions');
    }

    public function test_confirmation_email_blade_template_renders_required_details(): void
    {
        $html = view('emails.registration-confirmed', [
            'participant' => [
                'full_name' => 'Juan Dela Cruz',
                'email' => 'juan@example.com',
                'activity' => 'Activity A',
                'club' => 'Club A',
                'reference' => 'LC-2026-001',
                'qr_token' => 'LCQR-4A9F-82B1-C7D3',
            ],
            'qrImageSrc' => 'data:image/png;base64,iVBORw0KGgo=',
        ])->render();

        $this->assertStringContainsString('Your Event Registration is Confirmed!', $html);
        $this->assertStringContainsString('Juan Dela Cruz', $html);
        $this->assertStringContainsString('juan@example.com', $html);
        $this->assertStringContainsString('Activity A', $html);
        $this->assertStringContainsString('Club A', $html);
        $this->assertStringContainsString('LC-2026-001', $html);
        $this->assertStringContainsString('LCQR-4A9F-82B1-C7D3', $html);
    }

    public function test_tickets_management_renders_raffle_inventory_tabs_and_modals(): void
    {
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get(route('portal.tickets'));

        $response->assertOk()
            ->assertSee('000001–030000')
            ->assertSee('Allocate to Council')
            ->assertSee('Assign to Individual')
            ->assertSee('Ticket Management Section')
            ->assertSee('id="ticket-section-select"', false)
            ->assertSee('id="btn-tkt-toggle-filters"', false)
            ->assertSee('id="tkt-advanced-filters"', false)
            ->assertDontSee('id="tickets-scope-banner"', false)
            ->assertSee('Council Allocations')
            ->assertSee('Payment Verification')
            ->assertSee('Physical Distribution')
            ->assertSee('Record Physical Distribution')
            ->assertSee('Quantity to Release')
            ->assertSee('Date of Release')
            ->assertSee('id="asndet-primary-status"', false)
            ->assertSee('id="allocate-council-dialog"', false)
            ->assertSee('id="assign-individual-dialog"', false)
            ->assertSee('id="digital-tickets-dialog"', false)
            ->assertSee('id="physical-release-dialog"', false)
            ->assertDontSee('Raffle Ticket Inventory Overview')
            ->assertDontSee('data-ticket-tab', false)
            ->assertDontSee('<th>Digital</th>', false)
            ->assertDontSee('<th>Physical</th>', false);
    }

    public function test_public_ticket_payment_page_renders_without_login(): void
    {
        $response = $this->get(route('ticket.payment', ['reference' => 'pay-asn-004-diana']));

        $response->assertOk()
            ->assertSee('Ticket Payment')
            ->assertDontSee('Raffle Ticket')
            ->assertSee('pay-asn-004-diana')
            ->assertSee('Upload Proof of Payment');
    }

    public function test_ticket_email_blade_templates_render_required_details(): void
    {
        $assignment = [
            'participantName' => 'Ace Mendoza',
            'id' => 'ASN-2026-001',
            'range' => '000001–010000',
            'quantity' => 10000,
            'totalAmount' => '₱1,000,000',
            'paymentUrl' => 'http://localhost/ticket-payment/pay-asn-001-ace',
            'downloadUrl' => 'http://localhost/ticket-payment/pay-asn-001-ace',
        ];

        $paymentLinkHtml = view('emails.ticket-assignment-payment-link', ['assignment' => $assignment])->render();
        $this->assertStringContainsString('Ace Mendoza', $paymentLinkHtml);
        $this->assertStringContainsString('000001–010000', $paymentLinkHtml);
        $this->assertStringContainsString('10,000', $paymentLinkHtml);
        $this->assertStringContainsString('/ticket-payment/pay-asn-001-ace', $paymentLinkHtml);

        $confirmedHtml = view('emails.ticket-payment-confirmed', ['assignment' => $assignment])->render();
        $this->assertStringContainsString('Your Lions Club Ticket Payment is Confirmed!', $confirmedHtml);
        $this->assertStringContainsString('Ace Mendoza', $confirmedHtml);
        $this->assertStringContainsString('000001–010000', $confirmedHtml);
        $this->assertStringContainsString('ASN-2026-001', $confirmedHtml);
    }

    public function test_activity_attendance_monitoring_page_renders_with_print_and_table(): void
    {
        $admin = User::factory()->admin()->create();
        Activity::factory()->create([
            'code' => 'ACT-001',
            'name' => 'Medical Mission',
            'venue' => 'Venue A - Main Hall',
        ]);

        $response = $this->actingAs($admin)->get(route('portal.activities.attendance', ['activity' => 'ACT-001']));

        $response->assertOk()
            ->assertSee('Attendance Monitoring')
            ->assertSee('Medical Mission')
            ->assertSee('Venue A - Main Hall')
            ->assertSee('Total Participants')
            ->assertDontSee('Attendance Rate')
            ->assertSee('Print Attendance')
            ->assertSee('Back to Activities')
            ->assertSee('id="att-mon-tbody"', false)
            ->assertSee('data-activity-id="ACT-001"', false);
    }
}
