<x-layouts.app :title="$analysis->display_title">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div class="min-w-0" data-title-editor>
            <div @class(['flex items-center gap-1.5', 'hidden' => $errors->has('job_title')]) data-title-display>
                <h1 class="truncate text-xl font-bold tracking-tight text-ink">{{ $analysis->display_title }}</h1>
                <button type="button" data-title-edit-trigger class="shrink-0 rounded-md p-1 text-ink-faint transition-colors hover:bg-surface-2 hover:text-ink" aria-label="Edit title">
                    <x-icon name="pencil" class="size-4" />
                </button>
            </div>
            <form method="POST" action="{{ route('analyses.title.update', $analysis) }}" @class(['flex items-center gap-2', 'hidden' => ! $errors->has('job_title')]) data-title-edit-form>
                @csrf
                @method('PATCH')
                <input
                    type="text"
                    name="job_title"
                    value="{{ old('job_title', $analysis->display_title) }}"
                    maxlength="200"
                    aria-label="Analysis title"
                    class="form-control mt-0 min-w-0 py-1.5 text-sm"
                >
                <button type="submit" class="btn-primary shrink-0 px-3 py-1.5 text-xs">Save</button>
                <button type="button" data-title-edit-cancel class="btn-secondary shrink-0 px-3 py-1.5 text-xs">Cancel</button>
            </form>
            @error('job_title')
                <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-ink-faint">
                {{ $analysis->created_at->diffForHumans() }} · {{ $analysis->model }}
                @if ($analysis->source_url)
                    · <a href="{{ $analysis->source_url }}" target="_blank" rel="noopener noreferrer" class="underline hover:text-ink-muted">Original posting</a>
                @endif
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <x-tailor-resume-button :analysis="$analysis" :compact="false" />
            <x-cover-letter-button :analysis="$analysis" :compact="false" />
            <form method="POST" action="{{ route('analyses.reanalyse', $analysis) }}" data-loading-text="Analysing…" data-confirm="Re-analyse this posting? This runs it through the LLM again.">
                @csrf
                <button type="submit" class="btn-secondary shrink-0">
                    <x-icon name="arrow-path" class="size-4" />
                    Re-analyse
                </button>
            </form>
        </div>
    </div>

    @error('analysis')
        <div role="alert" class="mb-4 flex items-start gap-2.5 rounded-lg border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger-text">
            <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
            <span>{{ $message }}</span>
        </div>
    @enderror

    @error('cover_letter')
        <div role="alert" class="mb-4 flex items-start gap-2.5 rounded-lg border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger-text">
            <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
            <span>{{ $message }}</span>
        </div>
    @enderror

    @error('tailored_resume')
        <div role="alert" class="mb-4 flex items-start gap-2.5 rounded-lg border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger-text">
            <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
            <span>{{ $message }}</span>
        </div>
    @enderror

    @if ($analysis->result)
        <x-analysis-result :result="$analysis->result" />
    @else
        <div role="alert" class="card border-danger-border bg-danger-soft p-4">
            <div class="flex items-center gap-2">
                <x-icon name="x-circle" class="size-5 text-danger-text" />
                <h2 class="font-semibold text-danger-text">Analysis failed</h2>
            </div>
            <p class="mt-1 text-sm text-danger-text">The model did not return valid JSON.</p>
            @if ($analysis->raw)
                <pre class="mt-3 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-surface p-3 text-xs text-ink-muted">{{ $analysis->raw }}</pre>
            @endif
        </div>
    @endif

    <details class="card group mt-6 p-4">
        <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink">
            <span class="flex items-center gap-2">
                <x-icon name="document-text" class="size-4.5 text-ink-muted" />
                Job description
            </span>
            <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
        </summary>
        <p class="mt-3 whitespace-pre-line text-sm text-ink-muted">{{ $analysis->job_text }}</p>
    </details>

    <x-job-chat :analysis="$analysis" />

</x-layouts.app>
