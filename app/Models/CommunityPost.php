<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityPost extends Model
{
    protected $fillable = [
        'author_name',
        'author_phone',
        'lga',
        'ward',
        'polling_unit',
        'category',
        'body',
        'media_type',
        'media_path',
        'live_embed_url',
        'likes_count',
        'shares_count',
        'is_pinned',
        'is_verified',
        'is_hidden',
        'ip_hash',
        'owner_token_hash',
    ];

    protected $hidden = [
        'author_phone',
        'ip_hash',
        'owner_token_hash',
    ];

    protected $casts = [
        'likes_count' => 'integer',
        'shares_count' => 'integer',
        'is_pinned' => 'boolean',
        'is_verified' => 'boolean',
        'is_hidden' => 'boolean',
    ];

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityComment::class, 'community_post_id');
    }

    public function visibleComments(): HasMany
    {
        return $this->hasMany(CommunityComment::class, 'community_post_id')
            ->where('is_hidden', false)
            ->orderBy('created_at', 'asc');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(CommunityPostLike::class, 'community_post_id');
    }
}
