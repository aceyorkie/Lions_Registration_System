@props(['clubs' => collect()])

@php
    $headline = config('event.headline');
    $details = config('event.details');
@endphp

<section class="hero" id="top" aria-labelledby="hero-title">
<div class="hero__glow" aria-hidden="true"></div>
    <div class="hero__grid" aria-hidden="true"></div>
    <div class="hero__watermark" aria-hidden="true">
        <img src="{{ asset('images/lions-logo.png') }}" alt="">
    </div>

    <div class="container hero__inner">
        <span class="pill pill--soft hero__badge">
            <span class="pill__dot" aria-hidden="true"></span>
            Registration is now open
        </span>

        <h1 class="hero__title" id="hero-title">
            <span class="hero__title-sub">
                <img src="{{ asset('images/lions-logo.png') }}" alt="" class="hero__title-logo" width="56" height="56">
                {{ $headline['before'] }}
            </span>
            <span class="hero__title-highlight">
                <span class="text-gradient">{{ $headline['highlight'] }}</span>
            </span>
            <span class="hero__title-sub-2">{{ $headline['after'] }}</span>
        </h1>

        <p class="hero__intro">{{ config('event.intro') }}</p>

        <div class="hero__actions">
            <x-button href="#register" size="lg" icon="arrow-right" variant="accent">Register Now</x-button>
            <x-button href="#about" size="lg" variant="ghost">Learn more</x-button>
        </div>

        {{-- Emblem stage, inspired by the reference's centred logo + arc. --}}
        <div class="hero__stage">
            <div class="hero__arc" aria-hidden="true"></div>

            <div class="hero__emblem">
                <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" width="220" height="220">
            </div>

            @foreach ($details as $index => $detail)
                <div class="float-card float-card--{{ $index + 1 }}">
                    <span class="float-card__icon"><x-icon :name="$detail['icon']" :size="18" /></span>
                    <span class="float-card__text">
                        <span class="float-card__label">{{ $detail['label'] }}</span>
                        <span class="float-card__value">{{ $detail['value'] }}</span>
                    </span>
                </div>
            @endforeach

            <a href="#about" class="hero__scroll" aria-label="Scroll to About section">
                <x-icon name="arrow-down" :size="16" />
            </a>
        </div>
    </div>

    {{-- Participating clubs strip --}}
    @if ($clubs->isNotEmpty())
        <div class="clubs-strip">
            <div class="container clubs-strip__inner">
                <p class="clubs-strip__label">Participating<br>clubs</p>

                <div class="clubs-strip__marquee">
                    @foreach ([false, true] as $isCopy)
                        <ul class="clubs-strip__list" @if ($isCopy) aria-hidden="true" @endif>
                            @foreach ($clubs as $club)
                                <li class="clubs-strip__item">
                                    <img src="{{ asset('images/lions-logo.png') }}" alt="" width="22" height="22">
                                    {{ $club->name }}
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</section>
