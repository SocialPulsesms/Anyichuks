<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\ElectionIncident;
use App\Models\ElectionResult;
use App\Models\LiveStream;
use App\Models\MovementMember;
use App\Services\MovementMemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ElectionWarRoomController extends Controller
{
    public const PULSE_CACHE_KEY = 'election_lga_pulse_v1';
    public const EC8A_CACHE_VER_KEY = 'election_ec8a_ver';
    public const TOTAL_OFFICIAL_PUS = 2946;

    public const OFFICIAL_PUS_BY_LGA = [
        'Abakaliki' => 297,
        'Afikpo North' => 199,
        'Afikpo South' => 160,
        'Afikpo South (Edda)' => 160,
        'Ebonyi' => 229,
        'Ezza North' => 207,
        'Ezza South' => 189,
        'Ikwo' => 308,
        'Ishielu' => 243,
        'Ivo' => 124,
        'Izzi' => 299,
        'Ohaozara' => 170,
        'Ohaukwu' => 304,
        'Onicha' => 217,
    ];

    public const INCIDENT_TYPES = [
        'BVAS_FAILURE' => 'BVAS / Accreditation Failure',
        'LATE_INEC_ARRIVAL' => 'Late INEC Materials / Officials',
        'INTIMIDATION' => 'Voter Intimidation / Harassment',
        'BALLOT_ISSUE' => 'Ballot Box / Snatching Attempt',
        'SECURITY_ALERT' => 'Security / Violence Alert',
        'OTHER' => 'Other Election Incident',
    ];

    public function __construct(private readonly MovementMemberService $memberService)
    {
    }

    // =========================================================================
    // OPTION A: REGISTERED MEMBER VERIFICATION & INSTANT SIGNUP FOR GO LIVE
    // =========================================================================

    public function verifyMember(Request $request)
    {
        $validated = $request->validate([
            'identifier' => 'required|string|min:5|max:160',
        ]);

        $member = $this->memberService->findByIdentifier($validated['identifier']);
        if (!$member) {
            return response()->json([
                'success' => false,
                'registered' => false,
                'error' => 'No registered 2027 Movement account matched that phone number, email, or Registration ID. Please register below in 15 seconds to Go Live.',
            ], 404);
        }

        if ($member->is_banned) {
            return response()->json([
                'success' => false,
                'registered' => true,
                'banned' => true,
                'error' => 'Your broadcasting privileges have been suspended by the Campaign Situation Room admin.',
            ], 403);
        }

        $token = $this->memberService->issueBroadcasterToken($member);

        return response()->json([
            'success' => true,
            'registered' => true,
            'broadcaster_token' => $token,
            'member' => [
                'id' => $member->id,
                'registration_id' => $member->registration_id,
                'name' => $member->name,
                'lga' => $member->lga,
                'ward' => $member->ward,
                'role' => $member->role,
                'is_accredited' => $member->is_accredited,
            ],
        ]);
    }

    public function registerMember(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'phone' => 'required|string|min:7|max:40',
            'email' => 'nullable|email|max:160',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:100',
            'role' => 'nullable|string|max:100',
        ]);

        $norm = MovementMember::normalizePhone($validated['phone']);
        if (strlen($norm) < 7) {
            return response()->json([
                'error' => 'Please enter a valid Nigerian or international phone/WhatsApp number.',
            ], 422);
        }

        $result = $this->memberService->registerOrFindMember($validated);
        $member = $result['member'];

        if ($member->is_banned) {
            return response()->json([
                'error' => 'This member account has been muted/banned from Go Live by admin.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'created' => $result['created'],
            'broadcaster_token' => $result['broadcaster_token'],
            'message' => $result['created']
                ? "Welcome {$member->name}! You are now registered ({$member->registration_id}) and unlocked to Go Live."
                : "Welcome back, {$member->name}! Your 2027 Movement registration ({$member->registration_id}) is verified for Go Live.",
            'member' => [
                'id' => $member->id,
                'registration_id' => $member->registration_id,
                'name' => $member->name,
                'lga' => $member->lga,
                'ward' => $member->ward,
                'role' => $member->role,
                'is_accredited' => $member->is_accredited,
            ],
        ], $result['created'] ? 201 : 200);
    }

    public function adminToggleMemberAccredit(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $member = MovementMember::find($id);
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        $member->is_accredited = !$member->is_accredited;
        $member->save();

        // Sync badge onto any currently live stream by this member
        LiveStream::where('movement_member_id', $member->id)
            ->where('status', 'LIVE')
            ->update(['is_accredited' => $member->is_accredited]);

        CommunityFeedController::bumpFeedCacheVersion();

        return response()->json(['success' => true, 'is_accredited' => $member->is_accredited]);
    }

    public function adminToggleMemberBan(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $member = MovementMember::find($id);
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        $member->is_banned = !$member->is_banned;
        if ($member->is_banned) {
            // Revoke existing broadcaster token & immediately terminate any active live stream + cached frame keys
            $member->broadcaster_token_hash = null;
            $activeStreamIds = LiveStream::where('movement_member_id', $member->id)
                ->where('status', 'LIVE')
                ->pluck('id');
            foreach ($activeStreamIds as $sid) {
                Cache::forget("live_stream_auth_{$sid}");
                Cache::forget("live_stream_hb_{$sid}");
            }
            LiveStream::whereIn('id', $activeStreamIds)
                ->update(['status' => 'ENDED', 'ended_at' => now()]);
        }
        $member->save();

        CommunityFeedController::bumpFeedCacheVersion();
        Cache::forget(self::PULSE_CACHE_KEY);

        return response()->json(['success' => true, 'is_banned' => $member->is_banned]);
    }

    // =========================================================================
    // 13-LGA EBONYI LIVE PULSE BOARD (CACHED 5s FOR HIGH-TRAFFIC ELECTION DAY)
    // =========================================================================

    public function lgaPulse()
    {
        $payload = Cache::remember(self::PULSE_CACHE_KEY, 5, function () {
            $lgas = CommunityFeedController::EBONYI_LGAS;
            $pulse = [];
            foreach ($lgas as $lga) {
                $pulse[$lga] = [
                    'lga' => $lga,
                    'live_streams' => 0,
                    'posts' => 0,
                    'ec8a_verified' => 0,
                    'open_incidents' => 0,
                ];
            }

            if (Schema::hasTable('live_streams')) {
                $rows = LiveStream::where('status', 'LIVE')
                    ->selectRaw('lga, COUNT(*) as cnt')
                    ->groupBy('lga')
                    ->get();
                foreach ($rows as $r) {
                    if (isset($pulse[$r->lga])) {
                        $pulse[$r->lga]['live_streams'] = (int) $r->cnt;
                    }
                }
            }

            if (Schema::hasTable('community_posts')) {
                $rows = CommunityPost::where('is_hidden', false)
                    ->selectRaw('lga, COUNT(*) as cnt')
                    ->groupBy('lga')
                    ->get();
                foreach ($rows as $r) {
                    if (isset($pulse[$r->lga])) {
                        $pulse[$r->lga]['posts'] = (int) $r->cnt;
                    }
                }
            }

            if (Schema::hasTable('election_results')) {
                $rows = ElectionResult::where('election_race', 'EBONYI_GOV')
                    ->where('is_verified', true)
                    ->selectRaw('lga, COUNT(*) as cnt')
                    ->groupBy('lga')
                    ->get();
                foreach ($rows as $r) {
                    if (isset($pulse[$r->lga])) {
                        $pulse[$r->lga]['ec8a_verified'] = (int) $r->cnt;
                    }
                }
            }

            if (Schema::hasTable('election_incidents')) {
                $rows = ElectionIncident::whereIn('status', ['OPEN', 'DISPATCHED'])
                    ->selectRaw('lga, COUNT(*) as cnt')
                    ->groupBy('lga')
                    ->get();
                foreach ($rows as $r) {
                    if (isset($pulse[$r->lga])) {
                        $pulse[$r->lga]['open_incidents'] = (int) $r->cnt;
                    }
                }
            }

            return [
                'status' => 'ok',
                'lgas' => array_values($pulse),
                'totals' => [
                    'live_streams' => array_sum(array_column($pulse, 'live_streams')),
                    'posts' => array_sum(array_column($pulse, 'posts')),
                    'ec8a_verified' => array_sum(array_column($pulse, 'ec8a_verified')),
                    'open_incidents' => array_sum(array_column($pulse, 'open_incidents')),
                ],
            ];
        });

        return response()->json($payload);
    }

    // =========================================================================
    // FORM EC8A RESULT SHEET PORTAL & CITIZEN COLLATION TRACKER
    // =========================================================================

    public function listEc8a(Request $request)
    {
        $lga = trim((string) $request->query('lga', 'ALL'));
        $ver = (int) Cache::get(self::EC8A_CACHE_VER_KEY, 1);
        $cacheKey = 'ec8a_list_v' . $ver . '_' . md5($lga);

        $data = Cache::remember($cacheKey, 5, function () use ($lga) {
            if (!Schema::hasTable('election_results')) {
                return [
                    'status' => 'ok',
                    'tally' => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total_votes' => 0, 'verified_sheets' => 0, 'pending_sheets' => 0],
                    'results' => [],
                ];
            }

            // Authoritative Citizen Tally strictly from ADMIN-VERIFIED Ebonyi Governorship Form EC8A sheets only!
            $verifiedBase = ElectionResult::where('election_race', 'EBONYI_GOV')->where('is_verified', true);
            if ($lga !== '' && $lga !== 'ALL') {
                $verifiedBase->where('lga', $lga);
            }
            $agg = (clone $verifiedBase)
                ->selectRaw('COALESCE(SUM(pdp_votes),0) as pdp, COALESCE(SUM(apc_votes),0) as apc, COALESCE(SUM(lp_votes),0) as lp, COALESCE(SUM(other_votes),0) as other, COUNT(*) as verified_sheets')
                ->first();

            $pendingCount = ElectionResult::where('election_race', 'EBONYI_GOV')
                ->where('is_verified', false)
                ->when($lga !== '' && $lga !== 'ALL', fn ($q) => $q->where('lga', $lga))
                ->count();

            $pdp = (int) ($agg->pdp ?? 0);
            $apc = (int) ($agg->apc ?? 0);
            $lp = (int) ($agg->lp ?? 0);
            $other = (int) ($agg->other ?? 0);

            $rows = ElectionResult::where('election_race', 'EBONYI_GOV')
                ->when($lga !== '' && $lga !== 'ALL', fn ($q) => $q->where('lga', $lga))
                ->orderByDesc('is_verified')
                ->orderByDesc('created_at')
                ->take(30)
                ->get()
                ->map(fn (ElectionResult $r) => [
                    'id' => $r->id,
                    'submitter_name' => $r->submitter_name,
                    'lga' => $r->lga,
                    'ward' => $r->ward,
                    'polling_unit' => $r->polling_unit,
                    'sheet_image_path' => $r->sheet_image_path,
                    'pdp_votes' => $r->pdp_votes,
                    'apc_votes' => $r->apc_votes,
                    'lp_votes' => $r->lp_votes,
                    'other_votes' => $r->other_votes,
                    'total_accredited' => $r->total_accredited,
                    'notes' => $r->notes,
                    'is_verified' => $r->is_verified,
                    'time_ago' => $r->created_at?->diffForHumans() ?? 'Just now',
                ])
                ->values();

            $targetPus = ($lga !== '' && $lga !== 'ALL')
                ? (self::OFFICIAL_PUS_BY_LGA[$lga] ?? self::TOTAL_OFFICIAL_PUS)
                : self::TOTAL_OFFICIAL_PUS;

            return [
                'status' => 'ok',
                'tally' => [
                    'pdp' => $pdp,
                    'apc' => $apc,
                    'lp' => $lp,
                    'other' => $other,
                    'total_votes' => $pdp + $apc + $lp + $other,
                    'verified_sheets' => (int) ($agg->verified_sheets ?? 0),
                    'pending_sheets' => $pendingCount,
                    'total_official_pus' => $targetPus,
                ],
                'results' => $rows,
            ];
        });

        return response()->json($data);
    }

    public function storeEc8a(Request $request)
    {
        $isAdmin = session('admin_logged_in') === true || session('war_room_logged_in') === true;
        $agent = FieldAgentPortalController::resolveActiveAgent();
        if (!$isAdmin && (!$agent || !$agent->canAccessRace('EBONYI_GOV'))) {
            return response()->json([
                'error' => 'Accredited Field Agent login required to submit Form EC8A sheets. Please sign in at /agent-login.',
            ], 401);
        }

        $validated = $request->validate([
            'submitter_name' => 'required|string|min:2|max:120',
            'submitter_phone' => 'nullable|string|max:40',
            'lga' => 'required|string|max:80',
            'ward' => 'required|string|min:1|max:100',
            'polling_unit' => 'required|string|min:2|max:140',
            'sheet_image_path' => 'required|string|max:255',
            'pdp_votes' => 'required|integer|min:0|max:50000',
            'apc_votes' => 'required|integer|min:0|max:50000',
            'lp_votes' => 'nullable|integer|min:0|max:50000',
            'other_votes' => 'nullable|integer|min:0|max:50000',
            'total_accredited' => 'nullable|integer|min:0|max:100000',
            'notes' => 'nullable|string|max:600',
        ]);

        // Strictly verify sheet_image_path points to a valid pre-uploaded community image
        $rawPath = trim((string) $validated['sheet_image_path']);
        if (
            !preg_match('#^/uploads/community/img_[a-f0-9-]+\.(jpg|png|webp|gif)$#i', $rawPath)
            || !file_exists(public_path(ltrim($rawPath, '/')))
        ) {
            return response()->json([
                'error' => 'Please upload a valid clear photo of Form EC8A before submitting.',
            ], 422);
        }

        // Idempotent duplicate guard: prevent double-submit of the exact same Form EC8A sheet photo
        $existingSheet = ElectionResult::where('sheet_image_path', $rawPath)->first();
        if ($existingSheet) {
            return response()->json([
                'success' => true,
                'duplicate' => true,
                'message' => 'This Form EC8A sheet has already been submitted.',
                'result' => $existingSheet,
            ], 200);
        }

        $broadcasterTok = trim((string) $request->header('X-Broadcaster-Token', ''));
        $member = $broadcasterTok !== '' ? $this->memberService->findByBroadcasterToken($broadcasterTok) : null;
        if ($member && $member->is_banned) {
            return response()->json(['error' => 'Your account is restricted from submitting results.'], 403);
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($isAdmin, $agent, $member, $validated, $rawPath, $request) {
            if ($isAdmin) {
                ExecutiveWarRoomDashboardController::unverifyDuplicatePu(
                    trim($validated['lga']),
                    trim($validated['ward']),
                    trim($validated['polling_unit']),
                    null,
                    'EBONYI_GOV'
                );
            }

            return ElectionResult::create([
                'election_race' => 'EBONYI_GOV',
                'field_agent_id' => $agent?->id,
                'movement_member_id' => $member?->id,
                'submitter_name' => trim($validated['submitter_name']),
                'submitter_phone' => isset($validated['submitter_phone']) ? trim((string) $validated['submitter_phone']) : null,
                'lga' => trim($validated['lga']),
                'ward' => trim($validated['ward']),
                'polling_unit' => trim($validated['polling_unit']),
                'sheet_image_path' => $rawPath,
                'pdp_votes' => (int) $validated['pdp_votes'],
                'apc_votes' => (int) $validated['apc_votes'],
                'lp_votes' => (int) ($validated['lp_votes'] ?? 0),
                'other_votes' => (int) ($validated['other_votes'] ?? 0),
                'total_accredited' => (int) ($validated['total_accredited'] ?? 0),
                'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
                'is_verified' => $isAdmin,
                'verified_at' => $isAdmin ? now() : null,
                'ip_hash' => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
            ]);
        });

        self::bumpEc8aCache();

        return response()->json([
            'success' => true,
            'message' => $isAdmin
                ? 'Form EC8A recorded & verified in Citizen Collation Tally.'
                : 'Form EC8A uploaded! It will appear in the Verified Citizen Tally once confirmed by the Situation Room Desk.',
            'result' => $result,
        ], 201);
    }

    public function adminToggleVerifyEc8a(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $row = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $rec = ElectionResult::lockForUpdate()->find($id);
            if (!$rec) {
                return null;
            }
            $willVerify = !$rec->is_verified;
            if ($willVerify) {
                ExecutiveWarRoomDashboardController::unverifyDuplicatePu(
                    (string) $rec->lga,
                    (string) $rec->ward,
                    (string) $rec->polling_unit,
                    $rec->id,
                    (string) ($rec->election_race ?: 'EBONYI_GOV')
                );
            }
            $rec->is_verified = $willVerify;
            $rec->verified_at = $willVerify ? now() : null;
            $rec->save();
            return $rec;
        });
        if (!$row) {
            return response()->json(['error' => 'Form EC8A entry not found.'], 404);
        }

        self::bumpEc8aCache();

        return response()->json(['success' => true, 'is_verified' => $row->is_verified]);
    }

    public function adminDeleteEc8a(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $row = ElectionResult::find($id);
        if (!$row) {
            return response()->json(['error' => 'Form EC8A entry not found.'], 404);
        }
        $imgPath = $row->sheet_image_path;
        $row->delete();
        self::bumpEc8aCache();

        if ($imgPath && str_starts_with($imgPath, '/uploads/community/')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($imgPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true]);
    }

    // =========================================================================
    // ONE-TAP ELECTION INCIDENT / SOS RAPID-RESPONSE DESK
    // =========================================================================

    public function storeIncident(Request $request)
    {
        $validated = $request->validate([
            'reporter_name' => 'required|string|min:2|max:120',
            'reporter_phone' => 'nullable|string|max:40',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:100',
            'polling_unit' => 'nullable|string|max:140',
            'incident_type' => 'required|string|in:' . implode(',', array_keys(self::INCIDENT_TYPES)),
            'severity' => 'nullable|string|in:HIGH,CRITICAL',
            'description' => 'required|string|min:5|max:1500',
            'evidence_path' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $evidencePath = null;
        if (!empty($validated['evidence_path'])) {
            $rawPath = trim((string) $validated['evidence_path']);
            if (
                preg_match('#^/uploads/community/(img|vid)_[a-f0-9-]+\.(jpg|png|webp|gif|mp4|webm|mov)$#i', $rawPath)
                && file_exists(public_path(ltrim($rawPath, '/')))
            ) {
                $evidencePath = $rawPath;
            } else {
                return response()->json(['error' => 'Uploaded evidence file could not be verified.'], 422);
            }
        }

        $incident = ElectionIncident::create([
            'reporter_name' => trim($validated['reporter_name']),
            'reporter_phone' => isset($validated['reporter_phone']) ? trim((string) $validated['reporter_phone']) : null,
            'lga' => trim($validated['lga']),
            'ward' => isset($validated['ward']) && trim((string) $validated['ward']) !== '' ? trim((string) $validated['ward']) : null,
            'polling_unit' => isset($validated['polling_unit']) && trim((string) $validated['polling_unit']) !== '' ? trim((string) $validated['polling_unit']) : null,
            'incident_type' => $validated['incident_type'],
            'severity' => $validated['severity'] ?? ($validated['incident_type'] === 'SECURITY_ALERT' || $validated['incident_type'] === 'BALLOT_ISSUE' ? 'CRITICAL' : 'HIGH'),
            'description' => trim($validated['description']),
            'evidence_path' => $evidencePath,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'status' => 'OPEN',
            'ip_hash' => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
        ]);

        Cache::forget(self::PULSE_CACHE_KEY);

        return response()->json([
            'success' => true,
            'message' => 'SOS Incident Alert sent directly to the ANYI GA EMEYA Legal & Rapid-Response Situation Room!',
            'incident_id' => $incident->id,
        ], 201);
    }

    public function adminUpdateIncidentStatus(Request $request, int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $validated = $request->validate([
            'status' => 'required|string|in:OPEN,DISPATCHED,RESOLVED',
            'admin_notes' => 'nullable|string|max:600',
        ]);

        $incident = ElectionIncident::find($id);
        if (!$incident) {
            return response()->json(['error' => 'Incident not found.'], 404);
        }
        $incident->status = $validated['status'];
        if (array_key_exists('admin_notes', $validated)) {
            $incident->admin_notes = $validated['admin_notes'];
        }
        $incident->save();

        Cache::forget(self::PULSE_CACHE_KEY);

        return response()->json(['success' => true, 'status' => $incident->status]);
    }

    public function adminDeleteIncident(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $incident = ElectionIncident::find($id);
        if (!$incident) {
            return response()->json(['error' => 'Incident not found.'], 404);
        }
        $evPath = $incident->evidence_path;
        $incident->delete();
        Cache::forget(self::PULSE_CACHE_KEY);

        if ($evPath && str_starts_with($evPath, '/uploads/community/')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($evPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true]);
    }

    public static function bumpEc8aCache(): void
    {
        $ver = (int) Cache::get(self::EC8A_CACHE_VER_KEY, 1);
        Cache::put(self::EC8A_CACHE_VER_KEY, $ver + 1, 86400);
        Cache::forget(self::PULSE_CACHE_KEY);
    }
}
