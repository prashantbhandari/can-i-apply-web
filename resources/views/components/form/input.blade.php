@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'note' => null])

@php($dotted = str_replace(['[', ']'], ['.', ''], $name))

<div>
    <label for="{{ $dotted }}" class="block text-sm font-semibold text-ink">
        {{ $label }}
        @if ($note)
            <span class="text-xs font-normal text-ink-faint">{{ $note }}</span>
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
        <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
    @error($dotted)
        <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
    @enderror
</div>
