@props(['result'])

@php
    // Certain findings first, as in the browser extension.
    $byConfidence = fn (array $rows): array => collect($rows)->sortBy(fn (array $row): int => $row['confidence'] === 'certain' ? 0 : 1)->values()->all();
    $blockers = $byConfidence(array_filter($result['dealbreakers'], fn (array $row): bool => $row['severity'] === 'absolute'));
    $concerns = $byConfidence(array_filter($result['dealbreakers'], fn (array $row): bool => $row['severity'] === 'soft'));

    $banner = match ($result['verdict']) {
        'apply' => ['bg-success-soft ring-1 ring-inset ring-success-border', 'text-success-text', 'check-circle'],
        'skip' => ['bg-danger-soft ring-1 ring-inset ring-danger-border', 'text-danger-text', 'x-circle'],
        default => ['bg-warning-soft ring-1 ring-inset ring-warning-border', 'text-warning-text', 'exclamation-triangle'],
    };
@endphp

<div class="space-y-6">
    <div class="flex items-start gap-3 rounded-xl px-5 py-4 {{ $banner[0] }}">
        <x-icon :name="$banner[2]" class="mt-0.5 size-7 shrink-0 {{ $banner[1] }}" />
        <div>
            <p class="text-xl font-extrabold uppercase tracking-wide {{ $banner[1] }}">{{ $result['verdict'] }}</p>
            @if ($result['headline'] !== '')
                <p class="mt-1 text-sm text-ink">{{ $result['headline'] }}</p>
            @endif
        </div>
    </div>

    @if ($result['posting_status'] === 'evergreen')
        <div class="flex items-start gap-2.5 rounded-lg border border-warning-border bg-warning-soft px-4 py-3 text-sm text-warning-text">
            <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
            <span>This looks like an open expressions-of-interest page, not an active vacancy.</span>
        </div>
    @endif

    @foreach ([['Blockers', $blockers, 'danger'], ['Concerns', $concerns, 'neutral']] as [$heading, $rows, $tone])
        @if ($rows !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-ink-muted">{{ $heading }}</h2>
                <ul class="space-y-3">
                    @foreach ($rows as $row)
                        <li @class([
                            'card border-l-4 p-4',
                            'border-solid' => $row['confidence'] === 'certain',
                            'border-dashed' => $row['confidence'] !== 'certain',
                            'border-l-danger' => $tone === 'danger',
                            'border-l-ink-faint' => $tone === 'neutral',
                        ])>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-surface-2 px-2 py-0.5 text-xs uppercase text-ink-muted">{{ $row['category'] }}</span>
                                <span class="text-sm font-medium text-ink">{{ $row['issue'] }}</span>
                                @if ($row['confidence'] !== 'certain')
                                    <span class="rounded border border-warning-border px-1.5 py-0.5 text-xs text-warning-text">inferred</span>
                                @endif
                            </div>
                            @if ($row['evidence'] !== '')
                                <blockquote class="mt-2 border-l-2 border-border pl-3 text-sm italic text-ink-muted">{{ $row['evidence'] }}</blockquote>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach

    @if ($result['timezone_note'])
        <p class="flex items-start gap-2.5 rounded-lg border border-info-border bg-info-soft px-4 py-3 text-sm text-info-text">
            <x-icon name="clock" class="mt-0.5 size-4.5 shrink-0" />
            <span>{{ $result['timezone_note'] }}</span>
        </p>
    @endif

    @if ($result['notes'] !== [])
        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-ink-muted">Notes</h2>
            <ul class="list-disc space-y-1 pl-5 text-sm text-ink">
                @foreach ($result['notes'] as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($result['matches'] !== [])
        <details class="card group p-4" open>
            <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink">
                Matches ({{ count($result['matches']) }})
                <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
            </summary>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-ink">
                @foreach ($result['matches'] as $match)
                    <li>{{ $match['point'] }}@if ($match['evidence'] !== '') — {{ $match['evidence'] }}@endif</li>
                @endforeach
            </ul>
        </details>
    @endif

    @if ($result['gaps'] !== [])
        <details class="card group p-4" open>
            <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink">
                Gaps ({{ count($result['gaps']) }})
                <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
            </summary>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-ink">
                @foreach ($result['gaps'] as $gap)
                    <li @class(['font-medium text-danger-text' => $gap['severity'] === 'hard'])>
                        {{ $gap['point'] }}@if ($gap['severity'] !== 'hard') (bonus)@endif
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
