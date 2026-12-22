<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Club;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_all_sections(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('images/lions-logo.png', false)
            ->assertSee('Register Now')
            ->assertSee('id="about"', false)
            ->assertSee('id="highlights"', false)
            ->assertSee('id="activities"', false)
            ->assertSee('id="register"', false)
            ->assertSee('Submit Registration');
    }

    public function test_registration_form_contains_required_fields(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee('data-stepper-item="1"', false)
            ->assertSee('data-stepper-item="2"', false)
            ->assertSee('data-stepper-item="3"', false)
            ->assertSee('data-form-step="1"', false)
            ->assertSee('data-form-step="2"', false)
            ->assertSee('data-form-step="3"', false)
            ->assertSee('data-step-skip', false)
            ->assertSee('Continue to Activities')
            ->assertSee('Continue to Payment')
            ->assertSee('name="full_name"', false)
            ->assertSee('placeholder="Enter your full name"', false)
            ->assertSee('name="mobile_number"', false)
            ->assertSee('type="email"', false)
            ->assertSee('placeholder="Enter your email address"', false)
            ->assertSee('name="region"', false)
            ->assertSee('name="province"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="barangay"', false)
            ->assertSee('data-field="activities"', false)
            ->assertSee('name="club"', false)
            ->assertSee('name="terms"', false);
    }

    public function test_dropdowns_use_database_activities_and_clubs(): void
    {
        $activity = Activity::factory()->create([
            'slug' => 'custom-activity',
            'name' => 'Custom Activity',
            'description' => 'Test database activity',
        ]);
        Activity::factory()->disabled()->create([
            'slug' => 'hidden-activity',
            'name' => 'Hidden Activity',
        ]);
        $club = Club::factory()->create([
            'slug' => 'custom-club',
            'name' => 'Custom Club',
        ]);
        Club::factory()->inactive()->create([
            'slug' => 'hidden-club',
            'name' => 'Hidden Club',
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('name="activities[]"', false)
            ->assertSee('value="'.$activity->id.'"', false)
            ->assertSee('Custom Activity')
            ->assertDontSee('Hidden Activity')
            ->assertSee('<option value="'.$club->id.'">Custom Club</option>', false)
            ->assertDontSee('Hidden Club');
    }

    public function test_registration_form_includes_payment_instructions_and_proof_upload(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Payment Information')
            ->assertSee('Registration Fee')
            ->assertSee('XXXX-XXXX-XXXX')
            ->assertSee('payment-qr-placeholder.svg', false)
            ->assertSee('Enlarge QR Code')
            ->assertSee('Upload Proof of Payment')
            ->assertSee('name="payment_proof"', false)
            ->assertSee('accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"', false)
            ->assertSee('Browse File')
            ->assertSee('Pending Verification');
    }

    public function test_activities_section_shows_four_cards_initially_and_renders_see_more_when_more_exist(): void
    {
        Activity::factory()->count(4)->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('See More')
            ->assertDontSee('data-activity-extra', false);

        Activity::factory()->count(2)->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('See More')
            ->assertSee('data-activities-toggle', false)
            ->assertSee('data-activity-extra="true"', false);
    }
}
