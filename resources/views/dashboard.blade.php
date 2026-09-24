<x-layouts.app title="Dashboard">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Dashboard</h1>
            <p class="mt-1 text-sm text-ink-muted">An overview of your job search.</p>
        </div>
        <a href="{{ route('analyses.create') }}" class="btn-primary shrink-0">
            <x-icon name="plus" class="size-4.5" />
            New analysis
        </a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">Analysed</p>
            <p class="mt-1 text-2xl font-bold text-ink">{{ $totalAnalyses }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">Apply</p>
            <p class="mt-1 text-2xl font-bold text-success-text">{{ $verdictCounts['apply'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">Caution</p>
            <p class="mt-1 text-2xl font-bold text-warning-text">{{ $verdictCounts['caution'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">Skip</p>
            <p class="mt-1 text-2xl font-bold text-danger-text">{{ $verdictCounts['skip'] }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-ink">Recent activity</h2>
                <a href="{{ route('analyses.index') }}" class="text-xs font-medium text-primary hover:text-primary/80">View all</a>
            </div>

            @forelse ($recentAnalyses as $analysis)
                @if ($loop->first)
                    <ul class="mt-3 divide-y divide-border-subtle">
                @endif

                <li class="flex items-center gap-3 py-2.5">
                    <x-verdict-badge :verdict="$analysis->verdict" />
                    <a href="{{ route('analyses.show', $analysis) }}" class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-ink">{{ $analysis->display_title }}</span>
                        <span class="block text-xs text-ink-faint">{{ $analysis->created_at->diffForHumans() }}</span>
                    </a>
                    <x-tailor-resume-button :analysis="$analysis" />
                </li>

                @if ($loop->last)
                    </ul>
                @endif
            @empty
                <p class="mt-3 text-sm text-ink-muted">
                    Nothing here yet.
                    <a href="{{ route('analyses.create') }}" class="font-medium text-primary underline decoration-primary/40 underline-offset-2 hover:text-primary/80">Analyze your first posting.</a>
                </p>
            @endforelse
        </section>

        <section class="card p-5">
            <h2 class="text-sm font-semibold text-ink">Setup</h2>

            <ul class="mt-3 space-y-1 text-sm">
                <li>
                    <a href="{{ route('profile.edit') }}" class="flex items-center justify-between gap-3 rounded-lg px-1.5 py-2 transition-colors hover:bg-surface-2/40">
                        <span class="flex items-center gap-2 text-ink">
                            <x-icon name="user" class="size-4.5 text-ink-muted" />
                            Profile
                        </span>
                        <span @class(['text-xs font-medium', 'text-success-text' => $profileReady, 'text-warning-text' => ! $profileReady])>
                            {{ $profileReady ? 'Ready' : $completeness.'% complete' }}
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('profile.edit') }}" class="flex items-center justify-between gap-3 rounded-lg px-1.5 py-2 transition-colors hover:bg-surface-2/40">
                        <span class="flex items-center gap-2 text-ink">
                            <x-icon name="document-text" class="size-4.5 text-ink-muted" />
                            Resume
                        </span>
                        <span @class(['text-xs font-medium', 'text-success-text' => $resume?->parsed_data, 'text-warning-text' => ! $resume || ! $resume->parsed_data])>
                            {{ $resume ? ($resume->parsed_data ? 'Uploaded' : 'Needs parsing') : 'Not uploaded' }}
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('settings.edit') }}" class="flex items-center justify-between gap-3 rounded-lg px-1.5 py-2 transition-colors hover:bg-surface-2/40">
                        <span class="flex items-center gap-2 text-ink">
                            <x-icon name="cog" class="size-4.5 text-ink-muted" />
                            LLM provider
                        </span>
                        <span @class(['text-xs font-medium', 'text-success-text' => $llmSetting->hasApiKey(), 'text-warning-text' => ! $llmSetting->hasApiKey()])>
                            {{ $llmSetting->hasApiKey() ? ucfirst($llmSetting->provider) : 'No API key' }}
                        </span>
                    </a>
                </li>
                <li class="flex items-center justify-between gap-3 px-1.5 py-2">
                    <span class="flex items-center gap-2 text-ink">
                        <x-icon name="sparkles" class="size-4.5 text-ink-muted" />
                        Tailored resumes
                    </span>
                    <span class="text-xs font-medium text-ink-muted">{{ $tailoredResumeCount }}</span>
                </li>
            </ul>
        </section>
    </div>
</x-layouts.app>
