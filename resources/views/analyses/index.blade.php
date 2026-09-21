<x-layouts.app title="History">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">History</h1>
        <a href="{{ route('analyses.create') }}" class="text-sm underline">New analysis</a>
    </div>

    @forelse ($analyses as $analysis)
        @if ($loop->first)
            <ul class="mt-6 divide-y divide-neutral-200 rounded-lg border border-neutral-200 bg-white dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-900">
        @endif

        <li class="flex items-center gap-4 px-4 py-3">
            <x-verdict-badge :verdict="$analysis->verdict" />
            <a href="{{ route('analyses.show', $analysis) }}" class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium">{{ $analysis->display_title }}</span>
                <span class="block text-xs text-neutral-500 dark:text-neutral-400">
                    {{ $analysis->created_at->diffForHumans() }} · {{ $analysis->model }}
                </span>
            </a>
            <form method="POST" action="{{ route('analyses.destroy', $analysis) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs text-neutral-500 hover:text-red-600 dark:text-neutral-400">Delete</button>
            </form>
        </li>

        @if ($loop->last)
            </ul>
        @endif
    @empty
        <p class="mt-6 text-sm text-neutral-600 dark:text-neutral-400">
            Nothing here yet. <a href="{{ route('analyses.create') }}" class="underline">Analyze your first posting.</a>
        </p>
    @endforelse

    <div class="mt-6">{{ $analyses->links() }}</div>
</x-layouts.app>
