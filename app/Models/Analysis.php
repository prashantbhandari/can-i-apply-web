<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\AnalysisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * One saved analysis of a pasted job description. `result` holds the
 * normalised model output; it is null when the model's reply was not valid
 * JSON, in which case `raw` and `parse_error` explain what came back.
 */
#[Fillable([
    'job_title', 'source_url', 'job_text', 'verdict', 'result', 'raw', 'parse_error',
    'provider', 'model', 'profile_fingerprint',
])]
class Analysis extends Model
{
    use BelongsToUser;

    /** @use HasFactory<AnalysisFactory> */
    use HasFactory;

    public function tailoredResume(): HasOne
    {
        return $this->hasOne(TailoredResume::class);
    }

    public function coverLetter(): HasOne
    {
        return $this->hasOne(CoverLetter::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(JobChatMessage::class);
    }

    /**
     * The given title, or the first line of the posting when none was given.
     *
     * @return Attribute<string, never>
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(function (): string {
            if (filled($this->job_title)) {
                return $this->job_title;
            }

            $firstLine = trim((string) Str::of($this->job_text)->trim()->before("\n"));

            return Str::limit($firstLine, 80) ?: 'Untitled posting';
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => 'array',
        ];
    }
}
