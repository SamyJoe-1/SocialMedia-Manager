<?php

namespace App\Http\Controllers\Facebook;

use App\Http\Controllers\Controller;
use App\Models\FbCampaign;

class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = FbCampaign::with('latestInsight')
            ->latest('last_synced_at')
            ->paginate(20);

        return view('facebook.campaigns.index', compact('campaigns'));
    }

    public function show(FbCampaign $campaign)
    {
        $campaign->load(['insights' => fn($q) => $q->latest('date_start')]);
        return view('facebook.campaigns.show', compact('campaign'));
    }
}
