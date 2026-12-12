<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Activity;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function protectedPortalRoutesProvider(): array
    {
        return [
            'dashboard' => ['portal.dashboard', []],
            'participants' => ['portal.participants', []],
            'payment verification' => ['portal.participants.verification', []],
            'scanner' => ['portal.scanner', []],
            'activities' => ['portal.activities', []],
            'activity attendance' => ['portal.activities.attendance', ['activity' => 'ACT-001']],
            'clubs' => ['portal.clubs', []],
            'tickets' => ['portal.tickets', []],
            'reports' => ['portal.reports', []],
            'settings' => ['portal.settings', []],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function adminOnlyRoutesProvider(): array
    {
        return [
            'participants' => ['portal.participants', []],
            'payment verification' => ['portal.participants.verification', []],
            'scanner' => ['portal.scanner', []],
            'activities' => ['portal.activities', []],
            'activity attendance' => ['portal.activities.attendance', ['activity' => 'ACT-001']],
            'reports' => ['portal.reports', []],
            'settings' => ['portal.settings', []],
        ];
    }

    #[DataProvider('protectedPortalRoutesProvider')]
    public function test_guests_are_redirected_to_login_for_protected_portal_routes(string $routeName, array $params): void
    {
        $response = $this->get(route($routeName, $params));

        $response->assertRedirect(route('portal.login'));
    }

    public function test_admin_can_log_in_and_is_redirected_to_participants(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Elena Santos',
            'email' => 'admin@lionsclub.org',
            'password' => 'secret-pass-123',
        ]);

        $response = $this->post(route('portal.login.store'), [
            'email' => 'admin@lionsclub.org',
            'password' => 'secret-pass-123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('portal.participants'));
        $this->assertAuthenticatedAs($admin);

        $page = $this->get(route('portal.participants'));
        $page->assertOk()
            ->assertSee('data-portal-role="admin"', false)
            ->assertSee('Approved Participants')
            ->assertSee('Elena Santos');
    }

    public function test_council_user_can_log_in_and_is_redirected_to_clubs(): void
    {
        $council = User::factory()->council('District Council B')->create([
            'name' => 'Sofia Villanueva',
            'email' => 'council.b@lionsclub.org',
            'password' => 'council-pass-123',
        ]);

        $response = $this->post(route('portal.login.store'), [
            'email' => 'council.b@lionsclub.org',
            'password' => 'council-pass-123',
        ]);

        $response->assertRedirect(route('portal.clubs'));
        $this->assertAuthenticatedAs($council);

        $page = $this->get(route('portal.clubs'));
        $page->assertOk()
            ->assertSee('data-portal-role="council"', false)
            ->assertSee('Club Management')
            ->assertSee('District Council B')
            ->assertSee('Sofia Villanueva');
    }

    public function test_portal_root_redirects_to_role_home_page(): void
    {
        $admin = User::factory()->admin()->create();
        $council = User::factory()->council()->create();

        $this->actingAs($admin)
            ->get(route('portal.dashboard'))
            ->assertRedirect(route('portal.participants'));

        $this->actingAs($council)
            ->get(route('portal.dashboard'))
            ->assertRedirect(route('portal.clubs'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@lionsclub.org',
            'password' => 'correct-password',
        ]);

        $response = $this->from(route('portal.login'))->post(route('portal.login.store'), [
            'email' => 'admin@lionsclub.org',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors(['email' => 'Invalid email address or password.']);
        $this->assertGuest();
    }

    public function test_login_validates_required_and_email_fields(): void
    {
        $emptyResponse = $this->from(route('portal.login'))->post(route('portal.login.store'), []);

        $emptyResponse->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors([
                'email' => 'Please enter your email address.',
                'password' => 'Please enter your password.',
            ]);

        $invalidEmailResponse = $this->from(route('portal.login'))->post(route('portal.login.store'), [
            'email' => 'not-an-email',
            'password' => 'secret123',
        ]);

        $invalidEmailResponse->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors(['email' => 'Please enter a valid email address.']);
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        User::factory()->council()->inactive()->create([
            'email' => 'inactive@lionsclub.org',
            'password' => 'password123',
        ]);

        $response = $this->from(route('portal.login'))->post(route('portal.login.store'), [
            'email' => 'inactive@lionsclub.org',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors([
                'email' => 'Your account is currently inactive. Please contact an administrator.',
            ]);
        $this->assertGuest();
    }

    public function test_deactivated_authenticated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->council()->create();

        $this->actingAs($user);

        $user->update(['status' => UserStatus::Inactive]);

        $response = $this->get(route('portal.dashboard'));

        $response->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors([
                'email' => 'Your account is currently inactive. Please contact an administrator.',
            ]);
        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('portal.login'));

        $response->assertRedirect(route('portal.participants'));
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('portal.logout'));

        $response->assertRedirect(route('portal.login'));
        $this->assertGuest();
    }

    #[DataProvider('adminOnlyRoutesProvider')]
    public function test_council_user_is_blocked_from_admin_only_routes_by_direct_url(string $routeName, array $params): void
    {
        $council = User::factory()->council()->create();

        $response = $this->actingAs($council)->get(route($routeName, $params));

        $response->assertForbidden()
            ->assertSee('Access restricted to Administrators');
    }

    public function test_council_user_can_access_shared_portal_routes(): void
    {
        $council = User::factory()->council()->create();

        foreach (['portal.clubs', 'portal.tickets'] as $routeName) {
            $this->actingAs($council)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    #[DataProvider('adminOnlyRoutesProvider')]
    public function test_admin_can_access_all_admin_only_routes(string $routeName, array $params): void
    {
        $admin = User::factory()->admin()->create();

        if ($routeName === 'portal.activities.attendance' && isset($params['activity'])) {
            Activity::factory()->create(['code' => $params['activity']]);
        }

        $this->actingAs($admin)
            ->get(route($routeName, $params))
            ->assertOk();
    }

    public function test_user_seeder_creates_sample_admin_and_council_accounts_idempotently(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 3);

        $admin = User::query()->where('email', 'admin@lionsclub.org')->first();
        $this->assertNotNull($admin);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue(Hash::check('password123', $admin->password));

        $councilCount = User::query()
            ->where('role', UserRole::Council->value)
            ->where('status', UserStatus::Active->value)
            ->count();
        $this->assertGreaterThanOrEqual(2, $councilCount);
    }
}
