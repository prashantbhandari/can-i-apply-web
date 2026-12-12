<?php

namespace App\Services\JobSearch\Sources;

use App\Services\JobSearch\HtmlText;
use App\Services\JobSearch\JobPosting;
use Illuminate\Support\Str;

/**
 * A company's public job board on Greenhouse, Lever or Ashby. Only the board
 * name is taken from the user's URL; requests always go to the platform's API.
 */
class CareerPageSource implements JobSource
{
    private const HOSTS = [
        'boards.greenhouse.io' => 'greenhouse',
        'job-boards.greenhouse.io' => 'greenhouse',
        'jobs.lever.co' => 'lever',
        'jobs.ashbyhq.com' => 'ashby',
    ];

    private function __construct(private string $platform, private string $board) {}

    /**
     * Null when the URL isn't a supported job board.
     */
    public static function fromUrl(string $url): ?self
    {
        $parts = parse_url(Str::start(trim($url), str_contains($url, '://') ? '' : 'https://'));
        $platform = self::HOSTS[Str::lower($parts['host'] ?? '')] ?? null;
        $board = explode('/', trim($parts['path'] ?? '', '/'))[0];

        if ($platform === null || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $board)) {
            return null;
        }

        return new self($platform, $board);
    }

    public function name(): string
    {
        return Str::headline($this->board).' careers';
    }

    public function url(): string
    {
        return match ($this->platform) {
            'greenhouse' => "https://boards-api.greenhouse.io/v1/boards/{$this->board}/jobs?content=true",
            'lever' => "https://api.lever.co/v0/postings/{$this->board}?mode=json",
            'ashby' => "https://api.ashbyhq.com/posting-api/job-board/{$this->board}",
        };
    }

    public function cacheMinutes(): int
    {
        return 60;
    }

    public function postings(array $payload): array
    {
        return match ($this->platform) {
            'greenhouse' => array_map($this->greenhouse(...), array_values($payload['jobs'] ?? [])),
            'lever' => array_map($this->lever(...), array_values($payload)),
            'ashby' => array_map($this->ashby(...), array_values($payload['jobs'] ?? [])),
        };
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function greenhouse(array $job): JobPosting
    {
        return new JobPosting(
            source: $this->name(),
            url: (string) ($job['absolute_url'] ?? ''),
            title: (string) ($job['title'] ?? ''),
            company: $job['company_name'] ?? Str::headline($this->board),
            location: $job['location']['name'] ?? null,
            // Greenhouse sends the HTML itself entity-encoded.
            description: HtmlText::convert(html_entity_decode((string) ($job['content'] ?? ''), ENT_QUOTES | ENT_HTML5)),
        );
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function lever(array $job): JobPosting
    {
        $lists = collect($job['lists'] ?? [])
            ->map(fn (array $list): string => ($list['text'] ?? '')."\n".HtmlText::convert($list['content'] ?? ''));

        return new JobPosting(
            source: $this->name(),
            url: (string) ($job['hostedUrl'] ?? ''),
            title: (string) ($job['text'] ?? ''),
            company: Str::headline($this->board),
            location: collect([$job['categories']['location'] ?? null, $job['workplaceType'] ?? null])->filter()->implode(', ') ?: null,
            description: collect([$job['descriptionPlain'] ?? '', ...$lists, $job['additionalPlain'] ?? ''])->filter()->implode("\n\n"),
            remote: isset($job['workplaceType']) ? $job['workplaceType'] === 'remote' : null,
        );
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function ashby(array $job): JobPosting
    {
        return new JobPosting(
            source: $this->name(),
            url: (string) ($job['jobUrl'] ?? ''),
            title: (string) ($job['title'] ?? ''),
            company: Str::headline($this->board),
            location: $job['location'] ?? null,
            description: (string) ($job['descriptionPlain'] ?? ''),
            remote: isset($job['isRemote']) ? (bool) $job['isRemote'] : null,
        );
    }
}
