@php
    $experience = $profile['experience'];
    $location = $profile['location'];
    $workAuth = $location['workAuth'];
    $preferences = $profile['preferences'];

    $educationLabels = ['none' => 'None', 'bootcamp' => 'Bootcamp', 'bachelors' => "Bachelor's", 'masters' => "Master's", 'phd' => 'PhD'];

    // Shown checked or ticked as last submitted, falling back to the saved profile.
    $isOn = fn (string $dotted, bool $saved): bool => (bool) old($dotted, $saved);

    $languageRows = array_values(old('languages', $profile['languages']) ?: [['language' => 'English', 'proficiency' => 'professional']]);
    $dealbreakerRows = array_values(old('customDealbreakers', $profile['customDealbreakers']));

    // Re-open a collapsed section when a validation error is inside it.
    $hasErrorsIn = fn (string ...$prefixes): bool => collect($errors->keys())->contains(
        fn (string $key): bool => collect($prefixes)->contains(fn (string $prefix): bool => str_starts_with($key, $prefix))
    );

    $messages = [
        ['id' => 'profile-errors', 'heading' => 'Still needed before analysis works:', 'items' => $validation['errors'], 'tone' => 'border-danger-border bg-danger-soft text-danger-text', 'icon' => 'exclamation-triangle'],
        ['id' => 'profile-warnings', 'heading' => 'Worth filling in — these carry the most weight:', 'items' => $validation['warnings'], 'tone' => 'border-warning-border bg-warning-soft text-warning-text', 'icon' => 'exclamation-triangle'],
    ];

    $saved = session('profile_saved');
@endphp

<x-layouts.app title="Profile">
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Your profile</h1>
        <p class="mt-1 text-sm text-ink-muted">This decides every verdict — the more complete it is, the sharper the analysis.</p>
    </div>

    <section class="card mb-6 max-w-[780px] p-[18px] text-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">Resume</h2>
                <p class="mt-1 text-xs text-ink-muted">
                    @if ($resume)
                        We'll try to pull fields from it whenever you like — nothing is overwritten until you save.
                    @else
                        Upload one to autofill the fields below.
                    @endif
                </p>
            </div>

            @if ($resume && $resume->parsed_data)
                <form method="POST" action="{{ route('profile.autofill') }}">
                    @csrf
                    <button type="submit" class="btn-primary shrink-0">
                        <x-icon name="sparkles" class="size-4" />
                        Autofill from resume
                    </button>
                </form>
            @endif
        </div>

        @if ($resume)
            @php
                $sizeLabel = $resume->size >= 1024 * 1024
                    ? number_format($resume->size / (1024 * 1024), 1).' MB'
                    : number_format($resume->size / 1024, 0).' KB';
            @endphp

            <div class="mt-3 flex items-center gap-3 rounded-lg border border-border-subtle bg-surface-2/40 px-3.5 py-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-ink-muted">
                    <x-icon name="document-text" class="size-4.5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">{{ $resume->original_filename }}</p>
                    <p class="text-xs text-ink-faint">
                        Uploaded {{ $resume->created_at->diffForHumans() }} · {{ $sizeLabel }}
                        @if ($resume->parsed_data !== null)
                            · <span class="text-success-text">Parsed</span>
                        @else
                            · <span class="text-warning-text">Not parsed</span>
                        @endif
                    </p>
                </div>

                <form method="POST" action="{{ route('profile.resume.store') }}" enctype="multipart/form-data" data-loading-text="Replacing…" class="contents">
                    @csrf
                    <label class="btn-ghost inline-flex shrink-0 cursor-pointer items-center">
                        <span data-loading-label>Replace</span>
                        <input type="file" name="resume" accept=".pdf,.txt,application/pdf,text/plain" required aria-label="Replace resume" class="sr-only" data-auto-submit>
                    </label>
                </form>

                <form method="POST" action="{{ route('profile.resume.destroy') }}" class="contents">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-text-danger shrink-0" aria-label="Remove resume">
                        <x-icon name="trash" class="size-4" />
                    </button>
                </form>
            </div>

            @if ($resume->parse_error)
                <p class="mt-3 flex items-start gap-2 rounded-lg border border-warning-border bg-warning-soft px-3 py-2 text-xs text-warning-text">
                    <x-icon name="exclamation-triangle" class="mt-0.5 size-4 shrink-0" />
                    <span>Couldn't auto-extract fields: {{ $resume->parse_error }}</span>
                </p>
            @endif
        @else
            <form method="POST" action="{{ route('profile.resume.store') }}" enctype="multipart/form-data" data-loading-text="Uploading and parsing…" class="mt-3">
                @csrf
                <label class="group flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 border-dashed border-border px-4 py-8 text-center transition-colors hover:border-primary hover:bg-surface-2/40">
                    <span class="flex size-10 items-center justify-center rounded-full bg-surface-2 text-ink-muted transition-colors group-hover:text-primary">
                        <x-icon name="document-text" class="size-5" />
                    </span>
                    <span class="text-sm font-medium text-ink" data-loading-label>Click to upload your resume</span>
                    <span class="text-xs text-ink-faint">PDF or TXT, up to 5 MB</span>
                    <input type="file" name="resume" accept=".pdf,.txt,application/pdf,text/plain" required aria-label="Resume file" class="sr-only" data-auto-submit>
                </label>
            </form>
        @endif

        @error('resume')
            <p class="mt-2 text-xs text-danger-text">{{ $message }}</p>
        @enderror
    </section>

    <form method="POST" action="{{ route('profile.update') }}" data-profile-form class="max-w-[780px] pb-24 text-sm">
        @csrf
        @method('PUT')

        <section class="card px-[18px] pb-4 pt-[18px]">
            <div class="flex items-center justify-between gap-4">
                <span class="text-sm font-semibold text-ink">Completeness</span>
                <span id="completeness-pct" class="text-sm font-semibold text-primary">{{ $completeness }}%</span>
            </div>
            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-2">
                <i id="completeness-bar" class="block h-full bg-primary transition-[width] duration-200" style="width: {{ $completeness }}%"></i>
            </div>

            @foreach ($messages as $message)
                <div id="{{ $message['id'] }}" @class(['my-2.5 flex items-start gap-2.5 rounded-lg border px-3 py-2.5 text-[13px]', $message['tone'], 'hidden' => $message['items'] === []])>
                    @if ($message['items'] !== [])
                        <x-icon :name="$message['icon']" class="mt-0.5 size-4 shrink-0" />
                        <div>
                            <strong>{{ $message['heading'] }}</strong>
                            <ul class="mt-1 list-disc pl-[18px]">
                                @foreach ($message['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endforeach

            <x-profile.section title="Experience & stack" open>
                <div class="flex flex-wrap gap-2.5 [&>*]:flex-[1_1_160px]">
                    <x-form.input name="experience[yearsExperience]" label="Years of experience" note="required" type="number" min="0" max="60" step="1" :value="$experience['yearsExperience']" />
                    <x-form.select name="experience[seniority]" label="Seniority" :options="$enums['seniority']" :value="$experience['seniority']" />
                    <x-form.select name="experience[education]" label="Highest education" :options="$educationLabels" :value="$experience['education']" />
                </div>

                <x-form.tag-input name="experience[targetRoles]" label="Target role titles" :value="$experience['targetRoles']" placeholder="e.g. Backend Engineer — press Enter" />
                <x-form.tag-input name="experience[primaryStack]" label="Primary stack" note="required" :value="$experience['primaryStack']" placeholder="e.g. PHP, Laravel, MySQL — press Enter" />
                <x-form.tag-input name="experience[secondaryTech]" label="Secondary / familiar tech" :value="$experience['secondaryTech']" placeholder="e.g. Vue, Docker — press Enter" />
            </x-profile.section>

            <x-profile.section title="Location & work authorization" open>
                <div class="flex flex-wrap gap-2.5 [&>*]:flex-[1_1_160px]">
                    <x-form.input name="location[country]" label="Country of residence" note="required" list="country-list" placeholder="e.g. Nepal" :value="$location['country']" />
                    <x-form.input name="location[timezone]" label="Timezone" note="required" list="tz-list" placeholder="e.g. Asia/Kathmandu" data-browser-timezone :value="$location['timezone']" />
                </div>
                <datalist id="country-list">
                    @foreach ($countries as $country)
                        <option>{{ $country }}</option>
                    @endforeach
                </datalist>
                <datalist id="tz-list">
                    @foreach ($timezones as $timezone)
                        <option>{{ $timezone }}</option>
                    @endforeach
                </datalist>

                <x-form.tag-input name="location[citizenships]" label="Citizenships" :value="$location['citizenships']" placeholder="e.g. Nepal — press Enter" />

                <div>
                    <span class="block text-sm font-semibold text-ink">
                        How could you legally do this job?
                        <span class="text-xs font-normal text-ink-faint">required — tick every route that would work</span>
                    </span>
                    <fieldset class="mt-2 flex flex-col items-start gap-2">
                        <x-form.check name="location[workAuth][remoteAnywhere]" label="Fully remote, hired from anywhere" :checked="$workAuth['remoteAnywhere']" />

                        <x-form.check name="location[workAuth][remoteRegion]" label="Remote within a specific region" :checked="$workAuth['remoteRegion']" data-controls="wa-remoteRegion-sub" />
                        <div id="wa-remoteRegion-sub" {{ $isOn('location.workAuth.remoteRegion', $workAuth['remoteRegion']) ? '' : 'hidden' }} class="w-full pl-6">
                            <x-form.tag-input name="location[workAuth][remoteRegionList]" :value="$workAuth['remoteRegionList']" placeholder="Which regions? e.g. EU, UK — press Enter" />
                        </div>

                        <x-form.check name="location[workAuth][sponsorRelocate]" label="Company sponsors a visa and I relocate" :checked="$workAuth['sponsorRelocate']" />

                        <x-form.check name="location[workAuth][existingAuth]" label="I already have work authorization" :checked="$workAuth['existingAuth']" data-controls="wa-existingAuth-sub" />
                        <div id="wa-existingAuth-sub" {{ $isOn('location.workAuth.existingAuth', $workAuth['existingAuth']) ? '' : 'hidden' }} class="w-full pl-6">
                            <x-form.checks name="location[workAuth][existingAuthList]" :options="$enums['existingAuth']" :selected="$workAuth['existingAuthList']" />
                        </div>

                        <x-form.check name="location[workAuth][relocateNoSponsor]" label="I can relocate without sponsorship (existing right to live there)" :checked="$workAuth['relocateNoSponsor']" />
                    </fieldset>
                </div>
            </x-profile.section>

            <x-profile.section title="Languages" :open="$hasErrorsIn('languages')">
                <p class="text-xs text-ink-muted">Lets the analyser tell "fluent German required" from "German is a plus".</p>
                <div data-repeat="languages" data-next-index="{{ count($languageRows) }}">
                    @foreach ($languageRows as $index => $row)
                        <x-profile.language-row :index="$index" :row="$row" :proficiencies="$enums['proficiency']" />
                    @endforeach
                </div>
                <template data-repeat-template="languages">
                    <x-profile.language-row index="__INDEX__" :proficiencies="$enums['proficiency']" />
                </template>
                <button type="button" data-add-row="languages" class="btn-ghost">+ Add language</button>
            </x-profile.section>

            <x-profile.section title="Job preferences" :open="$hasErrorsIn('preferences')">
                <x-form.checks name="preferences[employmentTypes]" label="Employment types accepted" note="required" :options="$enums['employmentTypes']" :selected="$preferences['employmentTypes']" />
                <div class="text-[13px] text-ink-muted">
                    <x-form.check name="preferences[employmentTypesHard]" label="This is a hard requirement" :checked="$preferences['employmentTypesHard']" />
                </div>

                <x-form.checks name="preferences[workArrangement]" label="Work arrangement" note="required" :options="$enums['workArrangement']" :selected="$preferences['workArrangement']" />
                <div class="text-[13px] text-ink-muted">
                    <x-form.check name="preferences[workArrangementHard]" label="This is a hard requirement" :checked="$preferences['workArrangementHard']" />
                </div>

                <x-form.select name="preferences[remoteScope]" label="Remote scope" :options="$enums['remoteScope']" :value="$preferences['remoteScope']" />

                <div>
                    <label for="preferences-minComp-amount" class="block text-sm font-semibold text-ink">Minimum compensation</label>
                    <div class="mt-1 flex gap-2.5">
                        <input
                            id="preferences-minComp-amount"
                            type="number"
                            name="preferences[minComp][amount]"
                            value="{{ old('preferences.minComp.amount', $preferences['minComp']['amount']) }}"
                            min="0"
                            step="100"
                            placeholder="amount"
                            class="form-control mt-0 min-w-0 flex-[1_1_120px]"
                        >
                        <select name="preferences[minComp][currency]" aria-label="Currency" class="form-control mt-0 w-[110px] flex-none">
                            @foreach ($enums['currency'] as $currency)
                                <option value="{{ $currency }}" @selected(old('preferences.minComp.currency', $preferences['minComp']['currency']) === $currency)>{{ $currency }}</option>
                            @endforeach
                        </select>
                        <select name="preferences[minComp][period]" aria-label="Period" class="form-control mt-0 w-[110px] flex-none">
                            @foreach ($enums['compPeriod'] as $period)
                                <option value="{{ $period }}" @selected(old('preferences.minComp.period', $preferences['minComp']['period']) === $period)>{{ $period }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach ($errors->get('preferences.minComp.*') as $fieldMessages)
                        @foreach ($fieldMessages as $message)
                            <p class="mt-1 text-xs text-danger-text">{{ $message }}</p>
                        @endforeach
                    @endforeach
                </div>
                <div class="text-[13px] text-ink-muted">
                    <x-form.check name="preferences[minCompHard]" label="This is a hard requirement" :checked="$preferences['minCompHard']" />
                </div>

                <x-form.checks name="preferences[companySize]" label="Company size preference" :options="$enums['companySize']" :selected="$preferences['companySize']" />

                <x-form.tag-input name="preferences[industriesToAvoid]" label="Industries to avoid" :value="$preferences['industriesToAvoid']" placeholder="e.g. gambling, defence, crypto — press Enter" />
                <div class="text-[13px] text-ink-muted">
                    <x-form.check name="preferences[industriesToAvoidHard]" label="This is a hard requirement" :checked="$preferences['industriesToAvoidHard']" />
                </div>

                <x-form.select name="preferences[noticePeriod]" label="Notice period" :options="$enums['noticePeriod']" :value="$preferences['noticePeriod']" />
            </x-profile.section>

            <x-profile.section title="Custom dealbreakers" :open="$hasErrorsIn('customDealbreakers')">
                <p class="text-xs text-ink-muted">Free-text rules the form doesn't anticipate. Mark "hard" to make it block the verdict; leave it off to have it surface as a concern only.</p>
                <div data-repeat="customDealbreakers" data-next-index="{{ count($dealbreakerRows) }}">
                    @foreach ($dealbreakerRows as $index => $row)
                        <x-profile.dealbreaker-row :index="$index" :row="$row" />
                    @endforeach
                </div>
                <template data-repeat-template="customDealbreakers">
                    <x-profile.dealbreaker-row index="__INDEX__" />
                </template>
                <button type="button" data-add-row="customDealbreakers" class="btn-ghost">+ Add rule</button>
            </x-profile.section>

            <x-profile.section title="Additional notes" :open="$hasErrorsIn('additionalNotes')">
                <p class="text-xs text-ink-muted">The escape hatch — anything the structured fields can't express.</p>
                <textarea name="additionalNotes" aria-label="Additional notes" class="form-control min-h-[84px] resize-y">{{ old('additionalNotes', $profile['additionalNotes']) }}</textarea>
                @error('additionalNotes')
                    <p class="text-xs text-danger-text">{{ $message }}</p>
                @enderror
            </x-profile.section>
        </section>

        <div class="fixed inset-x-0 bottom-0 border-t border-border-subtle bg-surface/95 py-3 backdrop-blur">
            <div class="mx-auto flex max-w-5xl items-center gap-3.5 px-4 sm:px-6">
                <button type="submit" class="btn-primary">Save</button>
                <span
                    id="status"
                    role="status"
                    aria-live="polite"
                    @class([
                        'text-[13px] font-medium',
                        'text-success-text' => $saved && $saved['ok'],
                        'text-danger-text' => $saved && ! $saved['ok'],
                    ])
                >{{ $saved['message'] ?? '' }}</span>
            </div>
        </div>
    </form>
</x-layouts.app>
