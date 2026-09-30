<x-layouts.app title="Analyze a job">
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-primary">
            <x-icon name="sparkles" class="size-4" />
            New analysis
        </div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Can I take this job?</h1>
        <p class="mt-2 text-sm text-ink-muted">
            Paste a job description. You'll get a verdict on whether you can actually take the role given your
            <a href="{{ route('profile.edit') }}" class="font-medium text-primary underline decoration-primary/40 underline-offset-2 hover:text-primary/80">profile</a>, not how well your skills match.
        </p>

        @error('analysis')
            <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-lg border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger-text">
                <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
                <span>{{ $message }}</span>
            </div>
        @enderror

        <form method="POST" action="{{ route('analyses.store') }}" data-loading-text="Analysing… this can take up to a minute" class="mt-6 space-y-4">
            @csrf

            <x-form.input name="job_title" label="Job title (optional)" hint="Only used to label it in your history." />

            <div>
                <label for="job_text" class="block text-sm font-semibold text-ink">Job description</label>
                <textarea
                    id="job_text"
                    name="job_text"
                    rows="16"
                    required
                    placeholder="Paste the full posting here…"
                    class="form-control resize-y"
                >{{ old('job_text') }}</textarea>
                @error('job_text')
                    <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full sm:w-auto">
                <x-icon name="sparkles" class="size-4.5" />
                Analyze
            </button>
        </form>
    </div>
</x-layouts.app>
