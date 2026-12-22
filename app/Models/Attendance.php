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
    'attendance_type',
    'participant_id',
    'activity_id',
    'unique_scope',
    'venue',
    'scanned_by',
    'scanned_at',
    'status',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    public const string TYPE_MAIN_VENUE = 'main_venue';

    public const string TYPE_ACTIVITY = 'activity';

    protected static function booted(): void
    {
        static::saving(function (Attendance $attendance): void {
            if (blank($attendance->attendance_type)) {
                $attendance->attendance_type = $attendance->activity_id === null
                    ? self::TYPE_MAIN_VENUE
                    : self::TYPE_ACTIVITY;
            }

            if ($attendance->attendance_type === self::TYPE_MAIN_VENUE) {
                $attendance->activity_id = null;
                $attendance->unique_scope = self::TYPE_MAIN_VENUE;
            } else {
                $attendance->unique_scope = self::scopeFor(self::TYPE_ACTIVITY, $attendance->activity_id);
            }
        });
    }

    public static function scopeFor(string $attendanceType, ?int $activityId = null): string
    {
        return $attendanceType === self::TYPE_MAIN_VENUE
            ? self::TYPE_MAIN_VENUE
            : self::TYPE_ACTIVITY.':'.(int) $activityId;
    }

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

    public function isMainVenue(): bool
    {
        return $this->attendance_type === self::TYPE_MAIN_VENUE;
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
        $isMainVenue = $this->isMainVenue();

        return [
            'recordId' => $this->id,
            'id' => $this->checkin_code,
            'attendanceType' => $this->attendance_type ?: ($isMainVenue ? self::TYPE_MAIN_VENUE : self::TYPE_ACTIVITY),
            'attendanceTypeLabel' => $isMainVenue ? 'Main Venue' : 'Activity',
            'participantRecordId' => $this->participant_id,
            'participantId' => $this->participant?->reference ?? '—',
            'participantName' => $this->participant?->full_name ?? 'Unknown Participant',
            'participantEmail' => $this->participant?->email ?? '—',
            'clubName' => $this->participant?->club?->name ?? 'Unavailable Club',
            'paymentStatus' => $this->participant?->payment_status?->value ?? 'Pending',
            'qrToken' => $this->participant?->qr_token ?? '',
            'activityId' => $this->activity_id !== null ? (string) $this->activity_id : '',
            'activityName' => $isMainVenue ? 'Main Venue' : ($this->activity?->name ?? 'Unavailable Activity'),
            'venue' => $this->venue,
            'date' => $this->scanned_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'time' => $this->scanned_at?->format('h:i A') ?? now()->format('h:i A'),
            'status' => $this->status,
            'staffName' => $this->scanner?->name ?? 'System',
        ];
    }
}
