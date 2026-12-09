@props([
    'name',
    'label',
    'placeholder' => null,
    'icon' => null,
    'rows' => 3,
    'required' => true,
    'autocomplete' => null,
])

<x-form.field :name="$name" :label="$label" :icon="$icon" :required="$required">
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        aria-describedby="{{ $name }}-error"
        {{ $attributes->merge(['class' => 'field__control field__control--textarea']) }}
    ></textarea>
</x-form.field>
