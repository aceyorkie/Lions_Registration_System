<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReminderLogStatus;
use App\Enums\ReminderScope;
use App\Enums\ReminderType;
use App\Jobs\SendAutomatedEmailReminderJob;
use App\Models\Activity;
use App\Models\EmailReminderLog;
use App\Models\Participant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;

class EmailReminderService
{
    public function __construct(
        private readonly SiteSettingsService $settings,
    ) {}

    /**
     * Automatically evaluate and queue all due Main Event, Activity,
     * and Pending Payment email reminders.
     *
     * @return array{queued: int, skipped: int}
     */
    public function dispatchDueReminders(): array
    {
        $summary = ['queued' => 0, 'skipped' => 0];

        $this->mergeSummary($summary, $this->dispatchDueMainEventUpcomingReminders());
        $this->mergeSummary($summary, $this->dispatchDueActivityUpcomingReminders());
        $this->mergeSummary($summary, $this->dispatchDuePendingPaymentReminders());

        return $summary;
    }

    /**
     * Automatically notify affected participants when Main Event details
     * (Settings > Event Details) are announced from TBA or updated.
     *
     * @param  array{date: string, time: string, venue: string, startsAt: string, isScheduleTba: bool, displaySchedule: string}  $previous
     * @param  array{date: string, time: string, venue: string, startsAt: string, isScheduleTba: bool, displaySchedule: string}  $updated
     * @return array{queued: int, skipped: int}
     */
    public function dispatchMainEventScheduleChange(array $previous, array $updated): array
    {
        $scheduleChanged = $previous['date'] !== $updated['date']
            || $previous['time'] !== $updated['time']
            || $previous['startsAt'] !== $updated['startsAt'];
        $venueChanged = $previous['venue'] !== $updated['venue'];

        if (! $scheduleChanged && ! $venueChanged) {
            return ['queued' => 0, 'skipped' => 0];
        }

        // If it was TBA and is still TBA and only date/time placeholder wording changed, skip unless venue changed.
        if ($previous['isScheduleTba'] && $updated['isScheduleTba'] && ! $venueChanged) {
            return ['queued' => 0, 'skipped' => 0];
        }

        $type = ($previous['isScheduleTba'] && ! $updated['isScheduleTba'])
            ? ReminderType::ScheduleAnnounced
            : ReminderType::ScheduleUpdated;

        $changeHash = md5($updated['date'].'|'.$updated['time'].'|'.$updated['venue']);
        $metadata = [
            'previous_schedule' => $previous['displaySchedule'],
            'previous_venue' => $previous['venue'],
            'new_schedule' => $updated['displaySchedule'],
            'new_venue' => $updated['venue'],
        ];

        $participants = $this->activeEventParticipants();

        return $this->queueForParticipants(
            participants: $participants,
            scope: ReminderScope::MainEvent,
            type: $type,
            activity: null,
            dedupeKeyBuilder: fn (Participant $p): string => sprintf(
                'main_event:%s:participant:%d:hash:%s',
                $type->value,
                $p->id,
                $changeHash,
            ),
            metadata: $metadata,
        );
    }

    /**
     * Automatically notify affected participants when an Activity's schedule
     * is announced from TBA or its schedule/venue is updated.
     *
     * @param  array{schedule: string, venue: string, is_tba: bool}  $previous
     * @return array{queued: int, skipped: int}
     */
    public function dispatchActivityScheduleChange(Activity $activity, array $previous): array
    {
        $newSchedule = $activity->displaySchedule();
        $newVenue = trim((string) $activity->venue);
        $newIsTba = $activity->isScheduleTba();

        $scheduleChanged = $previous['schedule'] !== $newSchedule || $previous['is_tba'] !== $newIsTba;
        $venueChanged = $previous['venue'] !== $newVenue;

        if (! $scheduleChanged && ! $venueChanged) {
            return ['queued' => 0, 'skipped' => 0];
        }

        if ($previous['is_tba'] && $newIsTba && ! $venueChanged) {
            return ['queued' => 0, 'skipped' => 0];
        }

        $type = ($previous['is_tba'] && ! $newIsTba)
            ? ReminderType::ScheduleAnnounced
            : ReminderType::ScheduleUpdated;

        $changeHash = md5($newSchedule.'|'.$newVenue);
        $metadata = [
            'previous_schedule' => $previous['schedule'],
            'previous_venue' => $previous['venue'],
            'new_schedule' => $newSchedule,
            'new_venue' => $newVenue,
        ];

        $participants = $this->activeActivityParticipants($activity);

        return $this->queueForParticipants(
            participants: $participants,
            scope: ReminderScope::Activity,
            type: $type,
            activity: $activity,
            dedupeKeyBuilder: fn (Participant $p): string => sprintf(
                'activity:%d:%s:participant:%d:hash:%s',
                $activity->id,
                $type->value,
                $p->id,
                $changeHash,
            ),
            metadata: $metadata,
        );
    }

    /**
     * Build subject, heading, body paragraphs, and optional change notice for an automated email.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{subject: string, heading: string, lines: list<string>, changeNotice: array{previous_schedule?: string, previous_venue?: string, new_schedule?: string, new_venue?: string}|null}
     */
    public function buildEmailContent(
        ReminderScope $scope,
        ReminderType $type,
        Participant $participant,
        ?Activity $activity = null,
        array $metadata = [],
    ): array {
        $eventDetails = $this->settings->eventDetails();
        $eventName = $eventDetails['name'] ?? config('event.name', 'Lions Club Event');
        $isMainEvent = $scope === ReminderScope::MainEvent;

        $targetName = $isMainEvent ? $eventName : ($activity?->name ?? $eventName);
        $targetSchedule = $isMainEvent ? $eventDetails['displaySchedule'] : ($activity?->displaySchedule() ?? $eventDetails['displaySchedule']);
        $targetVenue = $isMainEvent ? $eventDetails['venue'] : ($activity?->venue ?? $eventDetails['venue']);
        $feeFormatted = '₱'.number_format((float) $participant->payment_amount, 2);

        $changeNotice = null;
        if ($type === ReminderType::ScheduleUpdated && ! empty($metadata)) {
            $changeNotice = [
                'previous_schedule' => isset($metadata['previous_schedule']) ? (string) $metadata['previous_schedule'] : null,
                'previous_venue' => isset($metadata['previous_venue']) ? (string) $metadata['previous_venue'] : null,
                'new_schedule' => isset($metadata['new_schedule']) ? (string) $metadata['new_schedule'] : $targetSchedule,
                'new_venue' => isset($metadata['new_venue']) ? (string) $metadata['new_venue'] : $targetVenue,
            ];
        }

        return match ($type) {
            ReminderType::UpcomingFiveDays => [
                'subject' => "Reminder: {$targetName} is in 5 days!",
                'heading' => "{$targetName} is Coming Up Soon!",
                'lines' => [
                    "Hello {$participant->full_name},",
                    "This is a friendly reminder that {$targetName} is coming up in 5 days ({$targetSchedule}) at {$targetVenue}.",
                    "Please keep your registration reference ({$participant->reference}) and entry QR code handy for smooth check-in.",
                ],
                'changeNotice' => null,
            ],
            ReminderType::UpcomingOneDay => [
                'subject' => "See You Tomorrow: {$targetName}",
                'heading' => "{$targetName} Starts Tomorrow!",
                'lines' => [
                    "Hello {$participant->full_name},",
                    "We're excited to welcome you tomorrow for {$targetName}!",
                    "Schedule: {$targetSchedule} at {$targetVenue}. Please arrive early with your registration reference ({$participant->reference}) and entry QR code.",
                ],
                'changeNotice' => null,
            ],
            ReminderType::ScheduleAnnounced => [
                'subject' => "Official Schedule Announced: {$targetName}",
                'heading' => "Official Schedule Announced for {$targetName}",
                'lines' => [
                    "Hello {$participant->full_name},",
                    "Great news! The previously TBA schedule for {$targetName} has been officially announced.",
                    "Mark your calendar for {$targetSchedule} at {$targetVenue}. We will automatically send you reminders 5 days and 1 day before the event.",
                ],
                'changeNotice' => null,
            ],
            ReminderType::ScheduleUpdated => [
                'subject' => "Important Schedule Update: {$targetName}",
                'heading' => "Updated Event Details for {$targetName}",
                'lines' => [
                    "Hello {$participant->full_name},",
                    "Please note that the event details for {$targetName} have been updated by the organizers.",
                    'Kindly review the updated schedule and venue below. Your automated event reminders have been adjusted accordingly.',
                ],
                'changeNotice' => $changeNotice,
            ],
            ReminderType::PendingPayment => [
                'subject' => "Action Required: Complete Your Payment for {$eventName}",
                'heading' => 'Your Registration Payment Is Still Pending',
                'lines' => [
                    "Hello {$participant->full_name},",
                    $participant->payment_status === PaymentStatus::Rejected
                        ? "Your previous payment submission for {$eventName} (Ref: {$participant->reference}) could not be verified and requires attention."
                        : "We noticed your registration for {$eventName} (Ref: {$participant->reference}) is currently awaiting payment completion/verification.",
                    "Registration Fee: {$feeFormatted}. Once your payment is verified by the organizers, your official entry QR code will be emailed to you automatically.",
                ],
                'changeNotice' => null,
            ],
        };
    }

    /**
     * Queue 5-day and 1-day reminders for the Main Event (using Settings > Event Details).
     *
     * @return array{queued: int, skipped: int}
     */
    private function dispatchDueMainEventUpcomingReminders(): array
    {
        $startsAt = $this->settings->mainEventStartsAt();
        if ($startsAt === null) {
            return ['queued' => 0, 'skipped' => 0];
        }

        $type = $this->resolveUpcomingReminderType($startsAt);
        if ($type === null) {
            return ['queued' => 0, 'skipped' => 0];
        }

        $participants = Participant::query()
            ->with(['club', 'activities', 'activity'])
            ->where('payment_status', PaymentStatus::Approved)
            ->get();

        return $this->queueForParticipants(
            participants: $participants,
            scope: ReminderScope::MainEvent,
            type: $type,
            activity: null,
            dedupeKeyBuilder: fn (Participant $p): string => sprintf(
                'main_event:%s:participant:%d:starts:%d',
                $type->value,
                $p->id,
                $startsAt->timestamp,
            ),
        );
    }

    /**
     * Queue 5-day and 1-day reminders for active scheduled Activities.
     *
     * @return array{queued: int, skipped: int}
     */
    private function dispatchDueActivityUpcomingReminders(): array
    {
        $summary = ['queued' => 0, 'skipped' => 0];

        $activities = Activity::query()->active()->get();

        foreach ($activities as $activity) {
            $startsAt = $activity->resolvedStartsAt();
            if ($startsAt === null) {
                continue;
            }

            $type = $this->resolveUpcomingReminderType($startsAt);
            if ($type === null) {
                continue;
            }

            $participants = $this->approvedActivityParticipants($activity);

            $result = $this->queueForParticipants(
                participants: $participants,
                scope: ReminderScope::Activity,
                type: $type,
                activity: $activity,
                dedupeKeyBuilder: fn (Participant $p): string => sprintf(
                    'activity:%d:%s:participant:%d:starts:%d',
                    $activity->id,
                    $type->value,
                    $p->id,
                    $startsAt->timestamp,
                ),
            );

            $this->mergeSummary($summary, $result);
        }

        return $summary;
    }

    /**
     * Queue automated follow-up reminders for participants with Pending or Rejected payments.
     *
     * @return array{queued: int, skipped: int}
     */
    private function dispatchDuePendingPaymentReminders(): array
    {
        $summary = ['queued' => 0, 'skipped' => 0];

        /** @var list<int> $hourStages */
        $hourStages = array_values(array_map('intval', (array) config('reminders.pending_payment_hours', [24, 72])));
        sort($hourStages);

        if ($hourStages === []) {
            return $summary;
        }

        $now = now();
        $minCutoff = $now->copy()->subHours($hourStages[0]);

        $participants = Participant::query()
            ->with(['club', 'activities', 'activity'])
            ->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::Rejected])
            ->where('created_at', '<=', $minCutoff)
            ->get();

        foreach ($participants as $participant) {
            if ($participant->created_at === null) {
                continue;
            }

            $hoursElapsed = $participant->created_at->diffInHours($now);
            $matchedStage = null;

            foreach ($hourStages as $index => $thresholdHours) {
                if ($hoursElapsed >= $thresholdHours) {
                    $matchedStage = $index + 1;
                }
            }

            if ($matchedStage === null) {
                continue;
            }

            $dedupeKey = sprintf(
                'main_event:pending_payment:stage_%d:participant:%d',
                $matchedStage,
                $participant->id,
            );

            $queued = $this->claimAndQueue(
                participant: $participant,
                scope: ReminderScope::MainEvent,
                type: ReminderType::PendingPayment,
                activity: null,
                dedupeKey: $dedupeKey,
                metadata: ['stage' => $matchedStage],
            );

            $summary[$queued ? 'queued' : 'skipped']++;
        }

        return $summary;
    }

    /**
     * Determine whether `now()` falls inside the 1-day or 5-day upcoming reminder window.
     */
    private function resolveUpcomingReminderType(CarbonInterface $startsAt): ?ReminderType
    {
        $now = now();

        if ($now->gte($startsAt)) {
            return null;
        }

        $oneDayStart = $startsAt->copy()->subDay();
        if ($now->gte($oneDayStart)) {
            return ReminderType::UpcomingOneDay;
        }

        $fiveDaysStart = $startsAt->copy()->subDays(5);
        if ($now->gte($fiveDaysStart)) {
            return ReminderType::UpcomingFiveDays;
        }

        return null;
    }

    /**
     * @return Collection<int, Participant>
     */
    private function activeEventParticipants(): Collection
    {
        return Participant::query()
            ->with(['club', 'activities', 'activity'])
            ->whereIn('payment_status', [PaymentStatus::Approved, PaymentStatus::Pending])
            ->get();
    }

    /**
     * @return Collection<int, Participant>
     */
    private function activeActivityParticipants(Activity $activity): Collection
    {
        return Participant::query()
            ->with(['club', 'activities', 'activity'])
            ->whereIn('payment_status', [PaymentStatus::Approved, PaymentStatus::Pending])
            ->where(function (Builder $builder) use ($activity): void {
                $builder->where('activity_id', $activity->id)
                    ->orWhereHas('activities', fn (Builder $sub): Builder => $sub->where('activities.id', $activity->id));
            })
            ->get();
    }

    /**
     * @return Collection<int, Participant>
     */
    private function approvedActivityParticipants(Activity $activity): Collection
    {
        return Participant::query()
            ->with(['club', 'activities', 'activity'])
            ->where('payment_status', PaymentStatus::Approved)
            ->where(function (Builder $builder) use ($activity): void {
                $builder->where('activity_id', $activity->id)
                    ->orWhereHas('activities', fn (Builder $sub): Builder => $sub->where('activities.id', $activity->id));
            })
            ->get();
    }

    /**
     * @param  Collection<int, Participant>  $participants
     * @param  callable(Participant): string  $dedupeKeyBuilder
     * @param  array<string, mixed>  $metadata
     * @return array{queued: int, skipped: int}
     */
    private function queueForParticipants(
        Collection $participants,
        ReminderScope $scope,
        ReminderType $type,
        ?Activity $activity,
        callable $dedupeKeyBuilder,
        array $metadata = [],
    ): array {
        $summary = ['queued' => 0, 'skipped' => 0];

        foreach ($participants as $participant) {
            $queued = $this->claimAndQueue(
                participant: $participant,
                scope: $scope,
                type: $type,
                activity: $activity,
                dedupeKey: $dedupeKeyBuilder($participant),
                metadata: $metadata,
            );

            $summary[$queued ? 'queued' : 'skipped']++;
        }

        return $summary;
    }

    /**
     * Atomically claim the dedupe key and dispatch the background email job.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function claimAndQueue(
        Participant $participant,
        ReminderScope $scope,
        ReminderType $type,
        ?Activity $activity,
        string $dedupeKey,
        array $metadata = [],
    ): bool {
        if (! filled($participant->email)) {
            return false;
        }

        $existing = EmailReminderLog::query()
            ->where('dedupe_key', $dedupeKey)
            ->first();

        if (
            $existing !== null
            && in_array($existing->status, [ReminderLogStatus::Queued, ReminderLogStatus::Sent], true)
        ) {
            return false;
        }

        $content = $this->buildEmailContent($scope, $type, $participant, $activity, $metadata);

        if ($existing !== null) {
            $existing->update([
                'recipient_email' => $participant->email,
                'subject' => $content['subject'],
                'metadata' => $metadata !== [] ? $metadata : null,
                'status' => ReminderLogStatus::Queued,
                'error_message' => null,
                'queued_at' => now(),
            ]);

            SendAutomatedEmailReminderJob::dispatch($existing->id);

            return true;
        }

        try {
            $log = EmailReminderLog::query()->create([
                'participant_id' => $participant->id,
                'scope' => $scope,
                'reminder_type' => $type,
                'activity_id' => $activity?->id,
                'dedupe_key' => $dedupeKey,
                'recipient_email' => $participant->email,
                'subject' => $content['subject'],
                'metadata' => $metadata !== [] ? $metadata : null,
                'status' => ReminderLogStatus::Queued,
                'queued_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        SendAutomatedEmailReminderJob::dispatch($log->id);

        return true;
    }

    /**
     * @param  array{queued: int, skipped: int}  $target
     * @param  array{queued: int, skipped: int}  $addition
     */
    private function mergeSummary(array &$target, array $addition): void
    {
        $target['queued'] += $addition['queued'];
        $target['skipped'] += $addition['skipped'];
    }
}
