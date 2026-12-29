<?php

namespace App\Models;

use Database\Factories\TicketAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'allocation_code',
    'payment_token',
    'council_user_id',
    'council',
    'council_email',
    'start_number',
    'end_number',
    'quantity',
    'price_per_ticket',
    'total_amount',
    'payment_deadline',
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
    'can_approve_payments',
    'allocated_by',
    'allocated_by_name',
    'notes',
])]
class TicketAllocation extends Model
{
    /** @use HasFactory<TicketAllocationFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (TicketAllocation $allocation): void {
            if (blank($allocation->payment_token)) {
                $allocation->payment_token = self::generatePaymentToken();
            }
            if ((int) $allocation->quantity <= 0) {
                $allocation->quantity = max(0, $allocation->end_number - $allocation->start_number + 1);
            }
            if ((float) $allocation->price_per_ticket <= 0) {
                $allocation->price_per_ticket = (float) config('event.tickets.default_price', 100.00);
            }
            if ((float) $allocation->total_amount <= 0) {
                $allocation->total_amount = $allocation->quantity * (float) $allocation->price_per_ticket;
            }
            if (blank($allocation->payment_status)) {
                $allocation->payment_status = 'Unpaid';
            }
        });
    }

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
            'payment_deadline' => 'date',
            'can_approve_payments' => 'boolean',
            'payment_submitted_at' => 'datetime',
            'payment_reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function councilMember(): BelongsTo
    {
        return $this->belongsTo(User::class, 'council_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    /**
     * @return HasMany<TicketAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'ticket_allocation_id');
    }

    /**
     * @return HasMany<TicketHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class, 'ticket_allocation_id');
    }

    public static function generateCode(): string
    {
        $next = ((int) self::query()->max('id')) + 1;

        do {
            $candidate = sprintf('CAL-%03d', $next);
            $next++;
        } while (self::query()->where('allocation_code', $candidate)->exists());

        return $candidate;
    }

    public static function generatePaymentToken(): string
    {
        do {
            $candidate = 'alloc-'.Str::lower(Str::random(20));
        } while (self::query()->where('payment_token', $candidate)->exists());

        return $candidate;
    }

    public static function formatNumber(int $number): string
    {
        return sprintf('%06d', $number);
    }

    public static function formatRange(int $start, int $end): string
    {
        return sprintf('%s–%s', self::formatNumber($start), self::formatNumber($end));
    }

    public static function nextAvailableNumber(): int
    {
        $lastEnd = self::query()->max('end_number');

        return ((int) ($lastEnd ?? 0)) + 1;
    }

    public function formattedRange(): string
    {
        return self::formatRange($this->start_number, $this->end_number);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    public function isPdfProof(): bool
    {
        return $this->payment_proof_mime === 'application/pdf'
            || Str::endsWith(Str::lower((string) $this->payment_proof_original_name), '.pdf');
    }

    /**
     * Format allocation for the Ticket Management portal & payment page.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(bool $includePortalEndpoints = true): array
    {
        $hasProof = filled($this->payment_proof_path) || filled($this->payment_proof_original_name);
        $qty = $this->quantity > 0 ? $this->quantity : max(0, $this->end_number - $this->start_number + 1);
        $price = (float) ($this->price_per_ticket ?: 100);
        $total = (float) ($this->total_amount > 0 ? $this->total_amount : ($qty * $price));

        $memberName = filled($this->council) ? $this->council : ($this->councilMember?->name ?? '');
        $memberEmail = filled($this->council_email) ? $this->council_email : ($this->councilMember?->email ?? '');

        $data = [
            'recordId' => $this->id,
            'id' => $this->allocation_code,
            'paymentToken' => $this->payment_token,
            'paymentUrl' => $this->payment_token
                ? route('ticket.allocation.payment', ['reference' => $this->payment_token])
                : null,
            'councilUserId' => $this->council_user_id,
            'council' => $memberName,
            'councilEmail' => $memberEmail,
            'participantName' => $memberName,
            'email' => $memberEmail,
            'startNumber' => $this->start_number,
            'endNumber' => $this->end_number,
            'quantity' => $qty,
            'pricePerTicket' => $price,
            'totalAmount' => $total,
            'paymentDeadline' => $this->payment_deadline?->format('Y-m-d'),
            'assignmentStatus' => 'Assigned',
            'paymentStatus' => $this->payment_status ?: 'Unpaid',
            'paymentProof' => $hasProof ? [
                'fileName' => $this->payment_proof_original_name ?: 'receipt.png',
                'submittedAt' => $this->payment_submitted_at?->format('Y-m-d H:i') ?? '',
                'method' => $this->payment_method ?: 'Bank Transfer',
                'reference' => $this->payment_reference ?: $this->allocation_code,
                'isPdf' => $this->isPdfProof(),
                'imageUrl' => $includePortalEndpoints && filled($this->payment_proof_path)
                    ? route('portal.tickets.allocations.proof', $this)
                    : null,
            ] : null,
            'paymentReviewedBy' => $this->payment_reviewed_by_name,
            'paymentReviewedAt' => $this->payment_reviewed_at?->format('Y-m-d H:i'),
            'rejectionReason' => $this->rejection_reason,
            'canApprovePayments' => $this->can_approve_payments,
            'allocatedBy' => $this->allocated_by_name ?: ($this->allocator?->name ?? 'Admin'),
            'allocatedAt' => $this->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'notes' => $this->notes ?? '',
        ];

        if ($includePortalEndpoints) {
            $data['endpoints'] = [
                'approve' => route('portal.tickets.allocations.approve', $this),
                'reject' => route('portal.tickets.allocations.reject', $this),
                'proof' => route('portal.tickets.allocations.proof', $this),
            ];
        }

        return $data;
    }
}
