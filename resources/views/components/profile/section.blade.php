@props(['title', 'open' => false])

<details {{ $open ? 'open' : '' }} class="group my-2.5 overflow-hidden rounded-lg border border-border bg-surface-2/40">
    <summary class="flex cursor-pointer list-none items-center justify-between px-3 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-surface-2/70 [&::-webkit-details-marker]:hidden">
        {{ $title }}
        <x-icon name="chevron-down" class="size-4 text-ink-muted transition-transform group-open:rotate-180" />
    </summary>
    <div {{ $attributes->class('space-y-3 border-t border-border px-3 pb-3.5 pt-3') }}>
        {{ $slot }}
    </div>
</details>
