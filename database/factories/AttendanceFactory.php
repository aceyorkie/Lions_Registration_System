<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'checkin_code' => 'CHK-'.now()->format('Y').'-'.Str::upper(Str::random(6)),
            'attendance_type' => Attendance::TYPE_ACTIVITY,
            'participant_id' => Participant::factory()->approved(),
            'activity_id' => Activity::factory(),
            'venue' => 'Venue A – Main Hall',
            'scanned_by' => User::factory()->admin(),
            'scanned_at' => now(),
            'status' => 'Checked In',
        ];
    }

    public function mainVenue(?string $venue = null): static
    {
        return $this->state(fn (): array => [
            'attendance_type' => Attendance::TYPE_MAIN_VENUE,
            'activity_id' => null,
            'unique_scope' => Attendance::TYPE_MAIN_VENUE,
            'venue' => $venue ?? 'Main Convention Hall',
        ]);
    }
}
