<?php

namespace App\Models;

use App\Services\JobAnalysis\ProfileSchema;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The candidate profile. There is no auth yet, so a single row is shared by
 * the whole app; Profile::current() returns it, creating it on first use.
 */
#[Fillable(['data'])]
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['data' => ProfileSchema::defaults()]);
    }

    /**
     * The stored profile laid over the current defaults.
     *
     * @return array<string, mixed>
     */
    public function mergedData(): array
    {
        return ProfileSchema::merge($this->data);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }
}
