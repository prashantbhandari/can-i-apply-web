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

        @if (config('auth.enabled'))
            <form method="POST" action="{{ route('password.update') }}" class="card mt-8 space-y-4 p-5">
                @csrf
                @method('PUT')

                <h2 class="font-semibold text-ink">Change password</h2>

                <x-form.input name="current_password" label="Current password" type="password" required autocomplete="current-password" />
                <x-form.input name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 8 characters. Your other sessions will be signed out." />
                <x-form.input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />

                <button type="submit" class="btn-primary">Change password</button>
            </form>
        @endif

        <section class="card mt-8 space-y-3 p-5">
            <h2 class="font-semibold text-ink">Browser extension</h2>
            <p class="text-sm text-ink-muted">
                Paste a personal token into the extension's “Sync token” field to link it to your account.
                {{ auth()->user()->sync_token ? 'A token is active; generating a new one replaces it.' : 'No token has been generated yet.' }}
            </p>

            @if (session('syncToken'))
                <div role="status" class="rounded-lg border border-success-border bg-success-soft p-3 text-sm text-success-text">
                    <p>Copy it now. It won't be shown again.</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="sync-token" class="min-w-0 flex-1 select-all break-all">{{ session('syncToken') }}</code>
                        <button type="button" data-copy="#sync-token" title="Copy token" aria-label="Copy token" class="shrink-0 cursor-pointer rounded-md p-1.5 transition-colors hover:bg-success-border">
                            <x-icon name="clipboard" data-copy-icon class="size-4.5" />
                            <x-icon name="check" data-copied-icon class="hidden size-4.5" />
                        </button>
                    </div>
                </div>
            @endif

            <div class="flex gap-3">
                <form method="POST" action="{{ route('settings.sync-token.store') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Generate token</button>
                </form>

                @if (auth()->user()->sync_token)
                    <form method="POST" action="{{ route('settings.sync-token.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-ghost">Revoke</button>
                    </form>
                @endif
            </div>
        </section>
    </div>
</x-layouts.app>
