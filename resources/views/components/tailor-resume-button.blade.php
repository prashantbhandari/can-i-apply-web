@props(['analysis', 'compact' => true])

@php
    $strongMatch = $analysis->verdict === 'apply';
    $viewClass = $compact ? 'btn-text' : 'btn-secondary';
    $tailorClass = $strongMatch
        ? ($compact ? 'btn-highlight-sm' : 'btn-highlight')
        : $viewClass;
@endphp

@if ($analysis->tailoredResume)
    <a href="{{ route('analyses.tailored-resume.show', $analysis) }}" class="{{ $viewClass }} shrink-0">
        <x-icon name="document-text" class="size-4" />
        Tailored resume
    </a>
@else
    <form method="POST" action="{{ route('analyses.tailored-resume.store', $analysis) }}" data-loading-text="Tailoring…" data-confirm="Generate a tailored resume for this posting? This runs it through the LLM." class="shrink-0">
        @csrf
        <button type="submit" class="{{ $tailorClass }}">
            <x-icon name="sparkles" class="size-4" />
            Tailor resume
        </button>
    </form>
@endif
