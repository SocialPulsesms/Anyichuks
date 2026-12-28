<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentFieldReport extends Model
{
    protected $fillable = [
        'field_agent_id',
        'election_race',
        'report_type',
        'category',
        'severity',
        'lga',
        'ward',
        'polling_unit',
        'title',
        'notes',
        'media_type',
        'media_path',
        'media_mime',
        'media_size',
        'status',
        'is_published_to_feed',
        'published_post_id',
        'ip_hash',
    ];

    protected $hidden = [
        'ip_hash',
    ];

    protected $casts = [
        'media_size' => 'integer',
        'is_published_to_feed' => 'boolean',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(FieldAgent::class, 'field_agent_id');
    }
}
