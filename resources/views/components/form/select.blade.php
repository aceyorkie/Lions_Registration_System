@props([
    'name',
    'label',
    'options' => [],
    'placeholder' => 'Select an option',
    'icon' => null,
    'required' => true,
])

{{-- $options: array<int, array{value: string, name: string}> --}}
<x-form.field :name="$name" :label="$label" :icon="$icon" :required="$required">
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @required($required)
        aria-describedby="{{ $name }}-error"
        {{ $attributes->merge(['class' => 'field__control field__control--select']) }}
    >
        <option value="" disabled selected>{{ $placeholder }}</option>
        @foreach ($options as $option)
            <option value="{{ $option['value'] }}">{{ $option['name'] }}</option>
        @endforeach
    </select>
    <span class="field__chevron"><x-icon name="chevron-down" :size="18" /></span>
</x-form.field>
