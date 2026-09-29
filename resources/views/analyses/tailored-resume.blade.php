<x-layouts.app title="Tailored resume">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('analyses.show', $analysis) }}" class="inline-flex items-center gap-1 text-xs font-medium text-ink-faint transition-colors hover:text-ink">
                <x-icon name="chevron-down" class="size-3.5 rotate-90" />
                Back to analysis
            </a>
            <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-ink">Tailored resume — {{ $analysis->display_title }}</h1>
            <p class="mt-1 text-xs text-ink-faint">
                Generated {{ $tailoredResume->created_at->diffForHumans() }} · {{ $tailoredResume->model }}
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <details class="group relative shrink-0" data-dropdown>
                <summary class="btn-secondary cursor-pointer list-none">
                    <x-icon name="arrow-down-tray" class="size-4" />
                    Download
                    <x-icon name="chevron-down" class="size-3.5 text-ink-muted transition-transform group-open:rotate-180" />
                </summary>
                <div class="absolute right-0 z-10 mt-2 w-40 divide-y divide-border-subtle overflow-hidden rounded-lg border border-border bg-surface shadow-lg">
                    <a href="{{ route('analyses.tailored-resume.download', [$analysis, 'txt']) }}" class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink transition-colors hover:bg-surface-2">
                        <x-icon name="arrow-down-tray" class="size-4" />
                        .txt
                    </a>
                    @if ($tailoredResume->sections !== null)
                        <a href="{{ route('analyses.tailored-resume.download', [$analysis, 'docx']) }}" class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink transition-colors hover:bg-surface-2">
                            <x-icon name="arrow-down-tray" class="size-4" />
                            .docx
                        </a>
                        <a href="{{ route('analyses.tailored-resume.download', [$analysis, 'pdf']) }}" class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink transition-colors hover:bg-surface-2">
                            <x-icon name="arrow-down-tray" class="size-4" />
                            .pdf
                        </a>
                    @endif
                </div>
            </details>
            <form method="POST" action="{{ route('analyses.tailored-resume.store', $analysis) }}" data-loading-text="Tailoring…" data-confirm="Regenerate this tailored resume? This replaces the current version and runs it through the LLM again.">
                @csrf
                <button type="submit" class="btn-secondary shrink-0">
                    <x-icon name="arrow-path" class="size-4" />
                    Regenerate
                </button>
            </form>
            <form method="POST" action="{{ route('analyses.tailored-resume.ats-score.store', $analysis) }}" data-loading-text="Scoring…">
                @csrf
                <button type="submit" class="btn-secondary shrink-0">
                    <x-icon name="chart-bar" class="size-4" />
                    {{ $atsScore ? 'Recalculate ATS score' : 'Analyse ATS score' }}
                </button>
            </form>
        </div>
    </div>

    @error('ats_score')
        <p class="mb-4 flex items-start gap-2.5 rounded-lg border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger-text">
            <x-icon name="x-circle" class="mt-0.5 size-4.5 shrink-0" />
            <span>{{ $message }}</span>
        </p>
    @enderror

    @if ($tailoredResume->sections === null)
        <p class="mb-4 flex items-start gap-2.5 rounded-lg border border-warning-border bg-warning-soft px-4 py-3 text-sm text-warning-text">
            <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
            <span>Word and PDF downloads aren't available for this generation — regenerate to enable them.</span>
        </p>
    @endif

    <p class="mb-4 flex items-start gap-2.5 rounded-lg border border-info-border bg-info-soft px-4 py-3 text-sm text-info-text">
        <x-icon name="sparkles" class="mt-0.5 size-4.5 shrink-0" />
        <span>Reworded and reordered to match this posting — your skills, experience, and education are unchanged. Review it before you send it anywhere.</span>
    </p>

    @if ($atsScore !== null)
        <div class="mb-6">
            <x-ats-score-result :ats-score="$atsScore" />
        </div>
    @endif

    <form method="POST" action="{{ route('analyses.tailored-resume.update', $analysis) }}" data-loading-text="Saving…">
        @csrf
        @method('PATCH')
        <div class="card p-4">
            <textarea name="content" rows="28" class="w-full resize-y rounded-lg border border-border bg-surface-2 px-3 py-2.5 font-mono text-xs leading-relaxed text-ink">{{ old('content', $tailoredResume->content) }}</textarea>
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

    <form method="POST" action="{{ route('analyses.tailored-resume.destroy', $analysis) }}" class="mt-4">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-text-danger">
            <x-icon name="trash" class="size-4" />
            Delete tailored resume
        </button>
    </form>
</x-layouts.app>
