@php
    $links = [
        ['href' => '#about', 'label' => 'About'],
        ['href' => '#highlights', 'label' => 'Highlights'],
        ['href' => '#activities', 'label' => 'Activities'],
        ['href' => '#register', 'label' => 'Register'],
    ];
@endphp

<header class="navbar" data-navbar>
    <div class="container navbar__inner">
        <a href="#top" class="brand" aria-label="{{ config('event.name') }} home">
            <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" class="brand__logo" width="40" height="40">
            <span class="brand__text">
                <span class="brand__name">Lions Club</span>
                <span class="brand__sub">Event Registration</span>
            </span>
        </a>

        <nav class="navbar__nav" id="primary-nav" aria-label="Primary" data-nav>
            <ul class="navbar__links">
                @foreach ($links as $link)
                    <li><a href="{{ $link['href'] }}" class="navbar__link" data-nav-link>{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
            <a href="{{ route('portal.login') }}" class="navbar__staff navbar__staff--mobile" data-nav-link>Staff Portal</a>
            <x-button href="#register" size="sm" class="navbar__cta--mobile" data-nav-link>Register Now</x-button>
        </nav>

        <div class="navbar__actions">
            <a href="{{ route('portal.login') }}" class="navbar__staff">Staff Portal</a>
            <x-button href="#register" size="sm" icon="arrow-up-right" class="navbar__cta">Register Now</x-button>
            <button type="button" class="navbar__toggle" aria-controls="primary-nav" aria-expanded="false" aria-label="Open menu" data-nav-toggle>
                <x-icon name="menu" :size="22" class="navbar__toggle-open" />
                <x-icon name="x" :size="22" class="navbar__toggle-close" />
            </button>
        </div>
    </div>
</header>
