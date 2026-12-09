@php
    $contact = config('event.contact');
@endphp

<footer class="footer">
    <div class="container footer__inner">
        <div class="footer__brand">
            <a href="#top" class="brand brand--light" aria-label="Back to top">
                <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" class="brand__logo" width="48" height="48">
                <span class="brand__text">
                    <span class="brand__name">Lions Club</span>
                    <span class="brand__sub">Event Registration</span>
                </span>
            </a>
            <p class="footer__tagline">{{ config('event.tagline') }}</p>
        </div>

        <div class="footer__col">
            <h2 class="footer__heading">Quick links</h2>
            <ul class="footer__list">
                <li><a href="#about">About the Event</a></li>
                <li><a href="#highlights">Highlights</a></li>
                <li><a href="#activities">Activities</a></li>
                <li><a href="#register">Register</a></li>
                <li><a href="{{ route('portal.login') }}">Staff Portal</a></li>
            </ul>
        </div>

        <div class="footer__col">
            <h2 class="footer__heading">Contact <span class="footer__muted">(placeholder)</span></h2>
            <ul class="footer__list footer__list--contact">
                <li><x-icon name="mail" :size="16" /><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>
                <li><x-icon name="phone" :size="16" /><span>{{ $contact['phone'] }}</span></li>
                <li><x-icon name="map-pin" :size="16" /><span>{{ $contact['address'] }}</span></li>
            </ul>
        </div>

        <div class="footer__col footer__col--cta">
            <h2 class="footer__heading">Ready to join?</h2>
            <p class="footer__text">Spots may be limited. Register early.</p>
            <x-button href="#register" variant="accent" icon="arrow-right">Register Now</x-button>
        </div>
    </div>

    <div class="container footer__bottom">
        <p>&copy; {{ date('Y') }} Lions Club. All rights reserved.</p>
        <p>
            <button type="button" class="link-button link-button--light" data-open-dialog="terms-dialog">Terms</button>
            <span aria-hidden="true">·</span>
            <button type="button" class="link-button link-button--light" data-open-dialog="terms-dialog">Privacy</button>
        </p>
    </div>
</footer>
