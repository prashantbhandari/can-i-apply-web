<?php

namespace App\Services\Resume;

use App\Models\LlmSetting;
use App\Models\Resume;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\ModelJsonParser;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores an uploaded resume and, best-effort, extracts structured fields
 * from it via the configured LLM.
 *
 * Storing the file always succeeds once validation passes. Field extraction
 * is a separate, non-fatal step: a missing API key, a provider failure, or
 * text that the model can't turn into JSON all leave the resume saved with
 * `parse_error` explaining why `parsed_data` is empty, rather than losing
 * the upload.
 */
class ResumeParser
{
    public function __construct(
        private ResumeTextExtractor $extractor,
        private ResumePromptBuilder $prompts,
        private LlmProviderFactory $providers,
        private ModelJsonParser $parser,
    ) {}

    public function store(UploadedFile $file): Resume
    {
        $text = $this->extractor->extract($file);
        $path = $file->store('resumes', 'local');

        $previous = Resume::current();

        $resume = Resume::create([
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'extracted_text' => $text,
        ]);

        $previous?->delete();

        $this->parse($resume, $text);

        return $resume->refresh();
    }

    private function parse(Resume $resume, string $text): void
    {
        if (trim($text) === '') {
            $resume->update(['parse_error' => 'Could not read any text from that file.']);

            return;
        }

        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            $resume->update(['parse_error' => 'No API key set in Settings — the file is saved, but fields could not be extracted.']);

            return;
        }

        try {
            $raw = $this->providers->make($settings->provider)->complete($this->prompts->build($text), $settings);
        } catch (LlmRequestFailed $e) {
            report($e);
            $resume->update(['parse_error' => 'Could not extract fields: '.Str::limit($e->getMessage(), 200)]);

            return;
        }

        $parsed = $this->parser->parse($raw);

        $resume->update([
            'parsed_data' => $parsed,
            'parse_error' => $parsed === null ? 'The model did not return valid JSON.' : null,
        ]);
    }
}
