@php
    $providerLabels = collect($providers)->map(fn (array $provider): string => $provider['label'])->all();
    $presetLabels = collect($presets)->map(fn (array $preset): string => $preset['label'])->all();
    $presetUrls = collect($presets)->map(fn (array $preset): string => $preset['baseUrl'])->all();
    $modelHint = 'Defaults: '.collect($providers)->map(fn (array $provider): string => $provider['label'].' = '.$provider['defaultModel'])->implode(', ').'.';
    $apiKeyHint = $settings->hasApiKey()
        ? 'Saved ('.$settings->maskedApiKey().'). Leave blank to keep it.'
        : 'For local servers like Ollama, any placeholder value works.';
@endphp

<x-layouts.app title="Settings">
    <h1 class="text-2xl font-semibold">Settings</h1>
    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
        Choose the model that analyses postings. Your key is stored encrypted and only ever used from the server.
    </p>

    <form method="POST" action="{{ route('settings.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        <x-form.select name="provider" label="Provider" :options="$providerLabels" :value="$settings->provider" />

        <x-form.input
            name="api_key"
            label="API key"
            type="password"
            autocomplete="off"
            :hint="$apiKeyHint"
        />

        <x-form.input name="model" label="Model" :value="$settings->model" :hint="$modelHint" />

        <fieldset class="space-y-4 rounded-lg border border-neutral-200 p-4 dark:border-neutral-800">
            <legend class="px-1 text-sm font-medium">OpenAI-compatible only</legend>
            <x-form.select name="preset" label="Preset" :options="$presetLabels" :value="$settings->preset" :data-base-urls="json_encode($presetUrls)" hint="Picking a preset fills the base URL below. It stays editable for any compatible endpoint." />
            <x-form.input name="base_url" label="Base URL" :value="$settings->base_url" />
        </fieldset>

        <button type="submit" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-700 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
            Save settings
        </button>
    </form>

    <form method="POST" action="{{ route('settings.test') }}" data-loading-text="Testing…" class="mt-8 border-t border-neutral-200 pt-6 dark:border-neutral-800">
        @csrf
        <p class="mb-3 text-sm text-neutral-600 dark:text-neutral-400">Tests the <em>saved</em> settings, so save first.</p>
        <button type="submit" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm hover:bg-neutral-100 disabled:opacity-60 dark:border-neutral-700 dark:hover:bg-neutral-800">
            Test connection
        </button>
    </form>
</x-layouts.app>
