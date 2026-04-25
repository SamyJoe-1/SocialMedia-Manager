<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FbPost extends Model
{
    protected $fillable = [
        'fb_post_id', 'page_id', 'source', 'direction', 'message', 'story',
        'permalink_url', 'status', 'post_type', 'scheduled_at', 'published_at',
        'media_urls', 'link_url', 'likes_count', 'comments_count', 'shares_count',
        'reactions_count', 'fb_from_id', 'fb_from_name', 'stats_refreshed_at',
    ];

    protected $casts = [
        'media_urls'        => 'array',
        'scheduled_at'      => 'datetime',
        'published_at'      => 'datetime',
        'stats_refreshed_at' => 'datetime',
        'likes_count'       => 'integer',
        'comments_count'    => 'integer',
        'shares_count'      => 'integer',
        'reactions_count'   => 'integer',
    ];

    // ── Scopes ──
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeOutbound($query)
    {
        return $query->where('direction', 'outbound');
    }

    public function scopeInbound($query)
    {
        return $query->where('direction', 'inbound');
    }

    public function scopeActive($query)
    {
        return $query->published()->where('created_at', '>=', now()->subDays(90));
    }

    // ── Relationships ──
    public function comments(): HasMany
    {
        return $this->hasMany(FbComment::class, 'fb_post_id', 'fb_post_id');
    }

    public function localComments(): HasMany
    {
        return $this->hasMany(FbComment::class, 'local_post_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(FbReaction::class, 'fb_post_id', 'fb_post_id');
    }

    // ── Helpers ──
    public function isOwnPost(): bool
    {
        return $this->direction === 'outbound' || $this->source === 'page';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'published' => 'success',
            'scheduled' => 'info',
            'queued'    => 'warning',
            'draft'     => 'secondary',
            'failed'    => 'danger',
            'deleted'   => 'dark',
            default     => 'secondary',
        };
    }
}
