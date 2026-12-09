@props(['active' => 'dashboard'])

@php
    $navItems = [
        ['key' => 'participants', 'label' => 'Participants', 'route' => 'portal.participants', 'icon' => 'users', 'adminOnly' => true, 'badge' => 'pending-payments'],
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
        <a href="{{ route('portal.participants') }}" class="sidebar__brand">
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
                <li @if ($item['adminOnly']) data-role="admin" @endif>
                    <a
                        href="{{ route($item['route']) }}"
                        @class(['sidebar__link', 'is-active' => $active === $item['key']])
                        @if ($active === $item['key']) aria-current="page" @endif
                    >
                        <x-icon :name="$item['icon']" :size="19" />
                        <span class="sidebar__label">{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span class="sidebar__badge" data-sidebar-badge="{{ $item['badge'] }}" hidden>0</span>
                        @endif
                    </a>
                </li>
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
