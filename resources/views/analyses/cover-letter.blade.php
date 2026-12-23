<x-layouts.app title="Cover letter">
    <div>
        <a href="{{ route('analyses.show', $analysis) }}" class="inline-flex items-center gap-1 text-xs font-medium text-ink-faint transition-colors hover:text-ink">
            <x-icon name="chevron-down" class="size-3.5 rotate-90" />
            Back to analysis
        </a>
        <div class="mb-6 flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-ink">Cover letter — {{ $analysis->display_title }}</h1>
                <p class="mt-1 text-xs text-ink-faint">
                    Generated {{ $coverLetter->created_at->diffForHumans() }} · {{ $coverLetter->model }}
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <details class="group relative shrink-0" data-dropdown>
                    <summary class="btn-secondary cursor-pointer list-none">
                        <x-icon name="arrow-down-tray" class="size-4" />
                        <x-icon name="chevron-down" class="size-3.5 text-ink-muted transition-transform group-open:rotate-180" />
                    </summary>
                    <div class="absolute right-0 z-10 mt-2 w-40 divide-y divide-border-subtle overflow-hidden rounded-lg border border-border bg-surface shadow-lg">
                        @foreach (['txt' => '.txt', 'docx' => '.docx', 'pdf' => '.pdf'] as $format => $label)
                            <a href="{{ route('analyses.cover-letter.download', [$analysis, $format]) }}" class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink transition-colors hover:bg-surface-2">
                                <x-icon name="arrow-down-tray" class="size-4" />
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </details>
                <form method="POST" action="{{ route('analyses.cover-letter.store', $analysis) }}" data-loading-text="Writing…" data-confirm="Regenerate this cover letter? This replaces the current version and runs it through the LLM again.">
                    @csrf
                    <button type="submit" class="btn-secondary shrink-0">
                        <x-icon name="arrow-path" class="size-4" />
                    </button>
                </form>
            </div>
        </div>

        <p class="mb-4 flex items-start gap-2.5 rounded-lg border border-info-border bg-info-soft px-4 py-3 text-sm text-info-text">
            <x-icon name="sparkles" class="mt-0.5 size-4.5 shrink-0" />
            <span>Written from your uploaded resume and this posting. Review and edit it before you send it anywhere.</span>
        </p>

        <form method="POST" action="{{ route('analyses.cover-letter.update', $analysis) }}" data-loading-text="Saving…">
            @csrf
            @method('PATCH')
            <div class="card p-4">
                <textarea id="cover-letter-content" name="content" rows="22" class="w-full resize-y rounded-lg border border-border bg-surface-2 px-3 py-2.5 text-sm leading-relaxed text-ink">{{ old('content', $coverLetter->content) }}</textarea>
                @error('content')
                    <p class="mt-2 text-xs text-danger-text">{{ $message }}</p>
                @enderror
            </div>
            <div class="mt-3 flex justify-end">
                <button type="submit" class="btn-primary">
                    <x-icon name="check-circle" class="size-4" />
                    Save changes
                </button>
            </div>
        </form>

        <form
            id="revise"
            method="POST"
            action="{{ route('analyses.cover-letter.revise', $analysis) }}"
            data-loading-text="Rewriting…"
            class="card mt-6 scroll-mt-6 p-4"
        >
            @csrf
            <input type="hidden" name="content" data-mirror="#cover-letter-content">
            <label for="instructions" class="flex items-center gap-2 text-sm font-medium text-ink">
                <x-icon name="sparkles" class="size-4.5 text-ink-muted" />
                Request changes
            </label>
            <p class="mt-1 text-xs text-ink-faint">Describe what to change and the LLM rewrites the letter above, including any edits you haven't saved.</p>
            <div class="mt-3 flex items-end gap-2">
                <textarea
                    id="instructions"
                    name="instructions"
                    rows="3"
                    maxlength="2000"
                    required
                    placeholder="e.g. Make it shorter and put more emphasis on my API experience"
                    class="form-control mt-0 resize-y"
                >{{ old('instructions') }}</textarea>
                <button type="submit" class="btn-primary shrink-0">
                    <x-icon name="arrow-path" class="size-4" />
                    Regenerate
                </button>
            </div>
            @error('instructions')
                <p role="alert" class="mt-2 text-xs text-danger-text">{{ $message }}</p>
            @enderror
        </form>

        <form method="POST" action="{{ route('analyses.cover-letter.destroy', $analysis) }}" class="mt-4">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-text-danger">
                <x-icon name="trash" class="size-4" />
                Delete cover letter
            </button>
        </form>
    </div>
</x-layouts.app>
