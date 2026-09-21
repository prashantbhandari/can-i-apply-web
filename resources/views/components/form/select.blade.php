@props(['name', 'label', 'options', 'value' => null, 'hint' => null, 'note' => null])

@php($dotted = str_replace(['[', ']'], ['.', ''], $name))

<div>
    <label for="{{ $dotted }}" class="block font-semibold">
        {{ $label }}
        @if ($note)
            <span class="text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $note }}</span>
        @endif
    </label>
    <select id="{{ $dotted }}" name="{{ $name }}" {{ $attributes->class('form-control') }}>
        @foreach ($options as $optionValue => $optionLabel)
            {{-- A plain list uses each item as both value and label. --}}
            @php($optionValue = array_is_list($options) ? $optionLabel : $optionValue)
            <option value="{{ $optionValue }}" @selected((string) old($dotted, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($hint)
        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ $hint }}</p>
    @endif
    @error($dotted)
        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
