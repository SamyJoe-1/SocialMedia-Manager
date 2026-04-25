<?php

namespace App\Services;

use App\Models\Feature;
use Illuminate\Support\Facades\Cache;

class FeatureService
{
    /**
     * Check if a feature is enabled.
     */
    public function isEnabled(string $key): bool
    {
        return Feature::isEnabled($key);
    }

    /**
     * Toggle a feature on/off and clear its cache.
     */
    public function toggle(Feature $feature): void
    {
        $feature->update(['is_enabled' => !$feature->is_enabled]);
        Feature::clearCache($feature->key);
    }
}
