<?php

namespace App\Models;

use App\Enums\ActivityStatus;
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

    public function isActive(): bool
    {
        return $this->status === ActivityStatus::Active;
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
