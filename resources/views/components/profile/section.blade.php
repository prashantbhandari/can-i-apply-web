@props(['title', 'open' => false])

<details {{ $open ? 'open' : '' }} class="group my-2.5 rounded-lg border border-neutral-300 bg-white dark:border-neutral-700 dark:bg-neutral-900">
    <summary class="cursor-pointer list-none px-3 py-2.5 font-semibold before:text-neutral-500 before:content-['▸_'] group-open:before:content-['▾_'] [&::-webkit-details-marker]:hidden">{{ $title }}</summary>
    <div {{ $attributes->class('space-y-3 border-t border-neutral-300 px-3 pb-3.5 pt-1 dark:border-neutral-700') }}>
        {{ $slot }}
    </div>
</details>
