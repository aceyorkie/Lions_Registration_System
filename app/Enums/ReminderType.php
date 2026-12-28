<?php

namespace App\Enums;

enum ReminderType: string
{
    case UpcomingFiveDays = 'upcoming_5_days';
    case UpcomingOneDay = 'upcoming_1_day';
    case ScheduleAnnounced = 'schedule_announced';
    case ScheduleUpdated = 'schedule_updated';
    case PendingPayment = 'pending_payment';

    public function label(): string
    {
        return match ($this) {
            self::UpcomingFiveDays => '5-Day Event Reminder',
            self::UpcomingOneDay => 'Tomorrow Event Reminder',
            self::ScheduleAnnounced => 'Schedule Announced',
            self::ScheduleUpdated => 'Schedule Update',
            self::PendingPayment => 'Pending Payment Reminder',
        };
    }
}
