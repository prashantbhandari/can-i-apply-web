@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'note' => null])

@php($dotted = str_replace(['[', ']'], ['.', ''], $name))

<div>
    <label for="{{ $dotted }}" class="block font-semibold">
        {{ $label }}
        @if ($note)
            <span class="text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $note }}</span>
        @endif
    </label>
    <input
        id="{{ $dotted }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($dotted, $value) }}"
        {{ $attributes->class('form-control') }}
    >
    @if ($hint)
        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ $hint }}</p>
    @endif
    @error($dotted)
        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
