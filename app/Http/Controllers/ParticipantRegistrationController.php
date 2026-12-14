<?php

namespace App\Http\Controllers;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\StoreParticipantRegistrationRequest;
use App\Models\Participant;
use App\Services\PortalNotificationService;
use App\Services\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ParticipantRegistrationController extends Controller
{
    /**
     * Store a new public participant registration and payment proof.
     */
    public function store(
        StoreParticipantRegistrationRequest $request,
        PortalNotificationService $notifications,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();
        $proofFile = $request->file('payment_proof');

        $storedPath = $proofFile->store('payment-proofs', 'local');

        $reference = Participant::generateReference();
        $feeNumeric = (float) preg_replace('/[^0-9.]/', '', (string) config('event.payment.fee', '1500'));

        $participant = Participant::query()->create([
            'reference' => $reference,
            'full_name' => trim($validated['full_name']),
            'email' => Str::lower(trim($validated['email'])),
            'address' => trim($validated['address']),
            'activity_id' => (int) $validated['activity'],
            'club_id' => (int) $validated['club'],
            'payment_amount' => $feeNumeric > 0 ? $feeNumeric : 1500.00,
            'payment_method' => 'Bank Transfer / QR Code',
            'payment_reference' => 'PAY-'.$reference,
            'payment_proof_path' => $storedPath,
            'payment_proof_original_name' => $proofFile->getClientOriginalName(),
            'payment_proof_mime' => $proofFile->getMimeType(),
            'payment_status' => PaymentStatus::Pending,
            'email_status' => EmailDeliveryStatus::Pending,
            'attendance_status' => 'Not Checked In',
        ]);

        $participant->load(['activity', 'club']);

        $notifications->notifyAdmins(
            type: 'participant_registered',
            title: "New registration from {$participant->full_name}",
            meta: ($participant->activity?->name ?? 'Event Activity').' · '.($participant->club?->name ?? 'Club').' · Pending verification',
            url: route('portal.participants.verification'),
        );

        $summary = [
            'reference' => $participant->reference,
            'full_name' => $participant->full_name,
            'email' => $participant->email,
            'activity' => $participant->activity?->name ?? 'Unavailable Activity',
            'club' => $participant->club?->name ?? 'Unavailable Club',
            'payment_proof' => $participant->payment_proof_original_name,
            'payment_status' => $participant->payment_status->value,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Registration submitted successfully.',
                'registration' => $summary,
            ], Response::HTTP_CREATED);
        }

        return redirect()
            ->route('home')
            ->with('registration_submitted', $summary);
    }

    /**
     * Serve an approved participant's QR code PNG via a signed URL for email image display.
     */
    public function qrImage(Participant $participant, QrCodeGenerator $qrGenerator): Response
    {
        if ($participant->payment_status !== PaymentStatus::Approved || blank($participant->qr_token)) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $png = $qrGenerator->toPng($participant->qr_token, 260);

        return response($png, Response::HTTP_OK, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
