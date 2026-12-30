<?php

namespace App\Models;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShirtCategory;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'full_name',
    'email',
    'mobile_number',
    'address',
    'region',
    'province',
    'city',
    'barangay',
    'activity_id',
    'club_id',
    'shirt_category',
    'shirt_size',
    'payment_amount',
    'payment_method',
    'payment_reference',
    'payment_proof_path',
    'payment_proof_original_name',
    'payment_proof_mime',
    'payment_status',
    'payment_reviewed_by',
    'payment_reviewed_at',
    'qr_token',
    'qr_generated_at',
    'email_status',
    'email_sent_at',
    'email_note',
    'attendance_status',
])]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shirt_category' => ShirtCategory::class,
            'payment_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'payment_reviewed_at' => 'datetime',
            'qr_generated_at' => 'datetime',
            'email_status' => EmailDeliveryStatus::class,
            'email_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Participant $participant): void {
            if ($participant->activity_id !== null) {
                $participant->activities()->syncWithoutDetaching([$participant->activity_id]);
            }
        });
    }

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    /**
     * @return BelongsToMany<Activity, $this>
     */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_participant')->withTimestamps();
    }

    /**
     * Determine whether this participant is registered for the given activity ID.
     */
    public function isRegisteredForActivity(int $activityId): bool
    {
        if ($this->relationLoaded('activities')) {
            if ($this->activities->contains('id', $activityId)) {
                return true;
            }
        } elseif ($this->activities()->where('activities.id', $activityId)->exists()) {
            return true;
        }

        return $this->activity_id === $activityId;
    }

    /**
     * Return all selected activity names in display order.
     *
     * @return list<string>
     */
    public function activityNames(): array
    {
        if ($this->relationLoaded('activities') && $this->activities->isNotEmpty()) {
            return $this->activities->pluck('name')->values()->all();
        }

        if (! $this->relationLoaded('activities')) {
            $names = $this->activities()->pluck('activities.name')->values()->all();
            if ($names !== []) {
                return $names;
            }
        }

        if ($this->activity !== null) {
            return [$this->activity->name];
        }

        return [];
    }

    /**
     * Return all selected activity IDs as strings.
     *
     * @return list<string>
     */
    public function activityIds(): array
    {
        if ($this->relationLoaded('activities') && $this->activities->isNotEmpty()) {
            return $this->activities->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
        }

        if (! $this->relationLoaded('activities')) {
            $ids = $this->activities()->pluck('activities.id')->map(fn ($id): string => (string) $id)->values()->all();
            if ($ids !== []) {
                return $ids;
            }
        }

        return $this->activity_id !== null ? [(string) $this->activity_id] : [];
    }

    public function formattedActivities(): string
    {
        $names = $this->activityNames();

        return $names !== [] ? implode(', ', $names) : 'None selected';
    }

    /**
     * @return BelongsTo<Club, $this>
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Generate a unique human-readable registration reference (e.g. LC-2026-4A9F).
     */
    public static function generateReference(): string
    {
        $year = now()->format('Y');

        do {
            $candidate = sprintf('LC-%s-%s', $year, Str::upper(Str::random(6)));
        } while (self::query()->where('reference', $candidate)->exists());

        return $candidate;
    }

    /**
     * Return the existing QR token or generate a new unique opaque verification token.
     */
    public function ensureQrToken(): string
    {
        if (filled($this->qr_token)) {
            return $this->qr_token;
        }

        do {
            $token = sprintf(
                'LCQR-%s-%s-%s',
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
            );
        } while (self::query()->where('qr_token', $token)->exists());

        $this->qr_token = $token;
        $this->qr_generated_at = now();

        return $token;
    }

    public function isPdfProof(): bool
    {
        return $this->payment_proof_mime === 'application/pdf'
            || Str::endsWith(Str::lower($this->payment_proof_original_name), '.pdf');
    }

    public function formattedShirtSize(): string
    {
        if ($this->shirt_category !== null && filled($this->shirt_size)) {
            return $this->shirt_category->label().' — '.$this->shirt_size;
        }

        if (filled($this->shirt_size)) {
            return (string) $this->shirt_size;
        }

        return 'Not specified';
    }

    public function formattedAddress(): string
    {
        $parts = array_values(array_filter([
            filled($this->barangay) ? trim((string) $this->barangay) : null,
            filled($this->city) ? trim((string) $this->city) : null,
            filled($this->province) ? trim((string) $this->province) : null,
            filled($this->region) ? trim((string) $this->region) : null,
        ]));

        if ($parts !== []) {
            return implode(', ', $parts);
        }

        return (string) ($this->address ?? '');
    }

    /**
     * Format the participant record for the Admin Participants Dashboard UI.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        $proofUrl = route('portal.participants.payment-proof', $this);
        $proofDownloadUrl = route('portal.participants.payment-proof', ['participant' => $this, 'download' => 1]);

        $activityIds = $this->activityIds();
        $activityNames = $this->activityNames();

        return [
            'recordId' => $this->id,
            'id' => $this->reference,
            'fullName' => $this->full_name,
            'email' => $this->email,
            'mobileNumber' => $this->mobile_number ?? '',
            'address' => $this->formattedAddress(),
            'region' => $this->region ?? '',
            'province' => $this->province ?? '',
            'city' => $this->city ?? '',
            'barangay' => $this->barangay ?? '',
            'activityId' => $activityIds[0] ?? '',
            'activityIds' => $activityIds,
            'activityNames' => $activityNames,
            'activityName' => $activityNames !== [] ? implode(', ', $activityNames) : 'None selected',
            'clubId' => $this->club_id !== null ? (string) $this->club_id : '',
            'clubName' => $this->club?->name ?? 'Unavailable Club',
            'shirtCategory' => $this->shirt_category?->value ?? '',
            'shirtCategoryLabel' => $this->shirt_category?->label() ?? '',
            'shirtSize' => $this->shirt_size ?? '',
            'shirtDisplay' => $this->formattedShirtSize(),
            'paymentStatus' => $this->payment_status->value,
            'attendanceStatus' => $this->attendance_status,
            'registeredAt' => $this->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'payment' => [
                'amount' => (float) $this->payment_amount,
                'method' => $this->payment_method,
                'reference' => $this->payment_reference ?: 'PAY-'.$this->reference,
                'submittedAt' => $this->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i'),
                'receiptFile' => $this->payment_proof_original_name,
                'receiptMime' => $this->payment_proof_mime,
                'isPdf' => $this->isPdfProof(),
                'receiptImageUrl' => $proofUrl,
                'receiptDownloadUrl' => $proofDownloadUrl,
            ],
            'qr' => [
                'token' => $this->qr_token,
                'status' => $this->qr_token
                    ? ($this->email_status === EmailDeliveryStatus::Sent ? 'Sent' : 'Generated')
                    : 'Not Generated',
                'generatedAt' => $this->qr_generated_at?->format('Y-m-d H:i'),
            ],
            'emailConfirmation' => [
                'status' => $this->email_status->value,
                'sentAt' => $this->email_sent_at?->format('Y-m-d H:i'),
                'note' => $this->email_note,
            ],
            'endpoints' => [
                'paymentStatus' => route('portal.participants.payment-status', $this),
                'resendEmail' => route('portal.participants.resend-email', $this),
                'update' => route('portal.participants.update', $this),
            ],
        ];
    }
}
