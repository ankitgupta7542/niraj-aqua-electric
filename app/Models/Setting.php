<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Read a stored setting. Only the stored value is cached, never the default, so callers that pass
     * different defaults can never leak theirs to each other.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $stored = Cache::rememberForever("setting_{$key}", fn (): ?string => self::where('key', $key)->value('value'));

        return $stored ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting_{$key}");
    }
}
