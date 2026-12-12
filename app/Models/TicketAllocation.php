<?php

namespace App\Models;

use Database\Factories\TicketAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'allocation_code',
    'council',
    'start_number',
    'end_number',
    'can_approve_payments',
    'allocated_by',
    'allocated_by_name',
    'notes',
])]
class TicketAllocation extends Model
{
    /** @use HasFactory<TicketAllocationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_number' => 'integer',
            'end_number' => 'integer',
            'can_approve_payments' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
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

    public static function formatRange(int $start, int $end): string
    {
        return sprintf('%06d–%06d', $start, $end);
    }

    /**
     * Format allocation for the Ticket Management portal UI.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        return [
            'recordId' => $this->id,
            'id' => $this->allocation_code,
            'council' => $this->council,
            'startNumber' => $this->start_number,
            'endNumber' => $this->end_number,
            'canApprovePayments' => $this->can_approve_payments,
            'allocatedBy' => $this->allocated_by_name ?: ($this->allocator?->name ?? 'Admin'),
            'allocatedAt' => $this->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'notes' => $this->notes ?? '',
            'endpoints' => [
                'toggleApproval' => route('portal.tickets.allocations.approval', $this),
            ],
        ];
    }
}
