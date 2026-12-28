<?php

namespace App\Console\Commands;

use App\Services\EmailReminderService;
use Illuminate\Console\Command;

class SendEmailReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:send';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically queue due Main Event, Activity, and Pending Payment email reminders';

    public function handle(EmailReminderService $service): int
    {
        $summary = $service->dispatchDueReminders();

        $this->info(sprintf(
            'Automated email reminders processed — Queued: %d, Skipped: %d',
            $summary['queued'],
            $summary['skipped'],
        ));

        return self::SUCCESS;
    }
}
