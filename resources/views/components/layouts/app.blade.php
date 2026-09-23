@props(['title' => null])

@php
    $navItems = [
        ['analyses.create', 'Analyze', 'analyses.create', 'sparkles'],
        ['analyses.index', 'History', 'analyses.index', 'clock'],
        ['profile.edit', 'Profile', 'profile.*', 'user'],
        ['settings.edit', 'Settings', 'settings.*', 'cog'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-app font-sans text-ink antialiased">
        <header class="sticky top-0 z-20 border-b border-border-subtle bg-surface/90 backdrop-blur">
            <div class="mx-auto flex max-w-5xl items-center gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('analyses.create') }}" class="flex shrink-0 items-center gap-2 font-semibold tracking-tight">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary-strong text-primary-fg">
                        <x-icon name="sparkles" class="size-4.5" />
                    </span>
                    <span>{{ config('app.name') }}</span>
                </a>

                <div class="ml-auto hidden items-center gap-1 sm:flex">
                    @foreach ($navItems as [$route, $label, $pattern, $icon])
                        <a
                            href="{{ route($route) }}"
                            @class([
                                'flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-surface-2 text-ink' => request()->routeIs($pattern),
                                'text-ink-muted hover:bg-surface-2/60 hover:text-ink' => ! request()->routeIs($pattern),
                            ])
                        >
                            <x-icon :name="$icon" class="size-4.5" />
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <button type="button" data-nav-toggle="mobile-nav" aria-controls="mobile-nav" aria-expanded="false" class="ml-auto flex size-10 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-2 hover:text-ink sm:hidden">
                    <span class="sr-only">Toggle navigation</span>
                    <x-icon name="bars" data-nav-icon-open />
                    <x-icon name="x-mark" data-nav-icon-close class="hidden" />
                </button>
            </div>

            <div id="mobile-nav" class="hidden flex-col gap-1 border-t border-border-subtle px-4 pb-3 pt-2 sm:hidden">
                @foreach ($navItems as [$route, $label, $pattern, $icon])
                    <a
                        href="{{ route($route) }}"
                        @class([
                            'flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                            'bg-surface-2 text-ink' => request()->routeIs($pattern),
                            'text-ink-muted hover:bg-surface-2/60 hover:text-ink' => ! request()->routeIs($pattern),
                        ])
                    >
                        <x-icon :name="$icon" class="size-4.5" />
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
            @if (session('status'))
                <div role="status" class="mb-6 flex items-start gap-2.5 rounded-lg border border-success-border bg-success-soft px-4 py-3 text-sm text-success-text">
                    <x-icon name="check-circle" class="mt-0.5 size-4.5 shrink-0" />
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('warning'))
                <div role="alert" class="mb-6 flex items-start gap-2.5 rounded-lg border border-warning-border bg-warning-soft px-4 py-3 text-sm text-warning-text">
                    <x-icon name="exclamation-triangle" class="mt-0.5 size-4.5 shrink-0" />
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-5xl px-4 pb-10 pt-4 text-center text-xs text-ink-faint sm:px-6">
            {{ config('app.name') }} — a private read on whether a posting is worth your time.
        </footer>
    </body>
</html>
