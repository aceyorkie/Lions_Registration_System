@props(['value', 'name', 'icon', 'number'])

<article {{ $attributes->merge(['class' => 'activity-card']) }}>
    <div class="activity-card__top">
        <span class="activity-card__icon"><x-icon :name="$icon" :size="24" /></span>
        <span class="activity-card__number">{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</span>
    </div>
    <h3 class="activity-card__title">{{ $name }}</h3>
    <p class="activity-card__text">{{ $slot }}</p>
    <a href="#register" class="activity-card__link" data-select-activity="{{ $value }}">
        Register for {{ $name }}
        <x-icon name="arrow-right" :size="16" />
    </a>
</article>
