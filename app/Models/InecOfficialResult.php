<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InecOfficialResult extends Model
{
    protected $fillable = [
        'election_race',
        'level',
        'lga',
        'ward',
        'polling_unit',
        'pdp_votes',
        'apc_votes',
        'lp_votes',
        'other_votes',
        'total_accredited',
        'source_url',
        'sheet_image_path',
        'notes',
    ];

    protected $casts = [
        'pdp_votes' => 'integer',
        'apc_votes' => 'integer',
        'lp_votes' => 'integer',
        'other_votes' => 'integer',
        'total_accredited' => 'integer',
    ];
}
