<?php

namespace App\Services\JobAnalysis;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Renders a candidate profile as readable prose for the analysis prompt.
 *
 * Models read prose more reliably than serialised JSON. Empty fields are
 * omitted, never emitted as "not specified". Ported from renderProfile() in
 * the browser extension's prompt.js.
 */
final class ProfileRenderer
{
    private const EDUCATION_LABELS = [
        'bootcamp' => 'bootcamp',
        'bachelors' => "bachelor's degree",
        'masters' => "master's degree",
        'phd' => 'PhD',
    ];

    /**
     * @param  array<string, mixed>|null  $profile
     */
    public function render(?array $profile): string
    {
        $p = ProfileSchema::merge($profile);
        $experience = $p['experience'];
        $location = $p['location'];
        $preferences = $p['preferences'];
        $workAuth = $location['workAuth'];
        $out = [];

        $out[] = $this->headline($experience);

        $locationBits = [];
        if ($location['country'] !== '') {
            $locationBits[] = 'Based in '.$location['country'];
        }
        if ($location['timezone'] !== '') {
            $offset = $this->timezoneOffsetLabel($location['timezone']);
            $locationBits[] = $location['timezone'].($offset !== '' ? " ({$offset})" : '');
        }
        if ($locationBits !== []) {
            $out[] = implode(', ', $locationBits).'.';
        }

        if (isset(self::EDUCATION_LABELS[$experience['education']])) {
            $out[] = 'Highest education: '.self::EDUCATION_LABELS[$experience['education']].'.';
        }
        if ($experience['primaryStack'] !== []) {
            $out[] = 'Primary stack: '.implode(', ', $experience['primaryStack']).'.';
        }
        if ($experience['secondaryTech'] !== []) {
            $out[] = 'Also familiar with: '.implode(', ', $experience['secondaryTech']).'.';
        }
        if (count($experience['targetRoles']) > 1) {
            $out[] = 'Target role titles: '.implode(', ', $experience['targetRoles']).'.';
        }

        $languages = array_filter($p['languages'], fn (array $row): bool => filled($row['language'] ?? null));
        if ($languages !== []) {
            $out[] = 'Languages: '.implode(', ', array_map(
                fn (array $row): string => $row['language'].' ('.($row['proficiency'] ?? '').')',
                $languages,
            )).'.';
        }

        if ($location['citizenships'] !== []) {
            $out[] = 'Citizenship: '.implode(', ', $location['citizenships']).'.';
        }

        $out = [...$out, '', ...$this->workAuthorization($workAuth), '', ...$this->preferences($preferences)];

        $dealbreakers = array_filter($p['customDealbreakers'], fn (array $row): bool => filled($row['text'] ?? null));
        if ($dealbreakers !== []) {
            $out[] = '';
            $out[] = 'Additional user-defined dealbreakers:';
            foreach ($dealbreakers as $dealbreaker) {
                $out[] = '- '.$dealbreaker['text'].$this->tag((bool) ($dealbreaker['hard'] ?? false));
            }
        }

        if (trim((string) $p['additionalNotes']) !== '') {
            $out[] = '';
            $out[] = 'Additional notes from the candidate:';
            $out[] = trim((string) $p['additionalNotes']);
        }

        return implode("\n", $out);
    }

    /**
     * @param  array<string, mixed>  $experience
     */
    private function headline(array $experience): string
    {
        $parts = [];
        if ($experience['seniority'] !== '') {
            $parts[] = ucfirst($experience['seniority']);
        }
        $parts[] = isset($experience['targetRoles'][0]) ? mb_strtolower($experience['targetRoles'][0]) : 'developer';

        $line = implode(' ', $parts);
        if (is_numeric($experience['yearsExperience'])) {
            $line .= ", {$experience['yearsExperience']} years experience";
        }

        return $line.'.';
    }

    /**
     * The work-authorisation routes form an OR group: the job is workable if
     * any one is satisfied. A positive restatement follows the YES/NO list
     * because models block far less often when the open routes are spelled out.
     *
     * @param  array<string, mixed>  $wa
     * @return list<string>
     */
    private function workAuthorization(array $wa): array
    {
        $regions = $wa['remoteRegionList'];
        $onsite = $wa['onsiteLocalList'];
        $existing = $wa['existingAuthList'];

        $out = [
            'Work authorization — viable routes (block only if NONE are satisfied):',
            '- Fully remote, hired from anywhere: '.($wa['remoteAnywhere'] ? 'YES' : 'NO'),
            '- Remote within a region: '.($wa['remoteRegion']
                ? ($regions !== [] ? implode(', ', $regions) : 'YES (regions unspecified)')
                : 'NO'),
            '- On-site or hybrid in a specific location: '.($wa['onsiteLocal']
                ? ($onsite !== [] ? implode(', ', $onsite) : 'YES (locations unspecified)')
                : 'NO'),
            '- Visa sponsorship + relocation: '.($wa['sponsorRelocate'] ? 'YES' : 'NO'),
            '- Existing work authorization: '.($wa['existingAuth']
                ? ($existing !== [] ? implode(', ', $existing) : 'YES (unspecified)')
                : 'none'),
            '- Relocation without sponsorship: '.($wa['relocateNoSponsor'] ? 'YES' : 'NO'),
        ];

        $open = [];
        if ($wa['remoteAnywhere']) {
            $open[] = 'fully remote, hired from anywhere';
        }
        if ($wa['remoteRegion']) {
            $open[] = 'remote within '.($regions !== [] ? implode(' / ', $regions) : 'a specific region');
        }
        if ($wa['onsiteLocal']) {
            $open[] = 'an on-site or hybrid role in '.($onsite !== [] ? implode(' / ', $onsite) : 'a specific location');
        }
        if ($wa['sponsorRelocate']) {
            $open[] = 'a role that sponsors a visa and relocates the candidate';
        }
        if ($wa['existingAuth']) {
            $open[] = 'a role where the candidate already has work authorization ('
                .($existing !== [] ? implode(' / ', $existing) : 'unspecified').')';
        }
        if ($wa['relocateNoSponsor']) {
            $open[] = 'a role the candidate can relocate to without sponsorship';
        }

        $out[] = $open !== []
            ? '=> This job is legally workable for the candidate if it is ANY of: '.implode('; ', $open)
                .'. Do NOT emit a location, relocation, or sponsorship dealbreaker when the posting matches any of these.'
            : '=> The candidate selected no work-authorization route — flag work authorization as a blocker.';

        return $out;
    }

    /**
     * Preferences are independent AND conditions, each tagged HARD or soft.
     *
     * @param  array<string, mixed>  $pr
     * @return list<string>
     */
    private function preferences(array $pr): array
    {
        $out = [];

        if ($pr['employmentTypes'] !== []) {
            $out[] = 'Accepts employment types: '.implode(', ', $pr['employmentTypes'])
                .$this->tag($pr['employmentTypesHard']).'.';
        }

        if ($pr['workArrangement'] !== []) {
            $remoteish = array_intersect($pr['workArrangement'], ['fully remote', 'hybrid']) !== [];
            $scope = $remoteish && $pr['remoteScope'] === 'worldwide only'
                ? ' (for remote roles, worldwide scope only)'
                : '';
            $out[] = 'Accepts work arrangements: '.implode(', ', $pr['workArrangement'])
                .$this->tag($pr['workArrangementHard']).$scope.'.';
        }

        if (filled($pr['minComp']['amount'] ?? null)) {
            $out[] = "Minimum compensation: {$pr['minComp']['currency']} {$pr['minComp']['amount']}/{$pr['minComp']['period']}"
                .$this->tag($pr['minCompHard']).'.';
        }

        if ($pr['industriesToAvoid'] !== []) {
            $out[] = 'Industries to avoid: '.implode(', ', $pr['industriesToAvoid'])
                .$this->tag($pr['industriesToAvoidHard']).'.';
        }

        if ($pr['companySize'] !== []) {
            $out[] = 'Company size preference: '.implode(', ', $pr['companySize']).'.';
        }

        if (filled($pr['noticePeriod'])) {
            $out[] = 'Notice period: '.$pr['noticePeriod'].'.';
        }

        return $out;
    }

    private function tag(bool $hard): string
    {
        return $hard ? ' [HARD]' : ' [soft]';
    }

    /**
     * A short UTC offset such as "GMT+5:30" or "GMT-8"; empty for an unknown zone.
     */
    private function timezoneOffsetLabel(string $timezone): string
    {
        try {
            $seconds = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->getOffset();
        } catch (Throwable) {
            return '';
        }

        if ($seconds === 0) {
            return 'GMT';
        }

        $sign = $seconds < 0 ? '-' : '+';
        $hours = intdiv(abs($seconds), 3600);
        $minutes = intdiv(abs($seconds) % 3600, 60);

        return 'GMT'.$sign.$hours.($minutes > 0 ? ':'.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) : '');
    }
}
