@php
    $legal = config('event.legal', [
        'registration_terms' => 'The official registration terms will be published here once they are finalised by the event organisers.',
        'privacy_policy' => 'The official privacy policy describing how participant information is collected, used and stored will be published here.',
        'is_published' => false,
    ]);
    $termsParagraphs = preg_split('/\R{2,}/', trim((string) ($legal['registration_terms'] ?? ''))) ?: [];
    $privacyParagraphs = preg_split('/\R{2,}/', trim((string) ($legal['privacy_policy'] ?? ''))) ?: [];
@endphp

<x-modal id="terms-dialog" title="Registration Terms & Privacy Policy" class="modal--terms">
    <div class="terms">
        <span class="terms__icon" aria-hidden="true"><x-icon name="clipboard" :size="22" /></span>
        <h2 class="terms__title" id="terms-dialog-title">Registration Terms &amp; Privacy Policy</h2>
        <p class="terms__badge">{{ ! empty($legal['is_published']) ? 'Official Policy' : 'Placeholder content' }}</p>

        <h3>Registration Terms</h3>
        @foreach ($termsParagraphs as $paragraph)
            <p>{!! nl2br(e(trim($paragraph))) !!}</p>
        @endforeach

        <h3>Privacy Policy</h3>
        @foreach ($privacyParagraphs as $paragraph)
            <p>{!! nl2br(e(trim($paragraph))) !!}</p>
        @endforeach

        <x-button variant="primary" class="terms__button" data-close-dialog>I understand</x-button>
    </div>
</x-modal>
