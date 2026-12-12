<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_allocation_id',
    'ticket_assignment_id',
    'action',
    'target',
    'quantity',
    'performed_by',
    'performed_by_name',
    'scope',
    'notes',
])]
class TicketHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TicketAllocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(TicketAllocation::class, 'ticket_allocation_id');
    }

    /**
     * @return BelongsTo<TicketAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TicketAssignment::class, 'ticket_assignment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        return [
            'recordId' => $this->id,
            'time' => $this->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i'),
            'action' => $this->action,
            'target' => $this->target,
            'quantity' => $this->quantity,
            'by' => $this->performed_by_name,
            'scope' => $this->scope,
            'notes' => $this->notes ?? '',
        ];
    }
}
