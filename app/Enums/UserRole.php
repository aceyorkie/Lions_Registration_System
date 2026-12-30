<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Council = 'council';
    case Scanner = 'scanner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Council => 'Council',
            self::Scanner => 'Scanner',
        };
    }
}
