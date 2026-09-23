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
    <div class="max-w-2xl">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Settings</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Choose the model that analyses postings. Your key is stored encrypted and only ever used from the server.
        </p>

        <form method="POST" action="{{ route('settings.update') }}" class="card mt-6 space-y-4 p-5">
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

            <fieldset class="space-y-4 rounded-lg border border-border p-4">
                <legend class="px-1 text-sm font-medium text-ink">OpenAI-compatible only</legend>
                <x-form.select name="preset" label="Preset" :options="$presetLabels" :value="$settings->preset" :data-base-urls="json_encode($presetUrls)" hint="Picking a preset fills the base URL below. It stays editable for any compatible endpoint." />
                <x-form.input name="base_url" label="Base URL" :value="$settings->base_url" />
            </fieldset>

            <button type="submit" class="btn-primary">Save settings</button>
        </form>

        <form method="POST" action="{{ route('settings.test') }}" data-loading-text="Testing…" class="mt-6 flex items-center gap-3">
            @csrf
            <button type="submit" class="btn-secondary">
                <x-icon name="check-circle" class="size-4" />
                Test connection
            </button>
            <p class="text-sm text-ink-muted">Tests the <em>saved</em> settings, so save first.</p>
        </form>
    </div>
</x-layouts.app>
