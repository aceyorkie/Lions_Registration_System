<?php

namespace Database\Factories;

use App\Enums\ClubStatus;
use App\Models\Club;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Club>
 */
class ClubFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Lions Club '.Str::title(fake()->unique()->words(2, true));

        return [
            'code' => 'CLB-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 3, '0', STR_PAD_LEFT),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name' => $name,
            'description' => fake()->sentence(10),
            'council' => fake()->randomElement(['District Council A', 'District Council B', 'District Council C']),
            'status' => ClubStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ClubStatus::Inactive,
        ]);
    }
}
