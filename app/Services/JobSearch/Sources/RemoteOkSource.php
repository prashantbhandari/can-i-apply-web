<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\HtmlText;
use App\Services\JobSearch\JobPosting;

class RemoteOkSource implements JobSource
{
    public function name(): string
    {
        return 'RemoteOK';
    }

    public function url(): string
    {
        return 'https://remoteok.com/api';
    }

    public function cacheMinutes(): int
    {
        return 360;
    }

    public function postings(array $payload): array
    {
        // The first element is the terms-of-use notice, not a job.
        $jobs = array_filter($payload, fn (mixed $job): bool => is_array($job) && isset($job['position']));

        return array_map(fn (array $job): JobPosting => new JobPosting(
            source: $this->name(),
            url: (string) ($job['url'] ?? ''),
            title: html_entity_decode((string) $job['position']),
            company: $job['company'] ?? null,
            location: $job['location'] ?? null,
            description: HtmlText::convert($job['description'] ?? ''),
            remote: true,
        ), array_values($jobs));
    }
}
