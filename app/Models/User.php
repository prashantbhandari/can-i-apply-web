<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'sync_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Marks the placeholder account created when authentication is off and
     * nobody has registered. Registering later takes it over.
     */
    public const LOCAL_EMAIL = 'local@localhost';

    /**
     * The account used when authentication is off: the first one, creating a
     * placeholder if there is none.
     */
    public static function local(): self
    {
        $user = static::query()->oldest('id')->first();

        if ($user === null) {
            $user = static::query()->firstOrCreate(
                ['email' => self::LOCAL_EMAIL],
                ['name' => 'Local user', 'password' => Str::random(40)],
            );
            $user->claimUnownedData();
        }

        return $user;
    }

    /**
     * Take ownership of everything saved before accounts existed.
     */
    public function claimUnownedData(): void
    {
        foreach ([Profile::class, LlmSetting::class, Resume::class, Analysis::class] as $model) {
            $model::withoutGlobalScope('owner')->whereNull('user_id')->toBase()->update(['user_id' => $this->id]);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'career_pages' => 'array',
        ];
    }
}
