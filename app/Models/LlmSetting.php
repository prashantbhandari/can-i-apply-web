<?php

namespace App\Models;

use App\Services\JobAnalysis\Providers\ProviderCatalog;
use Database\Factories\LlmSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Which LLM to call and with what key. There is no auth yet, so a single row
 * is shared by the whole app; LlmSetting::current() returns it, creating it
 * on first use. The API key is encrypted at rest and never serialised.
 */
#[Fillable(['provider', 'api_key', 'model', 'preset', 'base_url'])]
#[Hidden(['api_key'])]
class LlmSetting extends Model
{
    /** @use HasFactory<LlmSettingFactory> */
    use HasFactory;

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'provider' => 'anthropic',
            'model' => ProviderCatalog::PROVIDERS['anthropic']['defaultModel'],
            'preset' => 'openai',
            'base_url' => ProviderCatalog::DEFAULT_BASE_URL,
        ]);
    }

    public function hasApiKey(): bool
    {
        return filled($this->api_key);
    }

    /**
     * The key with all but its last four characters hidden, for display.
     */
    public function maskedApiKey(): ?string
    {
        if (! $this->hasApiKey()) {
            return null;
        }

        return '••••••••'.substr($this->api_key, -4);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
        ];
    }
}
