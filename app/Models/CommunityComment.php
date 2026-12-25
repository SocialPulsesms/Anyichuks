<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityComment extends Model
{
    protected $fillable = [
        'community_post_id',
        'author_name',
        'body',
        'is_hidden',
        'ip_hash',
    ];

    protected $hidden = [
        'ip_hash',
    ];

    protected $casts = [
        'is_hidden' => 'boolean',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }
}
