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
     * Display the QR Code Attendance Scanner backed by database activities & attendance records.
     */
    public function index(): View
    {
        $activities = Activity::query()
            ->withCount([
                'participants as expected_count' => fn ($q) => $q->where('payment_status', PaymentStatus::Approved->value),
                'attendances as checked_in_count',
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

        $attendanceRecords = Attendance::query()
            ->with(['participant.club', 'activity', 'scanner'])
            ->latest('scanned_at')
            ->latest('id')
            ->get()
            ->map(fn (Attendance $attendance): array => $attendance->toPortalArray())
            ->values()
            ->all();

        return view('portal.scanner', [
            'scannerPayload' => [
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
     * Verify a scanned QR code against database participant eligibility for the selected activity/venue.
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

        $activity = Activity::query()->findOrFail($request->integer('activity_id'));
        $participant = Participant::query()
            ->with(['activity', 'club', 'attendances.activity'])
            ->where('qr_token', $token)
            ->first();

        if (! $participant) {
            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid QR Code',
                'message' => 'No matching participant registration was found for this QR code.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->evaluateEligibility($participant, $activity);
    }

    /**
     * Record attendance in the database after re-verifying QR code and preventing duplicate scans atomically.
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

        $activity = Activity::query()->findOrFail($request->integer('activity_id'));

        try {
            $result = DB::transaction(function () use ($request, $token, $activity): array {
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

                $participant->load(['activity', 'club', 'attendances.activity']);

                if ($participant->activity_id !== $activity->id) {
                    $registeredName = $participant->activity?->name ?? 'None';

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
                    ->where('activity_id', $activity->id)
                    ->first();

                if ($existing) {
                    return [
                        'httpStatus' => Response::HTTP_CONFLICT,
                        'body' => [
                            'status' => 'already_checked_in',
                            'title' => 'Already Checked In',
                            'message' => 'Participant has already checked in for this activity.',
                            'participant' => $this->formatParticipantSummary($participant),
                            'existingCheckin' => $existing->toPortalArray(),
                        ],
                    ];
                }

                $attendance = Attendance::query()->create([
                    'checkin_code' => Attendance::generateCode(),
                    'participant_id' => $participant->id,
                    'activity_id' => $activity->id,
                    'venue' => $activity->venue,
                    'scanned_by' => $request->user()->id,
                    'scanned_at' => now(),
                    'status' => 'Checked In',
                ]);

                $participant->update(['attendance_status' => 'Checked In']);
                $attendance->load(['participant.club', 'activity', 'scanner']);
                $participant->load(['activity', 'club', 'attendances.activity']);

                return [
                    'httpStatus' => Response::HTTP_CREATED,
                    'body' => [
                        'status' => 'checked_in',
                        'title' => 'Check-in Successful! Participant attendance has been recorded.',
                        'message' => "{$participant->full_name} checked in to {$activity->name} at {$activity->venue}.",
                        'attendance' => $attendance->toPortalArray(),
                        'participant' => $this->formatParticipantSummary($participant),
                    ],
                ];
            });

            return response()->json($result['body'], $result['httpStatus']);
        } catch (UniqueConstraintViolationException|QueryException $exception) {
            $participant = Participant::query()
                ->with(['activity', 'club', 'attendances.activity'])
                ->where('qr_token', $token)
                ->first();

            $existing = $participant
                ? Attendance::query()
                    ->with(['participant.club', 'activity', 'scanner'])
                    ->where('participant_id', $participant->id)
                    ->where('activity_id', $activity->id)
                    ->first()
                : null;

            if ($existing && $participant) {
                return response()->json([
                    'status' => 'already_checked_in',
                    'title' => 'Already Checked In',
                    'message' => 'Participant has already checked in for this activity.',
                    'participant' => $this->formatParticipantSummary($participant),
                    'existingCheckin' => $existing->toPortalArray(),
                ], Response::HTTP_CONFLICT);
            }

            throw $exception;
        }
    }

    private function evaluateEligibility(Participant $participant, Activity $activity): JsonResponse
    {
        $summary = $this->formatParticipantSummary($participant);

        if ($participant->activity_id !== $activity->id) {
            $registeredName = $participant->activity?->name ?? 'None';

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
            ->where('activity_id', $activity->id)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'already_checked_in',
                'title' => 'Already Checked In',
                'message' => 'Participant has already checked in for this activity.',
                'participant' => $summary,
                'existingCheckin' => $existing->toPortalArray(),
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'status' => 'eligible',
            'title' => 'Eligible for Check-in',
            'message' => "{$participant->full_name} is registered for {$activity->name} ({$activity->venue}) with Approved payment. Click Confirm Check-in to record attendance.",
            'participant' => $summary,
        ]);
    }

    private function normalizeQrToken(string $raw): ?string
    {
        $trimmed = Str::upper(trim($raw));

        return preg_match(self::QR_TOKEN_PATTERN, $trimmed) === 1 ? $trimmed : null;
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
            'activityId' => $participant->activity_id !== null ? (string) $participant->activity_id : '',
            'activityName' => $participant->activity?->name ?? 'Unavailable Activity',
            'activityVenue' => $participant->activity?->venue ?? 'Venue TBA',
            'clubName' => $participant->club?->name ?? 'Unavailable Club',
            'paymentStatus' => $participant->payment_status->value,
            'qrToken' => $participant->qr_token,
            'attendances' => $participant->attendances->map(fn (Attendance $att): array => [
                'id' => $att->checkin_code,
                'activityId' => (string) $att->activity_id,
                'activityName' => $att->activity?->name ?? 'Unavailable Activity',
                'venue' => $att->venue,
                'date' => $att->scanned_at?->format('Y-m-d') ?? '',
                'time' => $att->scanned_at?->format('h:i A') ?? '',
                'status' => $att->status,
            ])->values()->all(),
        ];
    }
}
