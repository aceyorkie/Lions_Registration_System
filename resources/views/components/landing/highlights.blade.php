<section class="section section--tinted highlights" id="highlights" aria-labelledby="highlights-title">
    <div class="container">
        <x-section-heading eyebrow="Event Highlights" title="What makes this event" highlight="worth attending" heading-id="highlights-title">
            Sample highlights are shown below. They will be replaced with the official programme once confirmed.
        </x-section-heading>

        <div class="highlights__grid">
            @foreach (config('event.highlights') as $highlight)
                <x-highlight-card :icon="$highlight['icon']" :title="$highlight['title']" :featured="$loop->index === 1">
                    {{ $highlight['description'] }}
                </x-highlight-card>
            @endforeach
        </div>
    </div>
</section>
