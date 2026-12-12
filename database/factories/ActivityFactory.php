<?php

namespace Database\Factories;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $title = Str::title($name);

        return [
            'code' => 'ACT-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 3, '0', STR_PAD_LEFT),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name' => $title,
            'venue' => 'Venue '.fake()->randomElement(['A – Main Hall', 'B – Civic Oval', 'C – Pavilion']),
            'schedule' => '2026-12-12 · 08:00 AM – 12:00 PM',
            'icon' => fake()->randomElement(['hand-heart', 'leaf', 'eye', 'trophy', 'sparkles']),
            'description' => fake()->sentence(12),
            'availability' => 'Open',
            'status' => ActivityStatus::Active,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ActivityStatus::Disabled,
        ]);
    }
}
