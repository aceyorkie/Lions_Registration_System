<?php

namespace Database\Factories;

use App\Models\TicketAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'payment_token' => 'alloc-'.Str::lower(Str::random(20)),
            'council' => 'District Council A',
            'council_email' => 'council.a@lionsclub.org',
            'start_number' => 1,
            'end_number' => 5000,
            'quantity' => 5000,
            'price_per_ticket' => 100.00,
            'total_amount' => 500000.00,
            'payment_status' => 'Paid',
            'can_approve_payments' => true,
            'allocated_by_name' => 'Elena Santos (Admin)',
            'notes' => 'Initial allocation',
        ];
    }

    public function unpaid(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => 'Unpaid',
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => 'Payment Submitted',
            'payment_method' => 'Bank Transfer',
            'payment_reference' => 'BT-'.fake()->numerify('######'),
            'payment_proof_path' => 'ticket-allocation-proofs/sample-receipt.png',
            'payment_proof_original_name' => 'council-receipt.png',
            'payment_proof_mime' => 'image/png',
            'payment_submitted_at' => now(),
        ]);
    }
}
