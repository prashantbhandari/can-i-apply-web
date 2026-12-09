<?php

namespace App\Services\JobAnalysis;

/**
 * The candidate profile: defaults, form normalisation, merging, validation.
 *
 * Ported from the browser extension's profile.js so the web app and the
 * extension describe a candidate identically.
 */
final class ProfileSchema
{
    /**
     * Allowed values for the profile's enumerated fields.
     *
     * @var array<string, list<string>>
     */
    public const ENUMS = [
        'seniority' => ['junior', 'mid', 'senior', 'lead', 'staff', 'principal'],
        'education' => ['none', 'bootcamp', 'bachelors', 'masters', 'phd'],
        'proficiency' => ['native', 'fluent', 'professional', 'conversational', 'basic'],
        'employmentTypes' => ['full-time employee', 'contractor / B2B', 'part-time', 'freelance'],
        'workArrangement' => ['fully remote', 'hybrid', 'onsite'],
        'remoteScope' => ['worldwide only', 'any remote'],
        'compPeriod' => ['hour', 'month', 'year'],
        'currency' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'INR', 'NPR', 'other'],
        'companySize' => ['startup', 'scaleup', 'agency', 'enterprise'],
        'noticePeriod' => ['immediate', '2 weeks', '1 month', '2 months+'],
        'existingAuth' => ['US', 'EU', 'UK', 'Canada', 'Australia', 'other'],
    ];

    /**
     * Countries offered as suggestions in the profile form (free text is still accepted).
     *
     * @var list<string>
     */
    public const COUNTRY_SUGGESTIONS = [
        'Argentina',
        'Australia',
        'Austria',
        'Bangladesh',
        'Belgium',
        'Brazil',
        'Bulgaria',
        'Canada',
        'Chile',
        'Colombia',
        'Croatia',
        'Czechia',
        'Denmark',
        'Egypt',
        'Estonia',
        'Finland',
        'France',
        'Georgia',
        'Germany',
        'Greece',
        'Hungary',
        'India',
        'Indonesia',
        'Ireland',
        'Israel',
        'Italy',
        'Japan',
        'Kenya',
        'Latvia',
        'Lithuania',
        'Malaysia',
        'Mexico',
        'Nepal',
        'Netherlands',
        'New Zealand',
        'Nigeria',
        'Norway',
        'Pakistan',
        'Philippines',
        'Poland',
        'Portugal',
        'Romania',
        'Serbia',
        'Singapore',
        'Slovakia',
        'Slovenia',
        'South Africa',
        'South Korea',
        'Spain',
        'Sri Lanka',
        'Sweden',
        'Switzerland',
        'Thailand',
        'Turkey',
        'Ukraine',
        'United Arab Emirates',
        'United Kingdom',
        'United States',
        'Uruguay',
        'Vietnam',
    ];

    /**
     * Timezones offered as suggestions in the profile form (any IANA zone is still accepted).
     *
     * @var list<string>
     */
    public const TIMEZONE_SUGGESTIONS = [
        'Africa/Cairo',
        'Africa/Johannesburg',
        'Africa/Lagos',
        'America/Bogota',
        'America/Chicago',
        'America/Denver',
        'America/Los_Angeles',
        'America/Mexico_City',
        'America/New_York',
        'America/Sao_Paulo',
        'America/Toronto',
        'Asia/Bangkok',
        'Asia/Dhaka',
        'Asia/Dubai',
        'Asia/Jakarta',
        'Asia/Karachi',
        'Asia/Kathmandu',
        'Asia/Kolkata',
        'Asia/Manila',
        'Asia/Singapore',
        'Asia/Tokyo',
        'Australia/Brisbane',
        'Australia/Melbourne',
        'Australia/Sydney',
        'Europe/Amsterdam',
        'Europe/Berlin',
        'Europe/Kyiv',
        'Europe/Lisbon',
        'Europe/London',
        'Europe/Madrid',
        'Europe/Paris',
        'Europe/Warsaw',
        'Pacific/Auckland',
        'UTC',
    ];

    /**
     * A fresh profile. Country, primary stack, timezone and the
     * work-authorisation routes are left blank on purpose: they decide
     * almost every verdict, so first-run users must fill them in.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'experience' => [
                'yearsExperience' => 5,
                'seniority' => 'senior',
                'targetRoles' => [],
                'primaryStack' => [],
                'secondaryTech' => [],
                'education' => 'none',
            ],
            'location' => [
                'country' => '',
                'timezone' => '',
                'citizenships' => [],
                'workAuth' => [
                    'remoteAnywhere' => false,
                    'remoteRegion' => false,
                    'remoteRegionList' => [],
                    'onsiteLocal' => false,
                    'onsiteLocalList' => [],
                    'sponsorRelocate' => false,
                    'existingAuth' => false,
                    'existingAuthList' => [],
                    'relocateNoSponsor' => false,
                ],
            ],
            'languages' => [['language' => 'English', 'proficiency' => 'professional']],
            'preferences' => [
                'employmentTypes' => ['full-time employee', 'contractor / B2B'],
                'employmentTypesHard' => false,
                'workArrangement' => ['fully remote'],
                'workArrangementHard' => false,
                'remoteScope' => 'any remote',
                'minComp' => ['amount' => '', 'currency' => 'USD', 'period' => 'month'],
                'minCompHard' => false,
                'companySize' => [],
                'industriesToAvoid' => [],
                'industriesToAvoidHard' => false,
                'noticePeriod' => '1 month',
            ],
            'customDealbreakers' => [],
            'additionalNotes' => '',
        ];
    }

    /**
     * Lay stored data over the defaults so an older stored profile keeps
     * working after the schema grows a field. Lists are replaced, not merged.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public static function merge(?array $stored): array
    {
        return self::deepMerge(self::defaults(), $stored ?? []);
    }

    /**
     * Lay resume-derived fields over an existing profile. Unlike merge(),
     * which replaces every field with what was submitted (so clearing a
     * field in the form clears it), this only applies fields the resume
     * actually found — a field the resume left null, empty, or omitted
     * leaves the profile's existing value untouched.
     *
     * @param  array<string, mixed>  $profile
     * @param  array<string, mixed>  $found
     * @return array<string, mixed>
     */
    public static function overlay(array $profile, array $found): array
    {
        return self::overlayValue($profile, $found);
    }

    /**
     * Turn raw form input (comma-separated text, checkboxes, loose strings)
     * into the profile shape. Empty language and dealbreaker rows are dropped.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function fromForm(array $input): array
    {
        $experience = (array) ($input['experience'] ?? []);
        $location = (array) ($input['location'] ?? []);
        $workAuth = (array) ($location['workAuth'] ?? []);
        $preferences = (array) ($input['preferences'] ?? []);
        $minComp = (array) ($preferences['minComp'] ?? []);

        $years = $experience['yearsExperience'] ?? null;

        return [
            'experience' => [
                'yearsExperience' => is_numeric($years) ? $years + 0 : null,
                'seniority' => self::text($experience['seniority'] ?? ''),
                'targetRoles' => self::list($experience['targetRoles'] ?? []),
                'primaryStack' => self::list($experience['primaryStack'] ?? []),
                'secondaryTech' => self::list($experience['secondaryTech'] ?? []),
                'education' => self::text($experience['education'] ?? ''),
            ],
            'location' => [
                'country' => self::text($location['country'] ?? ''),
                'timezone' => self::text($location['timezone'] ?? ''),
                'citizenships' => self::list($location['citizenships'] ?? []),
                'workAuth' => [
                    'remoteAnywhere' => self::flag($workAuth['remoteAnywhere'] ?? false),
                    'remoteRegion' => self::flag($workAuth['remoteRegion'] ?? false),
                    'remoteRegionList' => self::list($workAuth['remoteRegionList'] ?? []),
                    'onsiteLocal' => self::flag($workAuth['onsiteLocal'] ?? false),
                    'onsiteLocalList' => self::list($workAuth['onsiteLocalList'] ?? []),
                    'sponsorRelocate' => self::flag($workAuth['sponsorRelocate'] ?? false),
                    'existingAuth' => self::flag($workAuth['existingAuth'] ?? false),
                    'existingAuthList' => self::list($workAuth['existingAuthList'] ?? []),
                    'relocateNoSponsor' => self::flag($workAuth['relocateNoSponsor'] ?? false),
                ],
            ],
            'languages' => self::languages($input['languages'] ?? []),
            'preferences' => [
                'employmentTypes' => self::list($preferences['employmentTypes'] ?? []),
                'employmentTypesHard' => self::flag($preferences['employmentTypesHard'] ?? false),
                'workArrangement' => self::list($preferences['workArrangement'] ?? []),
                'workArrangementHard' => self::flag($preferences['workArrangementHard'] ?? false),
                'remoteScope' => self::text($preferences['remoteScope'] ?? ''),
                'minComp' => [
                    'amount' => self::text($minComp['amount'] ?? ''),
                    'currency' => self::text($minComp['currency'] ?? ''),
                    'period' => self::text($minComp['period'] ?? ''),
                ],
                'minCompHard' => self::flag($preferences['minCompHard'] ?? false),
                'companySize' => self::list($preferences['companySize'] ?? []),
                'industriesToAvoid' => self::list($preferences['industriesToAvoid'] ?? []),
                'industriesToAvoidHard' => self::flag($preferences['industriesToAvoidHard'] ?? false),
                'noticePeriod' => self::text($preferences['noticePeriod'] ?? ''),
            ],
            'customDealbreakers' => self::customDealbreakers($input['customDealbreakers'] ?? []),
            'additionalNotes' => self::text($input['additionalNotes'] ?? ''),
        ];
    }

    /**
     * Whether any of the six ways of legally doing the job is selected.
     *
     * @param  array<string, mixed>  $workAuth
     */
    public static function hasWorkAuthRoute(array $workAuth): bool
    {
        return (bool) ($workAuth['remoteAnywhere'] ?? false)
            || (bool) ($workAuth['remoteRegion'] ?? false)
            || (bool) ($workAuth['onsiteLocal'] ?? false)
            || (bool) ($workAuth['sponsorRelocate'] ?? false)
            || (bool) ($workAuth['existingAuth'] ?? false)
            || (bool) ($workAuth['relocateNoSponsor'] ?? false);
    }

    /**
     * Check that the fields which decide almost every verdict are present.
     *
     * @param  array<string, mixed>|null  $profile
     * @return array{ok: bool, errors: list<string>, warnings: list<string>}
     */
    public static function validate(?array $profile): array
    {
        $p = self::merge($profile);
        $errors = [];
        $warnings = [];

        $years = $p['experience']['yearsExperience'];
        if (! is_numeric($years) || $years < 0) {
            $errors[] = 'Years of experience is required.';
        }

        if ($p['experience']['primaryStack'] === []) {
            $errors[] = 'Primary stack is required (add at least one).';
        }

        if ($p['location']['country'] === '') {
            $errors[] = 'Country of residence is required.';
            $warnings[] = 'Location is blank — it decides most verdicts.';
        }

        if ($p['location']['timezone'] === '') {
            $errors[] = 'Timezone is required.';
        }

        if (! self::hasWorkAuthRoute($p['location']['workAuth'])) {
            $errors[] = 'Select at least one way you could legally do the job.';
            $warnings[] = 'Work authorization is blank — it carries the most weight.';
        }

        if ($p['preferences']['employmentTypes'] === []) {
            $errors[] = 'Select at least one employment type.';
        }

        if ($p['preferences']['workArrangement'] === []) {
            $errors[] = 'Select at least one work arrangement.';
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * A rough "how filled in is this?" percentage for the completeness meter.
     *
     * @param  array<string, mixed>|null  $profile
     */
    public static function completeness(?array $profile): int
    {
        $p = self::merge($profile);
        $preferences = $p['preferences'];

        $checks = [
            is_numeric($p['experience']['yearsExperience']) && $p['experience']['yearsExperience'] >= 0,
            $p['experience']['seniority'] !== '',
            $p['experience']['targetRoles'] !== [],
            $p['experience']['primaryStack'] !== [],
            $p['experience']['secondaryTech'] !== [],
            $p['location']['country'] !== '',
            $p['location']['timezone'] !== '',
            $p['location']['citizenships'] !== [],
            self::hasWorkAuthRoute($p['location']['workAuth']),
            collect($p['languages'])->contains(fn (array $row): bool => filled($row['language'] ?? null)),
            $preferences['employmentTypes'] !== [],
            $preferences['workArrangement'] !== [],
            filled($preferences['minComp']['amount'] ?? null),
            $preferences['companySize'] !== [],
            $preferences['industriesToAvoid'] !== [],
            trim((string) $p['additionalNotes']) !== '',
        ];

        return (int) round(100 * count(array_filter($checks)) / count($checks));
    }

    private static function deepMerge(mixed $base, mixed $over): mixed
    {
        if (is_array($base)) {
            if (array_is_list($base)) {
                return is_array($over) ? array_values($over) : $base;
            }

            $merged = [];
            foreach ($base as $key => $value) {
                $merged[$key] = is_array($over) && array_key_exists($key, $over)
                    ? self::deepMerge($value, $over[$key])
                    : $value;
            }

            return $merged;
        }

        return is_array($over) ? $base : $over;
    }

    /**
     * @return list<array{language: string, proficiency: string}>|array<string, mixed>|scalar|null
     */
    private static function overlayValue(mixed $base, mixed $found): mixed
    {
        if (! is_array($found)) {
            return $base;
        }

        if (array_is_list($found)) {
            return $found === [] ? $base : array_values($found);
        }

        $result = is_array($base) ? $base : [];
        foreach ($found as $key => $value) {
            if (is_array($value)) {
                $result[$key] = self::overlayValue($result[$key] ?? null, $value);
            } elseif ($value !== null && $value !== '') {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function flag(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Accepts a comma-separated string or an array of strings.
     *
     * @return list<string>
     */
    private static function list(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', self::text($value));

        return collect($items)
            ->map(fn (mixed $item): string => self::text($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<array{language: string, proficiency: string}>
     */
    private static function languages(mixed $rows): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): array => [
                'language' => self::text($row['language'] ?? ''),
                'proficiency' => self::text($row['proficiency'] ?? ''),
            ])
            ->filter(fn (array $row): bool => $row['language'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<array{text: string, hard: bool}>
     */
    private static function customDealbreakers(mixed $rows): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): array => [
                'text' => self::text($row['text'] ?? ''),
                'hard' => self::flag($row['hard'] ?? false),
            ])
            ->filter(fn (array $row): bool => $row['text'] !== '')
            ->values()
            ->all();
    }
}
