<?php

namespace App\Models;

use Database\Factories\JobChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One turn of the "ask about this job" chat on an analysis page: either the
 * candidate's question (`role` = user) or the model's answer (`role` =
 * assistant, with the provider and model that wrote it).
 */
#[Fillable(['analysis_id', 'role', 'content', 'provider', 'model'])]
class JobChatMessage extends Model
{
    /** @use HasFactory<JobChatMessageFactory> */
    use HasFactory;

    public const ROLE_USER = 'user';

    public const ROLE_ASSISTANT = 'assistant';

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function isFromUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }
}
