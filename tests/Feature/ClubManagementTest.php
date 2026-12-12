<?php

namespace Tests\Feature;

use App\Enums\ClubStatus;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Models\User;
use Database\Seeders\ClubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClubManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_admin_and_council_can_view_clubs_from_database(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create();
        $club = Club::factory()->create([
            'code' => 'CLB-101',
            'name' => 'Makati Host Lions Club',
            'council' => 'District Council A',
        ]);

        Participant::factory()->create([
            'club_id' => $club->id,
        ]);

        $this->actingAs($admin)
            ->get(route('portal.clubs'))
            ->assertOk()
            ->assertSee('Makati Host Lions Club')
            ->assertSee('CLB-101');

        $this->actingAs($council)
            ->get(route('portal.clubs'))
            ->assertOk()
            ->assertSee('Makati Host Lions Club')
            ->assertSee('CLB-101');
    }

    public function test_admin_and_council_can_create_clubs_and_they_appear_on_landing_page_and_dropdown(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council('District Council B')->create();

        $adminResponse = $this->actingAs($admin)->postJson(route('portal.clubs.store'), [
            'name' => 'Manila Bay Lions Club',
            'description' => 'Service chapter along Manila Bay.',
            'council' => 'District Council A',
            'status' => ClubStatus::Active->value,
        ]);

        $adminResponse->assertCreated()
            ->assertJsonPath('club.name', 'Manila Bay Lions Club')
            ->assertJsonPath('club.slug', 'manila-bay-lions-club');

        $councilResponse = $this->actingAs($council)->postJson(route('portal.clubs.store'), [
            'name' => 'Quezon City Central Lions Club',
            'description' => 'Community outreach chapter.',
            'council' => 'District Council B',
            'status' => ClubStatus::Active->value,
        ]);

        $councilResponse->assertCreated()
            ->assertJsonPath('club.name', 'Quezon City Central Lions Club')
            ->assertJsonPath('club.slug', 'quezon-city-central-lions-club');

        $adminClubId = $adminResponse->json('club.recordId');
        $councilClubId = $councilResponse->json('club.recordId');

        $landing = $this->get(route('home'));
        $landing->assertOk()
            ->assertSee('Manila Bay Lions Club')
            ->assertSee('Quezon City Central Lions Club')
            ->assertSee('<option value="'.$adminClubId.'">Manila Bay Lions Club</option>', false)
            ->assertSee('<option value="'.$councilClubId.'">Quezon City Central Lions Club</option>', false);
    }

    public function test_creating_club_prevents_incomplete_or_duplicate_records(): void
    {
        $admin = User::factory()->admin()->create();
        Club::factory()->create(['name' => 'Existing Lions Club']);

        $emptyResponse = $this->actingAs($admin)->postJson(route('portal.clubs.store'), [
            'name' => '',
            'status' => 'Unknown',
        ]);
        $emptyResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'status']);

        $duplicateResponse = $this->actingAs($admin)->postJson(route('portal.clubs.store'), [
            'name' => 'Existing Lions Club',
            'status' => ClubStatus::Active->value,
        ]);
        $duplicateResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_council_can_edit_club_and_updates_reflect_on_landing_page(): void
    {
        $council = User::factory()->council()->create();
        $club = Club::factory()->create([
            'slug' => 'club-alpha',
            'name' => 'Club Alpha',
        ]);

        $response = $this->actingAs($council)->putJson(route('portal.clubs.update', $club), [
            'name' => 'Club Alpha Premier',
            'description' => 'Updated club overview.',
            'council' => 'District Council A',
            'status' => ClubStatus::Active->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('club.name', 'Club Alpha Premier');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Club Alpha Premier')
            ->assertSee('<option value="'.$club->id.'">Club Alpha Premier</option>', false);
    }

    public function test_deactivating_club_hides_it_from_landing_page_and_blocks_registration(): void
    {
        Storage::fake('local');
        $council = User::factory()->council()->create();
        $activity = Activity::factory()->create(['slug' => 'activity-a', 'name' => 'Activity A']);
        $club = Club::factory()->create([
            'slug' => 'pasig-lions',
            'name' => 'Pasig Lions Club',
            'status' => ClubStatus::Active,
        ]);

        $this->actingAs($council)
            ->patchJson(route('portal.clubs.status', $club))
            ->assertOk()
            ->assertJsonPath('club.status', ClubStatus::Inactive->value);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pasig Lions Club');

        $this->postJson(route('registration.store'), [
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'address' => '142 Rizal Avenue, Sample City',
            'activity' => $activity->id,
            'club' => $club->id,
            'payment_proof' => UploadedFile::fake()->image('receipt.png'),
            'terms' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['club']);

        // Re-activate -> visible again
        $this->actingAs($council)
            ->patchJson(route('portal.clubs.status', $club))
            ->assertOk()
            ->assertJsonPath('club.status', ClubStatus::Active->value);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pasig Lions Club');
    }

    public function test_admin_and_council_can_delete_club_and_deleted_club_cannot_be_registered(): void
    {
        Storage::fake('local');
        $council = User::factory()->council()->create();
        $activity = Activity::factory()->create(['slug' => 'activity-a', 'name' => 'Activity A']);
        $club = Club::factory()->create([
            'slug' => 'temp-club',
            'name' => 'Temporary Lions Club',
        ]);

        $this->actingAs($council)
            ->deleteJson(route('portal.clubs.destroy', $club))
            ->assertOk();

        $this->assertDatabaseMissing('clubs', ['id' => $club->id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Temporary Lions Club');

        $this->postJson(route('registration.store'), [
            'full_name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'address' => '88 Bonifacio St, North District',
            'activity' => $activity->id,
            'club' => $club->id,
            'payment_proof' => UploadedFile::fake()->image('receipt.png'),
            'terms' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['club']);
    }

    public function test_guests_cannot_manage_clubs(): void
    {
        $club = Club::factory()->create();

        $this->postJson(route('portal.clubs.store'), ['name' => 'Guest Club', 'status' => 'Active'])->assertUnauthorized();
        $this->putJson(route('portal.clubs.update', $club), ['name' => 'Guest Club', 'status' => 'Active'])->assertUnauthorized();
        $this->patchJson(route('portal.clubs.status', $club))->assertUnauthorized();
        $this->deleteJson(route('portal.clubs.destroy', $club))->assertUnauthorized();
    }

    public function test_club_seeder_is_idempotent(): void
    {
        $this->seed(ClubSeeder::class);
        $this->seed(ClubSeeder::class);

        $this->assertDatabaseCount('clubs', 5);
    }
}
