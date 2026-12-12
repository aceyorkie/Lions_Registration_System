<?php

namespace Database\Factories;

use App\Models\TicketAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketAllocation>
 */
class TicketAllocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'allocation_code' => 'CAL-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'council' => 'District Council A',
            'start_number' => 1,
            'end_number' => 5000,
            'can_approve_payments' => true,
            'allocated_by_name' => 'Elena Santos (Admin)',
            'notes' => 'Initial allocation',
        ];
    }
}
