@props(['name', 'label', 'checked' => false])

@php($dotted = str_replace(['[', ']'], ['.', ''], $name))

<label class="inline-flex cursor-pointer items-center gap-1.5 font-normal text-ink">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($dotted, $checked))
        {{ $attributes->class('size-4 cursor-pointer accent-primary') }}
    >
    <span>{{ $label }}</span>
</label>
