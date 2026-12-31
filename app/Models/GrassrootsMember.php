<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrassrootsMember extends Model
{
    protected $fillable = [
        'member_code',
        'full_name',
        'phone',
        'phone_normalized',
        'email',
        'lga',
        'ward',
        'polling_unit',
        'community_name',
        'location_text',
        'latitude',
        'longitude',
        'role',
        'has_pvc',
        'recruited_by_id',
        'recruited_by_code',
        'registration_channel',
        'recruits_count',
        'ip_address',
        'user_agent',
    ];

    protected $hidden = [
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'has_pvc' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'recruits_count' => 'integer',
    ];

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'recruited_by_id');
    }

    public function recruits(): HasMany
    {
        return $this->hasMany(self::class, 'recruited_by_id')->orderByDesc('created_at');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(GrassrootsRecruitmentLog::class, 'member_id')->orderByDesc('created_at');
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '234' . substr($digits, 1);
        }
        if (strlen($digits) === 10 && preg_match('/^[789]/', $digits)) {
            return '234' . $digits;
        }
        return $digits;
    }

    public static function maskPhone(?string $phone): string
    {
        $raw = trim((string) $phone);
        $len = strlen($raw);
        if ($len <= 6) {
            return '***';
        }
        return substr($raw, 0, 4) . str_repeat('*', max(3, $len - 7)) . substr($raw, -3);
    }

    public static function generateCode(string $lga): string
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $lga) ?? 'EB');
        $prefix = substr(str_pad($letters, 3, 'X'), 0, 3);
        for ($i = 0; $i < 25; $i++) {
            $candidate = sprintf('GR-%s-%04d', $prefix, random_int(1000, 9999));
            if (!self::where('member_code', $candidate)->exists()) {
                return $candidate;
            }
        }
        return sprintf('GR-%s-%s', $prefix, strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)));
    }

    public function rankTitle(): string
    {
        $c = (int) $this->recruits_count;
        if ($c >= 50) {
            return 'LGA Commander';
        }
        if ($c >= 20) {
            return 'Ward General';
        }
        if ($c >= 10) {
            return 'Community Captain';
        }
        if ($c >= 3) {
            return 'Unit Mobilizer';
        }
        return $c >= 1 ? 'Active Recruiter' : 'Grassroots Member';
    }
}
