<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbCampaignInsight extends Model
{
    protected $fillable = [
        'campaign_id', 'fb_campaign_id', 'date_start', 'date_stop',
        'impressions', 'clicks', 'reach', 'spend',
        'cpc', 'cpm', 'ctr', 'frequency', 'actions',
    ];

    protected $casts = [
        'date_start'  => 'date',
        'date_stop'   => 'date',
        'impressions' => 'integer',
        'clicks'      => 'integer',
        'reach'       => 'integer',
        'spend'       => 'decimal:2',
        'cpc'         => 'decimal:4',
        'cpm'         => 'decimal:4',
        'ctr'         => 'decimal:4',
        'frequency'   => 'decimal:4',
        'actions'     => 'array',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(FbCampaign::class, 'campaign_id');
    }
}
