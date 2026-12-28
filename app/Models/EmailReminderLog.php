<?php

namespace App\Models;

use App\Enums\ReminderLogStatus;
use App\Enums\ReminderScope;
use App\Enums\ReminderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'participant_id',
    'scope',
    'reminder_type',
    'activity_id',
    'dedupe_key',
    'recipient_email',
    'subject',
    'metadata',
    'status',
    'error_message',
    'queued_at',
    'sent_at',
])]
class EmailReminderLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => ReminderScope::class,
            'reminder_type' => ReminderType::class,
            'metadata' => 'array',
            'status' => ReminderLogStatus::class,
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
