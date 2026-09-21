@props(['result'])

@php
    // Certain findings first, as in the browser extension.
    $byConfidence = fn (array $rows): array => collect($rows)->sortBy(fn (array $row): int => $row['confidence'] === 'certain' ? 0 : 1)->values()->all();
    $blockers = $byConfidence(array_filter($result['dealbreakers'], fn (array $row): bool => $row['severity'] === 'absolute'));
    $concerns = $byConfidence(array_filter($result['dealbreakers'], fn (array $row): bool => $row['severity'] === 'soft'));

    $banner = match ($result['verdict']) {
        'apply' => 'bg-green-700',
        'skip' => 'bg-red-700',
        default => 'bg-amber-700',
    };
@endphp

<div class="space-y-6">
    <div class="rounded-xl px-5 py-4 text-white {{ $banner }}">
        <p class="text-2xl font-extrabold uppercase">{{ $result['verdict'] }}</p>
        @if ($result['headline'] !== '')
            <p class="mt-1 text-sm text-white/90">{{ $result['headline'] }}</p>
        @endif
    </div>

    @if ($result['posting_status'] === 'evergreen')
        <div class="rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900 dark:border-yellow-800 dark:bg-yellow-950 dark:text-yellow-200">
            This looks like an open expressions-of-interest page, not an active vacancy.
        </div>
    @endif

    @foreach ([['Blockers', $blockers, 'red'], ['Concerns', $concerns, 'neutral']] as [$heading, $rows, $tone])
        @if ($rows !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ $heading }}</h2>
                <ul class="space-y-3">
                    @foreach ($rows as $row)
                        <li @class([
                            'rounded-lg border-l-4 bg-white p-4 dark:bg-neutral-900',
                            'border-solid' => $row['confidence'] === 'certain',
                            'border-dashed' => $row['confidence'] !== 'certain',
                            'border-red-600' => $tone === 'red',
                            'border-neutral-400' => $tone === 'neutral',
                        ])>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-neutral-100 px-2 py-0.5 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">{{ $row['category'] }}</span>
                                <span class="text-sm font-medium">{{ $row['issue'] }}</span>
                                @if ($row['confidence'] !== 'certain')
                                    <span class="rounded border border-amber-400 px-1.5 py-0.5 text-xs text-amber-700 dark:text-amber-300">inferred</span>
                                @endif
                            </div>
                            @if ($row['evidence'] !== '')
                                <blockquote class="mt-2 border-l-2 border-neutral-300 pl-3 text-sm italic text-neutral-600 dark:border-neutral-700 dark:text-neutral-400">{{ $row['evidence'] }}</blockquote>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach

    @if ($result['timezone_note'])
        <p class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-200">{{ $result['timezone_note'] }}</p>
    @endif

    @if ($result['notes'] !== [])
        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-neutral-500 dark:text-neutral-400">Notes</h2>
            <ul class="list-disc space-y-1 pl-5 text-sm">
                @foreach ($result['notes'] as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($result['matches'] !== [])
        <details class="rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
            <summary class="cursor-pointer text-sm font-medium">Matches ({{ count($result['matches']) }})</summary>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm">
                @foreach ($result['matches'] as $match)
                    <li>{{ $match['point'] }}@if ($match['evidence'] !== '') — {{ $match['evidence'] }}@endif</li>
                @endforeach
            </ul>
        </details>
    @endif

    @if ($result['gaps'] !== [])
        <details class="rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
            <summary class="cursor-pointer text-sm font-medium">Gaps ({{ count($result['gaps']) }})</summary>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm">
                @foreach ($result['gaps'] as $gap)
                    <li @class(['font-medium text-red-700 dark:text-red-400' => $gap['severity'] === 'hard'])>
                        {{ $gap['point'] }}@if ($gap['severity'] !== 'hard') (bonus)@endif
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
