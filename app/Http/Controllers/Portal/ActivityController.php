<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreActivityRequest;
use App\Http\Requests\Portal\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Participant;
use App\Services\EmailReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ActivityController extends Controller
{
    public function __construct(
        private readonly EmailReminderService $reminderService,
    ) {}

    /**
     * Display the Admin Activities Management page backed by the database.
     */
    public function index(): View
    {
        $activities = Activity::query()
            ->with(['participants' => fn ($query) => $query->with('club')->latest('id')])
            ->orderBy('id')
            ->get();

        $formatted = $activities->map(function (Activity $activity): array {
            $matched = $activity->participants
                ->map(fn (Participant $p): array => [
                    'id' => $p->reference,
                    'fullName' => $p->full_name,
                    'email' => $p->email,
                    'clubName' => $p->club?->name ?? 'Unavailable Club',
                    'paymentStatus' => $p->payment_status->value,
                    'registeredAt' => $p->created_at?->format('Y-m-d') ?? '',
                ])
                ->values()
                ->all();

            return $activity->toPortalArray($matched);
        })->values()->all();

        return view('portal.activities', [
            'activitiesPayload' => [
                'activities' => $formatted,
                'storeUrl' => route('portal.activities.store'),
            ],
        ]);
    }

    /**
     * Create a new activity in the database.
     */
    public function store(StoreActivityRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $schedule = filled($validated['schedule'] ?? null) ? trim((string) $validated['schedule']) : null;
        $startsAt = filled($validated['starts_at'] ?? null)
            ? $validated['starts_at']
            : Activity::parseScheduleStartsAt($schedule);

        $activity = Activity::query()->create([
            'code' => Activity::generateCode(),
            'slug' => Activity::generateUniqueSlug($validated['name']),
            'name' => trim($validated['name']),
            'venue' => trim($validated['venue']),
            'schedule' => $schedule,
            'starts_at' => $startsAt,
            'icon' => 'sparkles',
            'description' => trim($validated['description']),
            'availability' => $validated['availability'],
            'status' => ActivityStatus::from($validated['status']),
        ]);

        return response()->json([
            'message' => "{$activity->name} added and synced to public registration.",
            'activity' => $activity->toPortalArray([]),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing activity in the database.
     */
    public function update(UpdateActivityRequest $request, Activity $activity): JsonResponse
    {
        $validated = $request->validated();

        $previousSnapshot = [
            'schedule' => $activity->displaySchedule(),
            'venue' => trim((string) $activity->venue),
            'is_tba' => $activity->isScheduleTba(),
        ];

        $schedule = filled($validated['schedule'] ?? null) ? trim((string) $validated['schedule']) : null;
        $startsAt = filled($validated['starts_at'] ?? null)
            ? $validated['starts_at']
            : Activity::parseScheduleStartsAt($schedule);

        $activity->update([
            'name' => trim($validated['name']),
            'venue' => trim($validated['venue']),
            'schedule' => $schedule,
            'starts_at' => $startsAt,
            'description' => trim($validated['description']),
            'availability' => $validated['availability'],
            'status' => ActivityStatus::from($validated['status']),
        ]);

        $activity->refresh();

        $reminderSummary = $this->reminderService->dispatchActivityScheduleChange($activity, $previousSnapshot);

        $message = "{$activity->name} updated.";
        if ($reminderSummary['queued'] > 0) {
            $message .= " Automated schedule update queued for {$reminderSummary['queued']} participant(s).";
        }

        return response()->json([
            'message' => $message,
            'activity' => $activity->toPortalArray($this->participantsFor($activity)),
            'reminderSummary' => $reminderSummary,
        ]);
    }

    /**
     * Toggle or update an activity's Active/Disabled status.
     */
    public function toggleStatus(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::enum(ActivityStatus::class)],
        ]);

        $nextStatus = isset($validated['status'])
            ? ActivityStatus::from($validated['status'])
            : ($activity->isActive() ? ActivityStatus::Disabled : ActivityStatus::Active);

        $activity->update(['status' => $nextStatus]);

        return response()->json([
            'message' => "{$activity->name} is now {$nextStatus->value}.",
            'activity' => $activity->refresh()->toPortalArray($this->participantsFor($activity)),
        ]);
    }

    /**
     * Delete an activity from the database.
     */
    public function destroy(Activity $activity): JsonResponse
    {
        $name = $activity->name;
        $activity->delete();

        return response()->json([
            'message' => "{$name} removed.",
        ]);
    }

    /**
     * Display or refresh the database-backed Attendance Monitoring view for a specific activity.
     */
    public function attendance(Request $request, string $activity): View|JsonResponse
    {
        $activityRecord = Activity::query()
            ->where('code', $activity)
            ->when(ctype_digit($activity), fn ($query) => $query->orWhere('id', (int) $activity))
            ->orWhere('slug', $activity)
            ->firstOrFail();

        $totalRegistered = $activityRecord->participants()->count();

        $attendances = $activityRecord->attendances()
            ->where('attendance_type', Attendance::TYPE_ACTIVITY)
            ->with(['participant.club', 'scanner'])
            ->latest('scanned_at')
            ->latest('id')
            ->get();

        $rows = $attendances
            ->filter(fn (Attendance $attendance): bool => $attendance->participant !== null)
            ->map(function (Attendance $attendance) use ($activityRecord): array {
                $participant = $attendance->participant;

                return [
                    'recordId' => $participant->id,
                    'id' => $participant->reference,
                    'fullName' => $participant->full_name,
                    'email' => $participant->email,
                    'clubName' => $participant->club?->name ?? 'Unavailable Club',
                    'paymentStatus' => $participant->payment_status->value,
                    'activityName' => $activityRecord->name,
                    'venue' => $attendance->venue ?: $activityRecord->venue,
                    'checkedIn' => true,
                    'attendanceStatus' => 'Present',
                    'checkinCode' => $attendance->checkin_code,
                    'checkinDate' => $attendance->scanned_at?->format('Y-m-d'),
                    'checkinTime' => $attendance->scanned_at?->format('h:i A'),
                    'checkinStamp' => $attendance->scanned_at
                        ? $attendance->scanned_at->format('Y-m-d · h:i A')
                        : '—',
                    'scannedBy' => $attendance->scanner?->name,
                ];
            })
            ->values();

        $checkedInCount = $rows->count();
        $notAttendedCount = max(0, $totalRegistered - $checkedInCount);

        $payload = [
            'activity' => [
                'recordId' => $activityRecord->id,
                'id' => $activityRecord->code,
                'name' => $activityRecord->name,
                'venue' => $activityRecord->venue,
                'schedule' => $activityRecord->schedule ?? 'Schedule TBA',
                'status' => $activityRecord->status->value,
                'description' => $activityRecord->description,
            ],
            'summary' => [
                'total' => $totalRegistered,
                'checkedIn' => $checkedInCount,
                'notAttended' => $notAttendedCount,
            ],
            'participants' => $rows->all(),
            'refreshUrl' => route('portal.activities.attendance', ['activity' => $activityRecord->code]),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('portal.activity-attendance', [
            'activityId' => $activityRecord->code,
            'activity' => $activityRecord,
            'attendancePayload' => $payload,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function participantsFor(Activity $activity): array
    {
        return $activity->participants()
            ->with('club')
            ->latest('id')
            ->get()
            ->map(fn (Participant $p): array => [
                'id' => $p->reference,
                'fullName' => $p->full_name,
                'email' => $p->email,
                'clubName' => $p->club?->name ?? 'Unavailable Club',
                'paymentStatus' => $p->payment_status->value,
                'registeredAt' => $p->created_at?->format('Y-m-d') ?? '',
            ])
            ->values()
            ->all();
    }
}
