@props(['name', 'label' => null, 'note' => null, 'options', 'selected' => []])

@php
    $dotted = str_replace(['[', ']'], ['.', ''], $name);
    $current = (array) old($dotted, $selected);
@endphp

<fieldset>
    <legend @class(['block font-semibold', 'sr-only' => $label === null])>
        {{ $label }}
        @if ($note)
            <span class="text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $note }}</span>
        @endif
    </legend>
    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1.5">
        @foreach ($options as $option)
            <label class="inline-flex items-center gap-1.5 font-normal">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, $current, true))>
                <span>{{ $option }}</span>
            </label>
        @endforeach
    </div>
    @foreach ($errors->get($dotted.'.*') as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @endforeach
    @endforeach
</fieldset>
