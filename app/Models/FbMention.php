<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbMention extends Model
{
    protected $fillable = [
        'fb_mention_id', 'mention_type', 'message', 'permalink_url',
        'fb_from_id', 'fb_from_name', 'fb_from_picture', 'client_id', 'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }
}
