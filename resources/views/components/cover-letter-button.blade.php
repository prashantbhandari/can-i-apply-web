@props(['analysis', 'compact' => true])

@php
    $buttonClass = $compact ? 'btn-text' : 'btn-secondary';
@endphp

@if ($analysis->coverLetter)
    <a href="{{ route('analyses.cover-letter.show', $analysis) }}" class="{{ $buttonClass }} shrink-0">
        <x-icon name="document-text" class="size-4" />
        Cover letter
    </a>
@else
    <form method="POST" action="{{ route('analyses.cover-letter.store', $analysis) }}" data-loading-text="Writing…" data-confirm="Write a cover letter for this posting? This runs it through the LLM." class="shrink-0">
        @csrf
        <button type="submit" class="{{ $buttonClass }}">
            <x-icon name="pencil" class="size-4" />
            Cover letter
        </button>
    </form>
@endif
