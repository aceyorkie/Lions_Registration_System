<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'council'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * @return HasMany<PortalNotification, $this>
     */
    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class);
    }

    /**
     * @return HasMany<TicketAllocation, $this>
     */
    public function ticketAllocations(): HasMany
    {
        return $this->hasMany(TicketAllocation::class, 'council_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCouncil(): bool
    {
        return $this->role === UserRole::Council;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasRole(UserRole|string $role): bool
    {
        $target = $role instanceof UserRole ? $role : UserRole::tryFrom($role);

        return $target !== null && $this->role === $target;
    }

    public function dashboardRoute(): string
    {
        return $this->isAdmin()
            ? route('portal.participants')
            : route('portal.clubs');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(
            fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
            array_slice(array_filter($parts), 0, 2),
        );

        return $letters !== [] ? implode('', $letters) : 'LC';
    }

    /**
     * Format the authenticated user payload for the existing portal UI scripts.
     *
     * @return array{role: string, name: string, email: string, initials: string, council: ?string}
     */
    public function toPortalSession(): array
    {
        return [
            'role' => $this->role->value,
            'name' => $this->name,
            'email' => $this->email,
            'initials' => $this->initials(),
            'council' => $this->isCouncil() ? ($this->council ?: 'District Council A') : null,
        ];
    }
}
