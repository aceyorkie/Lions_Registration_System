<?php

namespace App\Http\Controllers;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShirtCategory;
use App\Http\Requests\StoreParticipantRegistrationRequest;
use App\Models\Participant;
use App\Services\PortalNotificationService;
use App\Services\QrCodeGenerator;
use App\Support\PhilippineLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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
        $configuredNumericFee = config('event.payment.fee_numeric');
        $parsedFee = (float) preg_replace('/[^0-9.]/', '', (string) config('event.payment.fee', '1500'));
        $feeNumeric = is_numeric($configuredNumericFee)
            ? max(0.0, (float) $configuredNumericFee)
            : ($parsedFee > 0 ? $parsedFee : 1500.00);

        $region = trim($validated['region']);
        $province = trim($validated['province']);
        $city = trim($validated['city']);
        $barangay = filled($validated['barangay'] ?? null) ? trim((string) $validated['barangay']) : null;
        $formattedAddress = PhilippineLocations::formatFullAddress($barangay, $city, $province, $region);

        $activityIds = array_values(array_unique(array_map('intval', $validated['activities'] ?? [])));

        $participant = DB::transaction(function () use (
            $reference,
            $validated,
            $formattedAddress,
            $region,
            $province,
            $city,
            $barangay,
            $activityIds,
            $feeNumeric,
            $storedPath,
            $proofFile,
        ): Participant {
            $participant = Participant::query()->create([
                'reference' => $reference,
                'full_name' => trim($validated['full_name']),
                'email' => Str::lower(trim($validated['email'])),
                'mobile_number' => trim($validated['mobile_number']),
                'address' => $formattedAddress,
                'region' => $region,
                'province' => $province,
                'city' => $city,
                'barangay' => $barangay,
                'activity_id' => $activityIds[0] ?? null,
                'club_id' => (int) $validated['club'],
                'shirt_category' => ShirtCategory::from($validated['shirt_category']),
                'shirt_size' => Str::upper(trim((string) $validated['shirt_size'])),
                'payment_amount' => $feeNumeric,
                'payment_method' => 'Bank Transfer / QR Code',
                'payment_reference' => 'PAY-'.$reference,
                'payment_proof_path' => $storedPath,
                'payment_proof_original_name' => $proofFile->getClientOriginalName(),
                'payment_proof_mime' => $proofFile->getMimeType(),
                'payment_status' => PaymentStatus::Pending,
                'email_status' => EmailDeliveryStatus::Pending,
                'attendance_status' => 'Not Checked In',
            ]);

            $participant->activities()->sync($activityIds);

            return $participant;
        });

        $participant->load(['activities', 'activity', 'club']);

        $notifications->notifyAdmins(
            type: 'participant_registered',
            title: "New registration from {$participant->full_name}",
            meta: $participant->formattedActivities().' · '.($participant->club?->name ?? 'Club').' · Pending verification',
            url: route('portal.participants.verification'),
        );

        $summary = [
            'reference' => $participant->reference,
            'full_name' => $participant->full_name,
            'email' => $participant->email,
            'mobile_number' => $participant->mobile_number,
            'address' => $participant->formattedAddress(),
            'region' => $participant->region,
            'province' => $participant->province,
            'city' => $participant->city,
            'barangay' => $participant->barangay,
            'activity' => $participant->formattedActivities(),
            'activities' => $participant->activityNames(),
            'club' => $participant->club?->name ?? 'Unavailable Club',
            'shirt_category' => $participant->shirt_category?->value,
            'shirt_size' => $participant->shirt_size,
            'shirt_display' => $participant->formattedShirtSize(),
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
