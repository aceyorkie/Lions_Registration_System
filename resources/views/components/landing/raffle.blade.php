@php
    $ticketPrice = app(\App\Services\SiteSettingsService::class)->raffleTicketPrice();
    $formattedTicketPrice = fmod($ticketPrice, 1.0) === 0.0
        ? '₱'.number_format($ticketPrice, 0)
        : '₱'.number_format($ticketPrice, 2);

    $prizeHighlights = [
        ['kicker' => 'Grand Prize', 'value' => 'Brand New VinFast VF3', 'featured' => true],
        ['kicker' => 'Major Prize', 'value' => '1 Brand New E-Bike', 'featured' => false],
        ['kicker' => 'Cash Prizes', 'value' => '2× ₱25,000 & 10× ₱5,000', 'featured' => false],
        ['kicker' => 'Total Winners', 'value' => '14 Lucky Winners', 'featured' => false],
    ];
@endphp

<section class="section raffle" id="raffle" aria-labelledby="raffle-title">
    <div class="raffle__backdrop" aria-hidden="true"></div>
    <div class="raffle__grid-bg" aria-hidden="true"></div>

    <div class="container raffle__inner">
        <div class="raffle__grid">
            <div class="raffle__stage">
                <button
                    type="button"
                    class="raffle__media"
                    data-open-dialog="raffle-preview-dialog"
                    aria-label="Enlarge Lions International Raffle prizes poster"
                >
                    <img
                        src="{{ asset('images/raffle-prizes.jpg') }}"
                        alt="Lions International Raffle prizes: Grand Prize Brand New VinFast VF3, 1 E-Bike, 2 winners of ₱25,000 cash each, and 10 winners of ₱5,000 cash each"
                        class="raffle__img"
                        loading="lazy"
                    >
                    <span class="raffle__zoom-pill" aria-hidden="true">
                        <x-icon name="zoom-in" :size="14" />
                        <span>View Full Poster</span>
                    </span>
                </button>
            </div>

            <div class="raffle__panel">
                <h3 class="raffle__title">
                    Buy your ticket now &amp; <span class="text-accent">support the cause</span>
                </h3>

                <p class="raffle__text">
                    Your raffle ticket directly supports Lions Club humanitarian initiatives across our district—while giving you a chance to take home a brand-new <strong>VinFast VF3</strong>, an <strong>E-Bike</strong>, or cash prizes.
                </p>

                <div class="raffle__price">
                    <span class="raffle__price-label">Ticket Price</span>
                    <div class="raffle__price-row">
                        <strong class="raffle__price-value">{{ $formattedTicketPrice }}</strong>
                        <span class="raffle__price-unit">per raffle ticket</span>
                    </div>
                </div>

                <p class="raffle__note">
                    Available through your Lions Club or District Council representative.
                </p>
            </div>
        </div>

        <dl class="raffle__stats" aria-label="Raffle prize highlights">
            @foreach ($prizeHighlights as $stat)
                <div @class(['raffle__stat', 'raffle__stat--featured' => $stat['featured']])>
                    <dt class="raffle__stat-kicker">{{ $stat['kicker'] }}</dt>
                    <dd class="raffle__stat-value">{{ $stat['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    <x-modal id="raffle-preview-dialog" title="Lions International Grand Raffle Prizes" class="modal--raffle">
        <div class="raffle-modal">
            <span class="eyebrow">Charity Raffle</span>
            <h2 class="qr-modal__title" id="raffle-preview-dialog-title">Official Raffle Prizes</h2>
            <p class="qr-modal__sub">14 exciting prizes up for grabs — {{ $formattedTicketPrice }} per ticket.</p>
            <div class="raffle-modal__frame">
                <img
                    src="{{ asset('images/raffle-prizes.jpg') }}"
                    alt="Full-size Lions International Raffle prizes poster"
                >
            </div>
            <x-button variant="primary" size="md" class="success__button" data-close-dialog>Close Preview</x-button>
        </div>
    </x-modal>
</section>
