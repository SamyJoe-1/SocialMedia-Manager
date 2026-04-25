<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FbComment extends Model
{
    protected $fillable = [
        'fb_comment_id', 'fb_post_id', 'local_post_id', 'parent_comment_id',
        'message', 'fb_from_id', 'fb_from_name', 'fb_from_picture',
        'client_id', 'is_replied', 'is_hidden',
    ];

    protected $casts = [
        'is_replied' => 'boolean',
        'is_hidden'  => 'boolean',
    ];

    // ── Relationships ──
    public function post(): BelongsTo
    {
        return $this->belongsTo(FbPost::class, 'local_post_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(FbComment::class, 'parent_comment_id', 'fb_comment_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(FbComment::class, 'parent_comment_id', 'fb_comment_id');
    }

    // ── Scopes ──
    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_comment_id');
    }

    public function scopeUnreplied($query)
    {
        return $query->where('is_replied', false);
    }
}
