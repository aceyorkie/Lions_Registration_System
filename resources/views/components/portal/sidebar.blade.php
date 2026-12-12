@props(['active' => 'dashboard'])

@php
    $isAdmin = auth()->user()?->isAdmin() ?? false;
    $participantsExpanded = in_array($active, ['participants', 'participants-approved', 'participants-verification'], true);
    $navItems = [
        [
            'key' => 'participants',
            'label' => 'Participants',
            'icon' => 'users',
            'adminOnly' => true,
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
        ['key' => 'scanner', 'label' => 'QR Code Scanner', 'route' => 'portal.scanner', 'icon' => 'qr-code', 'adminOnly' => true],
        ['key' => 'activities', 'label' => 'Activities', 'route' => 'portal.activities', 'icon' => 'sparkles', 'adminOnly' => true],
        ['key' => 'clubs', 'label' => 'Clubs', 'route' => 'portal.clubs', 'icon' => 'building', 'adminOnly' => false],
        ['key' => 'tickets', 'label' => 'Tickets', 'route' => 'portal.tickets', 'icon' => 'ticket', 'adminOnly' => false],
        ['key' => 'reports', 'label' => 'Reports', 'route' => 'portal.reports', 'icon' => 'bar-chart', 'adminOnly' => true],
        ['key' => 'settings', 'label' => 'Settings', 'route' => 'portal.settings', 'icon' => 'settings', 'adminOnly' => true],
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
        <button type="button" class="p-icon-btn sidebar__close" aria-label="Close navigation" data-sidebar-close>
            <x-icon name="x" :size="18" />
        </button>
    </div>

    <nav class="sidebar__nav">
        <ul class="sidebar__list">
            @foreach ($navItems as $item)
                @if (! $item['adminOnly'] || $isAdmin)
                    @if (! empty($item['children']))
                        <li @class(['sidebar__group', 'is-open' => $item['expanded']]) data-sidebar-group="{{ $item['key'] }}" @if ($item['adminOnly']) data-role="admin" @endif>
                            <button
                                type="button"
                                @class(['sidebar__link', 'sidebar__link--group', 'is-parent-active' => $item['expanded']])
                                aria-expanded="{{ $item['expanded'] ? 'true' : 'false' }}"
                                aria-controls="sidebar-submenu-{{ $item['key'] }}"
                                data-sidebar-group-toggle="{{ $item['key'] }}"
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
                                            || ($active === 'participants' && $child['key'] === 'participants-approved');
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route($child['route']) }}"
                                            @class(['sidebar__sublink', 'is-active' => $childActive])
                                            @if ($childActive) aria-current="page" @endif
                                        >
                                            <span class="sidebar__subdot" aria-hidden="true"></span>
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
                        <li @if ($item['adminOnly']) data-role="admin" @endif>
                            <a
                                href="{{ route($item['route']) }}"
                                @class(['sidebar__link', 'is-active' => $active === $item['key']])
                                @if ($active === $item['key']) aria-current="page" @endif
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
        <button type="button" class="sidebar__foot-link sidebar__foot-link--logout" data-portal-logout>
            <x-icon name="log-out" :size="17" />
            <span>Log Out</span>
        </button>
    </div>
</aside>
