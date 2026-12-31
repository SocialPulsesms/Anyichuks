<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrassrootsRecruitmentLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event_type',
        'member_id',
        'member_code',
        'member_name',
        'member_phone',
        'recruiter_id',
        'recruiter_code',
        'recruiter_name',
        'lga',
        'ward',
        'polling_unit',
        'community_name',
        'location_text',
        'latitude',
        'longitude',
        'notes',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'created_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(GrassrootsMember::class, 'member_id');
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(GrassrootsMember::class, 'recruiter_id');
    }
}
