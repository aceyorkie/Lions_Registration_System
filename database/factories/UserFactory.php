<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Council,
            'status' => UserStatus::Active,
            'council' => 'District Council A',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user is an Admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'council' => null,
        ]);
    }

    /**
     * Indicate that the user is a Council member.
     */
    public function council(?string $council = 'District Council A'): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Council,
            'council' => $council,
        ]);
    }

    /**
     * Indicate that the user is a Scanner operator assigned to a specific activity.
     */
    public function scanner(Activity|int|null $activity = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Scanner,
            'council' => null,
            'scanner_scope' => Attendance::TYPE_ACTIVITY,
            'assigned_activity_id' => $activity instanceof Activity
                ? $activity->id
                : ($activity ?? Activity::factory()),
        ]);
    }

    /**
     * Indicate that the user is a Scanner operator assigned to Main Venue General Check-in.
     */
    public function mainVenueScanner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Scanner,
            'council' => null,
            'scanner_scope' => Attendance::TYPE_MAIN_VENUE,
            'assigned_activity_id' => null,
        ]);
    }

    /**
     * Indicate that the user account is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UserStatus::Inactive,
        ]);
    }
}
