@props(['index', 'row' => [], 'proficiencies'])

<div data-repeat-row class="my-2">
    <div class="flex items-center gap-2">
        <input
            type="text"
            name="languages[{{ $index }}][language]"
            value="{{ $row['language'] ?? '' }}"
            placeholder="Language"
            aria-label="Language"
            class="form-control mt-0 min-w-0 flex-auto"
        >
        <select name="languages[{{ $index }}][proficiency]" aria-label="Proficiency" class="form-control mt-0 w-[170px] flex-none">
            @foreach ($proficiencies as $proficiency)
                <option value="{{ $proficiency }}" @selected(($row['proficiency'] ?? 'professional') === $proficiency)>{{ $proficiency }}</option>
            @endforeach
        </select>
        <button type="button" data-remove-row class="btn-ghost">Remove</button>
    </div>
    @foreach ($errors->get("languages.$index.*") as $messages)
        @foreach ($messages as $message)
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @endforeach
    @endforeach
</div>
