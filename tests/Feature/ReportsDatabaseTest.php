<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Club;
use App\Models\Participant;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_dashboard_aggregates_real_database_records_across_all_modules(): void
    {
        $admin = User::factory()->admin()->create();

        $activityA = Activity::factory()->create(['name' => 'Medical Mission']);
        $activityB = Activity::factory()->create(['name' => 'Tree Planting']);
        $clubA = Club::factory()->create(['name' => 'Manila Host Lions Club', 'council' => 'District Council A']);
        $clubB = Club::factory()->create(['name' => 'Quezon City Lions Club', 'council' => 'District Council B']);

        $approved = Participant::factory()->create([
            'full_name' => 'Maria Santos',
            'activity_id' => $activityA->id,
            'club_id' => $clubA->id,
            'payment_amount' => 1500,
            'payment_status' => PaymentStatus::Approved,
        ]);
        Participant::factory()->create([
            'full_name' => 'Jose Cruz',
            'activity_id' => $activityB->id,
            'club_id' => $clubB->id,
            'payment_amount' => 1500,
            'payment_status' => PaymentStatus::Pending,
        ]);
        Participant::factory()->create([
            'full_name' => 'Liza Gomez',
            'activity_id' => $activityA->id,
            'club_id' => $clubA->id,
            'payment_amount' => 1500,
            'payment_status' => PaymentStatus::Rejected,
        ]);

        Attendance::factory()->create([
            'participant_id' => $approved->id,
            'activity_id' => $activityA->id,
            'venue' => $activityA->venue,
            'scanned_by' => $admin->id,
        ]);

        $councilA = User::factory()->council()->create(['name' => 'Marco Reyes']);
        $councilB = User::factory()->council()->create(['name' => 'Liza Cruz']);

        TicketAllocation::factory()->create([
            'council_user_id' => $councilA->id,
            'council' => $councilA->name,
            'council_email' => $councilA->email,
            'start_number' => 1,
            'end_number' => 500,
            'quantity' => 500,
            'price_per_ticket' => 100,
            'total_amount' => 50000,
            'payment_status' => 'Paid',
        ]);
        TicketAllocation::factory()->create([
            'council_user_id' => $councilB->id,
            'council' => $councilB->name,
            'council_email' => $councilB->email,
            'start_number' => 501,
            'end_number' => 700,
            'quantity' => 200,
            'price_per_ticket' => 100,
            'total_amount' => 20000,
            'payment_status' => 'Unpaid',
        ]);

        // HTML page renders with embedded database payload
        $this->actingAs($admin)
            ->get(route('portal.reports'))
            ->assertOk()
            ->assertSee('Reports &amp; Analytics', false)
            ->assertSee('window.__PORTAL_REPORTS__', false)
            ->assertSee('Medical Mission')
            ->assertSee('Manila Host Lions Club');

        // JSON response verifies accurate figures across all modules
        $response = $this->actingAs($admin)->getJson(route('portal.reports'));

        $response->assertOk()
            ->assertJsonPath('summary.totalParticipants', 3)
            ->assertJsonPath('summary.approvedPayments', 1)
            ->assertJsonPath('summary.pendingPayments', 1)
            ->assertJsonPath('summary.rejectedPayments', 1)
            ->assertJsonPath('summary.collectedAmount', 1500)
            ->assertJsonPath('summary.ticketsDistributed', 500)
            ->assertJsonPath('summary.checkedInCount', 1)
            ->assertJsonCount(2, 'activities')
            ->assertJsonCount(2, 'clubs')
            ->assertJsonCount(3, 'participants')
            ->assertJsonCount(2, 'tickets.councilRanges')
            ->assertJsonFragment([
                'fullName' => 'Maria Santos',
                'activityName' => 'Medical Mission',
                'clubName' => 'Manila Host Lions Club',
                'attendanceStatus' => 'Present',
            ]);
    }

    public function test_reports_reflect_filter_parameters_and_live_database_updates(): void
    {
        $admin = User::factory()->admin()->create();
        $activityA = Activity::factory()->create(['name' => 'Sight Screening']);
        $activityB = Activity::factory()->create(['name' => 'Blood Drive']);
        $club = Club::factory()->create(['name' => 'Makati Lions Club']);

        $participant = Participant::factory()->create([
            'full_name' => 'Pedro Reyes',
            'activity_id' => $activityA->id,
            'club_id' => $club->id,
            'payment_amount' => 1500,
            'payment_status' => PaymentStatus::Pending,
        ]);
        Participant::factory()->create([
            'full_name' => 'Rosa Lim',
            'activity_id' => $activityB->id,
            'club_id' => $club->id,
            'payment_amount' => 1500,
            'payment_status' => PaymentStatus::Approved,
        ]);

        // Filter by activityA returns only Pedro Reyes
        $this->actingAs($admin)
            ->getJson(route('portal.reports', ['activity_id' => $activityA->id]))
            ->assertOk()
            ->assertJsonPath('summary.totalParticipants', 1)
            ->assertJsonPath('summary.approvedPayments', 0)
            ->assertJsonPath('summary.pendingPayments', 1)
            ->assertJsonPath('summary.collectedAmount', 0);

        // Approve Pedro Reyes and record his attendance
        $participant->update(['payment_status' => PaymentStatus::Approved]);
        Attendance::factory()->create([
            'participant_id' => $participant->id,
            'activity_id' => $activityA->id,
            'venue' => $activityA->venue,
            'scanned_by' => $admin->id,
        ]);

        // Re-fetching reports immediately reflects the updated database records
        $this->actingAs($admin)
            ->getJson(route('portal.reports', ['activity_id' => $activityA->id]))
            ->assertOk()
            ->assertJsonPath('summary.totalParticipants', 1)
            ->assertJsonPath('summary.approvedPayments', 1)
            ->assertJsonPath('summary.pendingPayments', 0)
            ->assertJsonPath('summary.collectedAmount', 1500)
            ->assertJsonPath('summary.checkedInCount', 1);
    }

    public function test_reports_are_restricted_to_admin_users(): void
    {
        $council = User::factory()->council()->create();

        $this->get(route('portal.reports'))
            ->assertRedirect(route('portal.login'));

        $this->actingAs($council)
            ->get(route('portal.reports'))
            ->assertForbidden();
    }
}
