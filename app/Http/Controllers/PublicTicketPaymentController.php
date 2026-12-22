<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitTicketPaymentProofRequest;
use App\Models\TicketAllocation;
use App\Models\TicketHistory;
use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicTicketPaymentController extends Controller
{
    /**
     * Display the Council Member ticket allocation payment page.
     */
    public function showAllocation(string $reference): View
    {
        $allocation = $this->findAllocationByReference($reference);

        return view('ticket-payment', [
            'reference' => $reference,
            'assignmentPayload' => $allocation?->load('councilMember')->toPortalArray(includePortalEndpoints: false),
            'submitUrl' => route('ticket.allocation.payment.submit', ['reference' => $reference]),
        ]);
    }

    /**
     * Accept a Council Member's proof of payment upload for an allocated ticket range.
     */
    public function submitAllocationProof(
        SubmitTicketPaymentProofRequest $request,
        string $reference,
        PortalNotificationService $notifications,
    ): JsonResponse {
        $allocation = $this->findAllocationByReference($reference);

        if (! $allocation) {
            return response()->json([
                'message' => 'Ticket allocation not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($allocation->payment_status === 'Paid') {
            return response()->json([
                'message' => 'This ticket allocation has already been paid and approved.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($allocation->payment_status === 'Payment Submitted') {
            return response()->json([
                'message' => 'Payment proof has already been submitted and is awaiting Admin verification.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();
        $file = $request->file('payment_proof');
        $storedPath = $file->store('ticket-allocation-proofs', 'local');

        DB::transaction(function () use ($allocation, $validated, $file, $storedPath): void {
            $allocation->update([
                'payment_status' => 'Payment Submitted',
                'payment_method' => $validated['method'],
                'payment_reference' => trim($validated['reference']),
                'payment_proof_path' => $storedPath,
                'payment_proof_original_name' => $file->getClientOriginalName(),
                'payment_proof_mime' => $file->getMimeType(),
                'payment_submitted_at' => now(),
                'rejection_reason' => null,
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation->id,
                'action' => 'Council Payment Submitted',
                'target' => "{$allocation->council} ({$allocation->formattedRange()})",
                'quantity' => $allocation->quantity,
                'performed_by_name' => $allocation->council,
                'scope' => $allocation->council,
                'notes' => "Uploaded {$file->getClientOriginalName()} · Ref ".trim($validated['reference']),
            ]);
        });

        $notifications->notifyAdmins(
            type: 'council_ticket_payment_submitted',
            title: "Ticket payment proof submitted by {$allocation->council}",
            meta: "Tickets · {$allocation->allocation_code} ({$allocation->formattedRange()}) · Awaiting Admin approval",
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => 'Payment proof submitted! Status is now Pending Admin Verification.',
            'assignment' => $allocation->refresh()->load('councilMember')->toPortalArray(includePortalEndpoints: false),
        ]);
    }

    private function findAllocationByReference(string $reference): ?TicketAllocation
    {
        return TicketAllocation::query()
            ->where('payment_token', $reference)
            ->orWhere('allocation_code', $reference)
            ->first();
    }
}
