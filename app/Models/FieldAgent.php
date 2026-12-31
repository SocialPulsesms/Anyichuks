<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldAgent extends Model
{
    public const RACE_BOTH = 'BOTH';
    public const RACE_EBONYI_GOV = 'EBONYI_GOV';
    public const RACE_OHANIVO_REPS = 'OHANIVO_REPS';

    protected $fillable = [
        'agent_code',
        'name',
        'phone',
        'phone_normalized',
        'pin_hash',
        'api_token_hash',
        'remember_token_hash',
        'allowed_races',
        'assigned_lga',
        'assigned_ward',
        'assigned_polling_unit',
        'role_title',
        'device_platform',
        'recovery_email',
        'is_active',
        'is_on_shift',
        'shift_consent_at',
        'shift_started_at',
        'last_lat',
        'last_lng',
        'last_accuracy',
        'last_battery',
        'is_charging',
        'gps_status',
        'last_seen_at',
        'last_checkin_at',
        'sos_active',
        'sos_triggered_at',
        'sos_note',
        'last_login_at',
    ];

    protected $hidden = [
        'pin_hash',
        'api_token_hash',
        'remember_token_hash',
    ];

    protected $casts = [
        'is_active'        => 'boolean',
        'is_on_shift'      => 'boolean',
        'is_charging'      => 'boolean',
        'sos_active'       => 'boolean',
        'last_lat'         => 'float',
        'last_lng'         => 'float',
        'last_accuracy'    => 'integer',
        'last_battery'     => 'integer',
        'shift_consent_at' => 'datetime',
        'shift_started_at' => 'datetime',
        'last_seen_at'     => 'datetime',
        'last_checkin_at'  => 'datetime',
        'sos_triggered_at' => 'datetime',
        'last_login_at'    => 'datetime',
    ];

    public static function normalizePhone(string $raw): string
    {
        return MovementMember::normalizePhone($raw);
    }

    public function canAccessRace(string $race): bool
    {
        $scope = strtoupper((string) $this->allowed_races);
        if ($scope === self::RACE_BOTH) {
            return true;
        }
        return $scope === strtoupper($race);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ElectionResult::class, 'field_agent_id');
    }

    public function fieldReports(): HasMany
    {
        return $this->hasMany(AgentFieldReport::class, 'field_agent_id');
    }

    public function locationPings(): HasMany
    {
        return $this->hasMany(AgentLocationPing::class, 'field_agent_id');
    }
}
