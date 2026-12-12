<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\HtmlText;
use App\Services\JobSearch\JobPosting;

class ArbeitnowSource implements JobSource
{
    public function name(): string
    {
        return 'Arbeitnow';
    }

    public function url(): string
    {
        return 'https://www.arbeitnow.com/api/job-board-api';
    }

    public function cacheMinutes(): int
    {
        return 360;
    }

    public function postings(array $payload): array
    {
        return array_map(fn (array $job): JobPosting => new JobPosting(
            source: $this->name(),
            url: (string) ($job['url'] ?? ''),
            title: (string) ($job['title'] ?? ''),
            company: $job['company_name'] ?? null,
            location: $job['location'] ?? null,
            description: HtmlText::convert($job['description'] ?? ''),
            remote: isset($job['remote']) ? (bool) $job['remote'] : null,
        ), array_values($payload['data'] ?? []));
    }
}
