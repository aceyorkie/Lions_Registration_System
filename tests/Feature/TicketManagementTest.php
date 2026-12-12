<?php

namespace Tests\Feature;

use App\Mail\TicketAssignmentPaymentLink;
use App\Mail\TicketPaymentConfirmed;
use App\Models\TicketAllocation;
use App\Models\TicketAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_allocate_council_ranges_and_overlapping_allocations_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council('District Council A')->create();

        // Council cannot allocate ranges
        $this->actingAs($council)->postJson(route('portal.tickets.allocations.store'), [
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 5000,
        ])->assertForbidden();

        // Admin allocates 000001-005000
        $this->actingAs($admin)->postJson(route('portal.tickets.allocations.store'), [
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 5000,
            'can_approve_payments' => true,
            'notes' => 'Initial allocation',
        ])->assertCreated()
            ->assertJsonPath('allocation.council', 'District Council A')
            ->assertJsonPath('allocation.startNumber', 1)
            ->assertJsonPath('allocation.endNumber', 5000);

        // Overlapping range 4500-6000 must fail
        $this->actingAs($admin)->postJson(route('portal.tickets.allocations.store'), [
            'council' => 'District Council B',
            'start_number' => 4500,
            'end_number' => 6000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        $this->assertDatabaseCount('ticket_allocations', 1);
    }

    public function test_council_can_only_assign_within_its_own_allocation_and_overlaps_are_blocked(): void
    {
        Mail::fake();
        $councilA = User::factory()->council('District Council A')->create();
        TicketAllocation::factory()->create([
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 5000,
            'can_approve_payments' => true,
        ]);

        // Outside allocation (5001-5100) must fail
        $this->actingAs($councilA)->postJson(route('portal.tickets.assignments.store'), [
            'participant_name' => 'Ace Mendoza',
            'email' => 'ace@example.com',
            'start_number' => 5001,
            'end_number' => 5100,
            'price_per_ticket' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // Inside allocation (1-500) succeeds & sends payment link email
        $created = $this->actingAs($councilA)->postJson(route('portal.tickets.assignments.store'), [
            'participant_name' => 'Ace Mendoza',
            'email' => 'ace@example.com',
            'start_number' => 1,
            'end_number' => 500,
            'price_per_ticket' => 100,
        ]);

        $created->assertCreated()
            ->assertJsonPath('assignment.quantity', 500)
            ->assertJsonPath('assignment.totalAmount', 50000)
            ->assertJsonPath('assignment.council', 'District Council A')
            ->assertJsonPath('assignment.paymentStatus', 'Unpaid');

        Mail::assertSent(TicketAssignmentPaymentLink::class, fn (TicketAssignmentPaymentLink $m): bool => $m->hasTo('ace@example.com'));

        // Overlapping individual assignment (400-600) must fail
        $this->actingAs($councilA)->postJson(route('portal.tickets.assignments.store'), [
            'participant_name' => 'Beatriz Soriano',
            'email' => 'bea@example.com',
            'start_number' => 400,
            'end_number' => 600,
            'price_per_ticket' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);
    }

    public function test_public_payment_proof_upload_approval_rejection_and_reupload_workflow(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $councilA = User::factory()->council('District Council A')->create();
        $councilB = User::factory()->council('District Council B')->create();
        $allocationA = TicketAllocation::factory()->create([
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 1000,
            'can_approve_payments' => false,
        ]);

        $assignment = TicketAssignment::factory()->create([
            'ticket_allocation_id' => $allocationA->id,
            'council' => 'District Council A',
            'participant_name' => 'Carlo Dizon',
            'email' => 'carlo@example.com',
            'start_number' => 1,
            'end_number' => 250,
            'quantity' => 250,
            'total_amount' => 25000,
        ]);

        // Public participant views payment page & uploads proof without logging in
        $this->get(route('ticket.payment', ['reference' => $assignment->payment_token]))
            ->assertOk()
            ->assertSee('Carlo Dizon');

        $this->postJson(route('ticket.payment.submit', ['reference' => $assignment->payment_token]), [
            'method' => 'Bank Transfer',
            'reference' => 'BT-8910442',
            'payment_proof' => UploadedFile::fake()->image('slip.png'),
        ])->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Payment Submitted');

        $assignment->refresh();
        Storage::disk('local')->assertExists($assignment->payment_proof_path);

        // Council A without approval permission cannot approve
        $this->actingAs($councilA)
            ->postJson(route('portal.tickets.assignments.approve', $assignment))
            ->assertForbidden();

        // Council B cannot access Council A's assignment
        $this->actingAs($councilB)
            ->postJson(route('portal.tickets.assignments.approve', $assignment))
            ->assertForbidden();

        // Admin rejects proof with reason -> tickets remain reserved
        $this->actingAs($admin)
            ->postJson(route('portal.tickets.assignments.reject', $assignment), [
                'reason' => 'Receipt image is blurry',
            ])->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Rejected')
            ->assertJsonPath('assignment.assignmentStatus', 'Assigned');

        // Participant re-uploads clearer proof on the same payment link
        $this->postJson(route('ticket.payment.submit', ['reference' => $assignment->payment_token]), [
            'method' => 'GCash / E-Wallet',
            'reference' => 'EW-9922110',
            'payment_proof' => UploadedFile::fake()->image('clear-slip.png'),
        ])->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Payment Submitted');

        // Admin grants Council A payment approval permission, then Council A approves
        $this->actingAs($admin)
            ->patchJson(route('portal.tickets.allocations.approval', $allocationA))
            ->assertOk()
            ->assertJsonPath('allocation.canApprovePayments', true);

        $this->actingAs($councilA)
            ->postJson(route('portal.tickets.assignments.approve', $assignment))
            ->assertOk()
            ->assertJsonPath('assignment.paymentStatus', 'Paid')
            ->assertJsonPath('assignment.digitalTicketStatus', 'Delivered');

        Mail::assertSent(TicketPaymentConfirmed::class, fn (TicketPaymentConfirmed $m): bool => $m->hasTo('carlo@example.com'));
    }

    public function test_physical_distribution_enforces_paid_status_no_overlaps_and_paid_quantity_bounds(): void
    {
        $admin = User::factory()->admin()->create();
        $unpaid = TicketAssignment::factory()->create([
            'start_number' => 1,
            'end_number' => 100,
            'quantity' => 100,
            'payment_status' => 'Unpaid',
        ]);

        // Cannot physically distribute unpaid tickets
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.physical', $unpaid), [
            'start_number' => 1,
            'end_number' => 50,
            'release_date' => '2026-12-12',
        ])->assertUnprocessable();

        $paid = TicketAssignment::factory()->paid()->create([
            'start_number' => 101,
            'end_number' => 300,
            'quantity' => 200,
            'total_amount' => 20000,
        ]);

        // Partial release (101-200)
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.physical', $paid), [
            'start_number' => 101,
            'end_number' => 200,
            'release_date' => '2026-12-12',
            'notes' => 'First batch',
        ])->assertCreated()
            ->assertJsonPath('assignment.physicalStatus', 'Partially Released')
            ->assertJsonPath('assignment.physicalReleasedQty', 100);

        // Overlapping release (150-250) must be rejected
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.physical', $paid), [
            'start_number' => 150,
            'end_number' => 250,
            'release_date' => '2026-12-12',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // Out-of-bounds release (201-305) must be rejected
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.physical', $paid), [
            'start_number' => 201,
            'end_number' => 305,
            'release_date' => '2026-12-12',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_number']);

        // Complete remaining release (201-300)
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.physical', $paid), [
            'start_number' => 201,
            'end_number' => 300,
            'release_date' => '2026-12-12',
            'notes' => 'Final batch',
        ])->assertCreated()
            ->assertJsonPath('assignment.physicalStatus', 'Released')
            ->assertJsonPath('assignment.physicalReleasedQty', 200);
    }

    public function test_cancelling_unpaid_assignment_frees_range_while_paid_cannot_be_cancelled(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $unpaid = TicketAssignment::factory()->create([
            'start_number' => 1001,
            'end_number' => 1200,
            'quantity' => 200,
            'payment_status' => 'Unpaid',
        ]);

        $this->actingAs($admin)
            ->postJson(route('portal.tickets.assignments.cancel', $unpaid))
            ->assertOk();

        $this->assertSame('Cancelled', $unpaid->fresh()->assignment_status);

        // Range 1001-1200 can now be assigned to another participant
        $this->actingAs($admin)->postJson(route('portal.tickets.assignments.store'), [
            'participant_name' => 'New Holder',
            'email' => 'new@example.com',
            'start_number' => 1001,
            'end_number' => 1200,
            'price_per_ticket' => 100,
        ])->assertCreated();

        // Paid assignment cannot be cancelled
        $paid = TicketAssignment::factory()->paid()->create([
            'start_number' => 2001,
            'end_number' => 2100,
            'quantity' => 100,
        ]);

        $this->actingAs($admin)
            ->postJson(route('portal.tickets.assignments.cancel', $paid))
            ->assertUnprocessable();
    }

    public function test_paid_participant_can_download_combined_pdf_with_unique_qr_codes_for_all_tickets(): void
    {
        $paid = TicketAssignment::factory()->paid()->create([
            'reference' => 'ASN-2026-PDF001',
            'participant_name' => 'Maria Clara Santos',
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 5,
            'quantity' => 5,
            'price_per_ticket' => 100,
            'total_amount' => 500,
        ]);

        // Public payment page replaces CSV button with PDF download button
        $this->get(route('ticket.payment', ['reference' => $paid->payment_token]))
            ->assertOk()
            ->assertSee('Download Digital Tickets (PDF)')
            ->assertSee(route('ticket.payment.pdf', ['reference' => $paid->payment_token]), false)
            ->assertDontSee('Download Ticket List (CSV)');

        // Download the generated PDF
        $response = $this->get(route('ticket.payment.pdf', ['reference' => $paid->payment_token]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="ASN-2026-PDF001-digital-tickets.pdf"');

        $pdf = $response->getContent();
        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringContainsString('/Count 2', $pdf); // 5 tickets -> 2 pages (3 + 2)

        // Decompress all FlateDecode streams to verify every ticket number, holder, logo & unique verification code
        preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $matches);
        $combinedStreams = '';
        foreach ($matches[1] as $rawStream) {
            $inflated = @gzuncompress($rawStream);
            if ($inflated !== false) {
                $combinedStreams .= "\n".$inflated;
            }
        }

        $this->assertStringContainsString('Maria Clara Santos', $combinedStreams);
        $this->assertStringContainsString('ASN-2026-PDF001', $combinedStreams);
        $this->assertStringContainsString((string) config('event.name'), $combinedStreams);
        $this->assertStringContainsString('/ImLogo Do', $combinedStreams);

        $seenCodes = [];
        $seenPayloads = [];
        for ($ticketNo = 1; $ticketNo <= 5; $ticketNo++) {
            $formattedNo = TicketAssignment::formatTicketNumber($ticketNo);
            $code = $paid->verificationCodeFor($ticketNo);
            $payload = $paid->qrPayloadFor($ticketNo);

            $this->assertStringContainsString("#{$formattedNo}", $combinedStreams);
            $this->assertStringContainsString($code, $combinedStreams);

            $seenCodes[] = $code;
            $seenPayloads[] = $payload;
        }

        $this->assertCount(5, array_unique($seenCodes));
        $this->assertCount(5, array_unique($seenPayloads));
    }

    public function test_unpaid_cancelled_or_unknown_assignments_cannot_download_digital_ticket_pdf(): void
    {
        $unpaid = TicketAssignment::factory()->create([
            'payment_status' => 'Unpaid',
        ]);
        $submitted = TicketAssignment::factory()->create([
            'payment_status' => 'Payment Submitted',
        ]);
        $cancelled = TicketAssignment::factory()->paid()->create([
            'assignment_status' => 'Cancelled',
        ]);

        $this->get(route('ticket.payment.pdf', ['reference' => $unpaid->payment_token]))
            ->assertForbidden();

        $this->get(route('ticket.payment.pdf', ['reference' => $submitted->payment_token]))
            ->assertForbidden();

        $this->get(route('ticket.payment.pdf', ['reference' => $cancelled->payment_token]))
            ->assertNotFound();

        $this->get(route('ticket.payment.pdf', ['reference' => 'non-existent-token']))
            ->assertNotFound();
    }

    public function test_ticket_payment_confirmed_email_links_directly_to_pdf_download(): void
    {
        $paid = TicketAssignment::factory()->paid()->create([
            'reference' => 'ASN-2026-MAIL01',
            'participant_name' => 'Jose Rizal',
            'start_number' => 10,
            'end_number' => 12,
            'quantity' => 3,
        ]);

        $mailable = new TicketPaymentConfirmed($paid);
        $expectedPdfUrl = route('ticket.payment.pdf', ['reference' => $paid->payment_token]);

        $mailable->assertSeeInHtml($expectedPdfUrl, false);
        $mailable->assertSeeInHtml('Download Digital Tickets (PDF)');
        $mailable->assertSeeInHtml('ASN-2026-MAIL01');
    }
}
