@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-neutral-50 font-sans text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">
        <header class="border-b border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">
            <nav class="mx-auto flex max-w-4xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
                <a href="{{ route('analyses.create') }}" class="font-semibold">{{ config('app.name') }}</a>

                @foreach ([
                    ['analyses.create', 'Analyze', 'analyses.create'],
                    ['analyses.index', 'History', 'analyses.index'],
                    ['profile.edit', 'Profile', 'profile.*'],
                    ['settings.edit', 'Settings', 'settings.*'],
                ] as [$route, $label, $pattern])
                    <a
                        href="{{ route($route) }}"
                        @class([
                            'text-sm',
                            'font-semibold text-neutral-900 dark:text-white' => request()->routeIs($pattern),
                            'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white' => ! request()->routeIs($pattern),
                        ])
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            @if (session('status'))
                <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('warning'))
                <div role="alert" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    {{ session('warning') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
