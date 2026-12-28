<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectionResult extends Model
{
    protected $fillable = [
        'election_race',
        'movement_member_id',
        'field_agent_id',
        'submitter_name',
        'submitter_phone',
        'lga',
        'ward',
        'polling_unit',
        'sheet_image_path',
        'pdp_votes',
        'apc_votes',
        'lp_votes',
        'other_votes',
        'total_accredited',
        'notes',
        'is_verified',
        'verified_at',
        'ip_hash',
    ];

    protected $hidden = [
        'submitter_phone',
        'ip_hash',
    ];

    protected $casts = [
        'pdp_votes' => 'integer',
        'apc_votes' => 'integer',
        'lp_votes' => 'integer',
        'other_votes' => 'integer',
        'total_accredited' => 'integer',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];
}
