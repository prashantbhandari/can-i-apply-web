<?php

namespace App\Services\JobSearch;

/**
 * One posting as returned by a source, with its description as plain text.
 * `remote` is null when the source doesn't say.
 */
final readonly class JobPosting
{
    public function __construct(
        public string $source,
        public string $url,
        public string $title,
        public ?string $company,
        public ?string $location,
        public string $description,
        public ?bool $remote = null,
    ) {}
}
