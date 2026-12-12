<?php

namespace App\Services\JobSearch;

use App\Models\Analysis;
use App\Models\JobCandidate;
use App\Models\Profile;
use App\Services\JobSearch\Sources\ArbeitnowSource;
use App\Services\JobSearch\Sources\CareerPageSource;
use App\Services\JobSearch\Sources\JobicySource;
use App\Services\JobSearch\Sources\JobSource;
use App\Services\JobSearch\Sources\RemoteOkSource;
use App\Services\JobSearch\Sources\RemotiveSource;
use Closure;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Collects postings from the job portals and the user's career pages, and
 * stores the unseen ones whose title matches a target role. No LLM calls.
 */
class JobSearcher
{
    /**
     * @param  list<string>  $careerPages
     * @return array{found: int, added: int, failed: list<string>}
     */
    public function search(array $careerPages): array
    {
        $preferences = Profile::current()->mergedData();
        $roles = $preferences['experience']['targetRoles'];
        $remoteOnly = $preferences['preferences']['workArrangement'] === ['fully remote'];

        [$postings, $failed] = $this->fetch(
            $this->sources($careerPages),
            fn (JobPosting $posting): bool => str_starts_with($posting->url, 'http')
                && $posting->description !== ''
                && ! ($remoteOnly && $posting->remote === false)
                && RoleMatcher::matches($posting->title, $roles),
        );

        $matching = collect($postings)->unique('url');

        // Postings already analysed by hand or from the extension count as seen.
        $analysed = Analysis::query()->whereIn('source_url', $matching->pluck('url'))->pluck('source_url')->all();
        $added = 0;

        foreach ($matching as $posting) {
            if (in_array($posting->url, $analysed, true)) {
                continue;
            }

            $candidate = JobCandidate::query()->firstOrCreate(['url_hash' => sha1($posting->url)], [
                'source' => $posting->source,
                'url' => $posting->url,
                'title' => mb_substr($posting->title, 0, 255),
                'company' => $posting->company === null ? null : mb_substr($posting->company, 0, 255),
                'location' => $posting->location === null ? null : mb_substr($posting->location, 0, 255),
                'description' => $posting->description,
            ]);

            $added += (int) $candidate->wasRecentlyCreated;
        }

        return ['found' => $matching->count(), 'added' => $added, 'failed' => $failed];
    }

    /**
     * @param  list<string>  $careerPages
     * @return list<JobSource>
     */
    private function sources(array $careerPages): array
    {
        return [
            new RemotiveSource,
            new RemoteOkSource,
            new JobicySource,
            new ArbeitnowSource,
            ...array_filter(array_map(CareerPageSource::fromUrl(...), $careerPages)),
        ];
    }

    /**
     * Request the sources together; one failing doesn't stop the others.
     *
     * Non-matching postings are dropped per source, to limit memory use.
     *
     * @param  list<JobSource>  $sources
     * @param  Closure(JobPosting): bool  $matches
     * @return array{list<JobPosting>, list<string>}
     */
    private function fetch(array $sources, Closure $matches): array
    {
        $key = fn (JobSource $source): string => 'job-source:'.sha1($source->url());
        $uncached = array_filter($sources, fn (JobSource $source): bool => ! Cache::has($key($source)));

        $responses = $uncached === [] ? [] : Http::pool(fn (Pool $pool): array => array_map(
            fn (int $index, JobSource $source) => $pool->as((string) $index)
                ->withUserAgent('CanIApply job search')
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout(25)
                ->get($source->url()),
            array_keys($uncached),
            $uncached,
        ));

        $postings = [];
        $failed = [];

        foreach ($sources as $index => $source) {
            $response = $responses[$index] ?? null;

            if ($response instanceof Response && $response->successful() && is_array($response->json())) {
                Cache::put($key($source), $response->body(), now()->addMinutes($source->cacheMinutes()));
            }

            $payload = json_decode((string) Cache::get($key($source)), true);

            if (! is_array($payload)) {
                $failed[] = $source->name();

                continue;
            }

            array_push($postings, ...array_filter($source->postings($payload), $matches));
        }

        return [$postings, $failed];
    }
}
