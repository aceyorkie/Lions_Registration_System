<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitTicketPaymentProofRequest;
use App\Models\TicketAssignment;
use App\Models\TicketHistory;
use App\Services\DigitalTicketPdfGenerator;
use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicTicketPaymentController extends Controller
{
    /**
     * Display the public ticket payment page for a specific assignment token or reference.
     */
    public function show(string $reference): View
    {
        $assignment = $this->findByReference($reference);

        return view('ticket-payment', [
            'reference' => $reference,
            'assignmentPayload' => $assignment?->load('physicalDistributions')->toPortalArray(includeAdminEndpoints: false),
            'submitUrl' => route('ticket.payment.submit', ['reference' => $reference]),
            'pdfDownloadUrl' => route('ticket.payment.pdf', ['reference' => $reference]),
        ]);
    }

    /**
     * Generate and download a printable Lions Club PDF containing all assigned digital tickets.
     */
    public function downloadPdf(
        Request $request,
        string $reference,
        DigitalTicketPdfGenerator $pdfGenerator,
    ): Response {
        $assignment = $this->findByReference($reference);

        if (! $assignment || $assignment->assignment_status === 'Cancelled') {
            abort(Response::HTTP_NOT_FOUND, 'Ticket assignment not found or has been cancelled.');
        }

        if ($assignment->payment_status !== 'Paid') {
            abort(Response::HTTP_FORBIDDEN, 'Digital tickets are only available once payment has been approved.');
        }

        $pdfBytes = $pdfGenerator->generateForAssignment($assignment);
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';
        $fileName = "{$assignment->reference}-digital-tickets.pdf";

        return response($pdfBytes, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
            'Content-Length' => (string) strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Accept a participant's proof of payment upload via their unique payment link.
     */
    public function submitProof(
        SubmitTicketPaymentProofRequest $request,
        string $reference,
        PortalNotificationService $notifications,
    ): JsonResponse {
        $assignment = $this->findByReference($reference);

        if (! $assignment || $assignment->assignment_status === 'Cancelled') {
            return response()->json([
                'message' => 'Ticket assignment not found or has been cancelled.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($assignment->payment_status === 'Paid') {
            return response()->json([
                'message' => 'This ticket assignment has already been paid and confirmed.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($assignment->payment_status === 'Payment Submitted') {
            return response()->json([
                'message' => 'Payment proof has already been submitted and is awaiting verification.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();
        $file = $request->file('payment_proof');
        $storedPath = $file->store('ticket-payment-proofs', 'local');

        DB::transaction(function () use ($assignment, $validated, $file, $storedPath): void {
            $assignment->update([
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
                'ticket_allocation_id' => $assignment->ticket_allocation_id,
                'ticket_assignment_id' => $assignment->id,
                'action' => 'Payment Submitted',
                'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
                'quantity' => $assignment->quantity,
                'performed_by_name' => 'Participant (Payment Link)',
                'scope' => $assignment->council ?: 'admin',
                'notes' => "Uploaded {$file->getClientOriginalName()} · Ref ".trim($validated['reference']),
            ]);
        });

        $notifications->notifyAdminsAndCouncil(
            council: $assignment->council,
            type: 'ticket_payment_submitted',
            title: "Ticket payment proof submitted by {$assignment->participant_name}",
            meta: "Tickets · {$assignment->reference} · Awaiting verification",
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => 'Payment proof submitted! Status is now Pending Verification.',
            'assignment' => $assignment->refresh()->load('physicalDistributions')->toPortalArray(includeAdminEndpoints: false),
        ]);
    }

    private function findByReference(string $reference): ?TicketAssignment
    {
        return TicketAssignment::query()
            ->where('payment_token', $reference)
            ->orWhere('reference', $reference)
            ->first();
    }
}
