<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed development Admin and Council accounts.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Elena Santos',
                'email' => 'admin@lionsclub.org',
                'password' => Hash::make('password123'),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
                'council' => null,
            ],
            [
                'name' => 'Marco Reyes',
                'email' => 'council.a@lionsclub.org',
                'password' => Hash::make('password123'),
                'role' => UserRole::Council,
                'status' => UserStatus::Active,
                'council' => 'District Council A',
            ],
            [
                'name' => 'Sofia Villanueva',
                'email' => 'council.b@lionsclub.org',
                'password' => Hash::make('password123'),
                'role' => UserRole::Council,
                'status' => UserStatus::Active,
                'council' => 'District Council B',
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                $account,
            );
        }
    }
}
