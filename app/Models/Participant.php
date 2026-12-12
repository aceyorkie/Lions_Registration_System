<?php

namespace App\Models;

use App\Enums\EmailDeliveryStatus;
use App\Enums\PaymentStatus;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'full_name',
    'email',
    'address',
    'activity_id',
    'club_id',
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
            'payment_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'payment_reviewed_at' => 'datetime',
            'qr_generated_at' => 'datetime',
            'email_status' => EmailDeliveryStatus::class,
            'email_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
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

    /**
     * Format the participant record for the Admin Participants Dashboard UI.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        $proofUrl = route('portal.participants.payment-proof', $this);
        $proofDownloadUrl = route('portal.participants.payment-proof', ['participant' => $this, 'download' => 1]);

        return [
            'recordId' => $this->id,
            'id' => $this->reference,
            'fullName' => $this->full_name,
            'email' => $this->email,
            'address' => $this->address,
            'activityId' => $this->activity_id !== null ? (string) $this->activity_id : '',
            'activityName' => $this->activity?->name ?? 'Unavailable Activity',
            'clubId' => $this->club_id !== null ? (string) $this->club_id : '',
            'clubName' => $this->club?->name ?? 'Unavailable Club',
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
