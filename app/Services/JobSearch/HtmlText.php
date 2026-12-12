<?php

namespace App\Services\JobSearch;

final class HtmlText
{
    /**
     * Readable plain text from a posting's HTML, keeping line breaks.
     */
    public static function convert(?string $html): string
    {
        $html = preg_replace('~<li\b[^>]*>~i', "\n- ", (string) $html);
        $html = preg_replace('~<br\s*/?>|</(p|div|h[1-6]|ul|ol|tr)>~i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[^\S\n]+/u", ' ', $text) ?? $text;

        return trim(preg_replace("/ ?\n[ \n]*\n ?/", "\n\n", $text));
    }
}
