<?php

namespace App\Services\CoverLetter;

/**
 * Splits cover-letter text into paragraphs on blank lines, so the PDF and
 * Word exports lay it out the way the on-page editor shows it.
 */
final class CoverLetterParagraphs
{
    /**
     * @return list<string>
     */
    public static function split(string $content): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim($content)) ?: [];

        return array_values(array_filter(array_map(trim(...), $paragraphs), fn (string $paragraph): bool => $paragraph !== ''));
    }
}
