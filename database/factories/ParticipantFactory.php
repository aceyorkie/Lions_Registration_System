<?php

namespace Database\Factories;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShirtCategory;
use App\Models\Activity;
use App\Models\Club;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reference = 'LC-'.now()->format('Y').'-'.Str::upper(Str::random(6));

        return [
            'reference' => $reference,
            'full_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'mobile_number' => '09'.fake()->numerify('#########'),
            'address' => 'Poblacion, City of Davao, Davao Del Sur, Davao Region (Region XI)',
            'region' => 'Davao Region (Region XI)',
            'province' => 'Davao Del Sur',
            'city' => 'City of Davao',
            'barangay' => 'Poblacion',
            'activity_id' => Activity::factory(),
            'club_id' => Club::factory(),
            'shirt_category' => ShirtCategory::Male,
            'shirt_size' => 'L',
            'payment_amount' => 1500.00,
            'payment_method' => 'Bank Transfer / QR Code',
            'payment_reference' => 'PAY-'.$reference,
            'payment_proof_path' => 'payment-proofs/sample-receipt.png',
            'payment_proof_original_name' => 'receipt.png',
            'payment_proof_mime' => 'image/png',
            'payment_status' => PaymentStatus::Pending,
            'email_status' => EmailDeliveryStatus::Pending,
            'attendance_status' => 'Not Checked In',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => PaymentStatus::Approved,
            'payment_reviewed_at' => now(),
            'qr_token' => sprintf(
                'LCQR-%s-%s-%s',
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
            ),
            'qr_generated_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => PaymentStatus::Rejected,
            'payment_reviewed_at' => now(),
        ]);
    }

    public function emailSent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_status' => EmailDeliveryStatus::Sent,
            'email_sent_at' => now(),
            'email_note' => 'Confirmation email delivered with unique QR code.',
        ]);
    }
}
