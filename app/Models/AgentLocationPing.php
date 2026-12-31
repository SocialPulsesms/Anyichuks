<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentLocationPing extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'field_agent_id',
        'election_race',
        'client_ping_id',
        'latitude',
        'longitude',
        'accuracy',
        'battery_pct',
        'is_charging',
        'is_sos',
        'source',
        'recorded_at',
        'created_at',
    ];

    protected $casts = [
        'latitude'    => 'float',
        'longitude'   => 'float',
        'accuracy'    => 'integer',
        'battery_pct' => 'integer',
        'is_charging' => 'boolean',
        'is_sos'      => 'boolean',
        'recorded_at' => 'datetime',
        'created_at'  => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(FieldAgent::class, 'field_agent_id');
    }
}
