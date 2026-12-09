@props([
    'name',
    'label',
    'icon' => null,
    'required' => true,
])

{{-- Shared wrapper: label, leading icon, validity indicator and error message. --}}
<div class="field" data-field="{{ $name }}">
    <label for="{{ $name }}" class="field__label">
        {{ $label }}
        @if ($required)
            <span class="field__required" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        @endif
    </label>

    <div @class(['field__wrap', 'field__wrap--icon' => $icon])>
        @if ($icon)
            <span class="field__icon"><x-icon :name="$icon" :size="18" /></span>
        @endif

        {{ $slot }}

        <span class="field__status field__status--valid"><x-icon name="check-circle" :size="18" /></span>
        <span class="field__status field__status--invalid"><x-icon name="alert-circle" :size="18" /></span>
    </div>

    <p id="{{ $name }}-error" class="field__error" aria-live="polite"></p>
</div>
