@props([
    'title' => 'Dashboard Overview',
    'subtitle' => null,
])

@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $isScanner = $user?->isScanner() ?? false;
    $userName = $user?->name ?? 'Staff User';
    $userEmail = $user?->email ?? '';
    $userInitials = $user?->initials() ?? 'LC';
    $assignedLabel = $isScanner ? $user?->scannerAssignmentLabel() : null;
    $roleLabel = match (true) {
        $isAdmin => 'Admin · Full Access',
        $isScanner => 'Scanner · ' . ($assignedLabel ?: 'Unassigned'),
        default => 'Council · ' . ($user?->council ?: 'District Council A'),
    };
    $roleBadge = match (true) {
        $isAdmin => 'Administrator',
        $isScanner => 'Scanner',
        default => 'Council User',
    };
    $roleBadgeClass = match (true) {
        $isAdmin => 'p-badge--blue',
        $isScanner => 'p-badge--green',
        default => 'p-badge--yellow',
    };
@endphp

<header class="topbar">
    <div class="topbar__left">
        <button type="button" class="p-icon-btn topbar__menu-btn" aria-label="Open navigation" data-sidebar-open>
            <x-icon name="menu" :size="20" />
        </button>
        <div class="topbar__titles">
            <h1 class="topbar__title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="topbar__subtitle">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    <div class="topbar__right">
        @if (! $isScanner)
            {{-- Notifications popover --}}
            <div class="topbar-pop" data-popover="notifications">
                <button type="button" class="topbar__bell" aria-label="Notifications" aria-expanded="false" data-popover-trigger="notifications">
                    <x-icon name="bell" :size="19" />
                    <span class="topbar__bell-dot" data-notif-count hidden>0</span>
                </button>
                <div class="topbar-pop__menu topbar-pop__menu--wide" hidden data-popover-panel="notifications">
                    <div class="topbar-pop__head">
                        <strong>Notifications</strong>
                        <button type="button" class="p-link-btn" data-notif-mark-read>Mark all read</button>
                    </div>
                    <ul class="notif-list" data-notif-list></ul>
                </div>
            </div>
        @endif

        {{-- User Profile & Role Indicator --}}
        <div class="topbar-pop" data-popover="profile">
            <button type="button" class="profile-chip" aria-expanded="false" data-popover-trigger="profile">
                <span class="profile-chip__avatar" data-user-initials>{{ $userInitials }}</span>
                <span class="profile-chip__meta">
                    <span class="profile-chip__name" data-user-name>{{ $userName }}</span>
                    <span class="profile-chip__role">
                        <span class="role-dot"></span>
                        <span data-user-role-label>{{ $roleLabel }}</span>
                    </span>
                </span>
                <x-icon name="chevron-down" :size="15" class="profile-chip__caret" />
            </button>

            <div class="topbar-pop__menu" hidden data-popover-panel="profile">
                <div class="profile-menu__head">
                    <strong data-user-name>{{ $userName }}</strong>
                    <span data-user-email>{{ $userEmail }}</span>
                    <span class="p-badge {{ $roleBadgeClass }}" data-user-role-badge>{{ $roleBadge }}</span>
                </div>
                <div class="profile-menu__links">
                    <button type="button" class="profile-menu__item profile-menu__item--danger" data-portal-logout>
                        <x-icon name="log-out" :size="16" />
                        Log Out
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>
