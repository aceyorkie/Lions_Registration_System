<?php

namespace Tests\Feature;

use App\Mail\TicketAllocationPaymentLink;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_allocate_council_member_ranges_and_overlapping_allocations_are_rejected(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $councilA = User::factory()->council()->create([
            'name' => 'Marco Reyes',
            'email' => 'marco.reyes@lionsclub.org',
        ]);
        $councilB = User::factory()->council()->create([
            'name' => 'Liza Cruz',
            'email' => 'liza.cruz@lionsclub.org',
        ]);

        // Council cannot allocate ranges
        $this->actingAs($councilA)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilA->id,
                'start_number' => 1,
                'end_number' => 500,
            ])
            ->assertForbidden();

        // Admin allocates 000001-000500 to Council Member Marco Reyes
        $res = $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilA->id,
                'start_number' => 1,
                'end_number' => 500,
                'notes' => 'Initial allocation',
            ]);

        $res->assertCreated()
            ->assertJsonPath('allocation.councilUserId', $councilA->id)
            ->assertJsonPath('allocation.council', 'Marco Reyes')
            ->assertJsonPath('allocation.councilEmail', 'marco.reyes@lionsclub.org')
            ->assertJsonPath('allocation.startNumber', 1)
            ->assertJsonPath('allocation.endNumber', 500);

        $this->assertDatabaseHas('ticket_allocations', [
            'council_user_id' => $councilA->id,
            'council' => 'Marco Reyes',
            'start_number' => 1,
            'end_number' => 500,
        ]);

        // Overlapping allocation rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'start_number' => 450,
                'end_number' => 900,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);
    }

    public function test_admin_tickets_page_only_shows_council_allocations_payment_verification_and_history(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('portal.tickets'))
            ->assertOk()
            ->assertSee('Council Allocations')
            ->assertSee('Payment Verification')
            ->assertSee('History')
            ->assertSee('Allocate to Council Member')
            ->assertDontSee('ticket-panel-assignments')
            ->assertDontSee('ticket-panel-physical')
            ->assertDontSee('canApprovePayments')
            ->assertDontSee('assignment-detail-dialog')
            ->assertDontSee('physical-release-dialog');

        // Removed individual assignment routes return 404
        $this->actingAs($admin)->postJson('/portal/tickets/assignments', [])->assertNotFound();
    }

    public function test_admin_allocates_with_deadline_and_council_member_uses_simplified_payment_dashboard(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $marco = User::factory()->council()->create([
            'name' => 'Marco Reyes',
            'email' => 'marco.reyes@lionsclub.org',
            'council' => null,
        ]);
        $liza = User::factory()->council()->create([
            'name' => 'Liza Cruz',
            'email' => 'liza.cruz@lionsclub.org',
            'council' => null,
        ]);

        // 1. Admin allocates tickets 101-150 to Marco Reyes with a payment deadline
        $allocRes = $this->actingAs($admin)->postJson(route('portal.tickets.allocations.store'), [
            'council_user_id' => $marco->id,
            'start_number' => 101,
            'end_number' => 150,
            'price_per_ticket' => 100,
            'payment_deadline' => '2026-12-31',
            'notes' => 'Convention batch 1',
        ]);

        $allocRes->assertCreated()
            ->assertJsonPath('allocation.councilUserId', $marco->id)
            ->assertJsonPath('allocation.council', 'Marco Reyes')
            ->assertJsonPath('allocation.councilEmail', 'marco.reyes@lionsclub.org')
            ->assertJsonPath('allocation.quantity', 50)
            ->assertJsonPath('allocation.totalAmount', 5000)
            ->assertJsonPath('allocation.paymentDeadline', '2026-12-31')
            ->assertJsonPath('allocation.paymentStatus', 'Unpaid')
            ->assertJsonPath('email_delivered', true);

        Mail::assertSent(
            TicketAllocationPaymentLink::class,
            fn (TicketAllocationPaymentLink $mail): bool => $mail->hasTo('marco.reyes@lionsclub.org'),
        );
        Mail::assertNotSent(
            TicketAllocationPaymentLink::class,
            fn (TicketAllocationPaymentLink $mail): bool => $mail->hasTo('liza.cruz@lionsclub.org'),
        );

        $allocation = TicketAllocation::query()->where('council_user_id', $marco->id)->firstOrFail();
        $this->assertTrue($allocation->councilMember->is($marco));
        $this->assertSame(1, $marco->ticketAllocations()->count());

        // 2. Simplified Council Member Tickets dashboard renders own allocation & history without Payment Instructions
        $this->actingAs($marco)
            ->get(route('portal.tickets'))
            ->assertOk()
            ->assertSee('My Ticket Allocations')
            ->assertDontSee('Payment Instructions')
            ->assertSee('Payment History')
            ->assertSee($allocation->allocation_code)
            ->assertSee('2026-12-31');

        // Liza does NOT see Marco's allocation
        $this->actingAs($liza)
            ->get(route('portal.tickets'))
            ->assertOk()
            ->assertDontSee($allocation->allocation_code);

        // Marco receives in-app notification for his allocation; Liza does not
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $marco->id,
            'type' => 'ticket_allocated',
        ]);
        $this->assertDatabaseMissing('portal_notifications', [
            'user_id' => $liza->id,
            'type' => 'ticket_allocated',
        ]);

        // 3. Council Member submits proof of payment -> Admin rejects -> Council Member re-uploads -> Admin approves
        $this->get(route('ticket.allocation.payment', ['reference' => $allocation->payment_token]))
            ->assertOk()
            ->assertSee($allocation->allocation_code);

        $this->postJson(route('ticket.allocation.payment.submit', ['reference' => $allocation->payment_token]), [
            'method' => 'Bank Transfer',
            'reference' => 'BT-CCL-9001',
            'payment_proof' => UploadedFile::fake()->image('council-receipt.png', 400, 400),
        ])->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Payment Submitted');

        // Liza cannot view Marco's payment proof; Marco and Admin can
        $this->actingAs($liza)->get(route('portal.tickets.allocations.proof', $allocation))->assertForbidden();
        $this->actingAs($marco)->get(route('portal.tickets.allocations.proof', $allocation))->assertOk();
        $this->actingAs($admin)->get(route('portal.tickets.allocations.proof', $allocation))->assertOk();

        $this->actingAs($admin)->postJson(route('portal.tickets.allocations.reject', $allocation), [
            'reason' => 'Receipt cropped, please re-upload.',
        ])->assertOk()
            ->assertJsonPath('allocation.paymentStatus', 'Rejected');

        $this->postJson(route('ticket.allocation.payment.submit', ['reference' => $allocation->payment_token]), [
            'method' => 'Bank Transfer',
            'reference' => 'BT-CCL-9002',
            'payment_proof' => UploadedFile::fake()->image('council-receipt-clear.png', 600, 600),
        ])->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Payment Submitted');

        $this->actingAs($admin)->postJson(route('portal.tickets.allocations.approve', $allocation))
            ->assertOk()
            ->assertJsonPath('allocation.paymentStatus', 'Paid');
    }
}
