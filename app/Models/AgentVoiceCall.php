<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentVoiceCall extends Model
{
    protected $fillable = [
        'call_code',
        'field_agent_id',
        'initiated_by',
        'status',
        'offer_sdp',
        'answer_sdp',
        'caller_ice_json',
        'callee_ice_json',
        'last_lat',
        'last_lng',
        'started_at',
        'answered_at',
        'ended_at',
        'duration_sec',
    ];

    protected $casts = [
        'last_lat'     => 'float',
        'last_lng'     => 'float',
        'duration_sec' => 'integer',
        'started_at'   => 'datetime',
        'answered_at'  => 'datetime',
        'ended_at'     => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(FieldAgent::class, 'field_agent_id');
    }
}
