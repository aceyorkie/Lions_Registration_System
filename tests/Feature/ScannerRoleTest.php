<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\ClubStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Club;
use App\Models\Participant;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScannerRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function scannerRestrictedPageRoutesProvider(): array
    {
        return [
            'participants' => ['portal.participants', []],
            'payment verification' => ['portal.participants.verification', []],
            'main venue scanner' => ['portal.scanner.main-venue', []],
            'activities' => ['portal.activities', []],
            'activity attendance' => ['portal.activities.attendance', ['activity' => 'ACT-001']],
            'clubs' => ['portal.clubs', []],
            'tickets' => ['portal.tickets', []],
            'reports' => ['portal.reports', []],
            'settings' => ['portal.settings', []],
        ];
    }

    public function test_scanner_user_logs_in_and_redirects_directly_to_qr_scanner(): void
    {
        $activity = Activity::factory()->create(['name' => 'Medical Mission']);
        $scanner = User::factory()->scanner($activity)->create([
            'name' => 'Marco Scanner',
            'email' => 'scanner@lionsclub.org',
            'password' => 'scanner-pass-123',
        ]);

        $response = $this->post(route('portal.login.store'), [
            'email' => 'scanner@lionsclub.org',
            'password' => 'scanner-pass-123',
        ]);

        $response->assertRedirect(route('portal.scanner'));
        $this->assertAuthenticatedAs($scanner);

        $this->get(route('portal.dashboard'))->assertRedirect(route('portal.scanner'));
        $this->get(route('portal.login'))->assertRedirect(route('portal.scanner'));
    }

    public function test_scanner_interface_auto_loads_only_assigned_activity_and_hides_other_modules(): void
    {
        $assignedActivity = Activity::factory()->create([
            'name' => 'Medical Mission',
            'venue' => 'Hall A – Medical Wing',
        ]);
        $otherActivity = Activity::factory()->create([
            'name' => 'Secret Golf Tournament',
            'venue' => 'Country Club Fairway',
        ]);

        $scanner = User::factory()->scanner($assignedActivity)->create([
            'name' => 'Marco Scanner',
        ]);

        $assignedParticipant = Participant::factory()->approved()->create([
            'full_name' => 'Assigned Attendee',
            'activity_id' => $assignedActivity->id,
        ]);
        $otherParticipant = Participant::factory()->approved()->create([
            'full_name' => 'Other Activity Attendee',
            'activity_id' => $otherActivity->id,
        ]);

        Attendance::factory()->create([
            'participant_id' => $assignedParticipant->id,
            'activity_id' => $assignedActivity->id,
            'venue' => $assignedActivity->venue,
        ]);
        Attendance::factory()->create([
            'participant_id' => $otherParticipant->id,
            'activity_id' => $otherActivity->id,
            'venue' => $otherActivity->venue,
        ]);

        $response = $this->actingAs($scanner)->get(route('portal.scanner'));

        $response->assertOk()
            ->assertSee('data-portal-role="scanner"', false)
            ->assertSee('QR Code Scanner')
            ->assertSee('Assigned Activity')
            ->assertSee('Medical Mission')
            ->assertSee('Hall A – Medical Wing')
            ->assertSee('Scanner · Medical Mission')
            ->assertSee('Assigned Attendee')
            ->assertSee('Log Out')
            ->assertDontSee('Secret Golf Tournament')
            ->assertDontSee('Country Club Fairway')
            ->assertDontSee('Other Activity Attendee')
            ->assertDontSee('id="btn-back-to-activities"', false)
            ->assertDontSee('Main Check-in')
            ->assertDontSee('data-sidebar-group="participants"', false)
            ->assertDontSee('href="'.route('portal.participants').'"', false)
            ->assertDontSee('href="'.route('portal.activities').'"', false)
            ->assertDontSee('href="'.route('portal.clubs').'"', false)
            ->assertDontSee('href="'.route('portal.tickets').'"', false)
            ->assertDontSee('href="'.route('portal.reports').'"', false)
            ->assertDontSee('href="'.route('portal.settings').'"', false)
            ->assertDontSee('data-popover="notifications"', false);
    }

    public function test_scanner_can_only_scan_for_assigned_activity_and_enforces_backend_security(): void
    {
        $assignedActivity = Activity::factory()->create([
            'name' => 'Medical Mission',
            'venue' => 'Hall A',
        ]);
        $otherActivity = Activity::factory()->create([
            'name' => 'Fun Run',
            'venue' => 'Track B',
        ]);
        $club = Club::factory()->create(['name' => 'Makati Host Lions Club']);

        $scanner = User::factory()->scanner($assignedActivity)->create(['name' => 'Marco Scanner']);

        $eligibleParticipant = Participant::factory()->approved()->create([
            'full_name' => 'Juan Dela Cruz',
            'activity_id' => $assignedActivity->id,
            'club_id' => $club->id,
        ]);
        $otherActivityParticipant = Participant::factory()->approved()->create([
            'full_name' => 'Maria Other Activity',
            'activity_id' => $otherActivity->id,
            'club_id' => $club->id,
        ]);
        $pendingParticipant = Participant::factory()->create([
            'activity_id' => $assignedActivity->id,
            'payment_status' => PaymentStatus::Pending,
            'qr_token' => 'LCQR-PEND-1111-2222',
        ]);

        // 1. Verify participant registered for assigned activity -> eligible
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $eligibleParticipant->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'eligible')
            ->assertJsonPath('participant.fullName', 'Juan Dela Cruz')
            ->assertJsonPath('participant.clubName', 'Makati Host Lions Club');

        // 2. Check-in for assigned activity -> succeeds and records scanned_by
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $eligibleParticipant->qr_token,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('attendance.participantName', 'Juan Dela Cruz')
            ->assertJsonPath('attendance.activityName', 'Medical Mission')
            ->assertJsonPath('attendance.staffName', 'Marco Scanner');

        $this->assertDatabaseHas('attendances', [
            'participant_id' => $eligibleParticipant->id,
            'activity_id' => $assignedActivity->id,
            'scanned_by' => $scanner->id,
            'status' => 'Checked In',
        ]);

        // 3. Duplicate check-in for assigned activity -> blocked with 409 Conflict
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $eligibleParticipant->qr_token,
            ])
            ->assertConflict()
            ->assertJsonPath('status', 'already_checked_in');

        // 4. Participant registered ONLY for a different activity -> rejected (422 not_registered)
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $otherActivityParticipant->qr_token,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'not_registered');

        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $otherActivityParticipant->qr_token,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'not_registered');

        // 5. Pending payment participant -> rejected (422 payment_not_approved)
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $assignedActivity->id,
                'qr_token' => $pendingParticipant->qr_token,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'payment_not_approved');

        // 6. TAMPERING ATTEMPT: Scanner passes another activity_id -> 403 Forbidden
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $otherActivity->id,
                'qr_token' => $otherActivityParticipant->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $otherActivity->id,
                'qr_token' => $otherActivityParticipant->qr_token,
            ])
            ->assertForbidden();

        // 7. TAMPERING ATTEMPT: Scanner attempts Main Venue mode -> 403 Forbidden
        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $eligibleParticipant->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $eligibleParticipant->qr_token,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_unassigned_scanner_account_cannot_scan_until_admin_assigns_activity(): void
    {
        $activity = Activity::factory()->create();
        $participant = Participant::factory()->approved()->create(['activity_id' => $activity->id]);
        $scanner = User::factory()->scanner()->state(['assigned_activity_id' => null])->create();

        $this->actingAs($scanner)
            ->get(route('portal.scanner'))
            ->assertOk()
            ->assertSee('No Activity Assigned');

        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.verify'), [
                'activity_id' => $activity->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($scanner)
            ->postJson(route('portal.scanner.check-in'), [
                'activity_id' => $activity->id,
                'qr_token' => $participant->qr_token,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    #[DataProvider('scannerRestrictedPageRoutesProvider')]
    public function test_scanner_is_blocked_from_all_other_portal_pages_by_direct_url(string $routeName, array $params): void
    {
        $scanner = User::factory()->scanner()->create();

        if ($routeName === 'portal.activities.attendance' && isset($params['activity'])) {
            Activity::factory()->create(['code' => $params['activity']]);
        }

        $this->actingAs($scanner)
            ->get(route($routeName, $params))
            ->assertForbidden()
            ->assertSee('Scanner accounts are restricted to scanning attendance for their assigned activity only.');
    }

    public function test_scanner_is_blocked_from_all_non_scanner_api_and_mutation_endpoints(): void
    {
        $activity = Activity::factory()->create(['code' => 'ACT-SEC']);
        $scanner = User::factory()->scanner($activity)->create();
        $council = User::factory()->council()->create();
        $club = Club::factory()->create();
        $participant = Participant::factory()->create([
            'activity_id' => $activity->id,
            'club_id' => $club->id,
        ]);
        $allocation = TicketAllocation::factory()->create([
            'council_user_id' => $council->id,
            'council' => $council->name,
        ]);

        // Notifications
        $this->actingAs($scanner)->getJson(route('portal.notifications.index'))->assertForbidden();
        $this->actingAs($scanner)->postJson(route('portal.notifications.mark-all-read'))->assertForbidden();

        // Participants
        $this->actingAs($scanner)->getJson(route('portal.participants'))->assertForbidden();
        $this->actingAs($scanner)->patchJson(route('portal.participants.payment-status', $participant), [
            'status' => PaymentStatus::Approved->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.participants.update', $participant), [
            'full_name' => 'Tampered Name',
        ])->assertForbidden();
        $this->actingAs($scanner)->postJson(route('portal.participants.resend-email', $participant))->assertForbidden();
        $this->actingAs($scanner)->get(route('portal.participants.payment-proof', $participant))->assertForbidden();

        // Activities
        $this->actingAs($scanner)->postJson(route('portal.activities.store'), [
            'name' => 'Unauthorized Activity',
            'venue' => 'Hall Z',
            'description' => 'Should be forbidden.',
            'availability' => 'Open',
            'status' => ActivityStatus::Active->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.activities.update', $activity), [
            'name' => 'Updated',
            'venue' => 'Hall Z',
            'description' => 'Should be forbidden.',
            'availability' => 'Open',
            'status' => ActivityStatus::Active->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->patchJson(route('portal.activities.status', $activity))->assertForbidden();
        $this->actingAs($scanner)->deleteJson(route('portal.activities.destroy', $activity))->assertForbidden();

        // Clubs
        $this->actingAs($scanner)->postJson(route('portal.clubs.store'), [
            'name' => 'Unauthorized Club',
            'status' => ClubStatus::Active->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.clubs.update', $club), [
            'name' => 'Tampered Club',
            'status' => ClubStatus::Active->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->patchJson(route('portal.clubs.status', $club))->assertForbidden();
        $this->actingAs($scanner)->deleteJson(route('portal.clubs.destroy', $club))->assertForbidden();

        // Tickets
        $this->actingAs($scanner)->postJson(route('portal.tickets.allocations.store'), [
            'council' => $council->name,
            'start_number' => 1,
            'end_number' => 10,
        ])->assertForbidden();
        $this->actingAs($scanner)->postJson(route('portal.tickets.allocations.approve', $allocation))->assertForbidden();
        $this->actingAs($scanner)->postJson(route('portal.tickets.allocations.reject', $allocation), [
            'reason' => 'Unauthorized',
        ])->assertForbidden();
        $this->actingAs($scanner)->get(route('portal.tickets.allocations.proof', $allocation))->assertForbidden();

        // Reports & Settings
        $this->actingAs($scanner)->getJson(route('portal.reports'))->assertForbidden();
        $this->actingAs($scanner)->postJson(route('portal.settings.users.store'), [
            'name' => 'Rogue User',
            'email' => 'rogue@example.com',
            'password' => 'Password123!',
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.settings.pricing.update'), [
            'registration_fee' => 1,
            'raffle_ticket_price' => 1,
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.settings.legal.update'), [
            'registration_terms' => 'Tampered',
            'privacy_policy' => 'Tampered',
        ])->assertForbidden();
        $this->actingAs($scanner)->putJson(route('portal.settings.event.update'), [
            'event_name' => 'Tampered Event',
        ])->assertForbidden();
    }

    public function test_admin_can_assign_and_update_scanner_activity_and_retains_full_scanner_access(): void
    {
        $admin = User::factory()->admin()->create();
        $activityA = Activity::factory()->create(['name' => 'Medical Mission', 'venue' => 'Hall A']);
        $activityB = Activity::factory()->create(['name' => 'Pickleball Cup', 'venue' => 'Court B']);
        $participantA = Participant::factory()->approved()->create(['activity_id' => $activityA->id]);
        $participantB = Participant::factory()->approved()->create(['activity_id' => $activityB->id]);

        // Creating a Scanner without assigned_activity_id fails validation
        $this->actingAs($admin)->postJson(route('portal.settings.users.store'), [
            'name' => 'Incomplete Scanner',
            'email' => 'incomplete.scanner@lionsclub.org',
            'password' => 'ScannerPass123!',
            'role' => UserRole::Scanner->value,
            'status' => UserStatus::Active->value,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['assigned_activity_id']);

        // Creating a Scanner with a valid activity succeeds
        $createRes = $this->actingAs($admin)->postJson(route('portal.settings.users.store'), [
            'name' => 'Gate 1 Scanner',
            'email' => 'gate1.scanner@lionsclub.org',
            'password' => 'ScannerPass123!',
            'role' => UserRole::Scanner->value,
            'status' => UserStatus::Active->value,
            'assigned_activity_id' => $activityA->id,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('user.role', UserRole::Scanner->value)
            ->assertJsonPath('user.roleLabel', 'Scanner')
            ->assertJsonPath('user.assignedActivityId', $activityA->id)
            ->assertJsonPath('user.assignedActivityName', 'Medical Mission')
            ->assertJsonPath('user.council', '')
            ->assertJsonPath('user.status', UserStatus::Active->value);

        $scannerUser = User::query()->where('email', 'gate1.scanner@lionsclub.org')->firstOrFail();
        $this->assertSame($activityA->id, $scannerUser->assigned_activity_id);

        // Admin can edit and reassign the Scanner to Activity B
        $this->actingAs($admin)->putJson(route('portal.settings.users.update', $scannerUser), [
            'name' => 'Court B Scanner',
            'email' => 'gate1.scanner@lionsclub.org',
            'role' => UserRole::Scanner->value,
            'status' => UserStatus::Active->value,
            'assigned_activity_id' => $activityB->id,
        ])->assertOk()
            ->assertJsonPath('user.assignedActivityId', $activityB->id)
            ->assertJsonPath('user.assignedActivityName', 'Pickleball Cup');

        $this->assertSame($activityB->id, $scannerUser->fresh()->assigned_activity_id);

        // Reassigned scanner is now blocked from Activity A and authorized for Activity B
        $this->actingAs($scannerUser->fresh())
            ->postJson(route('portal.scanner.verify'), [
                'activity_id' => $activityA->id,
                'qr_token' => $participantA->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($scannerUser->fresh())
            ->postJson(route('portal.scanner.verify'), [
                'activity_id' => $activityB->id,
                'qr_token' => $participantB->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'eligible');

        // Switching the user back to Council clears assigned_activity_id
        $this->actingAs($admin)->putJson(route('portal.settings.users.update', $scannerUser), [
            'name' => 'Promoted Council User',
            'email' => 'gate1.scanner@lionsclub.org',
            'role' => UserRole::Council->value,
            'status' => UserStatus::Active->value,
            'council' => 'District Council A',
        ])->assertOk()
            ->assertJsonPath('user.role', UserRole::Council->value)
            ->assertJsonPath('user.assignedActivityId', null);

        $this->assertNull($scannerUser->fresh()->assigned_activity_id);

        // Settings UI includes Assign Activity dropdown and activities payload
        $this->actingAs($admin)
            ->get(route('portal.settings'))
            ->assertOk()
            ->assertSee('id="su-activity-field"', false)
            ->assertSee('id="su-activity"', false)
            ->assertSee('Medical Mission')
            ->assertSee('Pickleball Cup');

        // Admin retains full access to ALL activities and Main Venue check-in
        $this->actingAs($admin)->get(route('portal.scanner'))->assertOk();
        $this->actingAs($admin)->get(route('portal.scanner.main-venue'))->assertOk();
        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'attendance_type' => Attendance::TYPE_ACTIVITY,
            'activity_id' => $activityA->id,
            'qr_token' => $participantA->qr_token,
        ])->assertCreated();
        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'attendance_type' => Attendance::TYPE_ACTIVITY,
            'activity_id' => $activityB->id,
            'qr_token' => $participantB->qr_token,
        ])->assertCreated();
        $this->actingAs($admin)->postJson(route('portal.scanner.check-in'), [
            'attendance_type' => Attendance::TYPE_MAIN_VENUE,
            'qr_token' => $participantA->qr_token,
        ])->assertCreated();
    }

    public function test_admin_can_assign_main_venue_check_in_to_scanner_and_backend_enforces_scope(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create(['name' => 'Secret Fun Run', 'venue' => 'City Oval']);
        $approvedNoActivity = Participant::factory()->approved()->create([
            'full_name' => 'Main Door Attendee',
            'activity_id' => null,
        ]);
        $approvedWithActivity = Participant::factory()->approved()->create([
            'full_name' => 'Activity Attendee',
            'activity_id' => $activity->id,
        ]);
        $pendingParticipant = Participant::factory()->create([
            'activity_id' => null,
            'payment_status' => PaymentStatus::Pending,
            'qr_token' => 'LCQR-MVPN-1111-2222',
        ]);

        // Admin creates a Scanner assigned to Main Venue General Check-in
        $createRes = $this->actingAs($admin)->postJson(route('portal.settings.users.store'), [
            'name' => 'Main Entrance Scanner',
            'email' => 'main.door@lionsclub.org',
            'password' => 'MainDoorPass123!',
            'role' => UserRole::Scanner->value,
            'status' => UserStatus::Active->value,
            'assigned_activity_id' => Attendance::TYPE_MAIN_VENUE,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('user.role', UserRole::Scanner->value)
            ->assertJsonPath('user.scannerScope', Attendance::TYPE_MAIN_VENUE)
            ->assertJsonPath('user.scannerAssignmentValue', Attendance::TYPE_MAIN_VENUE)
            ->assertJsonPath('user.assignedActivityId', null)
            ->assertJsonPath('user.assignedActivityName', 'Main Venue General Check-in');

        $mainScanner = User::query()->where('email', 'main.door@lionsclub.org')->firstOrFail();
        $this->assertTrue($mainScanner->isMainVenueScanner());

        // Scanner lands on /scanner auto-loaded in Main Venue mode without exposing other activities
        $this->actingAs($mainScanner)
            ->get(route('portal.scanner'))
            ->assertOk()
            ->assertSee('Main Venue General Check-in')
            ->assertSee('Assigned Check-in')
            ->assertSee('Scanner · Main Venue General Check-in')
            ->assertDontSee('Secret Fun Run')
            ->assertDontSee('id="btn-back-to-activities"', false);

        // Can verify & check in approved participant (even with no activity selected) at Main Venue
        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $approvedNoActivity->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'eligible')
            ->assertJsonPath('participant.fullName', 'Main Door Attendee');

        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $approvedNoActivity->qr_token,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('attendance.attendanceType', Attendance::TYPE_MAIN_VENUE)
            ->assertJsonPath('attendance.staffName', 'Main Entrance Scanner');

        // Duplicate Main Venue check-in is blocked with 409 Conflict
        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $approvedNoActivity->qr_token,
            ])
            ->assertConflict()
            ->assertJsonPath('status', 'already_checked_in');

        // Unapproved payment is rejected with 422
        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $pendingParticipant->qr_token,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'payment_not_approved');

        // TAMPERING: Main Venue Scanner attempting to scan a specific activity -> 403 Forbidden
        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activity->id,
                'qr_token' => $approvedWithActivity->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($mainScanner)
            ->postJson(route('portal.scanner.check-in'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activity->id,
                'qr_token' => $approvedWithActivity->qr_token,
            ])
            ->assertForbidden();

        // Admin can reassign the Main Venue Scanner to a specific Activity
        $this->actingAs($admin)->putJson(route('portal.settings.users.update', $mainScanner), [
            'name' => 'Reassigned Fun Run Scanner',
            'email' => 'main.door@lionsclub.org',
            'role' => UserRole::Scanner->value,
            'status' => UserStatus::Active->value,
            'assigned_activity_id' => $activity->id,
        ])->assertOk()
            ->assertJsonPath('user.scannerScope', Attendance::TYPE_ACTIVITY)
            ->assertJsonPath('user.assignedActivityId', $activity->id)
            ->assertJsonPath('user.assignedActivityName', 'Secret Fun Run');

        // After reassignment, Main Venue scanning is now forbidden and Activity scanning is allowed
        $this->actingAs($mainScanner->fresh())
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_MAIN_VENUE,
                'qr_token' => $approvedWithActivity->qr_token,
            ])
            ->assertForbidden();

        $this->actingAs($mainScanner->fresh())
            ->postJson(route('portal.scanner.verify'), [
                'attendance_type' => Attendance::TYPE_ACTIVITY,
                'activity_id' => $activity->id,
                'qr_token' => $approvedWithActivity->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'eligible');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_council_remains_forbidden_from_scanner_routes(): void
    {
        $council = User::factory()->council()->create();

        $this->actingAs($council)->get(route('portal.scanner'))->assertForbidden();
        $this->actingAs($council)->get(route('portal.scanner.main-venue'))->assertForbidden();
    }
}
