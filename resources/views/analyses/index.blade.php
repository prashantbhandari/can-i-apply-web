<x-layouts.app title="History">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">History</h1>
            <p class="mt-1 text-sm text-ink-muted">Every posting you've run through an analysis.</p>
        </div>
        <a href="{{ route('analyses.create') }}" class="btn-primary shrink-0">
            <x-icon name="plus" class="size-4.5" />
            New analysis
        </a>
    </div>

    <form method="GET" action="{{ route('analyses.index') }}" class="mt-6 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search by job title or posting text…" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-primary focus:outline-none">
        <button type="submit" class="btn-primary shrink-0">Search</button>
        @if ($search !== '')
            <a href="{{ route('analyses.index') }}" class="btn-text-danger shrink-0 self-center">Clear</a>
        @endif
    </form>

    @forelse ($analyses as $analysis)
        @if ($loop->first)
            <ul class="mt-6 divide-y divide-border-subtle overflow-hidden rounded-xl border border-border-subtle bg-surface">
        @endif

        <li class="flex items-center gap-4 px-4 py-3 transition-colors hover:bg-surface-2/40">
            <x-verdict-badge :verdict="$analysis->verdict" />
            <a href="{{ route('analyses.show', $analysis) }}" class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-ink">{{ $analysis->display_title }}</span>
                <span class="block text-xs text-ink-faint">
                    {{ $analysis->created_at->diffForHumans() }} · {{ $analysis->model }}
                </span>
            </a>
            <x-tailor-resume-button :analysis="$analysis" />
            <x-cover-letter-button :analysis="$analysis" />
            <form method="POST" action="{{ route('analyses.destroy', $analysis) }}" data-confirm="Delete this analysis? This can't be undone.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-text-danger">
                    <x-icon name="trash" class="size-4" />
                    Delete
                </button>
            </form>
        </li>

        @if ($loop->last)
            </ul>
        @endif
    @empty
        <div class="mt-6 flex flex-col items-center gap-3 rounded-xl border border-dashed border-border px-6 py-16 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-surface-2 text-ink-muted">
                <x-icon name="inbox" class="size-6" />
            </span>
            <p class="text-sm text-ink-muted">
                @if ($search !== '')
                    No analyses match "{{ $search }}".
                @else
                    Nothing here yet.
                    <a href="{{ route('analyses.create') }}" class="font-medium text-primary underline decoration-primary/40 underline-offset-2 hover:text-primary/80">Analyze your first posting.</a>
                @endif
            </p>
        </div>
    @endforelse

    <div class="mt-6">{{ $analyses->links() }}</div>
</x-layouts.app>
