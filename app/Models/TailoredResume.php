<?php

namespace App\Models;

use Database\Factories\TailoredResumeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A resume rewritten to align with one specific job posting. Content, dates,
 * employers, and education are carried over unchanged from the candidate's
 * uploaded resume — only emphasis and wording are adjusted for the posting.
 * Regenerating replaces the existing row: there is one tailored resume per
 * analysis, not a history of versions.
 *
 * `content` is a plain-text rendering, always populated, backing the .txt
 * download and the on-page preview. `sections` holds the normalised
 * structured data the Word/PDF exports are built from; it is null when the
 * model's reply wasn't valid JSON, in which case `raw` and `parse_error`
 * explain what came back — mirroring Analysis's result/raw/parse_error.
 */
#[Fillable(['analysis_id', 'resume_id', 'content', 'sections', 'raw', 'parse_error', 'provider', 'model'])]
class TailoredResume extends Model
{
    /** @use HasFactory<TailoredResumeFactory> */
    use HasFactory;

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function atsScore(): HasOne
    {
        return $this->hasOne(AtsScore::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sections' => 'array',
        ];
    }
}
