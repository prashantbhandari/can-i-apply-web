<?php

namespace App\Models;

use Database\Factories\TailoredResumeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A resume rewritten to align with one specific job posting. Content, dates,
 * employers, and education are carried over unchanged from the candidate's
 * uploaded resume — only emphasis and wording are adjusted for the posting.
 * Regenerating replaces the existing row: there is one tailored resume per
 * analysis, not a history of versions.
 */
#[Fillable(['analysis_id', 'resume_id', 'content', 'provider', 'model'])]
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
}
