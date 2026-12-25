<?php

namespace App\Services;

use App\Models\MovementMember;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MovementMemberService
{
    /**
     * Ensure existing JSON volunteers from Join 2027 Movement are synced into movement_members
     * (runs idempotently at most once every 60 seconds).
     */
    public function syncFromVolunteerJson(bool $force = false): void
    {
        if (app()->runningUnitTests() || !Schema::hasTable('movement_members')) {
            return;
        }
        if (!$force && Cache::has('movement_members_json_synced')) {
            return;
        }
        Cache::put('movement_members_json_synced', 1, 60);

        $vPath = storage_path('app/campaign_volunteers.json');
        if (!file_exists($vPath)) {
            return;
        }

        $volunteers = json_decode((string) file_get_contents($vPath), true);
        if (!is_array($volunteers)) {
            return;
        }

        foreach ($volunteers as $v) {
            $phone = trim((string) ($v['phone'] ?? ''));
            $norm = MovementMember::normalizePhone($phone);
            if ($norm === '' || strlen($norm) < 7) {
                continue;
            }
            $name = trim((string) ($v['name'] ?? 'Ambassador'));
            $lga = trim((string) ($v['lga'] ?? 'Abakaliki'));
            $email = strtolower(trim((string) ($v['email'] ?? ''))) ?: null;
            $regId = trim((string) ($v['registration_id'] ?? ''))
                ?: 'ANYI27-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $lga) ?: 'EBN', 0, 3)) . '-' . random_int(1000, 9999);

            try {
                MovementMember::firstOrCreate(
                    ['phone_normalized' => $norm],
                    [
                        'registration_id' => $regId,
                        'name' => mb_substr($name, 0, 120),
                        'phone' => mb_substr($phone, 0, 40),
                        'email' => $email ? mb_substr($email, 0, 160) : null,
                        'lga' => mb_substr($lga, 0, 80),
                        'ward' => isset($v['ward']) && trim((string) $v['ward']) !== '' ? mb_substr(trim((string) $v['ward']), 0, 100) : null,
                        'role' => mb_substr(trim((string) ($v['role'] ?? 'Grassroots Mobilizer')), 0, 100),
                    ]
                );
            } catch (\Throwable) {
                continue;
            }
        }
    }

    /**
     * Register (or retrieve existing) 2027 Movement Member and mirror to campaign_volunteers.json.
     *
     * @return array{member: MovementMember, created: bool, broadcaster_token: string}
     */
    public function registerOrFindMember(array $input): array
    {
        $this->syncFromVolunteerJson();

        $name = mb_substr(trim((string) ($input['name'] ?? '')), 0, 120);
        $phone = mb_substr(trim((string) ($input['phone'] ?? '')), 0, 40);
        $email = strtolower(trim((string) ($input['email'] ?? ''))) ?: null;
        $lga = mb_substr(trim((string) ($input['lga'] ?? 'Abakaliki')), 0, 80);
        $ward = trim((string) ($input['ward'] ?? '')) ?: null;
        $role = mb_substr(trim((string) ($input['role'] ?? 'Polling Unit Live Reporter')), 0, 100);
        $norm = MovementMember::normalizePhone($phone);

        $existing = MovementMember::where('phone_normalized', $norm)->first();
        if (!$existing && $email) {
            $existing = MovementMember::whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if ($existing) {
            $token = $this->issueBroadcasterToken($existing);
            return [
                'member' => $existing,
                'created' => false,
                'broadcaster_token' => $token,
            ];
        }

        $regId = 'ANYI27-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $lga) ?: 'EBN', 0, 3)) . '-' . random_int(1000, 9999);
        while (MovementMember::where('registration_id', $regId)->exists()) {
            $regId = 'ANYI27-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $lga) ?: 'EBN', 0, 3)) . '-' . random_int(1000, 9999);
        }

        $member = MovementMember::create([
            'registration_id' => $regId,
            'name' => $name,
            'phone' => $phone,
            'phone_normalized' => $norm,
            'email' => $email ? mb_substr($email, 0, 160) : null,
            'lga' => $lga,
            'ward' => $ward ? mb_substr($ward, 0, 100) : null,
            'role' => $role,
        ]);

        // Mirror to campaign_volunteers.json so existing Admin CRM & Volunteer stats stay 100% in sync
        $this->appendToVolunteerJson($member);

        $token = $this->issueBroadcasterToken($member);

        return [
            'member' => $member,
            'created' => true,
            'broadcaster_token' => $token,
        ];
    }

    /**
     * Find a registered member by phone number, email address, or Registration ID.
     */
    public function findByIdentifier(string $identifier): ?MovementMember
    {
        $this->syncFromVolunteerJson();

        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, '@')) {
            return MovementMember::whereRaw('LOWER(email) = ?', [strtolower($raw)])->first();
        }

        if (str_starts_with(strtoupper($raw), 'ANYI27-')) {
            return MovementMember::where('registration_id', strtoupper($raw))->first();
        }

        $norm = MovementMember::normalizePhone($raw);
        if (strlen($norm) < 7) {
            return null;
        }

        return MovementMember::where('phone_normalized', $norm)->first();
    }

    /**
     * Authenticate a member via their issued cryptographic broadcaster token.
     */
    public function findByBroadcasterToken(string $rawToken): ?MovementMember
    {
        $tok = trim($rawToken);
        if ($tok === '' || strlen($tok) > 128) {
            return null;
        }
        $hash = $this->hashBroadcasterToken($tok);
        return MovementMember::where('broadcaster_token_hash', $hash)->first();
    }

    public function issueBroadcasterToken(MovementMember $member): string
    {
        $raw = bin2hex(random_bytes(24));
        $member->broadcaster_token_hash = $this->hashBroadcasterToken($raw);
        $member->save();
        return $raw;
    }

    public function hashBroadcasterToken(string $raw): string
    {
        return hash('sha256', (string) config('app.key') . '|broadcaster|' . $raw);
    }

    private function appendToVolunteerJson(MovementMember $member): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        try {
            $filePath = storage_path('app/campaign_volunteers.json');
            if (!is_dir(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            $volunteers = file_exists($filePath)
                ? (json_decode((string) file_get_contents($filePath), true) ?: [])
                : [];

            foreach ($volunteers as $v) {
                if (MovementMember::normalizePhone((string) ($v['phone'] ?? '')) === $member->phone_normalized) {
                    return;
                }
            }

            $volunteers[] = [
                'registration_id' => $member->registration_id,
                'name' => $member->name,
                'phone' => $member->phone,
                'email' => $member->email ?? '',
                'lga' => $member->lga,
                'ward' => $member->ward ?? '',
                'role' => $member->role,
                'created_at' => $member->created_at?->toIso8601String() ?? now()->toIso8601String(),
            ];

            file_put_contents($filePath, json_encode($volunteers, JSON_PRETTY_PRINT), LOCK_EX);
        } catch (\Throwable) {
            // Do not fail DB registration if JSON mirror has an IO blip
        }
    }
}
