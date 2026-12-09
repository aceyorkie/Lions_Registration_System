<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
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

        $response->assertSee('name="full_name"', false)
            ->assertSee('placeholder="Enter your full name"', false)
            ->assertSee('type="email"', false)
            ->assertSee('placeholder="Enter your email address"', false)
            ->assertSee('placeholder="Enter your complete address"', false)
            ->assertSee('name="activity"', false)
            ->assertSee('name="club"', false)
            ->assertSee('name="terms"', false);
    }

    public function test_dropdowns_use_configured_placeholder_options(): void
    {
        config()->set('event.activities', [
            ['value' => 'custom-activity', 'name' => 'Custom Activity', 'icon' => 'leaf', 'description' => 'Test'],
        ]);
        config()->set('event.clubs', [
            ['value' => 'custom-club', 'name' => 'Custom Club'],
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('<option value="custom-activity">Custom Activity</option>', false)
            ->assertSee('<option value="custom-club">Custom Club</option>', false);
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
}
