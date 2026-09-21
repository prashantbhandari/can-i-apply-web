@props(['name', 'label' => null, 'note' => null, 'value' => [], 'placeholder' => ''])

@php
    $dotted = str_replace(['[', ']'], ['.', ''], $name);
    $tags = array_values((array) old($dotted, $value));
@endphp

{{--
    A chip editor: type a value and press Enter or comma. resources/js/profile-form.js
    turns data-tags into chips and keeps one hidden <input name="…[]"> per chip.
--}}
<div>
    @if ($label)
        <label for="{{ $dotted }}-in" class="block font-semibold">
            {{ $label }}
            @if ($note)
                <span class="text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $note }}</span>
            @endif
        </label>
    @endif
    <div
        data-tag-input
        data-name="{{ $name }}[]"
        data-tags="{{ json_encode($tags) }}"
        class="mt-1 flex flex-wrap items-center gap-1.5 rounded-[7px] border border-neutral-300 bg-white p-1.5 focus-within:border-blue-600 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-blue-600 dark:border-neutral-700 dark:bg-neutral-900"
    >
        <input
            id="{{ $dotted }}-in"
            type="text"
            placeholder="{{ $placeholder }}"
            @if (! $label) aria-label="{{ $placeholder }}" @endif
            class="min-w-[120px] flex-[1_0_120px] border-0 bg-transparent p-1 text-sm outline-none"
        >
    </div>
    @foreach ($errors->get($dotted.'.*') as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @endforeach
    @endforeach
</div>
