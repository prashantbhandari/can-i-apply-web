<x-layouts.app title="Job search">
    <h1 class="text-2xl font-bold tracking-tight text-ink">Job search</h1>
    <p class="mt-1 text-sm text-ink-muted">
        Searches Remotive, RemoteOK, Jobicy, Arbeitnow and your career pages for your target roles,
        analyses up to {{ $limit }} at a time and saves the ones that say apply to History.
    </p>
    <p class="mt-2 text-sm text-ink">
        {{ $roles === [] ? 'No target roles yet.' : 'Target roles: '.implode(', ', $roles).'.' }}
        <a href="{{ route('profile.edit') }}" class="text-primary hover:underline">Edit profile</a>
    </p>

    <form method="POST" action="{{ route('job-search.store') }}" data-loading-text="Searching…" class="mt-4">
        @csrf
        <button type="submit" class="btn-primary">
            <x-icon name="magnifying-glass" class="size-4" />
            Search and analyse
        </button>
    </form>

    <details class="card mt-6 p-5" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer font-semibold text-ink">Company career pages ({{ count($careerPages) }})</summary>

        <form method="POST" action="{{ route('job-search.career-pages.update') }}" class="mt-3 space-y-3">
            @csrf
            @method('PUT')

            <label for="career_pages" class="block text-sm text-ink-muted">
                One per line. Greenhouse, Lever and Ashby boards are supported, for example https://job-boards.greenhouse.io/gitlab
            </label>
            <textarea id="career_pages" name="career_pages" rows="5" class="form-control">{{ old('career_pages') === null ? implode("\n", $careerPages) : implode("\n", (array) old('career_pages')) }}</textarea>
            @foreach ($errors->all() as $message)
                <p class="text-xs text-danger-text">{{ $message }}</p>
            @endforeach

            <button type="submit" class="btn-secondary">Save career pages</button>
        </form>
    </details>

    @if ($pending->isNotEmpty())
        <section class="card mt-6 p-5" data-analyse-queue data-limit="{{ $limit }}" @if (session('autoAnalyse')) data-autostart @endif>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-ink">Waiting for analysis ({{ $pending->count() }})</h2>
                <button type="button" data-analyse-start class="btn-secondary">
                    Analyse next {{ min($limit, $pending->count()) }}
                </button>
            </div>
            <p data-analyse-progress role="status" class="mt-2 text-sm text-ink-muted"></p>

            <ul class="mt-3 divide-y divide-border-subtle">
                @foreach ($pending as $candidate)
                    <li class="flex items-center justify-between gap-3 py-2.5" data-analyse-url="{{ route('job-search.analyse', $candidate) }}">
                        <div class="min-w-0">
                            <a href="{{ $candidate->url }}" target="_blank" rel="noopener" class="text-sm font-medium text-ink hover:underline">{{ $candidate->title }}</a>
                            <p class="text-xs text-ink-muted">{{ collect([$candidate->company, $candidate->location, 'via '.$candidate->source])->filter()->implode(' · ') }}</p>
                        </div>
                        <span data-analyse-state class="shrink-0 text-xs font-medium text-ink-muted"></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($checked->isNotEmpty())
        <section class="card mt-6 p-5">
            <h2 class="font-semibold text-ink">Recently checked</h2>

            <ul class="mt-3 divide-y divide-border-subtle">
                @foreach ($checked as $candidate)
                    <li class="flex items-start justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <a href="{{ $candidate->url }}" target="_blank" rel="noopener" class="text-sm font-medium text-ink hover:underline">{{ $candidate->title }}</a>
                            <p class="text-xs text-ink-muted">{{ collect([$candidate->company, 'via '.$candidate->source])->filter()->implode(' · ') }}</p>
                            <p class="mt-1 text-xs text-ink-faint">{{ $candidate->reason }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <x-verdict-badge :verdict="$candidate->verdict" />
                            @if ($candidate->analysis_id)
                                <a href="{{ route('analyses.show', $candidate->analysis_id) }}" class="text-xs text-primary hover:underline">View analysis</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
