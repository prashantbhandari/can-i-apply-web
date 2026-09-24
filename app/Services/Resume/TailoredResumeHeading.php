<?php

namespace App\Services\Resume;

/**
 * Formats one "Title — Company (dates, location)"-style line, shared by the
 * plain-text renderer, the .docx builder, and the PDF view so experience
 * and education entries read identically across all three exports.
 */
final class TailoredResumeHeading
{
    public static function forRole(string $primary, string $secondary, ?string $start, ?string $end, ?string $location): string
    {
        $title = match (true) {
            $primary !== '' && $secondary !== '' => "{$primary} — {$secondary}",
            default => $primary !== '' ? $primary : $secondary,
        };

        $dates = filled($start) || filled($end) ? trim(($start ?? '').' – '.($end ?? ''), ' –') : null;
        $suffix = implode(', ', array_filter([$dates, $location], fn (?string $value): bool => filled($value)));

        return $suffix === '' ? $title : "{$title} ({$suffix})";
    }
}
