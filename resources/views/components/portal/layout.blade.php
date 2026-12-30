@props([
    'title' => 'Dashboard Overview',
    'subtitle' => null,
    'page' => 'dashboard',
    'adminOnly' => false,
])

@php
    $portalUser = auth()->user();
    $portalSession = $portalUser?->toPortalSession() ?? [
        'role' => 'admin',
        'name' => 'Staff User',
        'email' => '',
        'initials' => 'LC',
        'council' => null,
    ];
    $portalNotifications = $portalUser && ! $portalUser->isScanner()
        ? \App\Http\Controllers\Portal\NotificationController::payloadFor($portalUser)
        : [
            'notifications' => [],
            'unreadCount' => 0,
            'pendingPaymentsCount' => 0,
            'endpoints' => [
                'index' => route('portal.notifications.index'),
                'markAllRead' => route('portal.notifications.mark-all-read'),
            ],
        ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-portal-role="{{ $portalSession['role'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00338D">
    <title>{{ $title }} · Lions Club Management Portal</title>

    <link rel="icon" type="image/png" href="{{ asset('images/lions-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ file_exists(public_path('css/portal.css')) ? filemtime(public_path('css/portal.css')) : time() }}">

    <script>
        try {
            if (localStorage.getItem('lions_portal_sidebar_collapsed') === '1') {
                document.documentElement.dataset.sidebarCollapsed = 'true';
            }
        } catch (e) {}
        window.__PORTAL_USER__ = @json($portalSession);
        window.__PORTAL_NOTIFICATIONS__ = @json($portalNotifications);
    </script>
</head>
<body
    class="portal-body"
    data-page="{{ $page }}"
    data-admin-only="{{ $adminOnly ? 'true' : 'false' }}"
    data-login-url="{{ route('portal.login') }}"
    data-dashboard-url="{{ $portalUser?->dashboardRoute() ?? route('portal.clubs') }}"
    data-home-url="{{ route('home') }}"
    data-portal-prefix="{{ config('portal.prefix') ? '/'.config('portal.prefix') : '' }}"
>
    <a href="#portal-main" class="p-skip-link">Skip to content</a>

    <form id="portal-logout-form" method="POST" action="{{ route('portal.logout') }}" hidden>
        @csrf
    </form>

    <div class="portal-shell" data-portal-shell>
        <div class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

        <x-portal.sidebar :active="$page" />

        <div class="portal-workspace">
            <x-portal.topbar :title="$title" :subtitle="$subtitle" />

            <main id="portal-main" class="portal-main">
                @if ($adminOnly)
                    <div class="portal-denied-wrap" data-portal-denied>
                        <x-portal.access-denied :module="$title" />
                    </div>
                @endif

                <div class="portal-module" data-portal-module>
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <div class="p-toasts" id="portal-toasts" aria-live="polite"></div>

    @stack('scripts')
    <script src="{{ asset('js/portal-store.js') }}?v={{ file_exists(public_path('js/portal-store.js')) ? filemtime(public_path('js/portal-store.js')) : time() }}"></script>
    <script src="{{ asset('js/portal-charts.js') }}?v={{ file_exists(public_path('js/portal-charts.js')) ? filemtime(public_path('js/portal-charts.js')) : time() }}"></script>
    <script src="{{ asset('js/portal.js') }}?v={{ file_exists(public_path('js/portal.js')) ? filemtime(public_path('js/portal.js')) : time() }}"></script>
</body>
</html>
