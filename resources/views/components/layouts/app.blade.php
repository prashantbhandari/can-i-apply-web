@props(['title' => null])

@php
    $navItems = [
        ['dashboard', 'Dashboard', ['dashboard'], 'squares-2x2'],
        ['analyses.create', 'Analyze', ['analyses.create'], 'sparkles'],
        ['job-search.index', 'Job search', ['job-search.*'], 'magnifying-glass'],
        ['analyses.index', 'History', [
            'analyses.index',
            'analyses.show',
            'analyses.edit',
            'analyses.reanalyse',
            'analyses.title.update',
            'analyses.tailored-resume.*',
        ], 'clock'],
        ['profile.edit', 'Profile', ['profile.*'], 'user'],
        ['settings.edit', 'Settings', ['settings.*'], 'cog'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="dark">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        {{-- Restores the sidebar's collapsed width before first paint, so a
             returning visitor doesn't see it flash open then snap shut. --}}
        <script>
            (function () {
                try {
                    if (localStorage.getItem('sidebar-collapsed') === '1') {
                        document.documentElement.classList.add('sidebar-collapsed');
                    }
                } catch (e) {}
            })();
        </script>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-app font-sans text-ink antialiased">
        <div class="flex min-h-screen">
            {{-- Dims and closes the sidebar when it's an off-canvas drawer (below sm). --}}
            <div data-sidebar-backdrop class="fixed inset-0 z-30 hidden bg-app/70 sm:hidden"></div>

            <aside
                data-sidebar
                class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col border-r border-border-subtle bg-surface transition-transform duration-200 sm:sticky sm:top-0 sm:z-auto sm:h-screen sm:translate-x-0 sm:self-start sm:transition-[width]"
            >
                <div class="flex items-center gap-2 px-4 py-4">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2 font-semibold tracking-tight">
                        <img src="{{ asset('favicon.svg') }}" alt="" class="size-8 shrink-0">
                        <span data-sidebar-label class="truncate">{{ config('app.name') }}</span>
                    </a>
                    <button type="button" data-sidebar-close aria-label="Close navigation" class="ml-auto flex size-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-2 hover:text-ink sm:hidden">
                        <x-icon name="x-mark" class="size-5" />
                    </button>
                </div>

                <nav class="flex-1 space-y-1 px-3 py-2">
                    @foreach ($navItems as [$route, $label, $pattern, $icon])
                        <a
                            href="{{ route($route) }}"
                            title="{{ $label }}"
                            data-sidebar-link
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                                'bg-surface-2 text-ink' => request()->routeIs(...$pattern),
                                'text-ink-muted hover:bg-surface-2/60 hover:text-ink' => ! request()->routeIs(...$pattern),
                            ])
                        >
                            <x-icon :name="$icon" class="size-4.5 shrink-0" />
                            <span data-sidebar-label>{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="border-t border-border-subtle px-3 py-3">
                    @if (config('auth.enabled'))
                        <p data-sidebar-label class="truncate px-3 pb-1 text-xs text-ink-faint">{{ auth()->user()->name }}</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" title="Log out" data-sidebar-link class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-2/60 hover:text-ink">
                                <x-icon name="arrow-right-start-on-rectangle" class="size-4.5 shrink-0" />
                                <span data-sidebar-label>Log out</span>
                            </button>
                        </form>
                    @endif
                    <button type="button" data-sidebar-toggle title="Toggle sidebar" class="hidden w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-2/60 hover:text-ink sm:flex">
                        <x-icon name="chevron-left" data-sidebar-collapse-icon class="size-4.5 shrink-0 transition-transform" />
                        <span data-sidebar-label>Collapse</span>
                    </button>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-border-subtle bg-surface/90 px-4 py-3 backdrop-blur sm:hidden">
                    <button type="button" data-sidebar-open aria-label="Open navigation" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-2 hover:text-ink">
                        <x-icon name="bars" class="size-5" />
                    </button>
                    <img src="{{ asset('favicon.svg') }}" alt="" class="size-7 shrink-0">
                    <span class="font-semibold tracking-tight">{{ config('app.name') }}</span>
                </header>

                <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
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

                <footer class="mx-auto w-full max-w-5xl px-4 pb-10 pt-4 text-center text-xs text-ink-faint sm:px-6">
                    {{ config('app.name') }} — a private read on whether a posting is worth your time.
                </footer>
            </div>
        </div>
    </body>
</html>
