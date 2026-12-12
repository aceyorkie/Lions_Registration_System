<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00338D">
    <title>Staff Portal Sign In · {{ config('event.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/lions-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ file_exists(public_path('css/portal.css')) ? filemtime(public_path('css/portal.css')) : time() }}">
</head>
<body class="auth-body" data-page="login">
    <main class="auth-shell">
        <div class="auth-topbar">
            <a href="{{ route('home') }}" class="auth-back">
                <x-icon name="arrow-left" :size="16" />
                Back to Event Website
            </a>
        </div>

        <section class="auth-grid" aria-labelledby="login-heading">
            {{-- Left brand panel matching the clean blue visual aesthetic --}}
            <aside class="auth-brand-panel" aria-hidden="true">
                <div class="auth-brand-panel__orb auth-brand-panel__orb--1"></div>
                <div class="auth-brand-panel__orb auth-brand-panel__orb--2"></div>

                <div class="auth-brand-panel__head">
                    <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" width="60" height="60">
                    <div>
                        <p class="auth-brand-panel__org">Lions Club</p>
                        <p class="auth-brand-panel__sub">Event Management Portal</p>
                    </div>
                </div>

                <div class="auth-brand-panel__copy">
                    <span class="auth-pill">Centralized Staff Portal</span>
                    <h2>Manage registrations, clubs, and tickets in one place.</h2>
                    <p>Sign in with your authorized staff email. Your dashboard modules and permissions are assigned automatically based on your role.</p>
                </div>

                <ul class="auth-brand-panel__features">
                    <li>
                        <span class="auth-brand-panel__icon"><x-icon name="shield" :size="16" /></span>
                        <span>Role-based access for Admin &amp; Council teams</span>
                    </li>
                    <li>
                        <span class="auth-brand-panel__icon"><x-icon name="ticket" :size="16" /></span>
                        <span>Real-time ticket allocation &amp; distribution tracking</span>
                    </li>
                    <li>
                        <span class="auth-brand-panel__icon"><x-icon name="qr-code" :size="16" /></span>
                        <span>Event check-in, payment review &amp; live reports</span>
                    </li>
                </ul>
            </aside>

            {{-- Right login card --}}
            <div class="auth-card">
                <div class="auth-card__brand-mobile">
                    <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" width="48" height="48">
                </div>

                <header class="auth-card__head">
                    <h1 id="login-heading">Sign in to Staff Portal</h1>
                    <p>Enter your credentials to access the management dashboard.</p>
                </header>

                <div class="p-alert p-alert--danger" id="login-error" role="alert" @if (! $errors->any()) hidden @endif>
                    <x-icon name="alert-circle" :size="18" />
                    <span data-login-error-text>{{ $errors->first() ?: 'Invalid email or password.' }}</span>
                </div>

                <form method="POST" action="{{ route('portal.login.store') }}" class="p-form" id="portal-login-form" novalidate>
                    @csrf
                    <div class="p-field">
                        <label for="login-email" class="p-label">Email Address</label>
                        <div class="p-input-wrap p-input-wrap--icon">
                            <span class="p-input-icon"><x-icon name="mail" :size="18" /></span>
                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                class="p-input"
                                placeholder="name@lionsclub.org"
                                value="{{ old('email') }}"
                                autocomplete="username"
                                required
                            >
                        </div>
                    </div>

                    <div class="p-field">
                        <label for="login-password" class="p-label">Password</label>
                        <div class="p-input-wrap p-input-wrap--icon p-input-wrap--action">
                            <span class="p-input-icon"><x-icon name="lock" :size="18" /></span>
                            <input
                                id="login-password"
                                name="password"
                                type="password"
                                class="p-input"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="p-input-action" aria-label="Toggle password visibility" data-toggle-password>
                                <x-icon name="eye" :size="18" class="icon-show" />
                                <x-icon name="eye-off" :size="18" class="icon-hide" />
                            </button>
                        </div>
                    </div>

                    <div class="auth-row">
                        <label class="p-check">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember', true))>
                            <span>Remember me</span>
                        </label>
                        <button type="button" class="p-link-btn" data-open-dialog="forgot-password-dialog">Forgot Password?</button>
                    </div>

                    <button type="submit" class="p-btn p-btn--primary p-btn--lg p-btn--full" id="login-submit-btn">
                        <span>Sign In</span>
                        <x-icon name="arrow-right" :size="18" />
                    </button>
                </form>

                @if (app()->isLocal())
                    {{-- Development sample accounts helper (strictly outside the login form — no role dropdown) --}}
                    <div class="auth-demo">
                        <div class="auth-demo__head">
                            <x-icon name="info" :size="15" />
                            <span>Sample Accounts (Development Only)</span>
                        </div>
                        <p class="auth-demo__hint">Click an account to fill credentials. Role and access are verified on the server.</p>
                        <div class="auth-demo__grid">
                            <button type="button" class="auth-demo__card" data-fill-demo="admin" data-demo-email="admin@lionsclub.org" data-demo-password="password123">
                                <div class="auth-demo__top">
                                    <span class="p-badge p-badge--blue">Admin</span>
                                    <span class="auth-demo__tag">Full Access</span>
                                </div>
                                <strong>admin@lionsclub.org</strong>
                                <span>Password: <code>password123</code></span>
                            </button>
                            <button type="button" class="auth-demo__card" data-fill-demo="council" data-demo-email="council.a@lionsclub.org" data-demo-password="password123">
                                <div class="auth-demo__top">
                                    <span class="p-badge p-badge--yellow">Council</span>
                                    <span class="auth-demo__tag">Clubs &amp; Tickets</span>
                                </div>
                                <strong>council.a@lionsclub.org</strong>
                                <span>Password: <code>password123</code></span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    {{-- Forgot Password Demo Modal --}}
    <dialog id="forgot-password-dialog" class="p-dialog" aria-labelledby="forgot-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="forgot-title">Reset Password</h2>
                    <p>Enter your staff email to request a password reset link.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <form id="forgot-password-form" class="p-form">
                <div class="p-field">
                    <label for="reset-email" class="p-label">Staff Email Address</label>
                    <input id="reset-email" type="email" class="p-input" placeholder="name@lionsclub.org" required>
                </div>
                <p class="p-help">Demo notice: Password reset emails will be wired to Laravel in a later phase.</p>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Send Reset Link</button>
                </div>
            </form>
        </div>
    </dialog>

    <div class="p-toasts" id="portal-toasts" aria-live="polite"></div>

    <script src="{{ asset('js/portal-store.js') }}?v={{ file_exists(public_path('js/portal-store.js')) ? filemtime(public_path('js/portal-store.js')) : time() }}"></script>
    <script src="{{ asset('js/portal.js') }}?v={{ file_exists(public_path('js/portal.js')) ? filemtime(public_path('js/portal.js')) : time() }}"></script>
</body>
</html>
