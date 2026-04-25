<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbReaction extends Model
{
    protected $fillable = [
        'fb_post_id', 'local_post_id', 'reaction_type',
        'fb_from_id', 'fb_from_name', 'client_id',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(FbPost::class, 'local_post_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
