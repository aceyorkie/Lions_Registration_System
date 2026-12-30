<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Club;
use App\Models\Participant;
use App\Models\PaymentBankAccount;
use App\Models\TicketAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_and_modify_settings(): void
    {
        $council = User::factory()->council()->create();

        $this->get(route('portal.settings'))->assertRedirect(route('portal.login'));

        $this->actingAs($council)->get(route('portal.settings'))->assertForbidden();
        $this->actingAs($council)->postJson(route('portal.settings.users.store'), [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'Password123!',
            'role' => 'council',
            'status' => 'active',
            'council' => 'District Council A',
        ])->assertForbidden();
        $this->actingAs($council)->putJson(route('portal.settings.pricing.update'), [
            'registration_fee' => 2000,
            'raffle_ticket_price' => 150,
        ])->assertForbidden();
        $this->actingAs($council)->putJson(route('portal.settings.legal.update'), [
            'registration_terms' => 'Updated registration terms content.',
            'privacy_policy' => 'Updated privacy policy content.',
        ])->assertForbidden();
        $this->actingAs($council)->putJson(route('portal.settings.event.update'), [
            'event_name' => 'Blocked Event',
        ])->assertForbidden();
        $this->actingAs($council)->postJson(route('portal.settings.bank-accounts.store'), [
            'bank_name' => 'BDO',
            'account_name' => 'Lions',
            'account_number' => '1234-5678',
        ])->assertForbidden();
    }

    public function test_admin_can_add_edit_and_toggle_portal_users_without_locking_self_out(): void
    {
        $admin = User::factory()->admin()->create();

        $createRes = $this->actingAs($admin)->postJson(route('portal.settings.users.store'), [
            'name' => 'District Council D Lead',
            'email' => 'council.d@lionsclub.org',
            'password' => 'CouncilPass123!',
            'role' => UserRole::Council->value,
            'status' => UserStatus::Active->value,
            'council' => 'District Council D',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('user.role', 'council')
            ->assertJsonPath('user.council', 'District Council D')
            ->assertJsonPath('user.status', 'active');

        $createdUser = User::query()->where('email', 'council.d@lionsclub.org')->firstOrFail();

        $this->actingAs($admin)->putJson(route('portal.settings.users.update', $createdUser), [
            'name' => 'Elena Admin Lead',
            'email' => 'council.d@lionsclub.org',
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
        ])->assertOk()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.council', '');

        $this->actingAs($admin)
            ->patchJson(route('portal.settings.users.status', $createdUser))
            ->assertOk()
            ->assertJsonPath('user.status', 'inactive');

        // Admin cannot deactivate or demote their own account
        $this->actingAs($admin)
            ->patchJson(route('portal.settings.users.status', $admin))
            ->assertUnprocessable();

        $this->actingAs($admin)->putJson(route('portal.settings.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::Council->value,
            'status' => UserStatus::Active->value,
            'council' => 'District Council A',
        ])->assertUnprocessable()->assertJsonValidationErrors(['role']);
    }

    public function test_pricing_updates_apply_to_new_transactions_while_preserving_historical_amounts(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $club = Club::factory()->create(['name' => 'Makati Lions Club']);

        $historicalParticipant = Participant::factory()->create([
            'club_id' => $club->id,
            'payment_amount' => 1500.00,
        ]);

        $historicalAllocation = TicketAllocation::query()->create([
            'allocation_code' => 'CAL-001',
            'payment_token' => 'TKP-ALLOC-HIST1',
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 10,
            'quantity' => 10,
            'price_per_ticket' => 100.00,
            'total_amount' => 1000.00,
            'payment_status' => 'Unpaid',
        ]);

        $this->actingAs($admin)->putJson(route('portal.settings.pricing.update'), [
            'registration_fee' => 2250.00,
            'registration_fee_note' => 'Convention Delegate Rate',
            'raffle_ticket_price' => 150.00,
        ])->assertOk()
            ->assertJsonPath('pricing.registrationFeeFormatted', '₱2,250.00')
            ->assertJsonPath('pricing.raffleTicketPrice', 150);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('₱2,250.00')
            ->assertSee('Convention Delegate Rate');

        $this->postJson(route('registration.store'), [
            'full_name' => 'New Delegate',
            'mobile_number' => '09171234567',
            'email' => 'new.delegate@example.com',
            'region' => 'NCR (National Capital Region)',
            'province' => 'Metro Manila',
            'city' => 'City of Makati',
            'club' => $club->id,
            'shirt_category' => 'male',
            'shirt_size' => 'M',
            'payment_proof' => UploadedFile::fake()->image('receipt.png'),
            'terms' => '1',
        ])->assertCreated();

        $newParticipant = Participant::query()->where('email', 'new.delegate@example.com')->firstOrFail();
        $this->assertEquals(2250.00, (float) $newParticipant->payment_amount);
        $this->assertEquals(1500.00, (float) $historicalParticipant->refresh()->payment_amount);

        $this->actingAs($admin)->postJson(route('portal.tickets.allocations.store'), [
            'council' => 'District Council B',
            'start_number' => 11,
            'end_number' => 20,
        ])->assertCreated()
            ->assertJsonPath('allocation.pricePerTicket', 150)
            ->assertJsonPath('allocation.totalAmount', 1500);

        $this->assertEquals(100.00, (float) $historicalAllocation->refresh()->price_per_ticket);
        $this->assertEquals(1000.00, (float) $historicalAllocation->total_amount);
    }

    public function test_event_details_and_legal_policies_reflect_on_landing_page_and_step_three(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson(route('portal.settings.event.update'), [
            'event_name' => 'District 301-E Annual Convention 2026',
            'event_tagline' => 'We Serve with Excellence.',
            'event_headline_before' => 'Lions Clubs International District 301-E',
            'event_headline_highlight' => '5th District Convention',
            'event_headline_after' => 'and Leadership Summit',
            'event_intro' => 'Join fellow Lions across the district for fellowship and service.',
            'event_date' => 'May 15, 2026',
            'event_time' => '8:00 AM – 6:00 PM',
            'event_venue' => 'SMX Convention Center, Davao',
            'contact_email' => 'secretariat@lions301e.org',
            'contact_phone' => '+63 917 555 1234',
            'contact_address' => 'Davao City, Philippines',
        ])->assertOk();

        $this->actingAs($admin)->putJson(route('portal.settings.legal.update'), [
            'registration_terms' => 'All registrations require verified payment proof prior to convention entry.',
            'privacy_policy' => 'Participant contact details are used strictly for convention check-in and official communications.',
        ])->assertOk();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('District 301-E Annual Convention 2026')
            ->assertSee('5th District Convention')
            ->assertSee('May 15, 2026')
            ->assertSee('SMX Convention Center, Davao')
            ->assertSee('secretariat@lions301e.org')
            ->assertSee('Official Policy')
            ->assertSee('All registrations require verified payment proof prior to convention entry.')
            ->assertSee('Participant contact details are used strictly for convention check-in and official communications.');
    }

    public function test_banking_details_and_payment_qr_upload_reflect_across_payment_pages(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $council = User::factory()->council('District Council A')->create();

        $bankRes = $this->actingAs($admin)->postJson(route('portal.settings.bank-accounts.store'), [
            'bank_name' => 'BDO Unibank',
            'account_name' => 'Lions Club District 301-E',
            'account_number' => '0012-3456-7890',
            'is_active' => true,
        ]);
        $bankRes->assertCreated();
        $bankId = $bankRes->json('bankAccount.id');

        $qrRes = $this->actingAs($admin)->post(route('portal.settings.payment-qr.upload'), [
            'qr_image' => UploadedFile::fake()->image('official-qr.png', 300, 300),
        ], ['Accept' => 'application/json']);

        $qrRes->assertOk()
            ->assertJsonPath('paymentQr.hasCustom', true);

        $this->get(route('payment.qr-image'))->assertOk();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('BDO Unibank')
            ->assertSee('Lions Club District 301-E')
            ->assertSee('0012-3456-7890')
            ->assertSee('/payment-qr-image');

        $allocation = TicketAllocation::factory()->create([
            'council_user_id' => $council->id,
            'council' => $council->name,
            'council_email' => $council->email,
        ]);

        $this->get(route('ticket.allocation.payment', ['reference' => $allocation->payment_token]))
            ->assertOk()
            ->assertSee('BDO Unibank')
            ->assertSee('0012-3456-7890')
            ->assertSee('/payment-qr-image');

        $bankAccount = PaymentBankAccount::query()->findOrFail($bankId);

        $this->actingAs($admin)->putJson(route('portal.settings.bank-accounts.update', $bankAccount), [
            'bank_name' => 'BPI Savings',
            'account_name' => 'Lions Club District 301-E',
            'account_number' => '9988-7766-5544',
            'is_active' => true,
        ])->assertOk();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('BPI Savings')
            ->assertSee('9988-7766-5544')
            ->assertDontSee('0012-3456-7890');

        $this->actingAs($admin)
            ->deleteJson(route('portal.settings.bank-accounts.destroy', $bankAccount))
            ->assertOk();

        $this->assertDatabaseMissing('payment_bank_accounts', ['id' => $bankId]);
    }

    public function test_legal_policies_render_bold_formatting_safely_and_escape_html(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson(route('portal.settings.legal.update'), [
            'registration_terms' => 'All fees are **non-refundable** after verification. <script>alert(1)</script>',
            'privacy_policy' => 'We protect your **personal data** at all times.',
        ])->assertOk();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<strong>non-refundable</strong>', false)
            ->assertSee('<strong>personal data</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
