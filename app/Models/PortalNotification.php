<?php

namespace App\Models;

use Database\Factories\PortalNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'title',
    'meta',
    'url',
    'read_at',
])]
class PortalNotification extends Model
{
    /** @use HasFactory<PortalNotificationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<PortalNotification>  $query
     * @return Builder<PortalNotification>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Format this notification for the topbar notification popover.
     *
     * @return array<string, mixed>
     */
    public function toPortalArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'meta' => $this->meta ?? '',
            'url' => $this->url,
            'unread' => $this->isUnread(),
            'createdAt' => $this->created_at?->format('Y-m-d H:i') ?? '',
            'timeAgo' => $this->created_at?->diffForHumans() ?? 'Just now',
            'markReadUrl' => route('portal.notifications.read', $this),
        ];
    }
}
