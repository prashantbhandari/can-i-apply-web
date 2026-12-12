<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\JobCandidateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A posting found by job search. It starts as `new`; analysing it makes it
 * `saved` (an "apply" verdict, kept as an Analysis) or `rejected`. Rows are
 * kept either way so the same posting is never analysed, and paid for, twice.
 */
#[Fillable([
    'analysis_id', 'source', 'url', 'url_hash', 'title', 'company', 'location',
    'description', 'status', 'verdict', 'reason',
])]
class JobCandidate extends Model
{
    use BelongsToUser;

    /** @use HasFactory<JobCandidateFactory> */
    use HasFactory;

    public const NEW = 'new';

    public const SAVED = 'saved';

    public const REJECTED = 'rejected';

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    /**
     * The posting as analyser input. Title, company and location usually sit
     * outside the description, and the verdict depends on them.
     */
    public function jobText(): string
    {
        $header = collect(['Title' => $this->title, 'Company' => $this->company, 'Location' => $this->location])
            ->filter()
            ->map(fn (string $value, string $label): string => "{$label}: {$value}")
            ->implode("\n");

        return mb_substr($header."\n\n".$this->description, 0, 30000);
    }
}
