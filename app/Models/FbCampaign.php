<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbCampaign extends Model
{
    protected $fillable = [
        'fb_campaign_id', 'name', 'status', 'objective',
        'daily_budget', 'lifetime_budget', 'budget_remaining',
        'start_time', 'stop_time', 'last_synced_at',
    ];

    protected $casts = [
        'daily_budget'     => 'decimal:2',
        'lifetime_budget'  => 'decimal:2',
        'budget_remaining' => 'decimal:2',
        'start_time'       => 'datetime',
        'stop_time'        => 'datetime',
        'last_synced_at'   => 'datetime',
    ];

    public function insights(): HasMany
    {
        return $this->hasMany(FbCampaignInsight::class, 'campaign_id');
    }

    public function latestInsight()
    {
        return $this->hasOne(FbCampaignInsight::class, 'campaign_id')->latestOfMany();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE');
    }
}
