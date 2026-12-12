<?php

namespace Database\Seeders;

use App\Enums\ClubStatus;
use App\Models\Club;
use Illuminate\Database\Seeder;

class ClubSeeder extends Seeder
{
    /**
     * Seed initial Lions Clubs idempotently.
     */
    public function run(): void
    {
        $defaults = [
            [
                'code' => 'CLB-001',
                'slug' => 'club-a',
                'name' => 'Club A',
                'description' => 'Placeholder overview for Club A chapter.',
                'council' => 'District Council A',
                'status' => ClubStatus::Active,
            ],
            [
                'code' => 'CLB-002',
                'slug' => 'club-b',
                'name' => 'Club B',
                'description' => 'Placeholder overview for Club B chapter.',
                'council' => 'District Council A',
                'status' => ClubStatus::Active,
            ],
            [
                'code' => 'CLB-003',
                'slug' => 'club-c',
                'name' => 'Club C',
                'description' => 'Placeholder overview for Club C chapter.',
                'council' => 'District Council B',
                'status' => ClubStatus::Active,
            ],
            [
                'code' => 'CLB-004',
                'slug' => 'club-d',
                'name' => 'Club D',
                'description' => 'Placeholder overview for Club D chapter.',
                'council' => 'District Council B',
                'status' => ClubStatus::Active,
            ],
            [
                'code' => 'CLB-005',
                'slug' => 'club-e',
                'name' => 'Club E',
                'description' => 'Placeholder overview for Club E chapter.',
                'council' => 'District Council C',
                'status' => ClubStatus::Active,
            ],
        ];

        foreach ($defaults as $club) {
            Club::query()->updateOrCreate(
                ['slug' => $club['slug']],
                $club,
            );
        }
    }
}
