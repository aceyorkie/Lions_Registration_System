<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'council', 'scanner_scope', 'assigned_activity_id'])]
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

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function assignedActivity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'assigned_activity_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCouncil(): bool
    {
        return $this->role === UserRole::Council;
    }

    public function isScanner(): bool
    {
        return $this->role === UserRole::Scanner;
    }

    public function isMainVenueScanner(): bool
    {
        return $this->isScanner() && $this->scanner_scope === Attendance::TYPE_MAIN_VENUE;
    }

    public function isActivityScanner(): bool
    {
        return $this->isScanner() && ! $this->isMainVenueScanner() && $this->assigned_activity_id !== null;
    }

    public function hasScannerAssignment(): bool
    {
        return $this->isMainVenueScanner() || $this->isActivityScanner();
    }

    public function scannerAssignmentLabel(): string
    {
        if (! $this->isScanner()) {
            return '';
        }

        if ($this->isMainVenueScanner()) {
            return 'Main Venue General Check-in';
        }

        return $this->assigned_activity_id !== null
            ? ($this->assignedActivity?->name ?? '')
            : '';
    }

    public function canScanAttendance(): bool
    {
        return $this->isAdmin() || $this->isScanner();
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
        return match ($this->role) {
            UserRole::Admin => route('portal.participants'),
            UserRole::Scanner => route('portal.scanner'),
            UserRole::Council => route('portal.clubs'),
        };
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
     * @return array{role: string, name: string, email: string, initials: string, council: ?string, scannerScope: ?string, assignedActivityId: ?int, assignedActivityName: ?string}
     */
    public function toPortalSession(): array
    {
        $assignmentLabel = $this->scannerAssignmentLabel();

        return [
            'role' => $this->role->value,
            'name' => $this->name,
            'email' => $this->email,
            'initials' => $this->initials(),
            'council' => $this->isCouncil() ? ($this->council ?: 'District Council A') : null,
            'scannerScope' => $this->isScanner()
                ? ($this->isMainVenueScanner() ? Attendance::TYPE_MAIN_VENUE : ($this->assigned_activity_id !== null ? Attendance::TYPE_ACTIVITY : null))
                : null,
            'assignedActivityId' => $this->isScanner() ? $this->assigned_activity_id : null,
            'assignedActivityName' => $this->isScanner() && $assignmentLabel !== '' ? $assignmentLabel : null,
        ];
    }
}
