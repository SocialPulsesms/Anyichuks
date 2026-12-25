<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovementMember extends Model
{
    protected $fillable = [
        'registration_id',
        'name',
        'phone',
        'phone_normalized',
        'email',
        'lga',
        'ward',
        'role',
        'is_accredited',
        'is_banned',
        'broadcaster_token_hash',
    ];

    protected $hidden = [
        'broadcaster_token_hash',
    ];

    protected $casts = [
        'is_accredited' => 'boolean',
        'is_banned' => 'boolean',
    ];

    /**
     * Normalize Nigerian & international phone numbers to a canonical digit form
     * so 08031234567, +2348031234567, and 2348031234567 all match reliably.
     */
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
}
