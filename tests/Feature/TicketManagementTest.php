<?php

namespace Tests\Feature;

use App\Mail\TicketAllocationPaymentLink;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_allocate_council_member_ranges_sequentially_and_rejects_gaps_or_overlaps(): void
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
                'quantity' => 20,
            ])
            ->assertForbidden();

        // Attempting to jump to a random starting number (gap) on an empty pool is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilA->id,
                'start_number' => 101,
                'end_number' => 150,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // 1st sequential allocation: 000001–000020 to Council A
        $resA = $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilA->id,
                'quantity' => 20,
                'notes' => 'Initial allocation',
            ]);

        $resA->assertCreated()
            ->assertJsonPath('allocation.councilUserId', $councilA->id)
            ->assertJsonPath('allocation.council', 'Marco Reyes')
            ->assertJsonPath('allocation.councilEmail', 'marco.reyes@lionsclub.org')
            ->assertJsonPath('allocation.startNumber', 1)
            ->assertJsonPath('allocation.endNumber', 20)
            ->assertJsonPath('allocation.quantity', 20)
            ->assertJsonPath('tickets.nextAvailableNumber', 21)
            ->assertJsonPath('tickets.remainingTickets', 29980);

        $this->assertDatabaseHas('ticket_allocations', [
            'council_user_id' => $councilA->id,
            'council' => 'Marco Reyes',
            'start_number' => 1,
            'end_number' => 20,
            'quantity' => 20,
        ]);

        // 2nd sequential allocation: automatically starts at 000021 -> 000021–000040 to Council B
        $resB = $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'quantity' => 20,
            ]);

        $resB->assertCreated()
            ->assertJsonPath('allocation.councilUserId', $councilB->id)
            ->assertJsonPath('allocation.startNumber', 21)
            ->assertJsonPath('allocation.endNumber', 40)
            ->assertJsonPath('allocation.quantity', 20)
            ->assertJsonPath('tickets.nextAvailableNumber', 41)
            ->assertJsonPath('tickets.remainingTickets', 29960);

        // 3rd sequential allocation: automatically starts at 000041 -> 000041–000050
        $resC = $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilA->id,
                'quantity' => 10,
            ]);

        $resC->assertCreated()
            ->assertJsonPath('allocation.startNumber', 41)
            ->assertJsonPath('allocation.endNumber', 50)
            ->assertJsonPath('tickets.nextAvailableNumber', 51);

        // Overlapping / already assigned start_number is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'start_number' => 15,
                'end_number' => 30,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // Gapped / non-sequential start_number is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'start_number' => 60,
                'end_number' => 80,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // Mismatched end_number for requested quantity is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'quantity' => 10,
                'end_number' => 99,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_number']);

        // Quantity exceeding remaining pool is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $councilB->id,
                'quantity' => 29951,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        // Sequence persists across reloads / JSON refreshes
        $this->actingAs($admin)
            ->getJson(route('portal.tickets'))
            ->assertOk()
            ->assertJsonPath('tickets.nextAvailableNumber', 51)
            ->assertJsonPath('tickets.remainingTickets', 29950);
    }

    public function test_ticket_allocation_rejects_requests_when_pool_is_exhausted_and_enforces_unique_constraints(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create([
            'name' => 'Elena Santos',
            'email' => 'elena.santos@lionsclub.org',
        ]);

        // Allocate the entire remaining pool in one sequential batch (000001–030000)
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $council->id,
                'quantity' => 30000,
            ])
            ->assertCreated()
            ->assertJsonPath('allocation.startNumber', 1)
            ->assertJsonPath('allocation.endNumber', 30000)
            ->assertJsonPath('tickets.nextAvailableNumber', 30001)
            ->assertJsonPath('tickets.remainingTickets', 0);

        // Further allocation attempts are rejected cleanly
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.allocations.store'), [
                'council_user_id' => $council->id,
                'quantity' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        // Schema-level unique constraints prevent duplicate start_number even if bypassing controller
        $this->expectException(QueryException::class);
        TicketAllocation::query()->create([
            'allocation_code' => 'CAL-DUP',
            'payment_token' => 'alloc-duplicate-test-token',
            'council_user_id' => $council->id,
            'council' => $council->name,
            'start_number' => 1,
            'end_number' => 10,
            'quantity' => 10,
        ]);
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
            ->assertSee('id="ccl-quantity"', false)
            ->assertSee('id="ccl-start"', false)
            ->assertSee('readonly', false)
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

        // 1. Admin allocates 50 sequential tickets (000001–000050) to Marco Reyes with a payment deadline
        $allocRes = $this->actingAs($admin)->postJson(route('portal.tickets.allocations.store'), [
            'council_user_id' => $marco->id,
            'quantity' => 50,
            'price_per_ticket' => 100,
            'payment_deadline' => '2026-12-31',
            'notes' => 'Convention batch 1',
        ]);

        $allocRes->assertCreated()
            ->assertJsonPath('allocation.councilUserId', $marco->id)
            ->assertJsonPath('allocation.council', 'Marco Reyes')
            ->assertJsonPath('allocation.councilEmail', 'marco.reyes@lionsclub.org')
            ->assertJsonPath('allocation.startNumber', 1)
            ->assertJsonPath('allocation.endNumber', 50)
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
