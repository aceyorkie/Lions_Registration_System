<section class="section section--tinted highlights" id="highlights" aria-labelledby="highlights-title">
    <div class="container">
        <x-section-heading eyebrow="Event Highlights" title="What makes this event" highlight="worth attending" heading-id="highlights-title">
            Be part of a meaningful gathering that celebrates service, leadership, and fellowship. Connect with fellow Lions members, gain valuable insights, and recognize the dedication that drives our mission to serve communities.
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
