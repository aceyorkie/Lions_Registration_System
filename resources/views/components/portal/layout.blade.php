@props([
    'title' => 'Dashboard Overview',
    'subtitle' => null,
    'page' => 'dashboard',
    'adminOnly' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-portal-role="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00338D">
    <title>{{ $title }} · Lions Club Management Portal</title>

    <link rel="icon" type="image/png" href="{{ asset('images/lions-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ file_exists(public_path('css/portal.css')) ? filemtime(public_path('css/portal.css')) : time() }}">

    {{-- Synchronous role & demo-session check before first paint to prevent flash of restricted UI. --}}
    <script>
        (function () {
            var KEY = 'lions_portal_session_v1';
            var LOGIN_URL = @json(route('portal.login'));
            var ADMIN_ONLY = @json((bool) $adminOnly);

            try {
                var params = new URLSearchParams(window.location.search);
                var demoParam = params.get('demo');
                if (demoParam === 'admin' || demoParam === 'council') {
                    var demoUser = demoParam === 'admin'
                        ? { role: 'admin', name: 'Elena Santos', title: 'System Administrator', email: 'admin@lionsclub.org', initials: 'ES', council: null }
                        : { role: 'council', name: 'Marco Reyes', title: 'Council Representative', email: 'council@lionsclub.org', initials: 'MR', council: 'District Council A' };
                    localStorage.setItem(KEY, JSON.stringify(demoUser));
                }

                var raw = localStorage.getItem(KEY);
                if (!raw) {
                    window.location.replace(LOGIN_URL + '?next=' + encodeURIComponent(window.location.pathname));
                    return;
                }
                var session = JSON.parse(raw);
                var role = session && session.role === 'council' ? 'council' : 'admin';
                document.documentElement.dataset.portalRole = role;

                if (ADMIN_ONLY && role !== 'admin') {
                    document.documentElement.dataset.portalBlocked = 'true';
                }
            } catch (e) {
                document.documentElement.dataset.portalRole = 'admin';
            }
        })();
    </script>
</head>
<body
    class="portal-body"
    data-page="{{ $page }}"
    data-admin-only="{{ $adminOnly ? 'true' : 'false' }}"
    data-login-url="{{ route('portal.login') }}"
    data-dashboard-url="{{ route('portal.dashboard') }}"
    data-home-url="{{ route('home') }}"
>
    <a href="#portal-main" class="p-skip-link">Skip to content</a>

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
