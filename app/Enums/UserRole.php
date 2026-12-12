<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Council = 'council';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Council => 'Council',
        };
    }
}
