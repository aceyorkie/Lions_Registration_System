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
            ->assertSee('id="raffle"', false)
            ->assertSee('raffle-prizes.jpg', false)
            ->assertSee('Buy your ticket now', false)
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
            ->assertSee('data-stepper-item="4"', false)
            ->assertSee('data-form-step="1"', false)
            ->assertSee('data-form-step="2"', false)
            ->assertSee('data-form-step="3"', false)
            ->assertSee('data-form-step="4"', false)
            ->assertSee('data-step-skip', false)
            ->assertSee('Continue to Activities')
            ->assertSee('Continue to Shirt Size')
            ->assertSee('Continue to Payment')
            ->assertSee('shirt-mockup-male.jpg', false)
            ->assertSee('shirt-mockup-female.jpg', false)
            ->assertSee('name="shirt_category"', false)
            ->assertSee('name="shirt_size"', false)
            ->assertSee('data-shirt-size-group="male"', false)
            ->assertSee('data-shirt-size-group="female"', false)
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

    public function test_activities_section_renders_left_and_right_arrow_navigation_instead_of_see_more(): void
    {
        Activity::factory()->count(4)->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('See More')
            ->assertDontSee('data-activities-toggle', false)
            ->assertSee('activities__carousel', false)
            ->assertSee('data-activities-prev', false)
            ->assertSee('data-activities-next', false)
            ->assertSee('activities__nav-btn--prev is-tablet-down', false);

        Activity::factory()->count(2)->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('See More')
            ->assertSee('data-activities-prev', false)
            ->assertSee('data-activities-next', false)
            ->assertDontSee('is-tablet-down', false)
            ->assertSee('01&ndash;04 / 06', false);
    }

    public function test_activity_cards_render_minimalist_numbered_layout_without_icons(): void
    {
        Activity::factory()->create([
            'name' => 'Pickleball Tournament',
            'venue' => 'Court B – Covered Gym',
            'schedule' => '2026-12-12 · 08:00 AM – 12:00 PM',
            'availability' => 'Limited Slots',
            'description' => 'Friendly mixed doubles charity tournament.',
        ]);

        Activity::factory()->create([
            'name' => 'Badminton',
            'venue' => 'Sports Hall',
            'schedule' => null,
            'starts_at' => null,
            'availability' => 'Open',
            'description' => 'Singles and doubles open matches.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="activity-card__number">01</span>', false)
            ->assertSee('class="activity-card__number">02</span>', false)
            ->assertSee('Court B – Covered Gym')
            ->assertSee('2026-12-12 · 08:00 AM – 12:00 PM')
            ->assertSee('Limited slots')
            ->assertSee('Select &amp; Register', false)
            ->assertSee('aria-label="Register for Pickleball Tournament"', false)
            ->assertDontSee('activity-card__icon', false)
            ->assertDontSee('activity-card__badge', false);
    }
}
