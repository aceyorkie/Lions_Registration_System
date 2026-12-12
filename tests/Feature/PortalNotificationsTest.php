<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Models\PortalNotification;
use App\Models\TicketAllocation;
use App\Models\TicketAssignment;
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
            'email' => 'juan@example.com',
            'address' => '123 Rizal Ave, Manila',
            'activity' => $activity->id,
            'club' => $club->id,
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

        // Council A assigns tickets to participant
        $this->actingAs($councilA)
            ->postJson(route('portal.tickets.assignments.store'), [
                'participant_name' => 'Maria Clara',
                'email' => 'maria@example.com',
                'start_number' => 1,
                'end_number' => 10,
                'price_per_ticket' => 100,
            ])
            ->assertCreated();

        $assignment = TicketAssignment::query()->firstOrFail();

        // Participant uploads payment proof
        $this->postJson(route('ticket.payment.submit', ['reference' => $assignment->payment_token]), [
            'method' => 'Bank Transfer',
            'reference' => 'BT-881234',
            'payment_proof' => UploadedFile::fake()->image('ticket-proof.png', 300, 300),
        ])->assertOk();

        // Admin approves ticket payment
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.assignments.approve', $assignment))
            ->assertOk();

        // Admin & Council A both received all 4 ticket notifications
        $this->actingAs($admin)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 4)
            ->assertJsonFragment(['type' => 'ticket_allocated'])
            ->assertJsonFragment(['type' => 'ticket_assigned'])
            ->assertJsonFragment(['type' => 'ticket_payment_submitted'])
            ->assertJsonFragment(['type' => 'ticket_payment_approved']);

        $this->actingAs($councilA)
            ->getJson(route('portal.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unreadCount', 4);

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
