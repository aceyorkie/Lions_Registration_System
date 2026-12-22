@props([
    'activities' => collect(),
    'clubs' => collect(),
])

@php
    $about = config('event.about');
    $details = config('event.details');
@endphp

<section class="section about" id="about" aria-labelledby="about-title">
    <div class="container about__inner">
        <div class="about__content">
            <span class="eyebrow">{{ $about['title'] }}</span>
            <h2 class="section-heading__title" id="about-title">
                {{ $about['heading'] }}
                <span class="text-gradient">{{ $about['heading_highlight'] }}</span>
            </h2>

            @foreach ($about['paragraphs'] as $paragraph)
                <p class="about__text">{{ $paragraph }}</p>
            @endforeach

            <ul class="checklist">
                @foreach ($about['points'] as $point)
                    <li class="checklist__item">
                        <span class="checklist__icon"><x-icon name="check" :size="14" /></span>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>

            <x-button href="#register" icon="arrow-right">Reserve your spot</x-button>
        </div>

        {{-- Visual panel, inspired by the reference's floating dashboard cards. --}}
        <div class="about__visual" aria-hidden="true">
            <div class="about__panel">
                <div class="about__orb"></div>

                <div class="mini-card mini-card--main">
                    <div class="mini-card__head">
                        <img src="{{ asset('images/lions-logo.png') }}" alt="" width="36" height="36">
                        <div>
                            <p class="mini-card__title">{{ config('event.name') }}</p>
                            <p class="mini-card__muted">{{ config('event.tagline') }}</p>
                        </div>
                    </div>
                    <ul class="mini-card__list">
                        @foreach ($details as $detail)
                            <li>
                                <x-icon :name="$detail['icon']" :size="16" />
                                <span>{{ $detail['label'] }}</span>
                                <strong>{{ $detail['value'] }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mini-card mini-card--badge">
                    <span class="mini-card__badge-icon"><x-icon name="users" :size="16" /></span>
                    <span>{{ $clubs->count() }} {{ Str::plural('club', $clubs->count()) }}</span>
                </div>

                <div class="mini-card mini-card--stat">
                    <span class="mini-card__stat-icon"><x-icon name="sparkles" :size="16" /></span>
                    <div>
                        <p class="mini-card__title">{{ $activities->count() }} {{ Str::plural('activity', $activities->count()) }}</p>
                        <p class="mini-card__muted">Choose one when registering</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
