<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\ResumeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * The candidate's uploaded resume. Like Profile and LlmSetting
 * there is one per user: only the most recent upload is kept, and storing a
 * new one replaces it. `parsed_data` holds the fields the LLM could confidently
 * extract, in the same shape as a (partial) ProfileSchema profile, ready to
 * lay over the saved profile when the candidate chooses to autofill.
 */
#[Fillable(['original_filename', 'path', 'mime_type', 'size', 'extracted_text', 'parsed_data', 'parse_error'])]
class Resume extends Model
{
    use BelongsToUser;

    /** @use HasFactory<ResumeFactory> */
    use HasFactory;

    public static function current(): ?self
    {
        return static::query()->latest('id')->first();
    }

    protected static function booted(): void
    {
        static::deleting(function (self $resume): void {
            Storage::disk('local')->delete($resume->path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parsed_data' => 'array',
        ];
    }
}
