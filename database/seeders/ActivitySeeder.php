<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    /**
     * Seed initial event activities idempotently.
     */
    public function run(): void
    {
        $defaults = [
            [
                'code' => 'ACT-001',
                'slug' => 'activity-a',
                'name' => 'Activity A',
                'venue' => 'Venue A – Main Hall',
                'schedule' => '2026-12-12 · 08:00 AM – 12:00 PM',
                'icon' => 'hand-heart',
                'description' => 'Placeholder description for Activity A. Details will be provided soon.',
                'availability' => 'Open',
                'status' => ActivityStatus::Active,
            ],
            [
                'code' => 'ACT-002',
                'slug' => 'activity-b',
                'name' => 'Activity B',
                'venue' => 'Venue B – Civic Track & Oval',
                'schedule' => '2026-12-12 · 06:00 AM – 09:30 AM',
                'icon' => 'leaf',
                'description' => 'Placeholder description for Activity B. Details will be provided soon.',
                'availability' => 'Open',
                'status' => ActivityStatus::Active,
            ],
            [
                'code' => 'ACT-003',
                'slug' => 'activity-c',
                'name' => 'Activity C',
                'venue' => 'Venue C – Community Pavilion',
                'schedule' => '2026-12-12 · 11:30 AM – 02:30 PM',
                'icon' => 'eye',
                'description' => 'Placeholder description for Activity C. Details will be provided soon.',
                'availability' => 'Limited Slots',
                'status' => ActivityStatus::Active,
            ],
            [
                'code' => 'ACT-004',
                'slug' => 'activity-d',
                'name' => 'Activity D',
                'venue' => 'Venue D – Conference Auditorium',
                'schedule' => '2026-12-11 · 01:00 PM – 04:30 PM',
                'icon' => 'trophy',
                'description' => 'Placeholder description for Activity D. Details will be provided soon.',
                'availability' => 'Open',
                'status' => ActivityStatus::Active,
            ],
        ];

        foreach ($defaults as $activity) {
            Activity::query()->updateOrCreate(
                ['slug' => $activity['slug']],
                $activity,
            );
        }
    }
}
