@props([
    'label',
    'icon' => 'sparkles',
    'tone' => 'blue',
    'key' => null,
    'metaKey' => null,
    'value' => '0',
    'meta' => null,
])

<article {{ $attributes->merge(['class' => 'kpi-card']) }}>
    <div class="kpi-card__top">
        <span class="kpi-card__icon kpi-card__icon--{{ $tone }}">
            <x-icon :name="$icon" :size="18" />
        </span>
        <span class="kpi-card__label">{{ $label }}</span>
    </div>
    <div class="kpi-card__body">
        <strong class="kpi-card__value" @if ($key) data-kpi="{{ $key }}" @endif>{{ $value }}</strong>
        @if ($meta || $metaKey)
            <span class="kpi-card__meta kpi-card__meta--{{ $tone }}" @if ($metaKey) data-kpi-meta="{{ $metaKey }}" @endif>{{ $meta }}</span>
        @endif
    </div>
</article>
