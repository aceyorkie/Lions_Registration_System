@props(['activities' => collect()])

@php
    $total = $activities->count();
    $initialVisible = min(4, $total);
    $navVisibilityClass = match (true) {
        $total > 4 => '',
        $total > 2 => 'is-tablet-down',
        $total > 1 => 'is-mobile-only',
        default => '',
    };
@endphp

<section class="section activities" id="activities" aria-labelledby="activities-title">
    <div class="container">
        <x-section-heading eyebrow="Activities" title="Choose how you" highlight="want to take part" heading-id="activities-title">
            Pick one activity during registration. All currently available event activities are listed below.
        </x-section-heading>

        @if ($activities->isNotEmpty())
            <div class="activities__carousel">
                @if ($total > 1)
                    <button
                        type="button"
                        class="activities__nav-btn activities__nav-btn--prev {{ $navVisibilityClass }}"
                        data-activities-prev
                        aria-label="Previous activities"
                        disabled
                    >
                        <x-icon name="arrow-left" :size="18" />
                    </button>
                @endif

                <div class="activities__grid" data-activities-grid>
                    @foreach ($activities as $activity)
                        <x-activity-card
                            :value="(string) $activity->id"
                            :name="$activity->name"
                            :venue="$activity->venue"
                            :schedule="$activity->isScheduleTba() ? null : $activity->displaySchedule()"
                            :availability="$activity->availability"
                            :number="$loop->iteration"
                        >
                            {{ $activity->description }}
                        </x-activity-card>
                    @endforeach
                </div>

                @if ($total > 1)
                    <button
                        type="button"
                        class="activities__nav-btn activities__nav-btn--next {{ $navVisibilityClass }}"
                        data-activities-next
                        aria-label="Next activities"
                    >
                        <x-icon name="arrow-right" :size="18" />
                    </button>
                @endif
            </div>

            @if ($total > 1)
                <div class="activities__meta-bar {{ $navVisibilityClass }}">
                    <span class="activities__counter" data-activities-counter aria-live="polite">
                        01&ndash;{{ str_pad((string) $initialVisible, 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $total, 2, '0', STR_PAD_LEFT) }}
                    </span>
                </div>
            @endif
        @else
            <p class="section-head__text" style="text-align:center;">No active activities are currently open for registration. Please check back soon.</p>
        @endif
    </div>
</section>
