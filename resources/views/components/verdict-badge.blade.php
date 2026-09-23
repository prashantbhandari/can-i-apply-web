@props(['verdict' => null])

@php
    $classes = match ($verdict) {
        'apply' => 'bg-success-soft text-success-text ring-1 ring-inset ring-success-border',
        'caution' => 'bg-warning-soft text-warning-text ring-1 ring-inset ring-warning-border',
        'skip' => 'bg-danger-soft text-danger-text ring-1 ring-inset ring-danger-border',
        default => 'bg-surface-2 text-ink-muted ring-1 ring-inset ring-border',
    };
@endphp

<span class="w-[72px] shrink-0 rounded-md px-2 py-1 text-center text-xs font-bold uppercase tracking-wide {{ $classes }}">
    {{ $verdict ?? 'failed' }}
</span>
