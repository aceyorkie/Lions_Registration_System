<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Carbon\Carbon;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'slug',
    'name',
    'venue',
    'schedule',
    'starts_at',
    'icon',
    'description',
    'availability',
    'status',
])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ActivityStatus::class,
            'starts_at' => 'datetime',
        ];
    }

    /**
     * Scope query to only active/enabled activities.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ActivityStatus::Active);
    }

    /**
     * @return BelongsToMany<Participant, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'activity_participant')->withTimestamps();
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function scanners(): HasMany
    {
        return $this->hasMany(User::class, 'assigned_activity_id');
    }

    public function isActive(): bool
    {
        return $this->status === ActivityStatus::Active;
    }

    /**
     * Determine whether this activity's date/time schedule is still TBA.
     */
    public function isScheduleTba(): bool
    {
        if ($this->starts_at !== null) {
            return false;
        }

        $schedule = trim((string) ($this->schedule ?? ''));

        return $schedule === ''
            || preg_match('/^(tba|tbd|to be announced|schedule tba)$/i', $schedule) === 1;
    }

    /**
     * Parse a free-form schedule string (e.g. "2026-12-12 · 08:00 AM – 12:00 PM")
     * into a Carbon start timestamp, or null if TBA / unparseable.
     */
    public static function parseScheduleStartsAt(?string $schedule): ?Carbon
    {
        $normalized = trim((string) ($schedule ?? ''));
        if ($normalized === '' || preg_match('/^(tba|tbd|to be announced|schedule tba)$/i', $normalized) === 1) {
            return null;
        }

        // Split "Date · Start – End" or "Date | Start - End"
        $segments = preg_split('/\s*[·|]\s*/u', $normalized) ?: [];
        $datePart = trim((string) ($segments[0] ?? ''));
        $timeRange = trim((string) ($segments[1] ?? ''));

        if ($timeRange !== '') {
            $timeParts = preg_split('/\s*(?:–|—|-|to)\s*/iu', $timeRange) ?: [];
            $startTime = trim((string) ($timeParts[0] ?? ''));

            if ($datePart !== '' && $startTime !== '') {
                try {
                    return Carbon::parse($datePart.' '.$startTime);
                } catch (\Throwable) {
                    // Fall through
                }
            }
        }

        try {
            return Carbon::parse($datePart !== '' ? $datePart : $normalized);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve the start timestamp from explicit starts_at or parsed schedule text.
     */
    public function resolvedStartsAt(): ?Carbon
    {
        if ($this->starts_at !== null) {
            return Carbon::instance($this->starts_at);
        }

        return self::parseScheduleStartsAt($this->schedule);
    }

    /**
     * Human-readable schedule label for emails and UI.
     */
    public function displaySchedule(): string
    {
        if (filled($this->schedule)) {
            return trim((string) $this->schedule);
        }

        if ($this->starts_at !== null) {
            return $this->starts_at->format('F j, Y · g:i A');
        }

        return 'Schedule TBA';
    }

    /**
     * Generate the next unique display code (e.g. ACT-001).
     */
    public static function generateCode(): string
    {
        $nextNumber = ((int) self::query()->max('id')) + 1;

        do {
            $candidate = sprintf('ACT-%03d', $nextNumber);
            $nextNumber++;
        } while (self::query()->where('code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate a unique URL-safe slug from the activity name.
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'activity';
        }

        $candidate = $base;
        $suffix = 2;

        while (
            self::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn (Builder $q): Builder => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Format this activity for the Admin Activities Management UI.
     *
     * @param  list<array<string, mixed>>  $participants
     * @return array<string, mixed>
     */
    public function toPortalArray(array $participants = []): array
    {
        return [
            'recordId' => $this->id,
            'id' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name,
            'venue' => $this->venue,
            'schedule' => $this->schedule ?? '',
            'startsAt' => $this->starts_at?->format('Y-m-d\TH:i') ?? '',
            'isTba' => $this->isScheduleTba(),
            'icon' => $this->icon ?: 'sparkles',
            'description' => $this->description,
            'availability' => $this->availability,
            'status' => $this->status->value,
            'participantsCount' => count($participants),
            'participants' => $participants,
            'endpoints' => [
                'update' => route('portal.activities.update', $this),
                'status' => route('portal.activities.status', $this),
                'destroy' => route('portal.activities.destroy', $this),
                'attendance' => route('portal.activities.attendance', ['activity' => $this->code]),
            ],
        ];
    }
}
