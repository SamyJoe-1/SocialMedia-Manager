<?php

namespace App\Http\Controllers\Api\N8n;

use App\Http\Controllers\Controller;
use App\Models\FbCampaign;
use App\Models\FbCampaignInsight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    /**
     * N8N sends campaign data from Marketing API.
     */
    public function store(Request $request): JsonResponse
    {
        $campaigns = $request->all();
        if (!is_array($campaigns)) {
            $campaigns = [$campaigns];
        }

        foreach ($campaigns as $item) {
            $fbCampaignId = $item['fb_campaign_id'] ?? $item['id'] ?? null;
            if (!$fbCampaignId) continue;

            $campaign = FbCampaign::updateOrCreate(
                ['fb_campaign_id' => $fbCampaignId],
                [
                    'name'             => $item['name'] ?? 'Unnamed',
                    'status'           => $item['status'] ?? 'UNKNOWN',
                    'objective'        => $item['objective'] ?? null,
                    'daily_budget'     => $item['daily_budget'] ?? null,
                    'lifetime_budget'  => $item['lifetime_budget'] ?? null,
                    'budget_remaining' => $item['budget_remaining'] ?? null,
                    'start_time'       => isset($item['start_time']) ? \Carbon\Carbon::parse($item['start_time']) : null,
                    'stop_time'        => isset($item['stop_time']) ? \Carbon\Carbon::parse($item['stop_time']) : null,
                    'last_synced_at'   => now(),
                ]
            );

            // Store insights if provided
            if (!empty($item['insights'])) {
                $ins = $item['insights'];
                FbCampaignInsight::create([
                    'campaign_id'    => $campaign->id,
                    'fb_campaign_id' => $fbCampaignId,
                    'date_start'     => $ins['date_start'] ?? now()->subDays(30)->toDateString(),
                    'date_stop'      => $ins['date_stop'] ?? now()->toDateString(),
                    'impressions'    => $ins['impressions'] ?? 0,
                    'clicks'         => $ins['clicks'] ?? 0,
                    'reach'          => $ins['reach'] ?? 0,
                    'spend'          => $ins['spend'] ?? 0,
                    'cpc'            => $ins['cpc'] ?? null,
                    'cpm'            => $ins['cpm'] ?? null,
                    'ctr'            => $ins['ctr'] ?? null,
                    'frequency'      => $ins['frequency'] ?? null,
                    'actions'        => $ins['actions'] ?? null,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
