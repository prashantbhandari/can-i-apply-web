<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\JobPosting;

interface JobSource
{
    public function name(): string;

    public function url(): string;

    /**
     * How long a response may be reused, to respect the source's rate limits.
     */
    public function cacheMinutes(): int;

    /**
     * @param  array<mixed>  $payload  the decoded JSON response
     * @return list<JobPosting>
     */
    public function postings(array $payload): array;
}
