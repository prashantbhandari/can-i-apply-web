<?php

namespace App\Services\Resume;

use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/**
 * Recovers plain text from an uploaded resume file.
 *
 * PDF parsing can fail on malformed, encrypted, or scanned-image-only
 * files — that is reported as empty text rather than thrown, so the file
 * still gets stored and the caller can say "nothing could be read" instead
 * of failing the whole upload.
 */
final class ResumeTextExtractor
{
    public function extract(UploadedFile $file): string
    {
        return match ($file->extension()) {
            'pdf' => $this->extractPdf($file),
            default => (string) file_get_contents($file->getRealPath()),
        };
    }

    private function extractPdf(UploadedFile $file): string
    {
        try {
            $text = (new PdfParser)->parseFile($file->getRealPath())->getText();
        } catch (Throwable) {
            return '';
        }

        return trim((string) preg_replace('/[ \t]+/', ' ', $text));
    }
}
