<?php

namespace App\Domain\AI\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider',
    'model',
    'api_key_encrypted',
    'thinking_level',
    'is_enabled',
    'last_tested_at',
    'last_test_status',
    'last_test_message',
    'updated_by',
])]
#[Hidden(['api_key_encrypted'])]
class AiSetting extends Model
{
    public const DEFAULT_MODEL = 'gemini-4-hydrogen';

    protected function casts(): array
    {
        return [
            'api_key_encrypted' => 'encrypted',
            'is_enabled' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['provider' => 'gemini'],
            [
                'model' => self::DEFAULT_MODEL,
                'thinking_level' => 'low',
                'is_enabled' => false,
            ],
        );
    }

    public function hasApiKey(): bool
    {
        return is_string($this->api_key_encrypted) && trim($this->api_key_encrypted) !== '';
    }

    public function maskedApiKey(): ?string
    {
        if (! $this->hasApiKey()) {
            return null;
        }

        $key = (string) $this->api_key_encrypted;
        $len = strlen($key);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($key, 0, 4).str_repeat('•', min(12, $len - 8)).substr($key, -4);
    }
}
