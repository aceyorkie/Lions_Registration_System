@props(['name', 'required' => true])

<div class="field field--checkbox" data-field="{{ $name }}">
    <label class="checkbox" for="{{ $name }}">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="checkbox"
            value="1"
            @required($required)
            aria-describedby="{{ $name }}-error"
            {{ $attributes->merge(['class' => 'checkbox__input']) }}
        >
        <span class="checkbox__box" aria-hidden="true"><x-icon name="check" :size="14" /></span>
        <span class="checkbox__text">{{ $slot }}</span>
    </label>
    <p id="{{ $name }}-error" class="field__error" aria-live="polite"></p>
</div>
