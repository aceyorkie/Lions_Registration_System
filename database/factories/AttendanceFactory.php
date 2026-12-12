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
            'participant_id' => Participant::factory()->approved(),
            'activity_id' => Activity::factory(),
            'venue' => 'Venue A – Main Hall',
            'scanned_by' => User::factory()->admin(),
            'scanned_at' => now(),
            'status' => 'Checked In',
        ];
    }
}
