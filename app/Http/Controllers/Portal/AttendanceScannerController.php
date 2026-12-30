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
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        return $this->renderScannerPage($request, Attendance::TYPE_ACTIVITY);
    }

    /**
     * Display the Main Venue Attendance QR Scanner page (Admin only).
     */
    public function mainVenue(Request $request): View
    {
        return $this->renderScannerPage($request, Attendance::TYPE_MAIN_VENUE);
    }

    private function renderScannerPage(Request $request, string $mode): View
    {
        $user = $request->user();
        $isScanner = $user?->isScanner() ?? false;
        $isMainVenueScanner = $user?->isMainVenueScanner() ?? false;
        $isActivityScanner = $user?->isActivityScanner() ?? false;
        $assignedActivityId = $isActivityScanner ? $user?->assigned_activity_id : null;
        $isMainVenue = $isMainVenueScanner || (! $isScanner && $mode === Attendance::TYPE_MAIN_VENUE);
        $resolvedMode = $isMainVenue ? Attendance::TYPE_MAIN_VENUE : Attendance::TYPE_ACTIVITY;

        $activitiesQuery = Activity::query()
            ->withCount([
                'participants as expected_count' => fn ($q) => $q->where('payment_status', PaymentStatus::Approved->value),
                'attendances as checked_in_count' => fn ($q) => $q->where('attendance_type', Attendance::TYPE_ACTIVITY),
            ])
            ->orderBy('id');

        if ($isScanner) {
            if ($isActivityScanner && $assignedActivityId !== null) {
                $activitiesQuery->whereKey($assignedActivityId);
            } else {
                $activitiesQuery->whereRaw('1 = 0');
            }
        }

        $activities = $activitiesQuery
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

        $approvedParticipantsCount = (! $isScanner || $isMainVenueScanner)
            ? Participant::query()
                ->where('payment_status', PaymentStatus::Approved->value)
                ->count()
            : 0;

        $mainVenueCheckedInCount = (! $isScanner || $isMainVenueScanner)
            ? Attendance::query()
                ->where('attendance_type', Attendance::TYPE_MAIN_VENUE)
                ->count()
            : 0;

        $mainVenueData = (! $isScanner || $isMainVenueScanner)
            ? [
                'name' => 'Main Venue General Check-in',
                'venue' => $this->mainVenueLabel(),
                'schedule' => $this->mainEventScheduleLabel(),
                'status' => 'Active',
                'expectedCount' => $approvedParticipantsCount,
                'checkedInCount' => $mainVenueCheckedInCount,
            ]
            : null;

        $assignedScope = match (true) {
            $isMainVenueScanner => Attendance::TYPE_MAIN_VENUE,
            $isActivityScanner && isset($activities[0]) => Attendance::TYPE_ACTIVITY,
            default => null,
        };

        $assignedActivity = match (true) {
            $isMainVenueScanner => $mainVenueData,
            $isActivityScanner => $activities[0] ?? null,
            default => null,
        };

        $attendanceQuery = Attendance::query()
            ->with(['participant.club', 'activity', 'scanner'])
            ->latest('scanned_at')
            ->latest('id');

        if ($isScanner) {
            if ($isMainVenueScanner) {
                $attendanceQuery->where('attendance_type', Attendance::TYPE_MAIN_VENUE);
            } elseif ($isActivityScanner && $assignedActivityId !== null) {
                $attendanceQuery
                    ->where('attendance_type', Attendance::TYPE_ACTIVITY)
                    ->where('activity_id', $assignedActivityId);
            } else {
                $attendanceQuery->whereRaw('1 = 0');
            }
        }

        $attendanceRecords = $attendanceQuery
            ->get()
            ->map(fn (Attendance $attendance): array => $attendance->toPortalArray())
            ->values()
            ->all();

        $pageTitle = match (true) {
            $isScanner => 'QR Code Scanner',
            $isMainVenue => 'Main Venue Attendance',
            default => 'Activity Attendance',
        };

        $pageSubtitle = match (true) {
            $isMainVenueScanner => "Assigned Check-in: Main Venue General Check-in · {$mainVenueData['venue']}",
            $isScanner && $assignedActivity !== null => "Assigned Activity: {$assignedActivity['name']} · {$assignedActivity['venue']}",
            $isScanner => 'No check-in or activity is currently assigned to this Scanner account',
            $isMainVenue => 'General event check-in using official participant registration QR codes',
            default => 'Activity-based participant verification and venue attendance check-in',
        };

        return view('portal.scanner', [
            'mode' => $resolvedMode,
            'isActivityLocked' => $isScanner,
            'assignedScope' => $assignedScope,
            'assignedActivity' => $assignedActivity,
            'pageTitle' => $pageTitle,
            'pageSubtitle' => $pageSubtitle,
            'activeNav' => (! $isScanner && $isMainVenue) ? 'scanner-main-venue' : 'scanner-activity',
            'scannerPayload' => [
                'mode' => $resolvedMode,
                'isActivityLocked' => $isScanner,
                'assignedScope' => $assignedScope,
                'assignedActivity' => $assignedActivity,
                'mainVenue' => $mainVenueData,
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
        $user = $request->user();
        $isScanner = $user?->isScanner() ?? false;
        $isMainVenueScanner = $user?->isMainVenueScanner() ?? false;

        $token = $this->normalizeQrToken($request->string('qr_token')->toString());
        if ($token === null) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'Only official participant registration QR codes are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $attendanceType = $isMainVenueScanner
            ? Attendance::TYPE_MAIN_VENUE
            : ($isScanner ? Attendance::TYPE_ACTIVITY : $request->string('attendance_type')->toString());

        $activity = $attendanceType === Attendance::TYPE_ACTIVITY
            ? Activity::query()->findOrFail($isScanner ? (int) $user->assigned_activity_id : $request->integer('activity_id'))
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

        return $this->evaluateEligibility(
            participant: $participant,
            attendanceType: $attendanceType,
            activity: $activity,
            scopedAttendanceType: $isScanner ? $attendanceType : null,
            scopedActivityId: $isScanner && $attendanceType === Attendance::TYPE_ACTIVITY ? $activity?->id : null,
        );
    }

    /**
     * Record Main Venue or Activity attendance atomically, preventing duplicate check-ins.
     */
    public function checkIn(ScanAttendanceRequest $request): JsonResponse
    {
        $user = $request->user();
        $isScanner = $user?->isScanner() ?? false;
        $isMainVenueScanner = $user?->isMainVenueScanner() ?? false;

        $token = $this->normalizeQrToken($request->string('qr_token')->toString());
        if ($token === null) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'Only official participant registration QR codes are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $attendanceType = $isMainVenueScanner
            ? Attendance::TYPE_MAIN_VENUE
            : ($isScanner ? Attendance::TYPE_ACTIVITY : $request->string('attendance_type')->toString());

        $activity = $attendanceType === Attendance::TYPE_ACTIVITY
            ? Activity::query()->findOrFail($isScanner ? (int) $user->assigned_activity_id : $request->integer('activity_id'))
            : null;
        $scopedAttendanceType = $isScanner ? $attendanceType : null;
        $scopedActivityId = $isScanner && $attendanceType === Attendance::TYPE_ACTIVITY ? $activity?->id : null;
        $uniqueScope = Attendance::scopeFor($attendanceType, $activity?->id);

        try {
            $result = DB::transaction(function () use ($request, $token, $attendanceType, $activity, $scopedAttendanceType, $scopedActivityId, $uniqueScope): array {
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
                            'participant' => $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId),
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
                            'participant' => $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId),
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
                            'participant' => $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId),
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
                        'participant' => $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId),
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
                    'participant' => $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId),
                    'existingCheckin' => $existing->toPortalArray(),
                ], Response::HTTP_CONFLICT);
            }

            throw $exception;
        }
    }

    private function evaluateEligibility(
        Participant $participant,
        string $attendanceType,
        ?Activity $activity,
        ?string $scopedAttendanceType = null,
        ?int $scopedActivityId = null,
    ): JsonResponse {
        $summary = $this->formatParticipantSummary($participant, $scopedAttendanceType, $scopedActivityId);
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
    private function formatParticipantSummary(
        Participant $participant,
        ?string $scopedAttendanceType = null,
        ?int $scopedActivityId = null,
    ): array {
        $attendances = $participant->attendances;
        if ($scopedAttendanceType === Attendance::TYPE_MAIN_VENUE) {
            $attendances = $attendances->filter(
                fn (Attendance $att): bool => $att->attendance_type === Attendance::TYPE_MAIN_VENUE
            );
        } elseif ($scopedActivityId !== null) {
            $attendances = $attendances->filter(
                fn (Attendance $att): bool => $att->attendance_type === Attendance::TYPE_ACTIVITY && (int) $att->activity_id === $scopedActivityId
            );
        }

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
            'attendances' => $attendances->map(fn (Attendance $att): array => [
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
