@props([
    'name',
    'label',
    'type' => 'text',
    'placeholder' => null,
    'icon' => null,
    'required' => true,
    'autocomplete' => null,
])

<x-form.field :name="$name" :label="$label" :icon="$icon" :required="$required">
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        placeholder="{{ $placeholder }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        aria-describedby="{{ $name }}-error"
        {{ $attributes->merge(['class' => 'field__control']) }}
    >
</x-form.field>
