<?php

namespace App\Models;

use Database\Factories\CoverLetterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A cover letter written for one specific job posting, drawing only on facts
 * already present in the candidate's uploaded resume. `content` is plain
 * text, paragraphs separated by blank lines; it is the single source for the
 * on-page editor and the .txt, Word, and PDF downloads. There is one cover
 * letter per analysis: regenerating replaces the existing row.
 */
#[Fillable(['analysis_id', 'resume_id', 'content', 'provider', 'model'])]
class CoverLetter extends Model
{
    /** @use HasFactory<CoverLetterFactory> */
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
