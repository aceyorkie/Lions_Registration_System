@props(['activities' => collect()])

@php
    $initialLimit = 4;
    $hasMore = $activities->count() > $initialLimit;
@endphp

<section class="section activities" id="activities" aria-labelledby="activities-title">
    <div class="container">
        <x-section-heading eyebrow="Activities" title="Choose how you" highlight="want to take part" heading-id="activities-title">
            Pick one activity during registration. All currently available event activities are listed below.
        </x-section-heading>

        @if ($activities->isNotEmpty())
            <div class="activities__grid" data-activities-grid>
                @foreach ($activities as $activity)
                    <x-activity-card
                        :value="(string) $activity->id"
                        :name="$activity->name"
                        :icon="$activity->icon ?: 'sparkles'"
                        :number="$loop->iteration"
                        :data-activity-extra="$loop->iteration > $initialLimit ? 'true' : null"
                        :hidden="$loop->iteration > $initialLimit"
                    >
                        {{ $activity->description }}
                    </x-activity-card>
                @endforeach
            </div>

            @if ($hasMore)
                <div class="activities__more">
                    <x-button
                        type="button"
                        variant="ghost"
                        size="md"
                        data-activities-toggle
                        aria-expanded="false"
                    >
                        See More
                    </x-button>
                </div>
            @endif
        @else
            <p class="section-head__text" style="text-align:center;">No active activities are currently open for registration. Please check back soon.</p>
        @endif
    </div>
</section>
