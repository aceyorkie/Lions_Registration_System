<?php

namespace App\Http\Controllers\Portal;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShirtCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateParticipantPaymentStatusRequest;
use App\Http\Requests\Portal\UpdateParticipantRequest;
use App\Mail\ParticipantRegistrationConfirmed;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Services\PortalNotificationService;
use App\Services\QrCodeGenerator;
use App\Support\PhilippineLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ParticipantController extends Controller
{
    /**
     * Display the Approved Participants page with database records.
     */
    public function index(): View
    {
        return $this->renderParticipantsPage('approved');
    }

    /**
     * Display the Payment Verification page with pending database records.
     */
    public function verification(): View
    {
        return $this->renderParticipantsPage('verification');
    }

    private function renderParticipantsPage(string $mode): View
    {
        $participants = Participant::query()
            ->with(['activities', 'activity', 'club'])
            ->latest('id')
            ->get()
            ->map(fn (Participant $participant): array => $participant->toPortalArray())
            ->values()
            ->all();

        $activities = Activity::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Activity $activity): array => ['id' => (string) $activity->id, 'name' => $activity->name])
            ->values()
            ->all();

        $clubs = Club::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Club $club): array => ['id' => (string) $club->id, 'name' => $club->name])
            ->values()
            ->all();

        $isVerification = $mode === 'verification';

        return view('portal.participants', [
            'mode' => $mode,
            'pageTitle' => $isVerification ? 'Payment Verification' : 'Approved Participants',
            'pageSubtitle' => $isVerification
                ? 'Review uploaded payment proofs and approve or reject pending registrations'
                : 'View approved participants, manage QR codes, and resend confirmation emails',
            'activeNav' => $isVerification ? 'participants-verification' : 'participants-approved',
            'participantsPayload' => [
                'mode' => $mode,
                'participants' => $participants,
                'activities' => $activities,
                'clubs' => $clubs,
                'shirtSizesByCategory' => [
                    ShirtCategory::Male->value => ShirtCategory::Male->sizes(),
                    ShirtCategory::Female->value => ShirtCategory::Female->sizes(),
                ],
            ],
        ]);
    }

    /**
     * Approve, reject, or keep a participant's payment pending.
     */
    public function updatePaymentStatus(
        UpdateParticipantPaymentStatusRequest $request,
        Participant $participant,
        QrCodeGenerator $qrGenerator,
        PortalNotificationService $notifications,
    ): JsonResponse {
        $targetStatus = PaymentStatus::from($request->validated('status'));

        if ($targetStatus === PaymentStatus::Approved) {
            if ($participant->payment_status === PaymentStatus::Approved && filled($participant->qr_token)) {
                $participant->loadMissing(['activities', 'activity', 'club']);

                return response()->json([
                    'message' => 'Payment is already approved. Existing QR code preserved.',
                    'already_approved' => true,
                    'participant' => $participant->toPortalArray(),
                ]);
            }

            // Persist payment approval and unique QR token inside a transaction first.
            DB::transaction(function () use ($request, $participant): void {
                $participant->payment_status = PaymentStatus::Approved;
                $participant->payment_reviewed_by = $request->user()->id;
                $participant->payment_reviewed_at = now();
                $participant->ensureQrToken();
                $participant->save();
            });

            $participant->load(['activities', 'activity', 'club']);

            // Only after the database transaction commits, send the confirmation email.
            $delivered = $this->deliverConfirmationEmail($participant, $qrGenerator);
            $participant->refresh()->load(['activities', 'activity', 'club']);

            $notifications->notifyAdmins(
                type: 'payment_approved',
                title: "Payment approved for {$participant->full_name}",
                meta: "Participants · {$participant->reference} · ".($delivered ? 'Confirmation email sent' : 'QR generated'),
                url: route('portal.participants'),
            );

            return response()->json([
                'message' => $delivered
                    ? "Payment approved, QR token {$participant->qr_token} ready, and confirmation email sent."
                    : "Payment approved and QR token {$participant->qr_token} saved, but confirmation email delivery failed. You can retry via Resend Confirmation Email.",
                'email_delivered' => $delivered,
                'participant' => $participant->toPortalArray(),
            ]);
        }

        // Pending or Rejected: never generate a QR code or send a confirmation email.
        DB::transaction(function () use ($request, $participant, $targetStatus): void {
            $participant->payment_status = $targetStatus;
            $participant->payment_reviewed_by = $request->user()->id;
            $participant->payment_reviewed_at = now();
            $participant->save();
        });

        $participant->refresh()->load(['activities', 'activity', 'club']);

        if ($targetStatus === PaymentStatus::Rejected) {
            $notifications->notifyAdmins(
                type: 'payment_rejected',
                title: "Payment rejected for {$participant->full_name}",
                meta: "Participants · {$participant->reference}",
                url: route('portal.participants.verification'),
            );
        }

        return response()->json([
            'message' => "Payment status updated to {$targetStatus->value}. No confirmation email was sent.",
            'participant' => $participant->toPortalArray(),
        ]);
    }

    /**
     * Resend the confirmation email using the participant's existing QR token.
     */
    public function resendEmail(
        Request $request,
        Participant $participant,
        QrCodeGenerator $qrGenerator,
    ): JsonResponse {
        if ($participant->payment_status !== PaymentStatus::Approved || blank($participant->qr_token)) {
            return response()->json([
                'message' => 'Payment must be approved before sending a confirmation email.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $participant->load(['activities', 'activity', 'club']);
        $delivered = $this->deliverConfirmationEmail($participant, $qrGenerator, isResend: true);
        $participant->refresh()->load(['activities', 'activity', 'club']);

        return response()->json([
            'message' => $delivered
                ? "Confirmation email resent using existing QR token {$participant->qr_token}."
                : 'Failed to resend confirmation email. Please check mail configuration and try again.',
            'email_delivered' => $delivered,
            'participant' => $participant->toPortalArray(),
        ], $delivered ? Response::HTTP_OK : Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * Update participant profile details from the Admin dashboard.
     */
    public function update(UpdateParticipantRequest $request, Participant $participant): JsonResponse
    {
        $validated = $request->validated();

        $region = filled($validated['region'] ?? null) ? trim((string) $validated['region']) : $participant->region;
        $province = filled($validated['province'] ?? null) ? trim((string) $validated['province']) : $participant->province;
        $city = filled($validated['city'] ?? null) ? trim((string) $validated['city']) : $participant->city;
        $barangay = array_key_exists('barangay', $validated)
            ? (filled($validated['barangay']) ? trim((string) $validated['barangay']) : null)
            : $participant->barangay;

        $address = filled($validated['address'] ?? null)
            ? trim((string) $validated['address'])
            : ($region && $province && $city
                ? PhilippineLocations::formatFullAddress($barangay, $city, $province, $region)
                : $participant->address);

        $activityIds = null;
        if (array_key_exists('activities', $validated)) {
            $activityIds = array_values(array_unique(array_map('intval', $validated['activities'] ?? [])));
        }

        $participant->update([
            'full_name' => trim($validated['full_name']),
            'email' => Str::lower(trim($validated['email'])),
            'mobile_number' => array_key_exists('mobile_number', $validated)
                ? (filled($validated['mobile_number']) ? trim((string) $validated['mobile_number']) : null)
                : $participant->mobile_number,
            'address' => $address,
            'region' => $region,
            'province' => $province,
            'city' => $city,
            'barangay' => $barangay,
            'activity_id' => $activityIds !== null ? ($activityIds[0] ?? null) : $participant->activity_id,
            'club_id' => (int) $validated['club'],
            'shirt_category' => array_key_exists('shirt_category', $validated)
                ? (filled($validated['shirt_category']) ? ShirtCategory::from($validated['shirt_category']) : null)
                : $participant->shirt_category,
            'shirt_size' => array_key_exists('shirt_size', $validated)
                ? (filled($validated['shirt_size']) ? Str::upper(trim((string) $validated['shirt_size'])) : null)
                : $participant->shirt_size,
        ]);

        if ($activityIds !== null) {
            $participant->activities()->sync($activityIds);
        }

        return response()->json([
            'message' => 'Participant details updated.',
            'participant' => $participant->refresh()->load(['activities', 'activity', 'club'])->toPortalArray(),
        ]);
    }

    /**
     * Stream or download the privately stored payment proof for an Admin reviewer.
     */
    public function paymentProof(Request $request, Participant $participant): StreamedResponse
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($participant->payment_proof_path)) {
            abort(Response::HTTP_NOT_FOUND, 'Payment proof file not found.');
        }

        if ($request->boolean('download')) {
            return $disk->download(
                $participant->payment_proof_path,
                $participant->payment_proof_original_name,
            );
        }

        return $disk->response(
            $participant->payment_proof_path,
            $participant->payment_proof_original_name,
            array_filter([
                'Content-Type' => $participant->payment_proof_mime,
                'Cache-Control' => 'private, max-age=300',
            ]),
        );
    }

    /**
     * Send the confirmation email with the participant's unique QR code and record delivery status.
     */
    private function deliverConfirmationEmail(
        Participant $participant,
        QrCodeGenerator $qrGenerator,
        bool $isResend = false,
    ): bool {
        try {
            $qrPng = $qrGenerator->toPng((string) $participant->qr_token, 240);

            Mail::to($participant->email)->send(
                new ParticipantRegistrationConfirmed($participant, $qrPng),
            );

            $participant->update([
                'email_status' => EmailDeliveryStatus::Sent,
                'email_sent_at' => now(),
                'email_note' => $isResend
                    ? "Confirmation email resent with existing QR token {$participant->qr_token}."
                    : "Confirmation email sent with unique QR token {$participant->qr_token}.",
            ]);

            return true;
        } catch (Throwable $exception) {
            Log::error('Failed to send participant confirmation email.', [
                'participant_id' => $participant->id,
                'reference' => $participant->reference,
                'email' => $participant->email,
                'error' => $exception->getMessage(),
            ]);

            $participant->update([
                'email_status' => EmailDeliveryStatus::Failed,
                'email_note' => 'Email delivery failed: '.Str::limit($exception->getMessage(), 200),
            ]);

            return false;
        }
    }
}
