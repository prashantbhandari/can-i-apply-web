@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark">

        <title>{{ $title }} · {{ config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-app px-4 py-8 font-sans text-ink antialiased">
        <main class="w-full max-w-sm">
            <div class="mb-6 flex items-center justify-center gap-2 font-semibold tracking-tight">
                <img src="{{ asset('favicon.svg') }}" alt="" class="size-8 shrink-0">
                <span>{{ config('app.name') }}</span>
            </div>

            <div class="card p-6">
                <h1 class="mb-5 text-lg font-semibold">{{ $title }}</h1>
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
