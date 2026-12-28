<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Automated Upcoming Reminder Windows (Days Before Event / Activity)
    |--------------------------------------------------------------------------
    |
    | Reminders are automatically queued 5 days and 1 day before the Main Event
    | (from Settings > Event Details) and before each scheduled Activity.
    |
    */
    'upcoming_days' => [5, 1],

    /*
    |--------------------------------------------------------------------------
    | Automated Pending Payment Follow-up Intervals (Hours After Registration)
    |--------------------------------------------------------------------------
    |
    | Participants whose payment remains Pending or Rejected are automatically
    | reminded after 24 hours, with one final follow-up after 72 hours.
    |
    */
    'pending_payment_hours' => [24, 72],

    /*
    |--------------------------------------------------------------------------
    | Queue Name
    |--------------------------------------------------------------------------
    */
    'queue' => env('REMINDERS_QUEUE', 'default'),
];
