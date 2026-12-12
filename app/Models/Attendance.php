<?php

namespace App\Models;

use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'checkin_code',
    'participant_id',
    'activity_id',
    'venue',
    'scanned_by',
    'scanned_at',
    'status',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    /**
     * Generate a unique check-in code (e.g. CHK-2026-4A9F12).
     */
    public static function generateCode(): string
    {
        $year = now()->format('Y');

        do {
            $candidate = sprintf('CHK-%s-%s', $year, Str::upper(Str::random(6)));
        } while (self::query()->where('checkin_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Format the attendance record for the QR Scanner dashboard.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        return [
            'recordId' => $this->id,
            'id' => $this->checkin_code,
            'participantRecordId' => $this->participant_id,
            'participantId' => $this->participant?->reference ?? '—',
            'participantName' => $this->participant?->full_name ?? 'Unknown Participant',
            'participantEmail' => $this->participant?->email ?? '—',
            'clubName' => $this->participant?->club?->name ?? 'Unavailable Club',
            'paymentStatus' => $this->participant?->payment_status?->value ?? 'Pending',
            'qrToken' => $this->participant?->qr_token ?? '',
            'activityId' => (string) $this->activity_id,
            'activityName' => $this->activity?->name ?? 'Unavailable Activity',
            'venue' => $this->venue,
            'date' => $this->scanned_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'time' => $this->scanned_at?->format('h:i A') ?? now()->format('h:i A'),
            'status' => $this->status,
            'staffName' => $this->scanner?->name ?? 'System',
        ];
    }
}
