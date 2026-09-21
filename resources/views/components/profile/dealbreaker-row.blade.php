@props(['index', 'row' => []])

<div data-repeat-row class="my-2">
    <div class="flex items-center gap-2">
        <input
            type="text"
            name="customDealbreakers[{{ $index }}][text]"
            value="{{ $row['text'] ?? '' }}"
            placeholder="e.g. no equity-only compensation"
            aria-label="Dealbreaker"
            class="form-control mt-0 min-w-0 flex-auto"
        >
        <label class="inline-flex flex-none items-center gap-1.5 text-[13px] font-normal text-neutral-500 dark:text-neutral-400">
            <input type="checkbox" name="customDealbreakers[{{ $index }}][hard]" value="1" @checked($row['hard'] ?? false)>
            hard
        </label>
        <button type="button" data-remove-row class="btn-ghost">Remove</button>
    </div>
    @foreach ($errors->get("customDealbreakers.$index.*") as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @endforeach
    @endforeach
</div>
