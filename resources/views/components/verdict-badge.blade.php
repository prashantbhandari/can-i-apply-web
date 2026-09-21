@props(['verdict' => null])

@php
    $classes = match ($verdict) {
        'apply' => 'bg-green-700 text-white',
        'caution' => 'bg-amber-700 text-white',
        'skip' => 'bg-red-700 text-white',
        default => 'bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
    };
@endphp

<span class="w-20 shrink-0 rounded px-2 py-1 text-center text-xs font-bold uppercase {{ $classes }}">
    {{ $verdict ?? 'failed' }}
</span>
