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

class AttendanceScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_scanner_dashboard_loads_database_activities_venues_and_attendance_history(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Elena Santos']);
        $activity = Activity::factory()->create([
            'name' => 'Medical Mission',
            'venue' => 'Venue A - Main Hall',
        ]);
        $participant = Participant::factory()->approved()->create([
            'full_name' => 'Juan Dela Cruz',
            'activity_id' => $activity->id,
        ]);
        $attendance = Attendance::factory()->create([
            'participant_id' => $participant->id,
            'activity_id' => $activity->id,
            'venue' => $activity->venue,
            'scanned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('portal.scanner'));

        $response->assertOk()
            ->assertSee('Medical Mission')
            ->assertSee('Venue A - Main Hall')
            ->assertSee('Juan Dela Cruz')
            ->assertSee($attendance->checkin_code);
    }

    public function test_valid_qr_code_verifies_and_records_attendance_with_venue_and_scanner(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Elena Santos']);
        $activity = Activity::factory()->create([
            'name' => 'Leadership Forum',
            'venue' => 'Grand Ballroom East',
        ]);
        $club = Club::factory()->create(['name' => 'Makati Host Lions Club']);
        $participant = Participant::factory()->approved()->create([
            'full_name' => 'Maria Clara Mendoza',
            'activity_id' => $activity->id,
            'club_id' => $club->id,
        ]);

        $verifyResponse = $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('status', 'eligible')
            ->assertJsonPath('participant.fullName', 'Maria Clara Mendoza')
            ->assertJsonPath('participant.clubName', 'Makati Host Lions Club');

        $checkinResponse = $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ]);

        $checkinResponse->assertCreated()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('attendance.participantName', 'Maria Clara Mendoza')
            ->assertJsonPath('attendance.activityName', 'Leadership Forum')
            ->assertJsonPath('attendance.venue', 'Grand Ballroom East')
            ->assertJsonPath('attendance.staffName', 'Elena Santos');

        $this->assertDatabaseHas('attendances', [
            'participant_id' => $participant->id,
            'activity_id' => $activity->id,
            'venue' => 'Grand Ballroom East',
            'scanned_by' => $admin->id,
            'status' => 'Checked In',
        ]);
        $this->assertSame('Checked In', $participant->fresh()->attendance_status);
    }

    public function test_duplicate_scan_for_same_activity_and_venue_is_blocked(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create(['venue' => 'Venue B – Track']);
        $participant = Participant::factory()->approved()->create([
            'activity_id' => $activity->id,
        ]);

        // First check-in succeeds
        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ])->assertCreated();

        // Second verify reports already checked in
        $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ])->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_in');

        // Second check-in is blocked and does not create another row
        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ])->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_participant_registered_for_different_activity_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $registeredActivity = Activity::factory()->create(['name' => 'Medical Mission']);
        $otherActivity = Activity::factory()->create(['name' => 'Fun Run']);
        $participant = Participant::factory()->approved()->create([
            'activity_id' => $registeredActivity->id,
        ]);

        $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
            'activity_id' => $otherActivity->id,
            'qr_token' => $participant->qr_token,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'not_registered');

        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'activity_id' => $otherActivity->id,
            'qr_token' => $participant->qr_token,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'not_registered');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_unapproved_participant_cannot_check_in(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create();
        $participant = Participant::factory()->create([
            'activity_id' => $activity->id,
            'payment_status' => PaymentStatus::Pending,
            'qr_token' => 'LCQR-1111-2222-3333',
        ]);

        $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'payment_not_approved');

        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'payment_not_approved');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_invalid_unknown_or_manually_entered_participant_details_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create();
        $participant = Participant::factory()->approved()->create([
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'activity_id' => $activity->id,
        ]);

        // Name, email, and Registration ID must NOT substitute for an official QR code
        foreach (['Juan Dela Cruz', 'juan@example.com', $participant->reference, 'INVALID-QR-123'] as $badInput) {
            $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
                'activity_id' => $activity->id,
                'qr_token' => $badInput,
            ])->assertUnprocessable()
                ->assertJsonPath('status', 'invalid');
        }

        // Valid format but nonexistent token
        $this->actingAs($admin)->postJson(route('portal.scanner.verify'), [
            'activity_id' => $activity->id,
            'qr_token' => 'LCQR-ZZZZ-9999-XXXX',
        ])->assertNotFound()
            ->assertJsonPath('status', 'invalid');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_council_and_guests_cannot_verify_or_record_attendance(): void
    {
        $council = User::factory()->council()->create();
        $activity = Activity::factory()->create();
        $participant = Participant::factory()->approved()->create(['activity_id' => $activity->id]);

        $payload = [
            'activity_id' => $activity->id,
            'qr_token' => $participant->qr_token,
        ];

        $this->postJson(route('portal.scanner.verify'), $payload)->assertUnauthorized();
        $this->postJson(route('portal.scanner.check-in'), $payload)->assertUnauthorized();

        $this->actingAs($council)->postJson(route('portal.scanner.verify'), $payload)->assertForbidden();
        $this->actingAs($council)->postJson(route('portal.scanner.check-in'), $payload)->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_main_venue_checkin_works_without_activity_and_prevents_duplicates(): void
    {
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create();

        // Participant registered with NO activities selected
        $participant = Participant::factory()->approved()->create([
            'full_name' => 'General Attendee',
            'activity_id' => null,
            'club_id' => $club->id,
            'qr_token' => 'LCQR-MAIN-1111-2222',
        ]);

        // Verify in Main Venue mode -> eligible without selecting any activity
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $participant->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'eligible');

        // Confirm Main Venue check-in -> recorded once with attendance_type = main_venue & activity_id = null
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('attendance.attendanceType', Attendance::TYPE_MAIN_VENUE)
            ->assertJsonPath('attendance.attendanceTypeLabel', 'Main Venue');

        $this->assertDatabaseHas('attendances', [
            'participant_id' => $participant->id,
            'attendance_type' => Attendance::TYPE_MAIN_VENUE,
            'activity_id' => null,
            'unique_scope' => Attendance::TYPE_MAIN_VENUE,
        ]);

        // Second Main Venue scan -> blocked with 409 Conflict
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $participant->qr_token,
            ])
            ->assertConflict()
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_same_participant_qr_supports_main_venue_and_multiple_activities_while_rejecting_ticket_qr(): void
    {
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create();
        $activityA = Activity::factory()->create(['code' => 'ACT-S01', 'name' => 'Medical Mission', 'venue' => 'Hall A']);
        $activityB = Activity::factory()->create(['code' => 'ACT-S02', 'name' => 'Tree Planting', 'venue' => 'Park B']);
        $activityC = Activity::factory()->create(['code' => 'ACT-S03', 'name' => 'Unregistered Forum', 'venue' => 'Hall C']);

        $participant = Participant::factory()->approved()->create([
            'full_name' => 'Dual Checkpoint Lion',
            'activity_id' => $activityA->id,
            'club_id' => $club->id,
            'qr_token' => 'LCQR-DUAL-3333-4444',
        ]);
        $participant->activities()->sync([$activityA->id, $activityB->id]);

        // Ticket QR format is strictly rejected in both modes
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => 'LCR-000001-14UGV6|ASN-2026-001|000001',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'invalid');

        // 1. Check in at Main Venue
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated();

        // 2. Check in at Activity A and Activity B using the SAME participant QR code
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activityA->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activityB->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertCreated();

        // 3. Activity C (not registered) is rejected
        $this->actingAs($admin)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activityC->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'not_registered');

        $this->assertDatabaseCount('attendances', 3);

        // Activity A monitoring shows only Activity A check-in (not Main Venue)
        $this->actingAs($admin)
            ->getJson(route('portal.activities.attendance', ['activity' => $activityA->code]))
            ->assertOk()
            ->assertJsonPath('summary.checkedIn', 1)
            ->assertJsonCount(1, 'participants');

        // Reports accurately distinguishes main venue vs activity check-ins
        $this->actingAs($admin)
            ->getJson(route('portal.reports'))
            ->assertOk()
            ->assertJsonPath('summary.mainVenueCheckedInCount', 1)
            ->assertJsonPath('summary.activityCheckedInCount', 2);
    }
}
