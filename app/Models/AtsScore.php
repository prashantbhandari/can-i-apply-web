<?php

namespace App\Models;

use Database\Factories\AtsScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An ATS (Applicant Tracking System) compatibility check for one tailored
 * resume, scoring how well its current text aligns with the job posting it
 * was tailored for. Regenerating replaces the existing row: there is one ATS
 * score per tailored resume, not a history of runs.
 *
 * `score` and `breakdown` are null when the model's reply wasn't valid JSON,
 * in which case `raw` and `parse_error` explain what came back — mirroring
 * TailoredResume's content/sections/raw/parse_error pattern.
 */
#[Fillable(['tailored_resume_id', 'score', 'breakdown', 'raw', 'parse_error', 'provider', 'model'])]
class AtsScore extends Model
{
    /** @use HasFactory<AtsScoreFactory> */
    use HasFactory;

    public function tailoredResume(): BelongsTo
    {
        return $this->belongsTo(TailoredResume::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'breakdown' => 'array',
        ];
    }
}
