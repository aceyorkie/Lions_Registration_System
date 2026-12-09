@props([
    'eyebrow' => null,
    'title',
    'highlight' => null,
    'align' => 'center',
    'headingId' => null,
])

<div {{ $attributes->merge(['class' => "section-heading section-heading--{$align}"]) }}>
    @if ($eyebrow)
        <span class="eyebrow">{{ $eyebrow }}</span>
    @endif
    <h2 class="section-heading__title" @if ($headingId) id="{{ $headingId }}" @endif>
        {{ $title }}
        @if ($highlight)
            <span class="text-gradient">{{ $highlight }}</span>
        @endif
    </h2>
    @if ($slot->isNotEmpty())
        <p class="section-heading__lead">{{ $slot }}</p>
    @endif
</div>
