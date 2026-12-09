@props(['id', 'title' => null])

{{-- Reusable accessible modal built on the native <dialog> element. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->merge(['class' => 'modal']) }}>
    <div class="modal__card">
        <button type="button" class="modal__close" aria-label="Close dialog" data-close-dialog>
            <x-icon name="x" :size="20" />
        </button>

        {{ $slot }}
    </div>
</dialog>
