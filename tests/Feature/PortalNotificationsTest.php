<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Models\PortalNotification;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_registration_and_payment_decisions_notify_only_admins(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $council = User::factory()->council('District Council A')->create();
        $activity = Activity::factory()->create(['name' => 'Medical Mission']);
        $club = Club::factory()->create(['name' => 'Manila Host Lions Club']);

        // Public participant registers
        $this->postJson(route('registration.store'), [
            'full_name' => 'Juan Dela Cruz',
            'mobile_number' => '09171234567',
            'email' => 'juan@example.com',
            'region' => 'NCR (National Capital Region)',
            'province' => 'Metro Manila',
            'city' => 'City of Manila',
            'activity' => $activity->id,
            'club' => $club->id,
            'shirt_category' => 'male',
            'shirt_size' => 'L',
            'payment_proof' => UploadedFile::fake()->image('receipt.png', 400, 400),
            'terms' => '1',
        ])->assertCreated();

        // Admin receives registration notification; Council receives none
        $this->actingAs($admin)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 1)
            ->assertJsonPath('pendingPaymentsCount', 1)
            ->assertJsonFragment([
                'type' => 'participant_registered',
                'title' => 'New registration from Juan Dela Cruz',
                'unread' => true,
            ]);

        $this->actingAs($council)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 0)
            ->assertJsonCount(0, 'notifications');

        // Admin approves participant payment -> generates Admin-only payment_approved notification
        $participant = Participant::query()->firstOrFail();
        $this->actingAs($admin)
            ->patchJson(route('portal.participants.payment-status', $participant), [
                'status' => PaymentStatus::Approved->value,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 2)
            ->assertJsonPath('pendingPaymentsCount', 0)
            ->assertJsonFragment([
                'type' => 'payment_approved',
                'title' => 'Payment approved for Juan Dela Cruz',
            ]);

        $this->actingAs($council)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonCount(0, 'notifications');
    }

    public function test_ticket_events_notify_admins_and_matching_council_without_leaking_to_other_councils(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $councilA = User::factory()->council('District Council A')->create();
        $councilB = User::factory()->council('District Council B')->create();

        // Admin allocates range to District Council A
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council' => 'District Council A',
                'start_number' => 1,
                'end_number' => 500,
                'can_approve_payments' => true,
            ])
            ->assertCreated();

        $allocation = TicketAllocation::query()->firstOrFail();

        // Council submits allocation payment proof & Admin approves it
        $this->postJson(route('ticket.allocation.payment.submit', ['reference' => $allocation->payment_token]), [
            'method' => 'Bank Transfer',
            'reference' => 'BT-CCL-1001',
            'payment_proof' => UploadedFile::fake()->image('council-proof.png', 300, 300),
        ])->assertOk();

        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.approve', $allocation))
            ->assertOk();

        // Admin received allocation, council payment submitted, and council payment approved notifications
        $this->actingAs($admin)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 3)
            ->assertJsonFragment(['type' => 'ticket_allocated'])
            ->assertJsonFragment(['type' => 'council_ticket_payment_submitted'])
            ->assertJsonFragment(['type' => 'council_ticket_payment_approved']);

        // Council A received allocation and council payment approved notifications (2)
        $this->actingAs($councilA)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 2);

        // Council B received NONE of Council A's ticket notifications
        $this->actingAs($councilB)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 0)
            ->assertJsonCount(0, 'notifications');

        $this->assertNotNull($allocation->id);
    }

    public function test_read_and_unread_status_persists_per_user_and_enforces_ownership(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council('District Council A')->create();

        $adminNotif1 = PortalNotification::factory()->create(['user_id' => $admin->id, 'title' => 'First alert']);
        $adminNotif2 = PortalNotification::factory()->create(['user_id' => $admin->id, 'title' => 'Second alert']);
        $councilNotif = PortalNotification::factory()->create(['user_id' => $council->id, 'title' => 'Council alert']);

        // Council cannot mark Admin's notification as read
        $this->actingAs($council)
            ->patchJson(route('portal.notifications.read', $adminNotif1))
            ->assertForbidden();

        // Admin marks one notification read -> unreadCount drops from 2 to 1
        $this->actingAs($admin)
            ->patchJson(route('portal.notifications.read', $adminNotif1))
            ->assertOk()
            ->assertJsonPath('unreadCount', 1);

        $this->assertNotNull($adminNotif1->fresh()->read_at);
        $this->assertNull($adminNotif2->fresh()->read_at);

        // Admin marks all read -> unreadCount becomes 0; Council's notification stays unread
        $this->actingAs($admin)
            ->postJson(route('portal.notifications.mark-all-read'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 0);

        $this->assertNotNull($adminNotif2->fresh()->read_at);
        $this->assertNull($councilNotif->fresh()->read_at);

        // Portal layout embeds database notifications payload cleanly
        $this->actingAs($council)
            ->get(route('portal.clubs'))
            ->assertOk()
            ->assertSee('window.__PORTAL_NOTIFICATIONS__', false)
            ->assertSee('Council alert');
    }
}
