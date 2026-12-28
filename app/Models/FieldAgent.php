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
        'allowed_races',
        'assigned_lga',
        'assigned_ward',
        'assigned_polling_unit',
        'role_title',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'pin_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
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
}
