<x-layouts.app :title="$analysis->display_title">
    <div class="mb-4 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="truncate text-xl font-semibold">{{ $analysis->display_title }}</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                {{ $analysis->created_at->diffForHumans() }} · {{ $analysis->model }}
            </p>
        </div>
        <form method="POST" action="{{ route('analyses.reanalyse', $analysis) }}" data-loading-text="Analysing…">
            @csrf
            <button type="submit" class="shrink-0 rounded-lg border border-neutral-300 px-3 py-1.5 text-sm hover:bg-neutral-100 disabled:opacity-60 dark:border-neutral-700 dark:hover:bg-neutral-800">
                Re-analyse
            </button>
        </form>
    </div>

    @error('analysis')
        <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            {{ $message }}
        </div>
    @enderror

    @if ($analysis->result)
        <x-analysis-result :result="$analysis->result" />
    @else
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950">
            <h2 class="font-semibold text-red-800 dark:text-red-200">Analysis failed</h2>
            <p class="mt-1 text-sm text-red-800 dark:text-red-200">The model did not return valid JSON.</p>
            @if ($analysis->raw)
                <pre class="mt-3 max-h-64 overflow-auto whitespace-pre-wrap rounded bg-white p-3 text-xs dark:bg-neutral-900">{{ $analysis->raw }}</pre>
            @endif
        </div>
    @endif

    <details class="mt-6 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
        <summary class="cursor-pointer text-sm font-medium">Job description</summary>
        <p class="mt-3 whitespace-pre-line text-sm text-neutral-700 dark:text-neutral-300">{{ $analysis->job_text }}</p>
    </details>
</x-layouts.app>
