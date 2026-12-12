<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Restricts a model to the signed-in user: every query (including route model
 * binding) only sees their rows, and new rows are assigned to them. With
 * nobody signed in, queries match nothing.
 */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope('owner', function (Builder $query): void {
            $query->where($query->qualifyColumn('user_id'), Auth::id() ?? 0);
        });

        static::creating(function (Model $model): void {
            $model->user_id ??= Auth::id();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
