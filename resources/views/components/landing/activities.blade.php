<section class="section activities" id="activities" aria-labelledby="activities-title">
    <div class="container">
        <x-section-heading eyebrow="Activities" title="Choose how you" highlight="want to take part" heading-id="activities-title">
            Pick one activity during registration. Activity names and descriptions are temporary.
        </x-section-heading>

        <div class="activities__grid">
            @foreach (config('event.activities') as $activity)
                <x-activity-card
                    :value="$activity['value']"
                    :name="$activity['name']"
                    :icon="$activity['icon']"
                    :number="$loop->iteration"
                >
                    {{ $activity['description'] }}
                </x-activity-card>
            @endforeach
        </div>
    </div>
</section>
