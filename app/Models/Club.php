<?php

namespace App\Models;

use App\Enums\ClubStatus;
use Database\Factories\ClubFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'slug',
    'name',
    'description',
    'council',
    'status',
])]
class Club extends Model
{
    /** @use HasFactory<ClubFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClubStatus::class,
        ];
    }

    /**
     * Scope query to only active/enabled clubs.
     *
     * @param  Builder<Club>  $query
     * @return Builder<Club>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ClubStatus::Active);
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class, 'club_id');
    }

    public function isActive(): bool
    {
        return $this->status === ClubStatus::Active;
    }

    /**
     * Generate the next unique display code (e.g. CLB-001).
     */
    public static function generateCode(): string
    {
        $nextNumber = ((int) self::query()->max('id')) + 1;

        do {
            $candidate = sprintf('CLB-%03d', $nextNumber);
            $nextNumber++;
        } while (self::query()->where('code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate a unique URL-safe slug from the club name.
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'club';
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
     * Format this club for the Club Management UI.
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
            'description' => $this->description ?? '',
            'council' => $this->council ?? '',
            'createdAt' => $this->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'status' => $this->status->value,
            'participantsCount' => count($participants),
            'participants' => $participants,
            'endpoints' => [
                'update' => route('portal.clubs.update', $this),
                'status' => route('portal.clubs.status', $this),
                'destroy' => route('portal.clubs.destroy', $this),
            ],
        ];
    }
}
