<?php

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Enums\ReminderLogStatus;
use App\Enums\ReminderType;
use App\Mail\AutomatedEventReminder;
use App\Models\EmailReminderLog;
use App\Services\EmailReminderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAutomatedEmailReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public int $reminderLogId,
    ) {
        $this->onQueue((string) config('reminders.queue', 'default'));
    }

    public function handle(EmailReminderService $reminderService): void
    {
        $log = EmailReminderLog::query()
            ->with(['participant.club', 'participant.activities', 'participant.activity', 'activity'])
            ->find($this->reminderLogId);

        if ($log === null || $log->status === ReminderLogStatus::Sent) {
            return;
        }

        $participant = $log->participant;
        if ($participant === null || ! filled($participant->email)) {
            $log->update([
                'status' => ReminderLogStatus::Skipped,
                'error_message' => 'Participant missing or has no email address.',
            ]);

            return;
        }

        // Prevent sending stale payment reminders if participant was approved while job waited in queue.
        if (
            $log->reminder_type === ReminderType::PendingPayment
            && $participant->payment_status === PaymentStatus::Approved
        ) {
            $log->update([
                'status' => ReminderLogStatus::Skipped,
                'error_message' => 'Payment approved before queued reminder was sent.',
            ]);

            return;
        }

        $content = $reminderService->buildEmailContent(
            scope: $log->scope,
            type: $log->reminder_type,
            participant: $participant,
            activity: $log->activity,
            metadata: is_array($log->metadata) ? $log->metadata : [],
        );

        Mail::to($participant->email)->send(new AutomatedEventReminder(
            scope: $log->scope,
            reminderType: $log->reminder_type,
            participant: $participant,
            emailSubject: $content['subject'],
            heading: $content['heading'],
            bodyLines: $content['lines'],
            activity: $log->activity,
            changeNotice: $content['changeNotice'],
        ));

        $log->update([
            'recipient_email' => $participant->email,
            'subject' => $content['subject'],
            'status' => ReminderLogStatus::Sent,
            'error_message' => null,
            'sent_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $log = EmailReminderLog::query()->find($this->reminderLogId);
        if ($log === null || $log->status === ReminderLogStatus::Sent) {
            return;
        }

        $log->update([
            'status' => ReminderLogStatus::Failed,
            'error_message' => $exception !== null
                ? mb_substr($exception->getMessage(), 0, 1000)
                : 'Email delivery job failed.',
        ]);
    }
}
