<?php

namespace Database\Factories;

use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortalNotification>
 */
class PortalNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'type' => 'participant_registered',
            'title' => 'New registration from '.fake()->name(),
            'meta' => 'Participants · Pending verification',
            'url' => null,
            'read_at' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (): array => [
            'read_at' => now(),
        ]);
    }
}
