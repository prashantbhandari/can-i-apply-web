@props(['atsScore'])

@php
    $result = $atsScore->breakdown;
    $score = $atsScore->score;

    $banner = match (true) {
        $score === null => ['bg-surface-2 ring-1 ring-inset ring-border', 'text-ink-muted', 'exclamation-triangle'],
        $score >= 80 => ['bg-success-soft ring-1 ring-inset ring-success-border', 'text-success-text', 'check-circle'],
        $score >= 50 => ['bg-warning-soft ring-1 ring-inset ring-warning-border', 'text-warning-text', 'exclamation-triangle'],
        default => ['bg-danger-soft ring-1 ring-inset ring-danger-border', 'text-danger-text', 'x-circle'],
    };
@endphp

<details class="card group p-4">
    <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink">
        ATS Analysis ({{ $score === null ? 'Could not calculate an ATS score' : "{$score} / 100" }})
        <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
    </summary>
    <div class="space-y-4">
            
                <div class="mt-3 flex items-start gap-3 rounded-xl px-5 py-4 {{ $banner[0] }}">
        <x-icon :name="$banner[2]" class="mt-0.5 size-7 shrink-0 {{ $banner[1] }}" />
        <div>
            <p class="text-xl font-extrabold {{ $banner[1] }}">
                {{ $score === null ? 'Could not calculate an ATS score' : "{$score} / 100" }}
            </p>
            @if ($result && $result['summary'] !== '')
                <p class="mt-1 text-sm text-ink">{{ $result['summary'] }}</p>
            @endif
        </div>
    </div>

    @if ($result)
        @if ($result['matched_keywords'] !== [] || $result['missing_keywords'] !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-ink-muted">Keywords</h2>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($result['matched_keywords'] as $match)
                        <span title="{{ $match['evidence'] }}" class="rounded-full bg-success-soft px-2 py-1 text-xs font-medium text-success-text ring-1 ring-inset ring-success-border">
                            {{ $match['keyword'] }}
                        </span>
                    @endforeach
                    @foreach ($result['missing_keywords'] as $missing)
                        <span @class([
                            'rounded-full px-2 py-1 text-xs font-medium ring-1 ring-inset',
                            'bg-danger-soft text-danger-text ring-danger-border' => $missing['importance'] === 'required',
                            'bg-surface-2 text-ink-muted ring-border' => $missing['importance'] !== 'required',
                        ])>
                            {{ $missing['keyword'] }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($result['section_checks'] !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-ink-muted">Sections</h2>
                <ul class="space-y-1.5">
                    @foreach ($result['section_checks'] as $check)
                        <li class="flex items-start gap-2 text-sm text-ink">
                            <x-icon @class([
                                'mt-0.5 size-4 shrink-0',
                                'text-success-text' => $check['status'] === 'present',
                                'text-warning-text' => $check['status'] === 'weak',
                                'text-danger-text' => $check['status'] === 'missing',
                            ]) :name="$check['status'] === 'present' ? 'check-circle' : ($check['status'] === 'weak' ? 'exclamation-triangle' : 'x-circle')" />
                            <span>
                                <span class="font-medium capitalize">{{ $check['section'] }}</span>
                                @if ($check['note'] !== '')
                                    — {{ $check['note'] }}
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($result['formatting_issues'] !== [])
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-ink-muted">Formatting issues</h2>
                <ul class="space-y-1.5">
                    @foreach ($result['formatting_issues'] as $issue)
                        <li class="flex items-start gap-2 text-sm">
                            <span @class([
                                'mt-0.5 rounded px-1.5 py-0.5 text-xs uppercase shrink-0',
                                'bg-danger-soft text-danger-text' => $issue['severity'] === 'high',
                                'bg-warning-soft text-warning-text' => $issue['severity'] === 'medium',
                                'bg-surface-2 text-ink-muted' => $issue['severity'] === 'low',
                            ])>{{ $issue['severity'] }}</span>
                            <span class="text-ink">{{ $issue['issue'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($result['suggestions'] !== [])
            <details class="card group p-4">
                <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink">
                    Suggestions ({{ count($result['suggestions']) }})
                    <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
                </summary>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-ink">
                    @foreach ($result['suggestions'] as $suggestion)
                        <li>{{ $suggestion }}</li>
                    @endforeach
                </ul>
            </details>
        @endif
    @endif
</div>
</details>
