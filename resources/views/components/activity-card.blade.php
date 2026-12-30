@props([
    'value',
    'name',
    'number' => 1,
    'venue' => null,
    'schedule' => null,
    'availability' => null,
    'icon' => null,
])

@php
    $formattedNumber = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    $normalizedAvailability = trim((string) ($availability ?? ''));
    $showAvailability = in_array($normalizedAvailability, ['Limited Slots', 'Closed'], true);
@endphp

<article {{ $attributes->merge(['class' => 'activity-card']) }}>
    <div class="activity-card__top">
        <span class="activity-card__number">{{ $formattedNumber }}</span>

        @if ($showAvailability)
            <span @class([
                'activity-card__status',
                'activity-card__status--limited' => $normalizedAvailability === 'Limited Slots',
                'activity-card__status--closed' => $normalizedAvailability === 'Closed',
            ])>
                {{ $normalizedAvailability === 'Limited Slots' ? 'Limited slots' : 'Closed' }}
            </span>
        @endif
    </div>

    <h3 class="activity-card__title">{{ $name }}</h3>
    <p class="activity-card__text">{{ $slot }}</p>

    @if (filled($venue) || filled($schedule))
        <div class="activity-card__meta" aria-label="Activity details">
            @if (filled($venue))
                <span class="activity-card__meta-item">{{ $venue }}</span>
            @endif
            @if (filled($schedule))
                <span class="activity-card__meta-item">{{ $schedule }}</span>
            @endif
        </div>
    @endif

    <a
        href="#register"
        class="activity-card__link"
        data-select-activity="{{ $value }}"
        aria-label="Register for {{ $name }}"
    >
        <span>Select &amp; Register</span>
        <span class="activity-card__arrow" aria-hidden="true">&rarr;</span>
    </a>
</article>
