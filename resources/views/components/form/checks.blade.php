@props(['name', 'label' => null, 'note' => null, 'options', 'selected' => []])

@php
    $dotted = str_replace(['[', ']'], ['.', ''], $name);
    $current = (array) old($dotted, $selected);
@endphp

<fieldset>
    <legend @class(['block text-sm font-semibold text-ink', 'sr-only' => $label === null])>
        {{ $label }}
        @if ($note)
            <span class="text-xs font-normal text-ink-faint">{{ $note }}</span>
        @endif
    </legend>
    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1.5">
        @foreach ($options as $option)
            <label class="inline-flex cursor-pointer items-center gap-1.5 font-normal text-ink">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" class="size-4 cursor-pointer accent-primary" @checked(in_array($option, $current, true))>
                <span>{{ $option }}</span>
            </label>
        @endforeach
    </div>
    @foreach ($errors->get($dotted.'.*') as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
        @endforeach
    @endforeach
</fieldset>
