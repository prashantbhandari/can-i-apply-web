<x-layouts.app title="Analyze a job">
    <h1 class="text-2xl font-semibold">Can I take this job?</h1>
    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
        Paste a job description. You'll get a verdict on whether you can actually take the role given your
        <a href="{{ route('profile.edit') }}" class="underline">profile</a>, not how well your skills match.
    </p>

    @error('analysis')
        <div role="alert" class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            {{ $message }}
        </div>
    @enderror

    <form method="POST" action="{{ route('analyses.store') }}" data-loading-text="Analysing… this can take up to a minute" class="mt-6 space-y-4">
        @csrf

        <x-form.input name="job_title" label="Job title (optional)" hint="Only used to label it in your history." />

        <div>
            <label for="job_text" class="block text-sm font-medium">Job description</label>
            <textarea
                id="job_text"
                name="job_text"
                rows="16"
                required
                placeholder="Paste the full posting here…"
                class="mt-1 block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-neutral-500 focus:outline-none focus:ring-1 focus:ring-neutral-500 dark:border-neutral-700 dark:bg-neutral-900"
            >{{ old('job_text') }}</textarea>
            @error('job_text')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-700 disabled:opacity-60 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
            Analyze
        </button>
    </form>
</x-layouts.app>
