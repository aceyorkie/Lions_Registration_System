<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\ScanAttendanceRequest;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Participant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AttendanceScannerController extends Controller
{
    private const string QR_TOKEN_PATTERN = '/^LCQR-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/';

    /**
     * Display the Activity Attendance QR Scanner page.
     */
    public function index(): View
    {
        return $this->renderScannerPage(Attendance::TYPE_ACTIVITY);
    }

    /**
     * Display the Main Venue Attendance QR Scanner page.
     */
    public function mainVenue(): View
    {
        return $this->renderScannerPage(Attendance::TYPE_MAIN_VENUE);
    }

    private function renderScannerPage(string $mode): View
    {
        $isMainVenue = $mode === Attendance::TYPE_MAIN_VENUE;

        $activities = Activity::query()
            ->withCount([
                'participants as expected_count' => fn ($q) => $q->where('payment_status', PaymentStatus::Approved->value),
                'attendances as checked_in_count' => fn ($q) => $q->where('attendance_type', Attendance::TYPE_ACTIVITY),
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (Activity $activity): array => [
                'recordId' => $activity->id,
                'id' => (string) $activity->id,
                'code' => $activity->code,
                'name' => $activity->name,
                'venue' => $activity->venue,
                'schedule' => $activity->schedule ?? 'Schedule TBA',
                'description' => $activity->description,
                'status' => $activity->status->value,
                'expectedCount' => (int) $activity->expected_count,
                'checkedInCount' => (int) $activity->checked_in_count,
            ])
            ->values()
            ->all();

        $approvedParticipantsCount = Participant::query()
            ->where('payment_status', PaymentStatus::Approved->value)
            ->count();

        $mainVenueCheckedInCount = Attendance::query()
            ->where('attendance_type', Attendance::TYPE_MAIN_VENUE)
            ->count();

        $attendanceRecords = Attendance::query()
            ->with(['participant.club', 'activity', 'scanner'])
            ->latest('scanned_at')
            ->latest('id')
            ->get()
            ->map(fn (Attendance $attendance): array => $attendance->toPortalArray())
            ->values()
            ->all();

        return view('portal.scanner', [
            'mode' => $mode,
            'pageTitle' => $isMainVenue ? 'Main Venue Attendance' : 'Activity Attendance',
            'pageSubtitle' => $isMainVenue
                ? 'General event check-in using official participant registration QR codes'
                : 'Activity-based participant verification and venue attendance check-in',
            'activeNav' => $isMainVenue ? 'scanner-main-venue' : 'scanner-activity',
            'scannerPayload' => [
                'mode' => $mode,
                'mainVenue' => [
                    'name' => 'Main Venue Attendance',
                    'venue' => $this->mainVenueLabel(),
                    'schedule' => $this->mainEventScheduleLabel(),
                    'status' => 'Active',
                    'expectedCount' => $approvedParticipantsCount,
                    'checkedInCount' => $mainVenueCheckedInCount,
                ],
                'activities' => $activities,
                'attendanceRecords' => $attendanceRecords,
                'endpoints' => [
                    'verify' => route('portal.scanner.verify'),
                    'checkIn' => route('portal.scanner.check-in'),
                ],
            ],
        ]);
    }

    /**
     * Verify a scanned participant QR code for Main Venue or selected Activity/Venue attendance.
     */
    public function verify(ScanAttendanceRequest $request): JsonResponse
    {
        $token = $this->normalizeQrToken($request->string('qr_token')->toString());
        if ($token === null) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'Only official participant registration QR codes are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $attendanceType = $request->string('attendance_type')->toString();
        $activity = $attendanceType === Attendance::TYPE_ACTIVITY
            ? Activity::query()->findOrFail($request->integer('activity_id'))
            : null;

        $participant = Participant::query()
            ->with(['activities', 'activity', 'club', 'attendances.activity'])
            ->where('qr_token', $token)
            ->first();

        if (! $participant) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'No matching participant registration was found for this QR code.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->evaluateEligibility($participant, $attendanceType, $activity);
    }

    /**
     * Record Main Venue or Activity attendance atomically, preventing duplicate check-ins.
     */
    public function checkIn(ScanAttendanceRequest $request): JsonResponse
    {
        $token = $this->normalizeQrToken($request->string('qr_token')->toString());
        if ($token === null) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'Only official participant registration QR codes are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $attendanceType = $request->string('attendance_type')->toString();
        $activity = $attendanceType === Attendance::TYPE_ACTIVITY
            ? Activity::query()->findOrFail($request->integer('activity_id'))
            : null;
        $uniqueScope = Attendance::scopeFor($attendanceType, $activity?->id);

        try {
            $result = DB::transaction(function () use ($request, $token, $attendanceType, $activity, $uniqueScope): array {
                $participant = Participant::query()
                    ->where('qr_token', $token)
                    ->lockForUpdate()
                    ->first();

                if (! $participant) {
                    return [
                        'httpStatus' => Response::HTTP_NOT_FOUND,
                        'body' => [
                            'status' => 'invalid',
                            'title' => 'Invalid QR Code',
                            'message' => 'No matching participant registration was found for this QR code.',
                        ],
                    ];
                }

                $participant->load(['activities', 'activity', 'club', 'attendances.activity']);

                if ($attendanceType === Attendance::TYPE_ACTIVITY && $activity !== null && ! $participant->isRegisteredForActivity($activity->id)) {
                    $registeredName = $participant->formattedActivities();

                    return [
                        'httpStatus' => Response::HTTP_UNPROCESSABLE_ENTITY,
                        'body' => [
                            'status' => 'not_registered',
                            'title' => 'Not Registered for Selected Activity',
                            'message' => "Participant is not registered for {$activity->name}. Registered for: {$registeredName}.",
                            'participant' => $this->formatParticipantSummary($participant),
                        ],
                    ];
                }

                if ($participant->payment_status !== PaymentStatus::Approved) {
                    return [
                        'httpStatus' => Response::HTTP_UNPROCESSABLE_ENTITY,
                        'body' => [
                            'status' => 'payment_not_approved',
                            'title' => $participant->payment_status === PaymentStatus::Rejected ? 'Payment Rejected' : 'Payment Pending Verification',
                            'message' => 'Participant payment is not approved. Check-in is not allowed.',
                            'participant' => $this->formatParticipantSummary($participant),
                        ],
                    ];
                }

                $existing = Attendance::query()
                    ->with(['participant.club', 'activity', 'scanner'])
                    ->where('participant_id', $participant->id)
                    ->where('unique_scope', $uniqueScope)
                    ->first();

                if ($existing) {
                    return [
                        'httpStatus' => Response::HTTP_CONFLICT,
                        'body' => [
                            'status' => 'already_checked_in',
                            'title' => 'Already Checked In',
                            'message' => $attendanceType === Attendance::TYPE_MAIN_VENUE
                                ? 'Participant has already checked in at the Main Venue.'
                                : 'Participant has already checked in for this activity.',
                            'participant' => $this->formatParticipantSummary($participant),
                            'existingCheckin' => $existing->toPortalArray(),
                        ],
                    ];
                }

                $venueName = $attendanceType === Attendance::TYPE_MAIN_VENUE
                    ? $this->mainVenueLabel()
                    : ($activity?->venue ?? 'Venue TBA');

                $attendance = Attendance::query()->create([
                    'checkin_code' => Attendance::generateCode(),
                    'attendance_type' => $attendanceType,
                    'participant_id' => $participant->id,
                    'activity_id' => $attendanceType === Attendance::TYPE_ACTIVITY ? $activity?->id : null,
                    'unique_scope' => $uniqueScope,
                    'venue' => $venueName,
                    'scanned_by' => $request->user()->id,
                    'scanned_at' => now(),
                    'status' => 'Checked In',
                ]);

                $participant->update(['attendance_status' => 'Checked In']);
                $attendance->load(['participant.club', 'activity', 'scanner']);
                $participant->load(['activities', 'activity', 'club', 'attendances.activity']);

                $successMessage = $attendanceType === Attendance::TYPE_MAIN_VENUE
                    ? "{$participant->full_name} checked in at Main Venue ({$venueName})."
                    : "{$participant->full_name} checked in to {$activity?->name} at {$venueName}.";

                return [
                    'httpStatus' => Response::HTTP_CREATED,
                    'body' => [
                        'status' => 'checked_in',
                        'title' => 'Check-in Successful! Participant attendance has been recorded.',
                        'message' => $successMessage,
                        'attendance' => $attendance->toPortalArray(),
                        'participant' => $this->formatParticipantSummary($participant),
                    ],
                ];
            });

            return response()->json($result['body'], $result['httpStatus']);
        } catch (UniqueConstraintViolationException|QueryException $exception) {
            $participant = Participant::query()
                ->with(['activities', 'activity', 'club', 'attendances.activity'])
                ->where('qr_token', $token)
                ->first();

            $existing = $participant
                ? Attendance::query()
                    ->with(['participant.club', 'activity', 'scanner'])
                    ->where('participant_id', $participant->id)
                    ->where('unique_scope', $uniqueScope)
                    ->first()
                : null;

            if ($existing && $participant) {
                return response()->json([
                    'status' => 'already_checked_in',
                    'title' => 'Already Checked In',
                    'message' => $attendanceType === Attendance::TYPE_MAIN_VENUE
                        ? 'Participant has already checked in at the Main Venue.'
                        : 'Participant has already checked in for this activity.',
                    'participant' => $this->formatParticipantSummary($participant),
                    'existingCheckin' => $existing->toPortalArray(),
                ], Response::HTTP_CONFLICT);
            }

            throw $exception;
        }
    }

    private function evaluateEligibility(Participant $participant, string $attendanceType, ?Activity $activity): JsonResponse
    {
        $summary = $this->formatParticipantSummary($participant);
        $uniqueScope = Attendance::scopeFor($attendanceType, $activity?->id);

        if ($attendanceType === Attendance::TYPE_ACTIVITY && $activity !== null && ! $participant->isRegisteredForActivity($activity->id)) {
            $registeredName = $participant->formattedActivities();

            return response()->json([
                'status' => 'not_registered',
                'title' => 'Not Registered for Selected Activity',
                'message' => "Participant is not registered for {$activity->name}. Registered for: {$registeredName}.",
                'participant' => $summary,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($participant->payment_status !== PaymentStatus::Approved) {
            return response()->json([
                'status' => 'payment_not_approved',
                'title' => $participant->payment_status === PaymentStatus::Rejected ? 'Payment Rejected' : 'Payment Pending Verification',
                'message' => 'Participant payment is not approved. Check-in is not allowed.',
                'participant' => $summary,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $existing = Attendance::query()
            ->with(['participant.club', 'activity', 'scanner'])
            ->where('participant_id', $participant->id)
            ->where('unique_scope', $uniqueScope)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'already_checked_in',
                'title' => 'Already Checked In',
                'message' => $attendanceType === Attendance::TYPE_MAIN_VENUE
                    ? 'Participant has already checked in at the Main Venue.'
                    : 'Participant has already checked in for this activity.',
                'participant' => $summary,
                'existingCheckin' => $existing->toPortalArray(),
            ], Response::HTTP_CONFLICT);
        }

        $eligibleMessage = $attendanceType === Attendance::TYPE_MAIN_VENUE
            ? "{$participant->full_name} has an Approved registration and is eligible for Main Venue check-in. Click Confirm Check-in to record attendance."
            : "{$participant->full_name} is registered for {$activity?->name} ({$activity?->venue}) with Approved payment. Click Confirm Check-in to record attendance.";

        return response()->json([
            'status' => 'eligible',
            'title' => 'Eligible for Check-in',
            'message' => $eligibleMessage,
            'participant' => $summary,
        ]);
    }

    private function normalizeQrToken(string $raw): ?string
    {
        $trimmed = Str::upper(trim($raw));

        return preg_match(self::QR_TOKEN_PATTERN, $trimmed) === 1 ? $trimmed : null;
    }

    private function mainVenueLabel(): string
    {
        $details = config('event.details', []);
        foreach ($details as $item) {
            if (Str::lower((string) ($item['label'] ?? '')) === 'venue') {
                $val = trim((string) ($item['value'] ?? ''));
                if ($val !== '' && Str::lower($val) !== 'to be announced') {
                    return $val;
                }
            }
        }

        return config('event.name', 'Lions Club Event').' — Main Venue';
    }

    private function mainEventScheduleLabel(): string
    {
        $details = config('event.details', []);
        $parts = [];
        foreach ($details as $item) {
            $label = Str::lower((string) ($item['label'] ?? ''));
            $val = trim((string) ($item['value'] ?? ''));
            if (in_array($label, ['date', 'time'], true) && $val !== '' && Str::lower($val) !== 'to be announced') {
                $parts[] = $val;
            }
        }

        return $parts !== [] ? implode(' · ', $parts) : 'Main Event Check-in';
    }

    /**
     * @return array<string, mixed>
     */
    private function formatParticipantSummary(Participant $participant): array
    {
        return [
            'recordId' => $participant->id,
            'id' => $participant->reference,
            'fullName' => $participant->full_name,
            'email' => $participant->email,
            'activityId' => $participant->activityIds()[0] ?? '',
            'activityIds' => $participant->activityIds(),
            'activityName' => $participant->formattedActivities(),
            'activityVenue' => $participant->activity?->venue ?? 'Venue TBA',
            'clubName' => $participant->club?->name ?? 'Unavailable Club',
            'paymentStatus' => $participant->payment_status->value,
            'qrToken' => $participant->qr_token,
            'attendances' => $participant->attendances->map(fn (Attendance $att): array => [
                'id' => $att->checkin_code,
                'attendanceType' => $att->attendance_type,
                'attendanceTypeLabel' => $att->isMainVenue() ? 'Main Venue' : 'Activity',
                'activityId' => $att->activity_id !== null ? (string) $att->activity_id : '',
                'activityName' => $att->isMainVenue() ? 'Main Venue' : ($att->activity?->name ?? 'Unavailable Activity'),
                'venue' => $att->venue,
                'date' => $att->scanned_at?->format('Y-m-d') ?? '',
                'time' => $att->scanned_at?->format('h:i A') ?? '',
                'status' => $att->status,
            ])->values()->all(),
        ];
    }
}
