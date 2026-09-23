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
        <label class="inline-flex flex-none cursor-pointer items-center gap-1.5 text-[13px] font-normal text-ink-muted">
            <input type="checkbox" name="customDealbreakers[{{ $index }}][hard]" value="1" class="size-4 cursor-pointer accent-primary" @checked($row['hard'] ?? false)>
            hard
        </label>
        <button type="button" data-remove-row class="btn-ghost">Remove</button>
    </div>
    @foreach ($errors->get("customDealbreakers.$index.*") as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
        @endforeach
    @endforeach
</div>
