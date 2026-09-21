@props(['name', 'label', 'checked' => false])

@php($dotted = str_replace(['[', ']'], ['.', ''], $name))

<label class="inline-flex items-center gap-1.5 font-normal">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($dotted, $checked))
        {{ $attributes->class('size-auto') }}
    >
    <span>{{ $label }}</span>
</label>
