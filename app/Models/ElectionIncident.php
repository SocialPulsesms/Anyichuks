<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectionIncident extends Model
{
    protected $fillable = [
        'reporter_name',
        'reporter_phone',
        'lga',
        'ward',
        'polling_unit',
        'incident_type',
        'severity',
        'description',
        'evidence_path',
        'latitude',
        'longitude',
        'status',
        'admin_notes',
        'ip_hash',
    ];

    protected $hidden = [
        'reporter_phone',
        'ip_hash',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}
