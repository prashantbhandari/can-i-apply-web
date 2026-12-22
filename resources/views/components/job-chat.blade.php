@props(['analysis'])

@php
    $messages = $analysis->chatMessages()->oldest('id')->get();
    $suggestions = [
        'Does it accept remote developers from Nepal?',
        'What is the salary range?',
        'Do they sponsor visas or use an employer of record?',
        'What time-zone overlap do they expect?',
    ];
@endphp

<section id="job-chat" class="card mt-6 scroll-mt-6 p-4" data-job-chat>
    <div class="flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-sm font-medium text-ink">
            <x-icon name="chat-bubble" class="size-4.5 text-ink-muted" />
            Ask about this job
        </h2>
        @if ($messages->isNotEmpty())
            <form method="POST" action="{{ route('analyses.chat.destroy', $analysis) }}" data-confirm="Clear this conversation?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-text-danger">
                    <x-icon name="trash" class="size-3.5" />
                    Clear
                </button>
            </form>
        @endif
    </div>

    <div class="mt-3 max-h-[28rem] space-y-3 overflow-y-auto" data-job-chat-thread>
        @forelse ($messages as $message)
            <div @class(['flex', 'justify-end' => $message->isFromUser()])>
                <p @class([
                    'max-w-[85%] whitespace-pre-line rounded-xl px-3.5 py-2.5 text-sm',
                    'bg-primary-strong text-primary-fg' => $message->isFromUser(),
                    'bg-surface-2 text-ink' => ! $message->isFromUser(),
                ])>{{ $message->content }}</p>
            </div>
        @empty
            <div data-job-chat-empty>
                <p class="text-sm text-ink-muted">Ask anything the posting leaves unclear. Answers are based on the job description and your profile.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($suggestions as $suggestion)
                        <button type="button" data-job-chat-suggestion class="rounded-full border border-border px-3 py-1 text-xs text-ink-muted transition-colors hover:border-ink-faint hover:text-ink">{{ $suggestion }}</button>
                    @endforeach
                </div>
            </div>
        @endforelse
    </div>

    <form method="POST" action="{{ route('analyses.chat.store', $analysis) }}" data-loading-text="Thinking…" class="mt-4 flex items-end gap-2">
        @csrf
        <textarea
            name="question"
            rows="2"
            maxlength="2000"
            required
            placeholder="e.g. Does it accept remote developers from Nepal?"
            aria-label="Your question about this job"
            class="form-control mt-0 resize-y"
            data-job-chat-input
        >{{ old('question') }}</textarea>
        <button type="submit" class="btn-primary shrink-0">
            <x-icon name="paper-airplane" class="size-4" />
            Ask
        </button>
    </form>
    <p class="mt-1.5 text-xs text-ink-faint">Enter to send · Shift+Enter for a new line</p>
    @error('question')
        <p role="alert" class="mt-2 text-xs text-danger-text">{{ $message }}</p>
    @enderror
</section>
