<?php

namespace App\Http\Controllers;

use App\Models\GrassrootsMember;
use App\Models\GrassrootsRecruitmentLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrassrootsMobilizationController extends Controller
{
    private function isAdminAuthenticated(): bool
    {
        return session('war_room_logged_in') === true || session('admin_logged_in') === true;
    }

    private function csvSafe(?string $val): string
    {
        $s = (string) ($val ?? '');
        if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
            return "'" . $s;
        }
        return $s;
    }

    private function formatPublicRecruiter(GrassrootsMember $m): array
    {
        return [
            'member_code' => $m->member_code,
            'full_name' => $m->full_name,
            'lga' => $m->lga,
            'ward' => $m->ward,
            'polling_unit' => $m->polling_unit,
            'community_name' => $m->community_name,
            'recruits_count' => (int) $m->recruits_count,
            'rank' => $m->rankTitle(),
        ];
    }

    /**
     * GET /grassroots — Public Grassroots Registration, Recruitment & Mobilization Portal
     */
    public function publicPage(Request $request)
    {
        $refCode = strtoupper(trim((string) $request->query('ref', '')));
        $referredBy = null;
        if ($refCode !== '') {
            $found = GrassrootsMember::where('member_code', $refCode)->first();
            if ($found) {
                $referredBy = $this->formatPublicRecruiter($found);
            }
        }

        return view('grassroots', [
            'initialRefCode' => $refCode,
            'referredBy' => $referredBy,
        ]);
    }

    /**
     * GET /api/grassroots/recruiter/{code} — Safe public preview of a recruiter link (?ref=)
     */
    public function lookupRecruiter(string $code)
    {
        $clean = strtoupper(trim($code));
        if ($clean === '' || strlen($clean) > 32) {
            return response()->json(['found' => false], 404);
        }

        $member = GrassrootsMember::where('member_code', $clean)->first();
        if (!$member) {
            return response()->json(['found' => false], 404);
        }

        return response()->json([
            'found' => true,
            'recruiter' => $this->formatPublicRecruiter($member),
        ]);
    }

    /**
     * GET /api/grassroots/stats — Public live grassroots mobilization counts & safe leaderboard
     */
    public function publicStats()
    {
        $totalMembers = GrassrootsMember::count();
        $totalRecruiters = GrassrootsMember::where('recruits_count', '>', 0)->count();
        $totalRecruited = GrassrootsMember::whereNotNull('recruited_by_id')->count();
        $lgasCovered = GrassrootsMember::distinct('lga')->count('lga');
        $wardsCovered = GrassrootsMember::where('ward', '!=', '')->distinct('ward')->count('ward');
        $puCovered = GrassrootsMember::where('polling_unit', '!=', '')->distinct('polling_unit')->count('polling_unit');
        $communitiesCovered = GrassrootsMember::where('community_name', '!=', '')->distinct('community_name')->count('community_name');

        $lgaBreakdown = GrassrootsMember::select('lga', DB::raw('COUNT(*) as total'))
            ->groupBy('lga')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['lga' => $r->lga, 'total' => (int) $r->total])
            ->values();

        $topRecruiters = GrassrootsMember::where('recruits_count', '>', 0)
            ->orderByDesc('recruits_count')
            ->orderBy('created_at')
            ->limit(15)
            ->get()
            ->map(fn (GrassrootsMember $m) => $this->formatPublicRecruiter($m))
            ->values();

        return response()->json([
            'success' => true,
            'summary' => [
                'total_members' => $totalMembers,
                'total_recruiters' => $totalRecruiters,
                'total_recruited' => $totalRecruited,
                'lgas_covered' => $lgasCovered,
                'wards_covered' => $wardsCovered,
                'polling_units_covered' => $puCovered,
                'communities_covered' => $communitiesCovered,
            ],
            'lga_breakdown' => $lgaBreakdown,
            'top_recruiters' => $topRecruiters,
        ]);
    }

    /**
     * POST /api/grassroots/register — Register a new grassroots member (self, referral link, or recruiter-assisted)
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|min:2|max:140',
            'phone' => 'required|string|min:7|max:40',
            'email' => 'nullable|email|max:160',
            'lga' => 'required|string|min:2|max:90',
            'ward' => 'required|string|min:2|max:120',
            'polling_unit' => 'required|string|min:2|max:180',
            'community_name' => 'required|string|min:2|max:140',
            'location_text' => 'nullable|string|max:220',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'role' => 'nullable|string|max:80',
            'has_pvc' => 'nullable|boolean',
            'referral_code' => 'nullable|string|max:40',
            'assisted_by_recruiter' => 'nullable|boolean',
        ]);

        $fullName = trim($validated['full_name']);
        $rawPhone = trim($validated['phone']);
        $phoneNorm = GrassrootsMember::normalizePhone($rawPhone);
        if (strlen($phoneNorm) < 10 || strlen($phoneNorm) > 15) {
            return response()->json([
                'success' => false,
                'error' => 'Please enter a valid 11-digit Nigerian phone number (e.g. 0803 123 4567) or international phone number.',
            ], 422);
        }

        $lga = trim($validated['lga']);
        $ward = trim($validated['ward']);
        $pollingUnit = trim($validated['polling_unit']);
        $communityName = trim($validated['community_name']);
        $locationText = trim((string) ($validated['location_text'] ?? ''));
        if ($locationText === '') {
            $locationText = "{$communityName}, {$ward} Ward, {$lga} LGA";
        }
        $hasLat = array_key_exists('latitude', $validated) && $validated['latitude'] !== null && is_numeric($validated['latitude']);
        $hasLng = array_key_exists('longitude', $validated) && $validated['longitude'] !== null && is_numeric($validated['longitude']);
        $lat = ($hasLat && $hasLng) ? round((float) $validated['latitude'], 7) : null;
        $lng = ($hasLat && $hasLng) ? round((float) $validated['longitude'], 7) : null;
        $role = trim((string) ($validated['role'] ?? 'Grassroots Mobilizer')) ?: 'Grassroots Mobilizer';
        $hasPvc = array_key_exists('has_pvc', $validated) ? (bool) $validated['has_pvc'] : true;
        $referralInput = trim((string) ($validated['referral_code'] ?? ''));
        $assisted = (bool) ($validated['assisted_by_recruiter'] ?? false);

        $ip = substr((string) ($request->ip() ?? ''), 0, 64);
        $ua = substr((string) ($request->userAgent() ?? ''), 0, 255);

        try {
            $outcome = DB::transaction(function () use (
                $fullName, $rawPhone, $phoneNorm, $validated, $lga, $ward, $pollingUnit,
                $communityName, $locationText, $lat, $lng, $role, $hasPvc,
                $referralInput, $assisted, $ip, $ua
            ) {
                if (GrassrootsMember::where('phone_normalized', $phoneNorm)->exists()) {
                    return ['status' => 409, 'error' => 'This phone number is already registered in our Grassroots Network! Switch to "My Recruiter Portal" to get your invite link and see your recruits.'];
                }

                $recruiter = null;
                if ($referralInput !== '') {
                    $upperRef = strtoupper($referralInput);
                    $refDigits = GrassrootsMember::normalizePhone($referralInput);

                    $recruiter = GrassrootsMember::where('member_code', $upperRef)
                        ->lockForUpdate()
                        ->first();

                    if (!$recruiter && strlen($refDigits) >= 10) {
                        $recruiter = GrassrootsMember::where('phone_normalized', $refDigits)
                            ->lockForUpdate()
                            ->first();
                    }

                    if (!$recruiter) {
                        return ['status' => 422, 'error' => "Recruiter code or phone \"{$referralInput}\" was not found. Double-check the recruiter's code or leave it blank to register directly."];
                    }

                    if ($recruiter->phone_normalized === $phoneNorm) {
                        return ['status' => 422, 'error' => 'You cannot list your own phone number as your recruiter.'];
                    }
                }

                $channel = $recruiter
                    ? ($assisted ? 'RECRUITER_ASSISTED' : 'REFERRAL_LINK')
                    : 'SELF_WEB';

                $memberCode = GrassrootsMember::generateCode($lga);

                $member = GrassrootsMember::create([
                    'member_code' => $memberCode,
                    'full_name' => $fullName,
                    'phone' => $rawPhone,
                    'phone_normalized' => $phoneNorm,
                    'email' => !empty($validated['email']) ? trim((string) $validated['email']) : null,
                    'lga' => $lga,
                    'ward' => $ward,
                    'polling_unit' => $pollingUnit,
                    'community_name' => $communityName,
                    'location_text' => $locationText,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'role' => $role,
                    'has_pvc' => $hasPvc,
                    'recruited_by_id' => $recruiter?->id,
                    'recruited_by_code' => $recruiter?->member_code,
                    'registration_channel' => $channel,
                    'recruits_count' => 0,
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                ]);

                if ($recruiter) {
                    $recruiter->increment('recruits_count');
                    $recruiter->refresh();
                }

                $eventType = $recruiter
                    ? ($assisted ? 'RECRUITER_ASSISTED' : 'RECRUITED')
                    : 'REGISTERED';

                $logNote = $recruiter
                    ? ($assisted
                        ? "{$recruiter->full_name} ({$recruiter->member_code}) directly registered {$fullName} on-the-ground in {$communityName}, {$ward} Ward, {$lga} LGA."
                        : "{$fullName} registered via {$recruiter->full_name} ({$recruiter->member_code}) referral link in {$communityName}, {$ward} Ward, {$lga} LGA.")
                    : "{$fullName} self-registered in {$communityName}, {$ward} Ward, {$lga} LGA.";

                GrassrootsRecruitmentLog::create([
                    'event_type' => $eventType,
                    'member_id' => $member->id,
                    'member_code' => $member->member_code,
                    'member_name' => $member->full_name,
                    'member_phone' => $member->phone,
                    'recruiter_id' => $recruiter?->id,
                    'recruiter_code' => $recruiter?->member_code,
                    'recruiter_name' => $recruiter?->full_name,
                    'lga' => $member->lga,
                    'ward' => $member->ward,
                    'polling_unit' => $member->polling_unit,
                    'community_name' => $member->community_name,
                    'location_text' => $member->location_text,
                    'latitude' => $member->latitude,
                    'longitude' => $member->longitude,
                    'notes' => $logNote,
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                    'created_at' => now(),
                ]);

                return [
                    'status' => 201,
                    'member' => $member,
                    'recruiter' => $recruiter,
                ];
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000' || $sqlState === '23505') {
                return response()->json([
                    'success' => false,
                    'error' => 'This phone number is already registered in our Grassroots Network! Open "My Recruiter Portal" to access your invite link.',
                ], 409);
            }
            throw $e;
        }

        if (($outcome['status'] ?? 500) !== 201) {
            return response()->json([
                'success' => false,
                'error' => $outcome['error'] ?? 'Registration could not be completed.',
            ], (int) $outcome['status']);
        }

        /** @var GrassrootsMember $member */
        $member = $outcome['member'];
        /** @var ?GrassrootsMember $recruiter */
        $recruiter = $outcome['recruiter'];

        return response()->json([
            'success' => true,
            'message' => "Welcome {$member->full_name}! Your Grassroots Mobilizer ID is {$member->member_code}. Share your link below to recruit others!",
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'lga' => $member->lga,
                'ward' => $member->ward,
                'polling_unit' => $member->polling_unit,
                'community_name' => $member->community_name,
                'location_text' => $member->location_text,
                'role' => $member->role,
                'has_pvc' => $member->has_pvc,
                'recruits_count' => (int) $member->recruits_count,
                'rank' => $member->rankTitle(),
                'invite_url' => url('/grassroots?ref=' . urlencode($member->member_code)),
                'recruited_by' => $recruiter ? [
                    'member_code' => $recruiter->member_code,
                    'full_name' => $recruiter->full_name,
                    'lga' => $recruiter->lga,
                ] : null,
            ],
        ], 201);
    }

    /**
     * POST /api/grassroots/my-portal — Returning member opens their Recruiter Dashboard & Team List
     */
    public function myPortal(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:7|max:40',
            'member_code' => 'nullable|string|max:32',
        ]);

        $phoneNorm = GrassrootsMember::normalizePhone($validated['phone']);
        if (strlen($phoneNorm) < 10) {
            return response()->json(['success' => false, 'error' => 'Please enter a valid registered phone number.'], 422);
        }

        $member = GrassrootsMember::with(['recruiter', 'recruits' => function ($q) {
            $q->orderByDesc('created_at')->limit(250);
        }])->where('phone_normalized', $phoneNorm)->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'error' => 'No grassroots registration found for that phone number. Register first to get your personal recruitment link!',
            ], 404);
        }

        $codeInput = strtoupper(trim((string) ($validated['member_code'] ?? '')));
        $verifiedCode = $codeInput !== '' && hash_equals($member->member_code, $codeInput);

        if ($codeInput !== '' && !$verifiedCode) {
            return response()->json([
                'success' => false,
                'error' => 'That Member Code does not match this phone number. Leave Member Code blank if you forgot it.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'verified_with_code' => $verifiedCode,
            'member' => [
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'phone_masked' => GrassrootsMember::maskPhone($member->phone),
                'lga' => $member->lga,
                'ward' => $member->ward,
                'polling_unit' => $member->polling_unit,
                'community_name' => $member->community_name,
                'location_text' => $member->location_text,
                'role' => $member->role,
                'recruits_count' => (int) $member->recruits_count,
                'rank' => $member->rankTitle(),
                'invite_url' => url('/grassroots?ref=' . urlencode($member->member_code)),
                'registered_at' => $member->created_at?->format('M j, Y g:i A'),
                'recruited_by' => $member->recruiter ? [
                    'member_code' => $member->recruiter->member_code,
                    'full_name' => $member->recruiter->full_name,
                    'lga' => $member->recruiter->lga,
                ] : null,
            ],
            'recruits' => $member->recruits->map(function (GrassrootsMember $r) use ($verifiedCode) {
                return [
                    'member_code' => $r->member_code,
                    'full_name' => $r->full_name,
                    'phone_masked' => $verifiedCode ? GrassrootsMember::maskPhone($r->phone) : null,
                    'lga' => $r->lga,
                    'ward' => $r->ward,
                    'polling_unit' => $r->polling_unit,
                    'community_name' => $r->community_name,
                    'location_text' => $r->location_text,
                    'channel' => $r->registration_channel,
                    'recruits_count' => (int) $r->recruits_count,
                    'registered_at' => $r->created_at?->format('M j, Y g:i A'),
                ];
            })->values(),
        ]);
    }

    /**
     * GET /admin/grassroots — Protected Executive Grassroots Records, Recruiters & Complete Logs Dashboard
     */
    public function adminDashboard()
    {
        if (!$this->isAdminAuthenticated()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/grassroots'));
        }

        return view('admin-grassroots');
    }

    /**
     * GET /api/admin/grassroots/overview — Complete admin records, recruiters downline tree & audit logs
     */
    public function adminOverview(Request $request)
    {
        if (!$this->isAdminAuthenticated()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $lga = trim((string) $request->query('lga', ''));
        $ward = trim((string) $request->query('ward', ''));
        $community = trim((string) $request->query('community', ''));
        $q = trim((string) $request->query('q', ''));
        $recruiterId = $request->query('recruiter_id') ? (int) $request->query('recruiter_id') : null;

        // Global KPI summary
        $summary = [
            'total_members' => GrassrootsMember::count(),
            'total_recruiters' => GrassrootsMember::where('recruits_count', '>', 0)->count(),
            'total_recruited' => GrassrootsMember::whereNotNull('recruited_by_id')->count(),
            'direct_self' => GrassrootsMember::whereNull('recruited_by_id')->count(),
            'lgas_covered' => GrassrootsMember::distinct('lga')->count('lga'),
            'wards_covered' => GrassrootsMember::where('ward', '!=', '')->distinct('ward')->count('ward'),
            'polling_units_covered' => GrassrootsMember::where('polling_unit', '!=', '')->distinct('polling_unit')->count('polling_unit'),
            'communities_covered' => GrassrootsMember::where('community_name', '!=', '')->distinct('community_name')->count('community_name'),
            'pvc_holders' => GrassrootsMember::where('has_pvc', true)->count(),
            'gps_pinned' => GrassrootsMember::whereNotNull('latitude')->whereNotNull('longitude')->count(),
            'total_logs' => GrassrootsRecruitmentLog::count(),
        ];

        // Filtered members query
        $membersQuery = GrassrootsMember::with('recruiter')->orderByDesc('created_at');
        if ($lga !== '' && $lga !== 'ALL') {
            $membersQuery->where('lga', $lga);
        }
        if ($ward !== '') {
            $membersQuery->where('ward', 'like', "%{$ward}%");
        }
        if ($community !== '') {
            $membersQuery->where('community_name', 'like', "%{$community}%");
        }
        if ($recruiterId) {
            $membersQuery->where('recruited_by_id', $recruiterId);
        }
        if ($q !== '') {
            $membersQuery->where(function ($sub) use ($q) {
                $sub->where('full_name', 'like', "%{$q}%")
                    ->orWhere('member_code', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('lga', 'like', "%{$q}%")
                    ->orWhere('ward', 'like', "%{$q}%")
                    ->orWhere('polling_unit', 'like', "%{$q}%")
                    ->orWhere('community_name', 'like', "%{$q}%")
                    ->orWhere('location_text', 'like', "%{$q}%")
                    ->orWhere('recruited_by_code', 'like', "%{$q}%")
                    ->orWhereHas('recruiter', function ($rq) use ($q) {
                        $rq->where('full_name', 'like', "%{$q}%");
                    });
            });
        }

        $members = $membersQuery->limit(500)->get()->map(function (GrassrootsMember $m) {
            return [
                'id' => $m->id,
                'member_code' => $m->member_code,
                'full_name' => $m->full_name,
                'phone' => $m->phone,
                'email' => $m->email,
                'lga' => $m->lga,
                'ward' => $m->ward,
                'polling_unit' => $m->polling_unit,
                'community_name' => $m->community_name,
                'location_text' => $m->location_text,
                'latitude' => $m->latitude,
                'longitude' => $m->longitude,
                'role' => $m->role,
                'has_pvc' => (bool) $m->has_pvc,
                'registration_channel' => $m->registration_channel,
                'recruits_count' => (int) $m->recruits_count,
                'rank' => $m->rankTitle(),
                'recruited_by_id' => $m->recruited_by_id,
                'recruited_by_code' => $m->recruited_by_code,
                'recruited_by_name' => $m->recruiter?->full_name,
                'created_at' => $m->created_at?->format('M j, Y g:i A'),
                'created_iso' => $m->created_at?->toIso8601String(),
            ];
        })->values();

        // Recruiters with their exact downline list (who recruited whom!)
        $recruitersQuery = GrassrootsMember::with(['recruits' => function ($rq) {
            $rq->orderByDesc('created_at');
        }])
            ->where('recruits_count', '>', 0)
            ->orderByDesc('recruits_count')
            ->orderByDesc('created_at');

        if ($lga !== '' && $lga !== 'ALL') {
            $recruitersQuery->where('lga', $lga);
        }
        if ($q !== '') {
            $recruitersQuery->where(function ($sub) use ($q) {
                $sub->where('full_name', 'like', "%{$q}%")
                    ->orWhere('member_code', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('lga', 'like', "%{$q}%")
                    ->orWhere('ward', 'like', "%{$q}%")
                    ->orWhere('polling_unit', 'like', "%{$q}%")
                    ->orWhere('community_name', 'like', "%{$q}%")
                    ->orWhere('location_text', 'like', "%{$q}%")
                    ->orWhereHas('recruits', function ($rq) use ($q) {
                        $rq->where('full_name', 'like', "%{$q}%")
                            ->orWhere('member_code', 'like', "%{$q}%")
                            ->orWhere('community_name', 'like', "%{$q}%")
                            ->orWhere('polling_unit', 'like', "%{$q}%");
                    });
            });
        }

        $recruiters = $recruitersQuery->limit(200)->get()->map(function (GrassrootsMember $r) {
            return [
                'id' => $r->id,
                'member_code' => $r->member_code,
                'full_name' => $r->full_name,
                'phone' => $r->phone,
                'lga' => $r->lga,
                'ward' => $r->ward,
                'polling_unit' => $r->polling_unit,
                'community_name' => $r->community_name,
                'location_text' => $r->location_text,
                'latitude' => $r->latitude,
                'longitude' => $r->longitude,
                'role' => $r->role,
                'recruits_count' => (int) $r->recruits_count,
                'rank' => $r->rankTitle(),
                'created_at' => $r->created_at?->format('M j, Y g:i A'),
                'recruits' => $r->recruits->map(function (GrassrootsMember $c) {
                    return [
                        'id' => $c->id,
                        'member_code' => $c->member_code,
                        'full_name' => $c->full_name,
                        'phone' => $c->phone,
                        'lga' => $c->lga,
                        'ward' => $c->ward,
                        'polling_unit' => $c->polling_unit,
                        'community_name' => $c->community_name,
                        'location_text' => $c->location_text,
                        'latitude' => $c->latitude,
                        'longitude' => $c->longitude,
                        'has_pvc' => (bool) $c->has_pvc,
                        'channel' => $c->registration_channel,
                        'recruits_count' => (int) $c->recruits_count,
                        'created_at' => $c->created_at?->format('M j, Y g:i A'),
                    ];
                })->values(),
            ];
        })->values();

        // Complete timestamped audit logs
        $logsQuery = GrassrootsRecruitmentLog::orderByDesc('created_at')->orderByDesc('id');
        if ($lga !== '' && $lga !== 'ALL') {
            $logsQuery->where('lga', $lga);
        }
        if ($q !== '') {
            $logsQuery->where(function ($sub) use ($q) {
                $sub->where('member_name', 'like', "%{$q}%")
                    ->orWhere('member_code', 'like', "%{$q}%")
                    ->orWhere('member_phone', 'like', "%{$q}%")
                    ->orWhere('recruiter_name', 'like', "%{$q}%")
                    ->orWhere('recruiter_code', 'like', "%{$q}%")
                    ->orWhere('lga', 'like', "%{$q}%")
                    ->orWhere('ward', 'like', "%{$q}%")
                    ->orWhere('polling_unit', 'like', "%{$q}%")
                    ->orWhere('community_name', 'like', "%{$q}%")
                    ->orWhere('location_text', 'like', "%{$q}%")
                    ->orWhere('notes', 'like', "%{$q}%");
            });
        }

        $logs = $logsQuery->limit(300)->get()->map(function (GrassrootsRecruitmentLog $l) {
            return [
                'id' => $l->id,
                'event_type' => $l->event_type,
                'member_code' => $l->member_code,
                'member_name' => $l->member_name,
                'member_phone' => $l->member_phone,
                'recruiter_code' => $l->recruiter_code,
                'recruiter_name' => $l->recruiter_name,
                'lga' => $l->lga,
                'ward' => $l->ward,
                'polling_unit' => $l->polling_unit,
                'community_name' => $l->community_name,
                'location_text' => $l->location_text,
                'latitude' => $l->latitude,
                'longitude' => $l->longitude,
                'notes' => $l->notes,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at?->format('M j, Y g:i:s A'),
            ];
        })->values();

        $lgaBreakdown = GrassrootsMember::select(
            'lga',
            DB::raw('COUNT(*) as members'),
            DB::raw('SUM(CASE WHEN recruited_by_id IS NOT NULL THEN 1 ELSE 0 END) as recruited'),
            DB::raw('SUM(CASE WHEN recruits_count > 0 THEN 1 ELSE 0 END) as recruiters'),
            DB::raw('COUNT(DISTINCT ward) as wards'),
            DB::raw('COUNT(DISTINCT community_name) as communities')
        )
            ->groupBy('lga')
            ->orderByDesc('members')
            ->get()
            ->map(fn ($r) => [
                'lga' => $r->lga,
                'members' => (int) $r->members,
                'recruited' => (int) $r->recruited,
                'recruiters' => (int) $r->recruiters,
                'wards' => (int) $r->wards,
                'communities' => (int) $r->communities,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'recruiters' => $recruiters,
            'members' => $members,
            'logs' => $logs,
            'lga_breakdown' => $lgaBreakdown,
        ]);
    }

    /**
     * GET /api/admin/grassroots/export?type=members|recruiters|logs — Formula-safe CSV export
     */
    public function adminExportCsv(Request $request)
    {
        if (!$this->isAdminAuthenticated()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $type = strtolower(trim((string) $request->query('type', 'members')));
        if (!in_array($type, ['members', 'recruiters', 'logs'], true)) {
            $type = 'members';
        }
        $filename = "anyichuks-grassroots-{$type}-" . now()->format('Y-m-d') . '.csv';

        return new StreamedResponse(function () use ($type) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel display
            fwrite($out, "\xEF\xBB\xBF");

            if ($type === 'recruiters') {
                fputcsv($out, [
                    'Recruiter Code', 'Recruiter Name', 'Recruiter Phone', 'Recruiter LGA',
                    'Recruiter Ward', 'Recruiter Polling Unit', 'Recruiter Community', 'Recruiter Location',
                    'Total Recruits', 'Rank',
                    'Recruit Code', 'Recruit Name', 'Recruit Phone', 'Recruit LGA',
                    'Recruit Ward', 'Recruit Polling Unit', 'Recruit Community', 'Recruit Location',
                    'Channel', 'Recruited At',
                ]);
                GrassrootsMember::with('recruits')
                    ->where('recruits_count', '>', 0)
                    ->orderByDesc('recruits_count')
                    ->chunk(100, function ($chunk) use ($out) {
                        foreach ($chunk as $rec) {
                            foreach ($rec->recruits as $child) {
                                fputcsv($out, [
                                    $this->csvSafe($rec->member_code),
                                    $this->csvSafe($rec->full_name),
                                    $this->csvSafe($rec->phone),
                                    $this->csvSafe($rec->lga),
                                    $this->csvSafe($rec->ward),
                                    $this->csvSafe($rec->polling_unit),
                                    $this->csvSafe($rec->community_name),
                                    $this->csvSafe($rec->location_text),
                                    (int) $rec->recruits_count,
                                    $this->csvSafe($rec->rankTitle()),
                                    $this->csvSafe($child->member_code),
                                    $this->csvSafe($child->full_name),
                                    $this->csvSafe($child->phone),
                                    $this->csvSafe($child->lga),
                                    $this->csvSafe($child->ward),
                                    $this->csvSafe($child->polling_unit),
                                    $this->csvSafe($child->community_name),
                                    $this->csvSafe($child->location_text),
                                    $this->csvSafe($child->registration_channel),
                                    $child->created_at?->toDateTimeString(),
                                ]);
                            }
                        }
                    });
            } elseif ($type === 'logs') {
                fputcsv($out, [
                    'Log ID', 'Timestamp', 'Event Type', 'Member Code', 'Member Name', 'Member Phone',
                    'Recruiter Code', 'Recruiter Name', 'LGA', 'Ward', 'Polling Unit',
                    'Community Name', 'Location', 'Latitude', 'Longitude', 'Notes', 'IP Address',
                ]);
                GrassrootsRecruitmentLog::orderByDesc('created_at')->chunk(200, function ($chunk) use ($out) {
                    foreach ($chunk as $l) {
                        fputcsv($out, [
                            $l->id,
                            $l->created_at?->toDateTimeString(),
                            $this->csvSafe($l->event_type),
                            $this->csvSafe($l->member_code),
                            $this->csvSafe($l->member_name),
                            $this->csvSafe($l->member_phone),
                            $this->csvSafe($l->recruiter_code),
                            $this->csvSafe($l->recruiter_name),
                            $this->csvSafe($l->lga),
                            $this->csvSafe($l->ward),
                            $this->csvSafe($l->polling_unit),
                            $this->csvSafe($l->community_name),
                            $this->csvSafe($l->location_text),
                            $l->latitude,
                            $l->longitude,
                            $this->csvSafe($l->notes),
                            $this->csvSafe($l->ip_address),
                        ]);
                    }
                });
            } else {
                fputcsv($out, [
                    'Member Code', 'Full Name', 'Phone', 'Email', 'LGA', 'Ward', 'Polling Unit',
                    'Community Name', 'Location', 'Latitude', 'Longitude', 'Role', 'Has PVC',
                    'Recruited By Code', 'Recruited By Name', 'Channel', 'Total Recruits', 'Rank', 'Registered At',
                ]);
                GrassrootsMember::with('recruiter')->orderByDesc('created_at')->chunk(200, function ($chunk) use ($out) {
                    foreach ($chunk as $m) {
                        fputcsv($out, [
                            $this->csvSafe($m->member_code),
                            $this->csvSafe($m->full_name),
                            $this->csvSafe($m->phone),
                            $this->csvSafe($m->email),
                            $this->csvSafe($m->lga),
                            $this->csvSafe($m->ward),
                            $this->csvSafe($m->polling_unit),
                            $this->csvSafe($m->community_name),
                            $this->csvSafe($m->location_text),
                            $m->latitude,
                            $m->longitude,
                            $this->csvSafe($m->role),
                            $m->has_pvc ? 'YES' : 'NO',
                            $this->csvSafe($m->recruited_by_code),
                            $this->csvSafe($m->recruiter?->full_name),
                            $this->csvSafe($m->registration_channel),
                            (int) $m->recruits_count,
                            $this->csvSafe($m->rankTitle()),
                            $m->created_at?->toDateTimeString(),
                        ]);
                    }
                });
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * DELETE /api/admin/grassroots/members/{id} — Admin removes a record & logs the deletion cleanly
     */
    public function adminDeleteMember(Request $request, int $id)
    {
        if (!$this->isAdminAuthenticated()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $deleted = DB::transaction(function () use ($id, $request) {
            $member = GrassrootsMember::where('id', $id)->lockForUpdate()->first();
            if (!$member) {
                return false;
            }

            $parent = $member->recruited_by_id
                ? GrassrootsMember::where('id', $member->recruited_by_id)->lockForUpdate()->first()
                : null;

            GrassrootsRecruitmentLog::create([
                'event_type' => 'ADMIN_DELETED',
                'member_id' => null,
                'member_code' => $member->member_code,
                'member_name' => $member->full_name,
                'member_phone' => $member->phone,
                'recruiter_id' => $parent?->id,
                'recruiter_code' => $member->recruited_by_code,
                'recruiter_name' => $parent?->full_name,
                'lga' => $member->lga,
                'ward' => $member->ward,
                'polling_unit' => $member->polling_unit,
                'community_name' => $member->community_name,
                'location_text' => $member->location_text,
                'latitude' => $member->latitude,
                'longitude' => $member->longitude,
                'notes' => "Admin deleted grassroots record {$member->full_name} ({$member->member_code}).",
                'ip_address' => substr((string) ($request->ip() ?? ''), 0, 64),
                'user_agent' => substr((string) ($request->userAgent() ?? ''), 0, 255),
                'created_at' => now(),
            ]);

            if ($parent && $parent->recruits_count > 0) {
                $parent->decrement('recruits_count');
            }

            $member->delete();
            return true;
        });

        if (!$deleted) {
            return response()->json(['success' => false, 'error' => 'Member not found.'], 404);
        }

        return response()->json(['success' => true]);
    }
}
