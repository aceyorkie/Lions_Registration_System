<?php

namespace Database\Factories;

use App\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketAssignment>
 */
class TicketAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = 1;
        $end = 100;
        $qty = $end - $start + 1;
        $price = 100;

        return [
            'reference' => 'ASN-'.now()->format('Y').'-'.Str::upper(Str::random(6)),
            'payment_token' => 'pay-'.Str::lower(Str::random(16)),
            'council' => null,
            'participant_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'contact_number' => '+63 917 555 0100',
            'start_number' => $start,
            'end_number' => $end,
            'quantity' => $qty,
            'price_per_ticket' => $price,
            'total_amount' => $qty * $price,
            'assigned_by_name' => 'Elena Santos (Admin)',
            'assigned_by_role' => 'admin',
            'assignment_status' => 'Assigned',
            'payment_status' => 'Unpaid',
            'digital_ticket_status' => 'Not Generated',
            'physical_status' => 'Not Yet Released',
            'physical_released_qty' => 0,
        ];
    }

    public function paymentSubmitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => 'Payment Submitted',
            'payment_method' => 'Bank Transfer',
            'payment_reference' => 'BT-'.fake()->numerify('#######'),
            'payment_proof_path' => 'ticket-payment-proofs/sample.png',
            'payment_proof_original_name' => 'sample.png',
            'payment_proof_mime' => 'image/png',
            'payment_submitted_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->paymentSubmitted()->state(fn (array $attributes): array => [
            'payment_status' => 'Paid',
            'payment_reviewed_by_name' => 'Elena Santos (Admin)',
            'payment_reviewed_at' => now(),
            'digital_ticket_status' => 'Delivered',
            'digital_generated_at' => now(),
        ]);
    }
}
