<?php

namespace App\Enums;

enum ReminderScope: string
{
    case MainEvent = 'main_event';
    case Activity = 'activity';

    public function label(): string
    {
        return match ($this) {
            self::MainEvent => 'Main Event',
            self::Activity => 'Activity',
        };
    }
}
