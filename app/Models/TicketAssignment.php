<?php

namespace App\Models;

use Database\Factories\TicketAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'payment_token',
    'ticket_allocation_id',
    'council',
    'participant_name',
    'email',
    'contact_number',
    'start_number',
    'end_number',
    'quantity',
    'price_per_ticket',
    'total_amount',
    'assigned_by',
    'assigned_by_name',
    'assigned_by_role',
    'assignment_status',
    'payment_status',
    'payment_method',
    'payment_reference',
    'payment_proof_path',
    'payment_proof_original_name',
    'payment_proof_mime',
    'payment_submitted_at',
    'payment_reviewed_by',
    'payment_reviewed_by_name',
    'payment_reviewed_at',
    'rejection_reason',
    'digital_ticket_status',
    'digital_generated_at',
    'physical_status',
    'physical_released_qty',
])]
class TicketAssignment extends Model
{
    /** @use HasFactory<TicketAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_number' => 'integer',
            'end_number' => 'integer',
            'quantity' => 'integer',
            'price_per_ticket' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'payment_submitted_at' => 'datetime',
            'payment_reviewed_at' => 'datetime',
            'digital_generated_at' => 'datetime',
            'physical_released_qty' => 'integer',
        ];
    }

    /**
     * @param  Builder<TicketAssignment>  $query
     * @return Builder<TicketAssignment>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('assignment_status', '!=', 'Cancelled');
    }

    /**
     * @return BelongsTo<TicketAllocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(TicketAllocation::class, 'ticket_allocation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    /**
     * @return HasMany<TicketPhysicalDistribution, $this>
     */
    public function physicalDistributions(): HasMany
    {
        return $this->hasMany(TicketPhysicalDistribution::class, 'ticket_assignment_id');
    }

    /**
     * @return HasMany<TicketHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class, 'ticket_assignment_id');
    }

    public static function generateReference(): string
    {
        $year = now()->format('Y');

        do {
            $candidate = sprintf('ASN-%s-%s', $year, Str::upper(Str::random(6)));
        } while (self::query()->where('reference', $candidate)->exists());

        return $candidate;
    }

    public static function generatePaymentToken(): string
    {
        do {
            $candidate = 'pay-'.Str::lower(Str::random(20));
        } while (self::query()->where('payment_token', $candidate)->exists());

        return $candidate;
    }

    public function formattedRange(): string
    {
        return TicketAllocation::formatRange($this->start_number, $this->end_number);
    }

    public static function formatTicketNumber(int $ticketNumber): string
    {
        return str_pad((string) max(0, $ticketNumber), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Compute the deterministic per-ticket verification code matching portal-store.js.
     */
    public function verificationCodeFor(int $ticketNumber): string
    {
        $seed = "{$this->reference}:{$ticketNumber}:LIONS2026";
        $hash = 2166136261;
        $length = strlen($seed);

        for ($i = 0; $i < $length; $i++) {
            $hash ^= ord($seed[$i]);
            $hash = ($hash * 16777619) & 0xFFFFFFFF;
        }

        $suffix = substr(str_pad(strtoupper(base_convert((string) $hash, 10, 36)), 6, '0', STR_PAD_LEFT), 0, 6);

        return 'LCR-'.self::formatTicketNumber($ticketNumber).'-'.$suffix;
    }

    /**
     * Build the unique QR payload string encoded for an individual ticket number.
     */
    public function qrPayloadFor(int $ticketNumber): string
    {
        $formattedNo = self::formatTicketNumber($ticketNumber);
        $code = $this->verificationCodeFor($ticketNumber);

        return "{$code}|{$this->reference}|{$formattedNo}";
    }

    public function isPdfProof(): bool
    {
        return $this->payment_proof_mime === 'application/pdf'
            || Str::endsWith(Str::lower((string) $this->payment_proof_original_name), '.pdf');
    }

    /**
     * Format assignment for the Ticket Management portal & public payment page.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(bool $includeAdminEndpoints = true): array
    {
        $hasProof = filled($this->payment_proof_path) || filled($this->payment_proof_original_name);

        $data = [
            'recordId' => $this->id,
            'id' => $this->reference,
            'paymentToken' => $this->payment_token,
            'paymentUrl' => route('ticket.payment', ['reference' => $this->payment_token]),
            'participantName' => $this->participant_name,
            'email' => $this->email,
            'contactNumber' => $this->contact_number ?? '',
            'startNumber' => $this->start_number,
            'endNumber' => $this->end_number,
            'quantity' => $this->quantity,
            'pricePerTicket' => (float) $this->price_per_ticket,
            'totalAmount' => (float) $this->total_amount,
            'council' => $this->council,
            'assignedBy' => $this->assigned_by_name ?: ($this->assigner?->name ?? 'Admin'),
            'assignedByRole' => $this->assigned_by_role,
            'assignedAt' => $this->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'assignmentStatus' => $this->assignment_status,
            'paymentStatus' => $this->payment_status,
            'paymentProof' => $hasProof ? [
                'fileName' => $this->payment_proof_original_name ?: 'receipt.png',
                'submittedAt' => $this->payment_submitted_at?->format('Y-m-d H:i') ?? '',
                'method' => $this->payment_method ?: 'Bank Transfer',
                'reference' => $this->payment_reference ?: $this->reference,
                'isPdf' => $this->isPdfProof(),
                'imageUrl' => $includeAdminEndpoints && filled($this->payment_proof_path)
                    ? route('portal.tickets.assignments.proof', $this)
                    : null,
            ] : null,
            'paymentReviewedBy' => $this->payment_reviewed_by_name,
            'paymentReviewedAt' => $this->payment_reviewed_at?->format('Y-m-d H:i'),
            'rejectionReason' => $this->rejection_reason,
            'digitalTicketStatus' => $this->digital_ticket_status,
            'digitalGeneratedAt' => $this->digital_generated_at?->format('Y-m-d H:i'),
            'physicalStatus' => $this->physical_status,
            'physicalReleasedQty' => $this->physical_released_qty,
            'physicalReleases' => $this->relationLoaded('physicalDistributions')
                ? $this->physicalDistributions->map(fn (TicketPhysicalDistribution $d): array => $d->toPortalArray())->values()->all()
                : [],
        ];

        if ($includeAdminEndpoints) {
            $data['endpoints'] = [
                'approve' => route('portal.tickets.assignments.approve', $this),
                'reject' => route('portal.tickets.assignments.reject', $this),
                'physical' => route('portal.tickets.assignments.physical', $this),
                'resendEmail' => route('portal.tickets.assignments.resend-email', $this),
                'cancel' => route('portal.tickets.assignments.cancel', $this),
                'proof' => route('portal.tickets.assignments.proof', $this),
            ];
        }

        return $data;
    }
}
