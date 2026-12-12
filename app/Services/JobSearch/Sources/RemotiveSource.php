<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\HtmlText;
use App\Services\JobSearch\JobPosting;

class RemotiveSource implements JobSource
{
    public function name(): string
    {
        return 'Remotive';
    }

    public function url(): string
    {
        return 'https://remotive.com/api/remote-jobs';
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
            location: $job['candidate_required_location'] ?? null,
            description: HtmlText::convert($job['description'] ?? ''),
            remote: true,
        ), array_values($payload['jobs'] ?? []));
    }
}
