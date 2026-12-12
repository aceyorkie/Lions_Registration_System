<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_assignment_id',
    'start_number',
    'end_number',
    'quantity',
    'release_date',
    'released_by',
    'released_by_name',
    'notes',
])]
class TicketPhysicalDistribution extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_number' => 'integer',
            'end_number' => 'integer',
            'quantity' => 'integer',
            'release_date' => 'date',
        ];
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
    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        return [
            'recordId' => $this->id,
            'startNumber' => $this->start_number,
            'endNumber' => $this->end_number,
            'quantity' => $this->quantity,
            'releasedAt' => $this->release_date?->format('Y-m-d') ?? $this->created_at?->format('Y-m-d') ?? '',
            'releasedBy' => $this->released_by_name ?: ($this->releaser?->name ?? 'Staff'),
            'notes' => $this->notes ?? '',
        ];
    }
}
