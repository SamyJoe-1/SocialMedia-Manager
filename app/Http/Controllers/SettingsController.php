<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use App\Services\FeatureService;

class SettingsController extends Controller
{
    public function __construct(private FeatureService $featureService) {}

    public function features()
    {
        $features = Feature::orderBy('platform')->orderBy('name')->get()->groupBy('platform');
        return view('settings.features', compact('features'));
    }

    public function toggleFeature(Feature $feature)
    {
        $this->featureService->toggle($feature);
        return back()->with('success', "{$feature->name} " . ($feature->is_enabled ? 'enabled' : 'disabled') . '.');
    }
}
