<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'platform', 'fb_user_id', 'name', 'profile_picture', 'profile_url',
        'notes', 'tags', 'is_blocked', 'first_seen_at', 'last_interaction_at',
        'total_interactions',
    ];

    protected $casts = [
        'tags'                => 'array',
        'is_blocked'          => 'boolean',
        'first_seen_at'       => 'datetime',
        'last_interaction_at' => 'datetime',
        'total_interactions'  => 'integer',
    ];

    // ── Relationships ──
    public function interactions(): HasMany
    {
        return $this->hasMany(ClientInteraction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(FbComment::class);
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(FbMention::class);
    }

    // ── Business Logic ──
    public function addInteraction(
        string $type,
        string $refType,
        int $refId,
        ?string $content,
        ?string $postId
    ): void {
        $this->interactions()->create([
            'interaction_type' => $type,
            'reference_type'   => $refType,
            'reference_id'     => $refId,
            'content'          => $content,
            'fb_post_id'       => $postId,
            'created_at'       => now(),
        ]);

        $this->increment('total_interactions');
        $this->update(['last_interaction_at' => now()]);

        if (!$this->first_seen_at) {
            $this->update(['first_seen_at' => now()]);
        }
    }

    // ── Scopes ──
    public function scopeBlocked($query)
    {
        return $query->where('is_blocked', true);
    }

    public function scopeForPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }
}
