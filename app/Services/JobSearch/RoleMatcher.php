<?php

namespace App\Services\JobSearch;

use Illuminate\Support\Str;

/**
 * Decides whether a posting's title is one of the candidate's target roles:
 * every meaningful word of a role must appear in the title. Seniority is left
 * to the analysis.
 */
final class RoleMatcher
{
    private const IGNORED = ['junior', 'jr', 'mid', 'senior', 'sr', 'lead', 'staff', 'principal'];

    /**
     * @param  list<string>  $roles
     */
    public static function matches(string $title, array $roles): bool
    {
        $titleWords = self::words($title);

        foreach ($roles as $role) {
            $roleWords = array_diff(self::words($role), self::IGNORED);

            if ($roleWords !== [] && array_diff($roleWords, $titleWords) === []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function words(string $text): array
    {
        $text = Str::lower($text);
        $text = preg_replace('/\b(back|front|full)[\s-]+(end|stack)\b/', '$1$2', $text);
        $text = preg_replace('/\b(developer|programmer)\b/', 'engineer', $text);

        return preg_split('/[^\p{L}\p{N}+#.]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    }
}
