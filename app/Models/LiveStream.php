<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveStream extends Model
{
    protected $fillable = [
        'movement_member_id',
        'stream_key',
        'broadcaster_name',
        'lga',
        'ward',
        'polling_unit',
        'title',
        'stream_mode',
        'embed_url',
        'latest_frame_path',
        'status',
        'is_accredited',
        'viewers_count',
        'last_heartbeat_at',
        'ended_at',
        'ip_hash',
    ];

    protected $hidden = [
        'stream_key',
        'ip_hash',
    ];

    protected $casts = [
        'is_accredited' => 'boolean',
        'viewers_count' => 'integer',
        'last_heartbeat_at' => 'datetime',
        'ended_at' => 'datetime',
    ];
}
