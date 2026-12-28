<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReminderLogStatus;
use App\Enums\ReminderScope;
use App\Enums\ReminderType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Jobs\SendAutomatedEmailReminderJob;
use App\Mail\AutomatedEventReminder;
use App\Models\Activity;
use App\Models\Club;
use App\Models\EmailReminderLog;
use App\Models\Participant;
use App\Models\User;
use App\Services\EmailReminderService;
use App\Services\SiteSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AutomatedEmailReminderTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_manual_reminders_configuration_dashboard_is_removed(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/portal/reminders')
            ->assertNotFound();
    }

    public function test_main_event_automatically_sends_5_day_and_1_day_reminders_without_duplicates(): void
    {
        Mail::fake();

        $settings = app(SiteSettingsService::class);
        $fiveDayTarget = now()->addDays(4)->setTime(8, 0);

        $settings->setMany([
            'event_name' => 'Lions District Convention 2027',
            'event_date' => $fiveDayTarget->format('F j, Y'),
            'event_time' => '8:00 AM – 5:00 PM',
            'event_venue' => 'SMX Convention Center',
        ]);

        $club = Club::factory()->create();
        $activity = Activity::factory()->create(['schedule' => 'TBA', 'status' => ActivityStatus::Active]);

        $approved = Participant::factory()->create([
            'full_name' => 'Elena Reyes',
            'email' => 'elena@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
        ]);

        Participant::factory()->create([
            'full_name' => 'Unpaid Guest',
            'email' => 'unpaid@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Pending,
            'created_at' => now()->subHours(2),
        ]);

        // 5-day window triggers automatically for Approved participants
        $this->artisan('reminders:send')->assertSuccessful();

        Mail::assertSent(AutomatedEventReminder::class, 1);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($approved): bool {
            return $mail->hasTo($approved->email)
                && $mail->scope === ReminderScope::MainEvent
                && $mail->reminderType === ReminderType::UpcomingFiveDays
                && str_contains($mail->emailSubject, '5 days');
        });

        // Running again must not send duplicate emails
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertSent(AutomatedEventReminder::class, 1);

        // Move event into the 1-day window (simulating time passing) -> 1-day reminder fires
        $oneDayTarget = now()->addHours(18);
        $settings->setMany([
            'event_date' => $oneDayTarget->format('F j, Y'),
            'event_time' => $oneDayTarget->format('g:i A').' – 5:00 PM',
        ]);

        $this->artisan('reminders:send')->assertSuccessful();

        Mail::assertSent(AutomatedEventReminder::class, 2);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($approved): bool {
            return $mail->hasTo($approved->email)
                && $mail->reminderType === ReminderType::UpcomingOneDay
                && str_contains($mail->emailSubject, 'Tomorrow');
        });

        // Re-running in 1-day window does not duplicate
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertSent(AutomatedEventReminder::class, 2);
    }

    public function test_main_event_tba_announcement_and_schedule_changes_notify_participants_and_adjust_reminders(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $settings = app(SiteSettingsService::class);
        $settings->setMany([
            'event_name' => 'Lions Annual Assembly',
            'event_date' => 'To be announced',
            'event_time' => 'To be announced',
            'event_venue' => 'Waterfront Davao City',
        ]);

        $club = Club::factory()->create();
        $activity = Activity::factory()->create(['schedule' => 'TBA', 'status' => ActivityStatus::Active]);

        $approved = Participant::factory()->create([
            'full_name' => 'Carlos Mendoza',
            'email' => 'carlos@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
        ]);

        // While TBA, scheduler sends nothing
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertNothingSent();

        // 1. Announce schedule from TBA -> triggers ScheduleAnnounced automatically
        $firstDate = now()->addDays(4)->format('F j, Y');
        $this->actingAs($admin)
            ->putJson(route('portal.settings.event.update'), [
                'event_name' => 'Lions Annual Assembly',
                'event_tagline' => 'Serve together.',
                'event_headline_before' => 'Welcome to',
                'event_headline_highlight' => 'Lions Annual Assembly',
                'event_headline_after' => '2027',
                'event_intro' => 'Join us for a day of service.',
                'event_date' => $firstDate,
                'event_time' => '8:00 AM – 5:00 PM',
                'event_venue' => 'Waterfront Davao City',
            ])
            ->assertOk()
            ->assertJsonPath('reminderSummary.queued', 1);

        Mail::assertSent(AutomatedEventReminder::class, 1);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($approved): bool {
            return $mail->hasTo($approved->email)
                && $mail->reminderType === ReminderType::ScheduleAnnounced;
        });

        // 2. Saving again with no changes sends nothing
        $this->actingAs($admin)
            ->putJson(route('portal.settings.event.update'), [
                'event_name' => 'Lions Annual Assembly',
                'event_tagline' => 'Serve together.',
                'event_headline_before' => 'Welcome to',
                'event_headline_highlight' => 'Lions Annual Assembly',
                'event_headline_after' => '2027',
                'event_intro' => 'Join us for a day of service.',
                'event_date' => $firstDate,
                'event_time' => '8:00 AM – 5:00 PM',
                'event_venue' => 'Waterfront Davao City',
            ])
            ->assertOk()
            ->assertJsonPath('reminderSummary.queued', 0);

        Mail::assertSent(AutomatedEventReminder::class, 1);

        // 3. Scheduler sends 5-day reminder for the announced date
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertSent(AutomatedEventReminder::class, 2);

        // 4. Reschedule to a new date (also 3 days away) & venue -> triggers ScheduleUpdated AND adjusts upcoming reminder schedule
        $rescheduledDate = now()->addDays(3)->format('F j, Y');
        $this->actingAs($admin)
            ->putJson(route('portal.settings.event.update'), [
                'event_name' => 'Lions Annual Assembly',
                'event_tagline' => 'Serve together.',
                'event_headline_before' => 'Welcome to',
                'event_headline_highlight' => 'Lions Annual Assembly',
                'event_headline_after' => '2027',
                'event_intro' => 'Join us for a day of service.',
                'event_date' => $rescheduledDate,
                'event_time' => '9:00 AM – 6:00 PM',
                'event_venue' => 'SMX Convention Center Davao',
            ])
            ->assertOk()
            ->assertJsonPath('reminderSummary.queued', 1);

        Mail::assertSent(AutomatedEventReminder::class, 3);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($approved): bool {
            return $mail->hasTo($approved->email)
                && $mail->reminderType === ReminderType::ScheduleUpdated
                && $mail->changeNotice !== null
                && $mail->changeNotice['new_venue'] === 'SMX Convention Center Davao';
        });

        // Adjusted 5-day reminder fires for the newly rescheduled start timestamp
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertSent(AutomatedEventReminder::class, 4);
    }

    public function test_pending_payment_reminders_fire_automatically_and_skip_if_approved_while_queued(): void
    {
        Mail::fake();
        Queue::fake();

        app(SiteSettingsService::class)->setMany([
            'event_date' => 'To be announced',
            'event_time' => 'To be announced',
        ]);

        $club = Club::factory()->create();
        $activity = Activity::factory()->create(['schedule' => 'TBA', 'status' => ActivityStatus::Active]);

        $overduePending = Participant::factory()->create([
            'full_name' => 'Overdue Pending',
            'email' => 'overdue@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Pending,
            'created_at' => now()->subHours(30),
        ]);

        // Recently registered (<24h) should not be queued yet
        Participant::factory()->create([
            'full_name' => 'Recent Pending',
            'email' => 'recent@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Pending,
            'created_at' => now()->subHours(4),
        ]);

        // Already approved should not be queued
        Participant::factory()->create([
            'full_name' => 'Approved User',
            'email' => 'approved@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'created_at' => now()->subHours(48),
        ]);

        $this->artisan('reminders:send')->assertSuccessful();

        Queue::assertPushed(SendAutomatedEmailReminderJob::class, 1);

        // Running again while the job is still queued must NOT dispatch a duplicate job
        $this->artisan('reminders:send')->assertSuccessful();
        Queue::assertPushed(SendAutomatedEmailReminderJob::class, 1);

        // Simulate participant getting approved BEFORE the queued job runs -> job skips sending!
        $overduePending->update(['payment_status' => PaymentStatus::Approved]);

        $log = EmailReminderLog::query()->firstOrFail();
        (new SendAutomatedEmailReminderJob($log->id))->handle(app(EmailReminderService::class));

        Mail::assertNothingSent();
        $this->assertSame(ReminderLogStatus::Skipped, $log->refresh()->status);
    }

    public function test_activity_upcoming_and_schedule_change_reminders_work_automatically(): void
    {
        Mail::fake();

        app(SiteSettingsService::class)->setMany([
            'event_date' => 'To be announced',
            'event_time' => 'To be announced',
        ]);

        $admin = $this->createAdmin();
        $club = Club::factory()->create();

        $activity = Activity::factory()->create([
            'name' => 'Medical Mission',
            'venue' => 'Hall A',
            'schedule' => 'TBA',
            'starts_at' => null,
            'status' => ActivityStatus::Active,
        ]);

        $participant = Participant::factory()->create([
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
        ]);

        // 1. Announce activity schedule 3 days from now -> automatically notifies registered participants
        $targetDate = now()->addDays(3)->format('Y-m-d');
        $this->actingAs($admin)
            ->putJson(route('portal.activities.update', $activity), [
                'name' => $activity->name,
                'venue' => 'Hall A',
                'schedule' => "{$targetDate} · 08:00 AM – 12:00 PM",
                'description' => $activity->description,
                'availability' => $activity->availability,
                'status' => ActivityStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('reminderSummary.queued', 1);

        Mail::assertSent(AutomatedEventReminder::class, 1);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($participant): bool {
            return $mail->hasTo($participant->email)
                && $mail->scope === ReminderScope::Activity
                && $mail->reminderType === ReminderType::ScheduleAnnounced;
        });

        // 2. Scheduler automatically sends the 5-day upcoming reminder for this activity
        $this->artisan('reminders:send')->assertSuccessful();

        Mail::assertSent(AutomatedEventReminder::class, 2);
        Mail::assertSent(AutomatedEventReminder::class, function (AutomatedEventReminder $mail) use ($participant): bool {
            return $mail->hasTo($participant->email)
                && $mail->scope === ReminderScope::Activity
                && $mail->reminderType === ReminderType::UpcomingFiveDays;
        });

        // Re-running does not duplicate
        $this->artisan('reminders:send')->assertSuccessful();
        Mail::assertSent(AutomatedEventReminder::class, 2);
    }
}
