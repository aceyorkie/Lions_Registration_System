<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class PortalNotificationService
{
    /**
     * Notify all active Admin users.
     */
    public function notifyAdmins(string $type, string $title, string $meta, ?string $url = null): void
    {
        $admins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('status', UserStatus::Active->value)
            ->get(['id']);

        $this->dispatchToUsers($admins, $type, $title, $meta, $url);
    }

    /**
     * Notify all active Admin users and a specific target user (e.g. a Council Member).
     */
    public function notifyAdminsAndUser(
        ?int $userId,
        string $type,
        string $title,
        string $meta,
        ?string $url = null,
        ?string $fallbackCouncil = null,
    ): void {
        if ($userId === null && filled($fallbackCouncil)) {
            $this->notifyAdminsAndCouncil($fallbackCouncil, $type, $title, $meta, $url);

            return;
        }

        $query = User::query()
            ->where('status', UserStatus::Active->value)
            ->where(function ($builder) use ($userId): void {
                $builder->where('role', UserRole::Admin->value);

                if ($userId !== null) {
                    $builder->orWhere('id', $userId);
                }
            });

        $this->dispatchToUsers($query->get(['id']), $type, $title, $meta, $url);
    }

    /**
     * Notify all active Admin users and active Council users belonging to a specific council.
     * If $council is null or empty, notifies active Admin users only (or all active councils when $includeAllCouncilsWhenNull is true).
     */
    public function notifyAdminsAndCouncil(
        ?string $council,
        string $type,
        string $title,
        string $meta,
        ?string $url = null,
        bool $includeAllCouncilsWhenNull = false,
    ): void {
        $query = User::query()
            ->where('status', UserStatus::Active->value)
            ->where(function ($builder) use ($council, $includeAllCouncilsWhenNull): void {
                $builder->where('role', UserRole::Admin->value);

                if (filled($council)) {
                    $builder->orWhere(function ($councilQuery) use ($council): void {
                        $councilQuery->where('role', UserRole::Council->value)
                            ->where('council', $council);
                    });
                } elseif ($includeAllCouncilsWhenNull) {
                    $builder->orWhere('role', UserRole::Council->value);
                }
            });

        $this->dispatchToUsers($query->get(['id']), $type, $title, $meta, $url);
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function dispatchToUsers(
        Collection $users,
        string $type,
        string $title,
        string $meta,
        ?string $url,
    ): void {
        if ($users->isEmpty()) {
            return;
        }

        $now = now();
        $rows = $users->unique('id')->map(static fn (User $user): array => [
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'meta' => $meta,
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        PortalNotification::query()->insert($rows);
    }
}
