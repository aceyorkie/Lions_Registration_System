<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Club;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAttendanceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_checked_in_participants_and_summary_without_attendance_rate(): void
    {
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create(['name' => 'Manila Host Lions Club']);

        $activityA = Activity::factory()->create([
            'code' => 'ACT-101',
            'name' => 'Medical Mission',
            'venue' => 'Venue A - Main Hall',
        ]);
        $activityB = Activity::factory()->create([
            'code' => 'ACT-102',
            'name' => 'Tree Planting',
            'venue' => 'Venue B - Eco Park',
        ]);

        $presentParticipant = Participant::factory()->create([
            'full_name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'activity_id' => $activityA->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-AAAA-1111-2222',
        ]);
        // Registered for activityA, but NOT checked in — must be excluded from table
        Participant::factory()->create([
            'full_name' => 'Carlos Mendoza',
            'email' => 'carlos@example.com',
            'activity_id' => $activityA->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-BBBB-3333-4444',
        ]);
        // Checked in for a different activity — must NOT appear under activityA
        $otherParticipant = Participant::factory()->create([
            'full_name' => 'Other Activity Member',
            'email' => 'other@example.com',
            'activity_id' => $activityB->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
        ]);

        Attendance::factory()->create([
            'participant_id' => $presentParticipant->id,
            'activity_id' => $activityA->id,
            'venue' => $activityA->venue,
            'scanned_by' => $admin->id,
            'scanned_at' => now()->setTime(9, 15),
        ]);
        Attendance::factory()->create([
            'participant_id' => $otherParticipant->id,
            'activity_id' => $activityB->id,
            'venue' => $activityB->venue,
            'scanned_by' => $admin->id,
            'scanned_at' => now()->setTime(9, 20),
        ]);

        // HTML view displays checked-in participant only and omits Attendance Rate KPI
        $this->actingAs($admin)
            ->get(route('portal.activities.attendance', ['activity' => $activityA->code]))
            ->assertOk()
            ->assertSee('Medical Mission')
            ->assertSee('Venue A - Main Hall')
            ->assertSee('Ana Reyes')
            ->assertDontSee('Carlos Mendoza')
            ->assertDontSee('Other Activity Member')
            ->assertDontSee('Attendance Rate');

        // JSON payload returns only checked-in participant(s) and accurate 3-KPI summary
        $json = $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activityA->code]));

        $json->assertOk()
            ->assertJsonPath('activity.name', 'Medical Mission')
            ->assertJsonPath('activity.venue', 'Venue A - Main Hall')
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.checkedIn', 1)
            ->assertJsonPath('summary.notAttended', 1)
            ->assertJsonMissingPath('summary.attendanceRate')
            ->assertJsonCount(1, 'participants')
            ->assertJsonFragment([
                'fullName' => 'Ana Reyes',
                'email' => 'ana@example.com',
                'activityName' => 'Medical Mission',
                'venue' => 'Venue A - Main Hall',
                'attendanceStatus' => 'Present',
                'checkedIn' => true,
            ])
            ->assertJsonMissing(['fullName' => 'Carlos Mendoza']);
    }

    public function test_qr_scanner_checkin_automatically_appears_in_checked_in_attendance_list(): void
    {
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create();
        $activity = Activity::factory()->create([
            'code' => 'ACT-201',
            'name' => 'Sight First Screening',
            'venue' => 'Venue C - Optical Center',
        ]);

        $participant1 = Participant::factory()->create([
            'full_name' => 'Elena Cruz',
            'email' => 'elena@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-1111-2222-3333',
        ]);
        Participant::factory()->create([
            'full_name' => 'Marco Villanueva',
            'email' => 'marco@example.com',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
            'payment_status' => PaymentStatus::Approved,
            'qr_token' => 'LCQR-4444-5555-6666',
        ]);

        // Initially no checked-in participants in list
        $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activity->code]))
            ->assertOk()
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.checkedIn', 0)
            ->assertJsonPath('summary.notAttended', 2)
            ->assertJsonCount(0, 'participants');

        // Participant 1 checks in via QR Scanner
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'activity_id' => $activity->id,
                'qr_token' => $participant1->qr_token,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'checked_in');

        // Duplicate scan is rejected and does not create a second attendance row
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'activity_id' => $activity->id,
                'qr_token' => $participant1->qr_token,
            ])
            ->assertConflict()
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertDatabaseCount('attendances', 1);

        // Activity attendance monitoring immediately shows only Elena Cruz (Marco remains excluded)
        $afterScan = $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activity->code]));

        $afterScan->assertOk()
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.checkedIn', 1)
            ->assertJsonPath('summary.notAttended', 1)
            ->assertJsonCount(1, 'participants')
            ->assertJsonFragment([
                'fullName' => 'Elena Cruz',
                'attendanceStatus' => 'Present',
                'checkedIn' => true,
            ])
            ->assertJsonMissing(['fullName' => 'Marco Villanueva']);
    }

    public function test_attendance_monitoring_enforces_admin_authorization_and_404_for_missing_activity(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create();
        $activity = Activity::factory()->create(['code' => 'ACT-301']);

        // Guest redirected to login
        $this->get(route('portal.activities.attendance', ['activity' => $activity->code]))
            ->assertRedirect(route('portal.login'));

        // Council forbidden
        $this->actingAs($council)
            ->get(route('portal.activities.attendance', ['activity' => $activity->code]))
            ->assertForbidden();

        // Missing activity returns 404
        $this->actingAs($admin)
            ->get(route('portal.activities.attendance', ['activity' => 'ACT-DOES-NOT-EXIST']))
            ->assertNotFound();
    }
}
