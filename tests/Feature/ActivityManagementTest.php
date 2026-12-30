<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use App\Models\User;
use Database\Seeders\ActivitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_activities_table_with_database_records(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create([
            'code' => 'ACT-101',
            'name' => 'Medical Mission',
            'venue' => 'Main Convention Hall',
        ]);

        Participant::factory()->create([
            'activity_id' => $activity->id,
        ]);

        $response = $this->actingAs($admin)->get(route('portal.activities'));

        $response->assertOk()
            ->assertSee('Medical Mission')
            ->assertSee('Main Convention Hall')
            ->assertSee('ACT-101');
    }

    public function test_admin_can_create_activity_and_it_appears_on_landing_page_and_dropdown(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson(route('portal.activities.store'), [
            'name' => 'Community Vision Screening',
            'venue' => 'Civic Center Wing B',
            'schedule' => '2026-12-12 · 09:00 AM – 01:00 PM',
            'description' => 'Free eye checkups and eyeglasses distribution for local residents.',
            'availability' => 'Open',
            'status' => ActivityStatus::Active->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('activity.name', 'Community Vision Screening')
            ->assertJsonPath('activity.slug', 'community-vision-screening')
            ->assertJsonPath('activity.status', ActivityStatus::Active->value);

        $this->assertDatabaseHas('activities', [
            'name' => 'Community Vision Screening',
            'slug' => 'community-vision-screening',
            'venue' => 'Civic Center Wing B',
            'status' => ActivityStatus::Active->value,
        ]);

        $createdId = $response->json('activity.recordId');

        $landing = $this->get(route('home'));
        $landing->assertOk()
            ->assertSee('Community Vision Screening')
            ->assertSee('Free eye checkups and eyeglasses distribution for local residents.')
            ->assertSee('name="activities[]"', false)
            ->assertSee('value="'.$createdId.'"', false);
    }

    public function test_creating_activity_validates_required_and_valid_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson(route('portal.activities.store'), [
            'name' => '',
            'venue' => '',
            'description' => 'Hi',
            'availability' => 'InvalidOption',
            'status' => 'Archived',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'venue', 'description', 'availability', 'status']);
    }

    public function test_admin_can_edit_activity_and_updates_reflect_on_landing_page(): void
    {
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->create([
            'slug' => 'charity-walk',
            'name' => 'Charity Walk',
            'description' => 'Original charity walk description.',
        ]);

        $response = $this->actingAs($admin)->putJson(route('portal.activities.update', $activity), [
            'name' => 'Grand Charity Fun Run',
            'venue' => 'City Oval Track',
            'schedule' => '2026-12-12 · 06:00 AM',
            'description' => 'Updated 5K charity fun run for community outreach.',
            'availability' => 'Limited Slots',
            'status' => ActivityStatus::Active->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('activity.name', 'Grand Charity Fun Run')
            ->assertJsonPath('activity.availability', 'Limited Slots');

        $landing = $this->get(route('home'));
        $landing->assertOk()
            ->assertSee('Grand Charity Fun Run')
            ->assertSee('Updated 5K charity fun run for community outreach.')
            ->assertDontSee('Original charity walk description.');
    }

    public function test_disabling_activity_hides_it_from_landing_page_and_blocks_registration(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create(['slug' => 'club-a', 'name' => 'Club A']);
        $activity = Activity::factory()->create([
            'slug' => 'feeding-program',
            'name' => 'Feeding Program',
            'status' => ActivityStatus::Active,
        ]);

        // Disable activity
        $toggleResponse = $this->actingAs($admin)->patchJson(route('portal.activities.status', $activity));
        $toggleResponse->assertOk()
            ->assertJsonPath('activity.status', ActivityStatus::Disabled->value);

        // Must not appear on public landing page or registration dropdown
        $landing = $this->get(route('home'));
        $landing->assertOk()
            ->assertDontSee('Feeding Program');

        // Must be rejected if submitted directly to POST /register
        $regResponse = $this->postJson(route('registration.store'), [
            'full_name' => 'Juan Dela Cruz',
            'mobile_number' => '09171234567',
            'email' => 'juan@example.com',
            'region' => 'NCR (National Capital Region)',
            'province' => 'Metro Manila',
            'city' => 'City of Makati',
            'activity' => $activity->id,
            'club' => $club->id,
            'shirt_category' => 'male',
            'shirt_size' => 'L',
            'payment_proof' => UploadedFile::fake()->image('receipt.png'),
            'terms' => '1',
        ]);

        $regResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['activities.0']);

        // Re-enable activity -> visible again
        $this->actingAs($admin)->patchJson(route('portal.activities.status', $activity))
            ->assertOk()
            ->assertJsonPath('activity.status', ActivityStatus::Active->value);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Feeding Program');
    }

    public function test_admin_can_delete_activity_and_deleted_activity_cannot_be_registered(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create(['slug' => 'club-a', 'name' => 'Club A']);
        $activity = Activity::factory()->create([
            'slug' => 'youth-forum',
            'name' => 'Youth Leadership Forum',
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('portal.activities.destroy', $activity))
            ->assertOk();

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Youth Leadership Forum');

        $this->postJson(route('registration.store'), [
            'full_name' => 'Maria Santos',
            'mobile_number' => '09181234567',
            'email' => 'maria@example.com',
            'region' => 'NCR (National Capital Region)',
            'province' => 'Metro Manila',
            'city' => 'City of Manila',
            'activity' => $activity->id,
            'club' => $club->id,
            'shirt_category' => 'male',
            'shirt_size' => 'L',
            'payment_proof' => UploadedFile::fake()->image('receipt.png'),
            'terms' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['activities.0']);
    }

    public function test_council_and_guests_cannot_manage_activities(): void
    {
        $council = User::factory()->council()->create();
        $activity = Activity::factory()->create();

        $payload = [
            'name' => 'Unauthorized Activity',
            'venue' => 'Hall Z',
            'description' => 'Should not be saved by non-admins.',
            'availability' => 'Open',
            'status' => ActivityStatus::Active->value,
        ];

        $this->postJson(route('portal.activities.store'), $payload)->assertUnauthorized();

        $this->actingAs($council)->postJson(route('portal.activities.store'), $payload)->assertForbidden();
        $this->actingAs($council)->putJson(route('portal.activities.update', $activity), $payload)->assertForbidden();
        $this->actingAs($council)->patchJson(route('portal.activities.status', $activity))->assertForbidden();
        $this->actingAs($council)->deleteJson(route('portal.activities.destroy', $activity))->assertForbidden();

        $this->assertDatabaseMissing('activities', ['name' => 'Unauthorized Activity']);
    }

    public function test_activity_seeder_is_idempotent(): void
    {
        $this->seed(ActivitySeeder::class);
        $this->seed(ActivitySeeder::class);

        $this->assertDatabaseCount('activities', 4);
    }
}
