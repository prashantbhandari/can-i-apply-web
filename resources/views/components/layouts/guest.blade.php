@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark">

        <title>{{ $title }} · {{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-app px-4 py-8 font-sans text-ink antialiased">
        <main class="w-full max-w-sm">
            <div class="mb-6 flex items-center justify-center gap-2 font-semibold tracking-tight">
                <span class="flex size-8 items-center justify-center rounded-lg bg-primary-strong text-primary-fg">
                    <x-icon name="sparkles" class="size-4.5" />
                </span>
                <span>{{ config('app.name') }}</span>
            </div>

            <div class="card p-6">
                <h1 class="mb-5 text-lg font-semibold">{{ $title }}</h1>
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
