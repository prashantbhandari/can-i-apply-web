<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\HtmlText;
use App\Services\JobSearch\JobPosting;

class JobicySource implements JobSource
{
    public function name(): string
    {
        return 'Jobicy';
    }

    public function url(): string
    {
        return 'https://jobicy.com/api/v2/remote-jobs?count=100';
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
            title: html_entity_decode((string) ($job['jobTitle'] ?? '')),
            company: $job['companyName'] ?? null,
            location: $job['jobGeo'] ?? null,
            description: HtmlText::convert($job['jobDescription'] ?? ''),
            remote: true,
        ), array_values($payload['jobs'] ?? []));
    }
}
