<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentSosMessage extends Model
{
    protected $fillable = [
        'field_agent_id',
        'sender_role',
        'message_type',
        'body',
        'audio_path',
        'audio_mime',
        'audio_duration_sec',
        'latitude',
        'longitude',
        'acknowledged_at',
    ];

    protected $casts = [
        'latitude'           => 'float',
        'longitude'          => 'float',
        'audio_duration_sec' => 'integer',
        'acknowledged_at'    => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(FieldAgent::class, 'field_agent_id');
    }
}
