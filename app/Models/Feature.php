<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Feature extends Model
{
    protected $fillable = ['key', 'platform', 'name', 'description', 'is_enabled'];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    /**
     * Check if a feature is enabled (cached for 5 minutes).
     */
    public static function isEnabled(string $key): bool
    {
        return Cache::remember("feature_{$key}", 300, function () use ($key) {
            return (bool) static::where('key', $key)->value('is_enabled');
        });
    }

    /**
     * Clear the cache for a specific feature key.
     */
    public static function clearCache(string $key): void
    {
        Cache::forget("feature_{$key}");
    }

    /**
     * Scope: filter by platform.
     */
    public function scopeForPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }
}
