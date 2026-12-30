@props(['active' => 'dashboard'])

@php
    $userRole = auth()->user()?->role?->value;
    $participantsExpanded = in_array($active, ['participants', 'participants-approved', 'participants-verification'], true);
    $scannerExpanded = in_array($active, ['scanner', 'scanner-main-venue', 'scanner-activity'], true);
    $navItems = [
        [
            'key' => 'participants',
            'label' => 'Participants',
            'icon' => 'users',
            'roles' => ['admin'],
            'expanded' => $participantsExpanded,
            'children' => [
                [
                    'key' => 'participants-approved',
                    'label' => 'Approved Participants',
                    'route' => 'portal.participants',
                ],
                [
                    'key' => 'participants-verification',
                    'label' => 'Payment Verification',
                    'route' => 'portal.participants.verification',
                    'badge' => 'pending-payments',
                ],
            ],
        ],
        [
            'key' => 'scanner',
            'label' => 'QR Code Scanner',
            'icon' => 'qr-code',
            'roles' => ['admin'],
            'expanded' => $scannerExpanded,
            'children' => [
                [
                    'key' => 'scanner-main-venue',
                    'label' => 'Main Check-in',
                    'route' => 'portal.scanner.main-venue',
                ],
                [
                    'key' => 'scanner-activity',
                    'label' => 'Activity Check-in',
                    'route' => 'portal.scanner',
                ],
            ],
        ],
        [
            'key' => 'scanner-activity',
            'label' => 'QR Code Scanner',
            'route' => 'portal.scanner',
            'icon' => 'qr-code',
            'roles' => ['scanner'],
        ],
        ['key' => 'activities', 'label' => 'Activities', 'route' => 'portal.activities', 'icon' => 'sparkles', 'roles' => ['admin']],
        ['key' => 'clubs', 'label' => 'Clubs', 'route' => 'portal.clubs', 'icon' => 'building', 'roles' => ['admin', 'council']],
        ['key' => 'tickets', 'label' => 'Tickets', 'route' => 'portal.tickets', 'icon' => 'ticket', 'roles' => ['admin', 'council']],
        ['key' => 'reports', 'label' => 'Reports', 'route' => 'portal.reports', 'icon' => 'bar-chart', 'roles' => ['admin']],
        ['key' => 'settings', 'label' => 'Settings', 'route' => 'portal.settings', 'icon' => 'settings', 'roles' => ['admin']],
    ];
@endphp

<aside class="sidebar" aria-label="Portal Navigation" data-sidebar>
    <div class="sidebar__head">
        <a href="{{ auth()->user()?->dashboardRoute() ?? route('portal.clubs') }}" class="sidebar__brand">
            <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" width="38" height="38">
            <div class="sidebar__brand-text">
                <strong>Lions Club</strong>
                <span>Management Portal</span>
            </div>
        </a>
        <button
            type="button"
            class="sidebar__collapse-btn"
            aria-label="Collapse sidebar"
            aria-expanded="true"
            title="Collapse sidebar"
            data-sidebar-collapse-toggle
        >
            <x-icon name="chevron-left" :size="16" class="sidebar__collapse-icon" />
        </button>
        <button type="button" class="p-icon-btn sidebar__close" aria-label="Close navigation" data-sidebar-close>
            <x-icon name="x" :size="18" />
        </button>
    </div>

    <nav class="sidebar__nav">
        <ul class="sidebar__list">
            @foreach ($navItems as $item)
                @if ($userRole !== null && in_array($userRole, $item['roles'], true))
                    @php
                        $isAdminOnlyItem = $item['roles'] === ['admin'];
                    @endphp
                    @if (! empty($item['children']))
                        <li @class(['sidebar__group', 'is-open' => $item['expanded']]) data-sidebar-group="{{ $item['key'] }}" @if ($isAdminOnlyItem) data-role="admin" @endif>
                            <button
                                type="button"
                                @class(['sidebar__link', 'sidebar__link--group', 'is-parent-active' => $item['expanded']])
                                aria-expanded="{{ $item['expanded'] ? 'true' : 'false' }}"
                                aria-controls="sidebar-submenu-{{ $item['key'] }}"
                                data-sidebar-group-toggle="{{ $item['key'] }}"
                                data-sidebar-tooltip="{{ $item['label'] }}"
                                title="{{ $item['label'] }}"
                            >
                                <x-icon :name="$item['icon']" :size="19" />
                                <span class="sidebar__label">{{ $item['label'] }}</span>
                                <x-icon name="chevron-down" :size="16" class="sidebar__chevron" />
                            </button>

                            <ul
                                id="sidebar-submenu-{{ $item['key'] }}"
                                class="sidebar__submenu"
                                data-sidebar-submenu="{{ $item['key'] }}"
                                @if (! $item['expanded']) hidden @endif
                            >
                                @foreach ($item['children'] as $child)
                                    @php
                                        $childActive = $active === $child['key']
                                            || ($active === 'participants' && $child['key'] === 'participants-approved')
                                            || ($active === 'scanner' && $child['key'] === 'scanner-activity');
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route($child['route']) }}"
                                            @class(['sidebar__sublink', 'is-active' => $childActive])
                                            @if ($childActive) aria-current="page" @endif
                                        >
                                            <span class="sidebar__label">{{ $child['label'] }}</span>
                                            @if (! empty($child['badge']))
                                                <span class="sidebar__badge" data-sidebar-badge="{{ $child['badge'] }}" hidden>0</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li @if ($isAdminOnlyItem) data-role="admin" @endif>
                            <a
                                href="{{ route($item['route']) }}"
                                @class(['sidebar__link', 'is-active' => $active === $item['key']])
                                @if ($active === $item['key']) aria-current="page" @endif
                                data-sidebar-tooltip="{{ $item['label'] }}"
                                title="{{ $item['label'] }}"
                            >
                                <x-icon :name="$item['icon']" :size="19" />
                                <span class="sidebar__label">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="sidebar__badge" data-sidebar-badge="{{ $item['badge'] }}" hidden>0</span>
                                @endif
                            </a>
                        </li>
                    @endif
                @endif
            @endforeach
        </ul>
    </nav>

    <div class="sidebar__foot">
        <button
            type="button"
            class="sidebar__foot-link sidebar__foot-link--logout"
            data-portal-logout
            data-sidebar-tooltip="Log Out"
            title="Log Out"
        >
            <x-icon name="log-out" :size="17" />
            <span>Log Out</span>
        </button>
    </div>
</aside>
