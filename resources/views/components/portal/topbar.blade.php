@props([
    'title' => 'Dashboard Overview',
    'subtitle' => null,
])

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
        {{-- Notifications popover --}}
        <div class="topbar-pop" data-popover="notifications">
            <button type="button" class="topbar__bell" aria-label="Notifications" aria-expanded="false" data-popover-trigger="notifications">
                <x-icon name="bell" :size="19" />
                <span class="topbar__bell-dot" data-notif-count>3</span>
            </button>
            <div class="topbar-pop__menu topbar-pop__menu--wide" hidden data-popover-panel="notifications">
                <div class="topbar-pop__head">
                    <strong>Notifications</strong>
                    <button type="button" class="p-link-btn" data-notif-mark-read>Mark all read</button>
                </div>
                <ul class="notif-list" data-notif-list></ul>
            </div>
        </div>

        {{-- User Profile & Role Indicator --}}
        <div class="topbar-pop" data-popover="profile">
            <button type="button" class="profile-chip" aria-expanded="false" data-popover-trigger="profile">
                <span class="profile-chip__avatar" data-user-initials>ES</span>
                <span class="profile-chip__meta">
                    <span class="profile-chip__name" data-user-name>Elena Santos</span>
                    <span class="profile-chip__role">
                        <span class="role-dot"></span>
                        <span data-user-role-label>Admin · Full Access</span>
                    </span>
                </span>
                <x-icon name="chevron-down" :size="15" class="profile-chip__caret" />
            </button>

            <div class="topbar-pop__menu" hidden data-popover-panel="profile">
                <div class="profile-menu__head">
                    <strong data-user-name>Elena Santos</strong>
                    <span data-user-email>admin@lionsclub.org</span>
                    <span class="p-badge p-badge--blue" data-user-role-badge>Admin</span>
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
