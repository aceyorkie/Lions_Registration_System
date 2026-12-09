@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'type' => 'button',
])

@php
    $classes = "btn btn--{$variant} btn--{$size}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span class="btn__label">{{ $slot }}</span>
        @if ($icon)
            <span class="btn__icon"><x-icon :name="$icon" :size="16" /></span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span class="btn__label">{{ $slot }}</span>
        @if ($icon)
            <span class="btn__icon"><x-icon :name="$icon" :size="16" /></span>
        @endif
    </button>
@endif
