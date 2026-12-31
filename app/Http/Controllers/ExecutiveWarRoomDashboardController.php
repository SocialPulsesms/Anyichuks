<?php

namespace App\Http\Controllers;

use App\Models\ElectionIncident;
use App\Models\ElectionResult;
use App\Models\InecOfficialResult;
use App\Services\Ec8aVisionReaderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExecutiveWarRoomDashboardController extends Controller
{
    public const RACE_EBONYI_GOV = 'EBONYI_GOV';
    public const RACE_OHANIVO_REPS = 'OHANIVO_REPS';

    public const LGA_META = [
        'Abakaliki'           => ['zone' => 'Ebonyi North',   'wards' => 14, 'pus' => 297, 'slug' => 'abakaliki'],
        'Afikpo North'        => ['zone' => 'Ebonyi South',   'wards' => 12, 'pus' => 199, 'slug' => 'afikpo-north'],
        'Afikpo South (Edda)' => ['zone' => 'Ebonyi South',   'wards' => 11, 'pus' => 160, 'slug' => 'afikpo-south-edda'],
        'Ebonyi'              => ['zone' => 'Ebonyi North',   'wards' => 13, 'pus' => 229, 'slug' => 'ebonyi'],
        'Ezza North'          => ['zone' => 'Ebonyi Central', 'wards' => 11, 'pus' => 207, 'slug' => 'ezza-north'],
        'Ezza South'          => ['zone' => 'Ebonyi Central', 'wards' => 11, 'pus' => 189, 'slug' => 'ezza-south'],
        'Ikwo'                => ['zone' => 'Ebonyi Central', 'wards' => 20, 'pus' => 308, 'slug' => 'ikwo'],
        'Ishielu'             => ['zone' => 'Ebonyi Central', 'wards' => 16, 'pus' => 243, 'slug' => 'ishielu'],
        'Ivo'                 => ['zone' => 'Ebonyi South',   'wards' => 11, 'pus' => 124, 'slug' => 'ivo'],
        'Izzi'                => ['zone' => 'Ebonyi North',   'wards' => 14, 'pus' => 299, 'slug' => 'izzi'],
        'Ohaozara'            => ['zone' => 'Ebonyi South',   'wards' => 11, 'pus' => 170, 'slug' => 'ohaozara'],
        'Ohaukwu'             => ['zone' => 'Ebonyi North',   'wards' => 15, 'pus' => 304, 'slug' => 'ohaukwu'],
        'Onicha'              => ['zone' => 'Ebonyi South',   'wards' => 12, 'pus' => 217, 'slug' => 'onicha'],
    ];

    public const OHANIVO_LGA_META = [
        'Ohaozara' => ['zone' => 'OHANIVO Federal Constituency', 'wards' => 11, 'pus' => 170, 'slug' => 'ohaozara'],
        'Onicha'   => ['zone' => 'OHANIVO Federal Constituency', 'wards' => 12, 'pus' => 217, 'slug' => 'onicha'],
        'Ivo'      => ['zone' => 'OHANIVO Federal Constituency', 'wards' => 11, 'pus' => 124, 'slug' => 'ivo'],
    ];

    public function __construct(private readonly Ec8aVisionReaderService $visionReader)
    {
    }

    private function resolveRace(Request $request): string
    {
        $raw = strtoupper(trim((string) $request->input('race', $request->query('race', self::RACE_EBONYI_GOV))));
        return $raw === self::RACE_OHANIVO_REPS ? self::RACE_OHANIVO_REPS : self::RACE_EBONYI_GOV;
    }

    private function metaForRace(string $race): array
    {
        return $race === self::RACE_OHANIVO_REPS ? self::OHANIVO_LGA_META : self::LGA_META;
    }

    private function normalizeLga(string $raw): string
    {
        $clean = trim($raw);
        if (isset(self::LGA_META[$clean])) {
            return $clean;
        }
        $low = strtolower($clean);
        if (str_starts_with($low, 'afikpo south') || str_contains($low, 'edda')) {
            return 'Afikpo South (Edda)';
        }
        if (str_starts_with($low, 'onicha')) {
            return 'Onicha';
        }
        foreach (array_keys(self::LGA_META) as $k) {
            if (strtolower($k) === $low) {
                return $k;
            }
        }
        return $clean;
    }

    private function isWarRoomUnlocked(): bool
    {
        return session('war_room_logged_in') === true;
    }

    private function sanitizeNextPath(?string $raw): string
    {
        $clean = trim((string) $raw);
        if (in_array($clean, ['/admin/ohanivo-war-room', '/admin/agent-gps-map', '/admin/offline-agents', '/admin/grassroots'], true)) {
            return $clean;
        }
        return '/admin/war-room';
    }

    public function showLogin(Request $request)
    {
        $next = $this->sanitizeNextPath($request->query('next'));
        if ($this->isWarRoomUnlocked()) {
            return redirect($next);
        }

        return view('war-room-login', [
            'next' => $next,
        ]);
    }

    private function resolveWarRoomPassword(): string
    {
        if (!app()->runningUnitTests()) {
            $envFile = base_path('.env');
            if (is_file($envFile) && is_readable($envFile)) {
                $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if (str_starts_with($trimmed, '#') || !str_starts_with($trimmed, 'WAR_ROOM_PASSWORD=')) {
                        continue;
                    }
                    $val = trim(substr($trimmed, strlen('WAR_ROOM_PASSWORD=')));
                    if (strlen($val) >= 2 && (
                        ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                        ($val[0] === "'" && $val[strlen($val) - 1] === "'")
                    )) {
                        $val = substr($val, 1, -1);
                    }
                    return $val;
                }
            }
        }

        return (string) config('services.war_room.password', '');
    }

    public function authenticate(Request $request)
    {
        $password = (string) $request->input('password', '');
        $correctPassword = $this->resolveWarRoomPassword();
        $next = $this->sanitizeNextPath((string) $request->input('next', '/admin/war-room'));

        if ($correctPassword !== '' && hash_equals($correctPassword, $password)) {
            $request->session()->regenerate();
            session(['war_room_logged_in' => true]);
            return response()->json([
                'success' => true,
                'redirect' => $next,
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'Incorrect War Room passcode. Access denied.',
        ], 422);
    }

    public function logout(Request $request)
    {
        session()->forget('war_room_logged_in');
        $next = $this->sanitizeNextPath((string) $request->input('next', '/admin/war-room'));
        return redirect('/war-room-login?next=' . urlencode($next));
    }

    public function index()
    {
        if (!$this->isWarRoomUnlocked()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/war-room'));
        }

        return view('admin-war-room', [
            'race' => self::RACE_EBONYI_GOV,
            'raceTitle' => 'EBONYI 2027 ELECTION RESULTS CENTER',
            'raceSubtitle' => 'Ebonyi Governorship (Feb 6, 2027) • Dr. Ifeanyi Chukwuma Odii',
            'pdpCandidate' => 'PDP • Dr. Ifeanyi Odii',
            'thirdPartyCode' => 'LP',
            'electionDateIso' => '2027-02-06T08:00:00+01:00',
            'electionDateLabel' => 'Feb 6, 2027',
            'lgas' => array_keys(self::LGA_META),
            'lgaMeta' => self::LGA_META,
            'totalOfficialPus' => 2946,
            'totalOfficialWards' => 171,
            'agentUploadUrl' => '/agent-login?race=EBONYI_GOV',
        ]);
    }

    public function ohanivoIndex()
    {
        if (!$this->isWarRoomUnlocked()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
        }

        return view('admin-war-room', [
            'race' => self::RACE_OHANIVO_REPS,
            'raceTitle' => 'OHANIVO ELECTION RESULTS CENTER',
            'raceSubtitle' => 'OHANIVO Federal Constituency (Jan 16, 2027) • Chief Engr. Felix Ogbonnaya Igboke',
            'pdpCandidate' => 'PDP • Engr. Felix Igboke',
            'thirdPartyCode' => 'NDC',
            'electionDateIso' => '2027-01-16T08:00:00+01:00',
            'electionDateLabel' => 'Jan 16, 2027',
            'lgas' => array_keys(self::OHANIVO_LGA_META),
            'lgaMeta' => self::OHANIVO_LGA_META,
            'totalOfficialPus' => 511,
            'totalOfficialWards' => 34,
            'agentUploadUrl' => '/agent-login?race=OHANIVO_REPS',
        ]);
    }

    /**
     * Public mobile-first Form EC8A Upload Portal for OHANIVO Polling Unit Agents (Jan 16, 2027).
     */
    public function ohanivoUploadPage()
    {
        return view('ohanivo-upload', [
            'lgas' => array_keys(self::OHANIVO_LGA_META),
            'totalOfficialPus' => 511,
            'totalOfficialWards' => 34,
        ]);
    }

    /**
     * Public field agent Form EC8A submission endpoint for OHANIVO Federal Constituency (PDP / APC / NDC).
     */
    public function storeOhanivoPublicEc8a(Request $request)
    {
        $isAdmin = $this->isWarRoomUnlocked() || session('admin_logged_in') === true;
        $agent = FieldAgentPortalController::resolveActiveAgent();
        if (!$isAdmin && (!$agent || !$agent->canAccessRace(self::RACE_OHANIVO_REPS))) {
            return response()->json([
                'error' => 'Accredited Field Agent login required to submit Ohanivo Form EC8A sheets. Please sign in at /agent-login.',
            ], 401);
        }

        $validated = $request->validate([
            'submitter_name' => 'required|string|min:2|max:120',
            'submitter_phone' => 'nullable|string|max:40',
            'lga' => 'required|string|max:80',
            'ward' => 'required|string|min:1|max:120',
            'polling_unit' => 'required|string|min:2|max:160',
            'pdp_votes' => 'required|integer|min:0|max:50000',
            'apc_votes' => 'required|integer|min:0|max:50000',
            'ndc_votes' => 'nullable|integer|min:0|max:50000',
            'other_votes' => 'nullable|integer|min:0|max:50000',
            'total_accredited' => 'nullable|integer|min:0|max:100000',
            'notes' => 'nullable|string|max:600',
            'sheet_image' => 'required|image|max:12288',
        ]);

        $lga = $this->normalizeLga($validated['lga']);
        if (!isset(self::OHANIVO_LGA_META[$lga])) {
            return response()->json([
                'error' => 'Please select one of the 3 OHANIVO LGAs: Ohaozara, Onicha, or Ivo.',
            ], 422);
        }

        $file = $request->file('sheet_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $dir = public_path('uploads/community');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'img_' . Str::uuid() . '.' . $ext;
        $file->move($dir, $filename);
        $sheetPath = '/uploads/community/' . $filename;

        $result = DB::transaction(function () use ($isAdmin, $agent, $lga, $validated, $sheetPath, $request) {
            if ($isAdmin) {
                self::unverifyDuplicatePu(
                    $lga,
                    trim($validated['ward']),
                    trim($validated['polling_unit']),
                    null,
                    self::RACE_OHANIVO_REPS
                );
            }

            return ElectionResult::create([
                'election_race' => self::RACE_OHANIVO_REPS,
                'field_agent_id' => $agent?->id,
                'submitter_name' => trim($validated['submitter_name']),
                'submitter_phone' => isset($validated['submitter_phone']) ? trim((string) $validated['submitter_phone']) : null,
                'lga' => $lga,
                'ward' => trim($validated['ward']),
                'polling_unit' => trim($validated['polling_unit']),
                'sheet_image_path' => $sheetPath,
                'pdp_votes' => (int) $validated['pdp_votes'],
                'apc_votes' => (int) $validated['apc_votes'],
                'lp_votes' => (int) ($validated['ndc_votes'] ?? 0),
                'other_votes' => (int) ($validated['other_votes'] ?? 0),
                'total_accredited' => (int) ($validated['total_accredited'] ?? 0),
                'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
                'is_verified' => $isAdmin,
                'verified_at' => $isAdmin ? now() : null,
                'ip_hash' => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => $isAdmin
                ? 'OHANIVO Form EC8A recorded & verified in the Situation Room.'
                : 'Form EC8A uploaded successfully! Sent directly to the OHANIVO Situation Room verification queue.',
            'result_id' => $result->id,
        ], 201);
    }

    public function liveState(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $metaMap = $this->metaForRace($race);
        $isOhanivo = ($race === self::RACE_OHANIVO_REPS);
        $totalOfficialPus = array_sum(array_column($metaMap, 'pus'));
        $totalOfficialWards = array_sum(array_column($metaMap, 'wards'));
        $thirdPartyCode = $isOhanivo ? 'NDC' : 'LP';

        $agentRows = Schema::hasTable('election_results')
            ? ElectionResult::where('election_race', $race)->orderByDesc('created_at')->get()
            : collect();

        $inecRows = Schema::hasTable('inec_official_results')
            ? InecOfficialResult::where('election_race', $race)->orderByDesc('updated_at')->get()
            : collect();

        $openSosCount = Schema::hasTable('election_incidents')
            ? ElectionIncident::whereIn('status', ['OPEN', 'DISPATCHED'])
                ->when($isOhanivo, fn ($q) => $q->whereIn('lga', ['Ohaozara', 'Onicha', 'Onicha (Onicha Igboeze)', 'Ivo']))
                ->count()
            : 0;

        $lgaAgent = [];
        $lgaInecByLevel = [];
        foreach ($metaMap as $lga => $meta) {
            $lgaAgent[$lga] = [
                'pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0,
                'verified_pus' => 0, 'pending_pus' => 0, 'wards_set' => [],
            ];
            $lgaInecByLevel[$lga] = ['LGA' => [], 'WARD' => [], 'PU' => []];
        }

        $verifiedPuKeys = [];
        $pendingQueue = [];

        foreach ($agentRows as $r) {
            $lga = $this->normalizeLga((string) $r->lga);
            if (!isset($lgaAgent[$lga])) {
                continue;
            }
            $puKey = strtolower($lga . '|' . self::normalizeWardKey((string) $r->ward) . '|' . trim((string) $r->polling_unit));
            if ($r->is_verified) {
                $lgaAgent[$lga]['pdp'] += (int) $r->pdp_votes;
                $lgaAgent[$lga]['apc'] += (int) $r->apc_votes;
                $lgaAgent[$lga]['lp'] += (int) $r->lp_votes;
                $lgaAgent[$lga]['other'] += (int) $r->other_votes;
                $lgaAgent[$lga]['total'] += (int) $r->pdp_votes + (int) $r->apc_votes + (int) $r->lp_votes + (int) $r->other_votes;
                $lgaAgent[$lga]['verified_pus']++;
                if (trim((string) $r->ward) !== '') {
                    $lgaAgent[$lga]['wards_set'][self::normalizeWardKey((string) $r->ward)] = true;
                }
                $verifiedPuKeys[$puKey] = true;
            } else {
                $lgaAgent[$lga]['pending_pus']++;
                if (count($pendingQueue) < 40) {
                    $pendingQueue[] = [
                        'id' => $r->id,
                        'submitter_name' => $r->submitter_name,
                        'submitter_phone' => $r->submitter_phone,
                        'lga' => $lga,
                        'ward' => $r->ward,
                        'polling_unit' => $r->polling_unit,
                        'sheet_image_path' => $r->sheet_image_path,
                        'pdp_votes' => (int) $r->pdp_votes,
                        'apc_votes' => (int) $r->apc_votes,
                        'lp_votes' => (int) $r->lp_votes,
                        'ndc_votes' => (int) $r->lp_votes,
                        'other_votes' => (int) $r->other_votes,
                        'notes' => $r->notes,
                        'pu_key' => $puKey,
                        'time_ago' => $r->created_at?->diffForHumans() ?? 'Just now',
                    ];
                }
            }
        }

        foreach ($pendingQueue as &$pq) {
            $pq['has_verified_duplicate'] = isset($verifiedPuKeys[$pq['pu_key']]);
            unset($pq['pu_key']);
        }
        unset($pq);

        foreach ($inecRows as $ir) {
            $lga = $this->normalizeLga((string) $ir->lga);
            $lvl = strtoupper((string) $ir->level);
            if (!isset($lgaInecByLevel[$lga]) || !isset($lgaInecByLevel[$lga][$lvl])) {
                continue;
            }
            $lgaInecByLevel[$lga][$lvl][] = $ir;
        }

        $agentTotals = ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0, 'verified_pus' => 0, 'pending_pus' => 0, 'wards_reporting' => 0];
        $inecTotals = ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0, 'lgas_reporting' => 0, 'entries_total' => $inecRows->count()];

        // For Ebonyi Gov: 3 Senatorial Zones; for OHANIVO Reps: 3 LGAs (Ohaozara, Onicha, Ivo) momentum cards!
        $zones = $isOhanivo
            ? [
                'Ohaozara LGA' => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 170],
                'Onicha LGA'   => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 217],
                'Ivo LGA'      => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 124],
            ]
            : [
                'Ebonyi North'   => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
                'Ebonyi Central' => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
                'Ebonyi South'   => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
            ];

        $pdpLgas25 = [];
        $apcLgas25 = [];
        $pdpLgasWon = [];
        $inecPdpLgas25 = [];
        $lgaTable = [];
        $discrepancyAlerts = [];

        $projPdp = 0.0;
        $projApc = 0.0;
        $projThird = 0.0;
        $projOther = 0.0;

        foreach ($metaMap as $lga => $meta) {
            $a = $lgaAgent[$lga];
            $zoneKey = $isOhanivo ? "{$lga} LGA" : $meta['zone'];
            $zones[$zoneKey]['pdp'] += $a['pdp'];
            $zones[$zoneKey]['apc'] += $a['apc'];
            $zones[$zoneKey]['lp'] += $a['lp'];
            $zones[$zoneKey]['other'] += $a['other'];
            $zones[$zoneKey]['verified_pus'] += $a['verified_pus'];
            if (!$isOhanivo) {
                $zones[$zoneKey]['official_pus'] += $meta['pus'];
            }

            $agentTotals['pdp'] += $a['pdp'];
            $agentTotals['apc'] += $a['apc'];
            $agentTotals['lp'] += $a['lp'];
            $agentTotals['other'] += $a['other'];
            $agentTotals['total'] += $a['total'];
            $agentTotals['verified_pus'] += $a['verified_pus'];
            $agentTotals['pending_pus'] += $a['pending_pus'];
            $agentTotals['wards_reporting'] += count($a['wards_set']);

            $aPdpPct = $a['total'] > 0 ? round(($a['pdp'] / $a['total']) * 100, 1) : 0.0;
            $aApcPct = $a['total'] > 0 ? round(($a['apc'] / $a['total']) * 100, 1) : 0.0;
            $aThirdPct = $a['total'] > 0 ? round(($a['lp'] / $a['total']) * 100, 1) : 0.0;

            if ($a['total'] > 0 && $aPdpPct >= 25.0) {
                $pdpLgas25[] = $lga;
            }
            if ($a['total'] > 0 && $aApcPct >= 25.0) {
                $apcLgas25[] = $lga;
            }
            if ($a['total'] > 0 && $a['pdp'] > $a['apc'] && $a['pdp'] > $a['lp']) {
                $pdpLgasWon[] = $lga;
            }

            if ($a['verified_pus'] > 0) {
                $scale = $meta['pus'] / $a['verified_pus'];
                $projPdp += $a['pdp'] * $scale;
                $projApc += $a['apc'] * $scale;
                $projThird += $a['lp'] * $scale;
                $projOther += $a['other'] * $scale;
            }

            // Authoritative non-double-counting INEC aggregation: LGA > WARD > PU
            $inecSourceLevel = null;
            $inecList = [];
            if (!empty($lgaInecByLevel[$lga]['LGA'])) {
                $inecSourceLevel = 'LGA';
                $inecList = $lgaInecByLevel[$lga]['LGA'];
            } elseif (!empty($lgaInecByLevel[$lga]['WARD'])) {
                $inecSourceLevel = 'WARD';
                $inecList = $lgaInecByLevel[$lga]['WARD'];
            } elseif (!empty($lgaInecByLevel[$lga]['PU'])) {
                $inecSourceLevel = 'PU';
                $inecList = $lgaInecByLevel[$lga]['PU'];
            }

            $iPdp = 0; $iApc = 0; $iLp = 0; $iOther = 0;
            foreach ($inecList as $row) {
                $iPdp += (int) $row->pdp_votes;
                $iApc += (int) $row->apc_votes;
                $iLp += (int) $row->lp_votes;
                $iOther += (int) $row->other_votes;
            }
            $iTotal = $iPdp + $iApc + $iLp + $iOther;
            $iCount = count($inecList);

            if ($iCount > 0) {
                $inecTotals['pdp'] += $iPdp;
                $inecTotals['apc'] += $iApc;
                $inecTotals['lp'] += $iLp;
                $inecTotals['other'] += $iOther;
                $inecTotals['total'] += $iTotal;
                $inecTotals['lgas_reporting']++;
                if ($iTotal > 0 && (($iPdp / $iTotal) * 100) >= 25.0) {
                    $inecPdpLgas25[] = $lga;
                }
            }

            $pdpDiff = $iCount > 0 ? ($iPdp - $a['pdp']) : 0;
            $apcDiff = $iCount > 0 ? ($iApc - $a['apc']) : 0;
            $thirdDiff = $iCount > 0 ? ($iLp - $a['lp']) : 0;
            $totalDiff = $iCount > 0 ? ($iTotal - $a['total']) : 0;
            $hasAlert = ($iCount > 0 && $a['verified_pus'] > 0 && ($pdpDiff !== 0 || $apcDiff !== 0 || $thirdDiff !== 0 || $totalDiff !== 0));

            if ($hasAlert) {
                $discrepancyAlerts[] = [
                    'lga' => $lga,
                    'inec_level' => $inecSourceLevel,
                    'agent_pdp' => $a['pdp'],
                    'inec_pdp' => $iPdp,
                    'pdp_diff' => $pdpDiff,
                    'agent_apc' => $a['apc'],
                    'inec_apc' => $iApc,
                    'apc_diff' => $apcDiff,
                    'agent_third' => $a['lp'],
                    'inec_third' => $iLp,
                    'third_diff' => $thirdDiff,
                    'total_diff' => $totalDiff,
                    'agent_verified_pus' => $a['verified_pus'],
                    'official_pus' => $meta['pus'],
                    'is_partial_agent' => ($a['verified_pus'] < $meta['pus']),
                ];
            }

            $lgaTable[] = [
                'lga' => $lga,
                'zone' => $meta['zone'],
                'official_wards' => $meta['wards'],
                'official_pus' => $meta['pus'],
                'agent' => [
                    'pdp' => $a['pdp'],
                    'apc' => $a['apc'],
                    'lp' => $a['lp'],
                    'ndc' => $a['lp'],
                    'other' => $a['other'],
                    'total' => $a['total'],
                    'verified_pus' => $a['verified_pus'],
                    'pending_pus' => $a['pending_pus'],
                    'wards_reporting' => count($a['wards_set']),
                    'coverage_pct' => round(($a['verified_pus'] / $meta['pus']) * 100, 1),
                    'pdp_pct' => $aPdpPct,
                    'apc_pct' => $aApcPct,
                    'third_pct' => $aThirdPct,
                    'has_25pct' => $isOhanivo
                        ? ($a['total'] > 0 && $a['pdp'] > $a['apc'] && $a['pdp'] > $a['lp'])
                        : ($a['total'] > 0 && $aPdpPct >= 25.0),
                ],
                'inec' => [
                    'level' => $inecSourceLevel,
                    'entries_count' => $iCount,
                    'pdp' => $iPdp,
                    'apc' => $iApc,
                    'lp' => $iLp,
                    'ndc' => $iLp,
                    'other' => $iOther,
                    'total' => $iTotal,
                    'pdp_pct' => $iTotal > 0 ? round(($iPdp / $iTotal) * 100, 1) : 0.0,
                ],
                'discrepancy' => [
                    'has_alert' => $hasAlert,
                    'pdp_diff' => $pdpDiff,
                    'apc_diff' => $apcDiff,
                    'third_diff' => $thirdDiff,
                    'total_diff' => $totalDiff,
                ],
            ];
        }

        $coveragePct = round(($agentTotals['verified_pus'] / $totalOfficialPus) * 100, 2);
        $topOpponentVotes = max($agentTotals['apc'], $agentTotals['lp']);
        $topOpponentLabel = $agentTotals['lp'] > $agentTotals['apc'] ? $thirdPartyCode : 'APC';
        $leadVotes = $agentTotals['pdp'] - $topOpponentVotes;
        $pdpShare = $agentTotals['total'] > 0 ? round(($agentTotals['pdp'] / $agentTotals['total']) * 100, 2) : 0.0;
        $apcShare = $agentTotals['total'] > 0 ? round(($agentTotals['apc'] / $agentTotals['total']) * 100, 2) : 0.0;
        $thirdShare = $agentTotals['total'] > 0 ? round(($agentTotals['lp'] / $agentTotals['total']) * 100, 2) : 0.0;
        $topOppShare = max($apcShare, $thirdShare);

        $projTotal = $projPdp + $projApc + $projThird + $projOther;
        $projMargin = (int) round($projPdp - max($projApc, $projThird));

        if ($agentTotals['verified_pus'] === 0) {
            $statusCode = 'AWAITING_RETURNS';
            $statusLabel = $isOhanivo
                ? 'Awaiting First Verified OHANIVO Polling Unit Returns (Jan 16)'
                : 'Awaiting First Verified Polling Unit Returns';
            $statusNote = $isOhanivo
                ? 'Share /agent-login?race=OHANIVO_REPS with accredited agents across Ohaozara, Onicha & Ivo (511 PUs) to watch live PDP vs APC vs NDC collation.'
                : 'Upload or verify Form EC8A sheets as polls close to activate live Ebonyi projections.';
        } elseif ($isOhanivo && $coveragePct >= 55.0 && $leadVotes > 0 && $pdpShare >= ($topOppShare + 5.0)) {
            $statusCode = 'PROJECTED_PDP_VICTORY';
            $statusLabel = 'PROJECTED OHANIVO VICTORY — ENGR. FELIX OGBONNAYA IGBOKE (PDP)';
            $statusNote = 'Internal Parallel Collation Projection: PDP leads ' . $topOpponentLabel . ' by +' . number_format($leadVotes) . ' votes across ' . count($pdpLgasWon) . '/3 LGAs (' . $coveragePct . '% of 511 PUs). Subject to Official INEC Declaration.';
        } elseif (!$isOhanivo && $coveragePct >= 55.0 && $leadVotes > 0 && count($pdpLgas25) >= 9 && $pdpShare >= ($topOppShare + 5.0)) {
            $statusCode = 'PROJECTED_PDP_VICTORY';
            $statusLabel = 'PROJECTED PDP VICTORY — DR. IFEANYI CHUKWUMA ODII';
            $statusNote = 'Internal Parallel Collation Projection: Constitutional 25% spread met in ' . count($pdpLgas25) . '/13 LGAs (9 required) with strong statewide margin. Subject to Official INEC Declaration.';
        } elseif ($coveragePct < 15.0) {
            $statusCode = 'TOO_EARLY';
            $statusLabel = $leadVotes >= 0 ? 'Early Returns — PDP Ahead (Too Early to Project)' : 'Early Returns — Monitoring Incoming PUs';
            $statusNote = "Early trend from {$agentTotals['verified_pus']} of " . number_format($totalOfficialPus) . " official Polling Units ({$coveragePct}%). Need ≥15% sample for reliable projection.";
        } elseif ($leadVotes > 0) {
            $statusCode = 'PDP_LEADING';
            $statusLabel = $isOhanivo
                ? 'PDP Leading OHANIVO Constituency — Ahead of ' . $topOpponentLabel
                : 'PDP Leading Statewide — Tracking Toward Win Threshold';
            $statusNote = $isOhanivo
                ? 'PDP leading in ' . count($pdpLgasWon) . '/3 LGAs (Ohaozara, Onicha, Ivo) across ' . $agentTotals['verified_pus'] . '/511 PUs.'
                : 'PDP meets 25% spread in ' . count($pdpLgas25) . '/9 required LGAs. Continue verifying pending Form EC8A sheets.';
        } elseif ($leadVotes === 0) {
            $statusCode = 'TIGHT_RACE';
            $statusLabel = 'Dead Heat — Mobilize Remaining Polling Units';
            $statusNote = 'Every verified Form EC8A sheet matters right now.';
        } else {
            $statusCode = 'OPPOSITION_LEADING';
            $statusLabel = "Trailing {$topOpponentLabel} in Reported PUs — Check Silent Stronghold Wards";
            $statusNote = 'Inspect unreported stronghold Wards below and verify pending agent sheets immediately.';
        }

        $recentInecEntries = $inecRows->take(25)->map(fn (InecOfficialResult $ir) => [
            'id' => $ir->id,
            'level' => $ir->level,
            'lga' => $this->normalizeLga((string) $ir->lga),
            'ward' => $ir->ward,
            'polling_unit' => $ir->polling_unit,
            'pdp_votes' => $ir->pdp_votes,
            'apc_votes' => $ir->apc_votes,
            'lp_votes' => $ir->lp_votes,
            'ndc_votes' => $ir->lp_votes,
            'other_votes' => $ir->other_votes,
            'source_url' => $ir->source_url,
            'sheet_image_path' => $ir->sheet_image_path,
            'notes' => $ir->notes,
            'updated_at' => $ir->updated_at?->diffForHumans() ?? 'Just now',
        ])->values();

        return response()->json([
            'status' => 'ok',
            'race' => $race,
            'third_party_code' => $thirdPartyCode,
            'synced_at' => now('Africa/Lagos')->format('h:i:s A') . ' WAT',
            'agent_totals' => array_merge($agentTotals, [
                'ndc' => $agentTotals['lp'],
                'total_official_pus' => $totalOfficialPus,
                'total_official_wards' => $totalOfficialWards,
                'coverage_pct' => $coveragePct,
                'pdp_share' => $pdpShare,
                'apc_share' => $apcShare,
                'lp_share' => $thirdShare,
                'ndc_share' => $thirdShare,
                'lead_votes' => $leadVotes,
                'top_opponent' => $topOpponentLabel,
            ]),
            'inec_totals' => array_merge($inecTotals, [
                'ndc' => $inecTotals['lp'],
                'total_lgas' => count($metaMap),
                'pdp_share' => $inecTotals['total'] > 0 ? round(($inecTotals['pdp'] / $inecTotals['total']) * 100, 2) : 0.0,
                'apc_share' => $inecTotals['total'] > 0 ? round(($inecTotals['apc'] / $inecTotals['total']) * 100, 2) : 0.0,
                'pdp_lgas_25pct' => $inecPdpLgas25,
            ]),
            'spread' => [
                'mode' => $isOhanivo ? 'PLURALITY_LGAS_WON' : 'CONSTITUTIONAL_25PCT',
                'required_lgas' => $isOhanivo ? 3 : 9,
                'total_lgas' => count($metaMap),
                'pdp_lgas_25pct' => $isOhanivo ? $pdpLgasWon : $pdpLgas25,
                'pdp_count' => $isOhanivo ? count($pdpLgasWon) : count($pdpLgas25),
                'apc_count' => count($apcLgas25),
            ],
            'projection' => [
                'code' => $statusCode,
                'label' => $statusLabel,
                'note' => $statusNote,
                'projected_pdp' => (int) round($projPdp),
                'projected_apc' => (int) round($projApc),
                'projected_lp' => (int) round($projThird),
                'projected_ndc' => (int) round($projThird),
                'projected_total' => (int) round($projTotal),
                'projected_margin' => $projMargin,
                'disclaimer' => $isOhanivo
                    ? 'Internal Parallel Collation Projection — Only INEC Constituency Returning Officer legally declares the winner (Electoral Act 2022).'
                    : 'Internal Parallel Collation Projection — Only INEC State Returning Officer legally declares the winner (Electoral Act 2022).',
            ],
            'zones' => $zones,
            'lgas' => $lgaTable,
            'discrepancies' => $discrepancyAlerts,
            'pending_queue' => $pendingQueue,
            'recent_inec_entries' => $recentInecEntries,
            'open_sos_count' => $openSosCount,
        ]);
    }

    public function drilldown(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $metaMap = $this->metaForRace($race);
        $lga = $this->normalizeLga((string) $request->query('lga', ''));
        $wardFilter = trim((string) $request->query('ward', ''));

        if (!isset($metaMap[$lga])) {
            return response()->json(['error' => 'Invalid LGA selected for this election race.'], 422);
        }

        $slug = $metaMap[$lga]['slug'];
        $jsonPath = public_path("data/pu/{$slug}.json");
        $officialTree = file_exists($jsonPath)
            ? (json_decode((string) file_get_contents($jsonPath), true) ?: [])
            : [];

        $lgaAliases = self::lgaAliases($lga);

        $agentRows = Schema::hasTable('election_results')
            ? ElectionResult::where('election_race', $race)->whereIn('lga', $lgaAliases)->orderByDesc('is_verified')->orderByDesc('created_at')->get()
            : collect();

        $inecRows = Schema::hasTable('inec_official_results')
            ? InecOfficialResult::where('election_race', $race)->whereIn('lga', $lgaAliases)->get()
            : collect();

        if ($wardFilter !== '') {
            $resolvedWardKey = $this->resolveOfficialWardKey($officialTree, $wardFilter);
            $officialPus = $resolvedWardKey !== null ? ($officialTree[$resolvedWardKey] ?? []) : [];
            $wardCanon = $resolvedWardKey ?? $wardFilter;
            $wardNorm = self::normalizeWardKey($wardCanon);

            $agentByPu = [];
            foreach ($agentRows as $r) {
                if (self::normalizeWardKey((string) $r->ward) !== $wardNorm) {
                    continue;
                }
                $puStr = trim((string) $r->polling_unit);
                $puCode = '';
                if (preg_match('/(11\/\d{2}\/\d{2}\/\d{3})/', $puStr, $m)) {
                    $puCode = $m[1];
                }
                $key = $puCode !== '' ? $puCode : strtolower($puStr);
                if (!isset($agentByPu[$key]) || $r->is_verified) {
                    $agentByPu[$key] = $r;
                }
            }

            $inecByPu = [];
            foreach ($inecRows as $ir) {
                if (strtoupper((string) $ir->level) !== 'PU') {
                    continue;
                }
                if (self::normalizeWardKey((string) $ir->ward) !== $wardNorm) {
                    continue;
                }
                $puStr = trim((string) $ir->polling_unit);
                $puCode = '';
                if (preg_match('/(11\/\d{2}\/\d{2}\/\d{3})/', $puStr, $m)) {
                    $puCode = $m[1];
                }
                $key = $puCode !== '' ? $puCode : strtolower($puStr);
                $inecByPu[$key] = $ir;
            }

            $puItems = [];
            $matchedKeys = [];
            foreach ($officialPus as $pu) {
                $code = (string) ($pu['c'] ?? '');
                $num = (string) ($pu['n'] ?? '');
                $name = (string) ($pu['name'] ?? '');
                $fullLabel = "PU {$num} — {$name} ({$code})";

                $agentRec = $agentByPu[$code] ?? $agentByPu[strtolower($fullLabel)] ?? $agentByPu[strtolower("PU {$num}")] ?? null;
                $inecRec = $inecByPu[$code] ?? $inecByPu[strtolower($fullLabel)] ?? null;
                if ($agentRec) {
                    $matchedKeys[$agentRec->id] = true;
                }

                $status = 'AWAITING';
                if ($agentRec) {
                    $status = $agentRec->is_verified ? 'VERIFIED' : 'PENDING';
                }

                $diffPdp = ($agentRec && $agentRec->is_verified && $inecRec)
                    ? ((int) $inecRec->pdp_votes - (int) $agentRec->pdp_votes)
                    : 0;

                $puItems[] = [
                    'code' => $code,
                    'pu_num' => $num,
                    'name' => $name,
                    'full_label' => $fullLabel,
                    'status' => $status,
                    'agent' => $agentRec ? [
                        'id' => $agentRec->id,
                        'pdp' => (int) $agentRec->pdp_votes,
                        'apc' => (int) $agentRec->apc_votes,
                        'lp' => (int) $agentRec->lp_votes,
                        'ndc' => (int) $agentRec->lp_votes,
                        'other' => (int) $agentRec->other_votes,
                        'submitter' => $agentRec->submitter_name,
                        'sheet_image_path' => $agentRec->sheet_image_path,
                    ] : null,
                    'inec' => $inecRec ? [
                        'id' => $inecRec->id,
                        'pdp' => (int) $inecRec->pdp_votes,
                        'apc' => (int) $inecRec->apc_votes,
                        'lp' => (int) $inecRec->lp_votes,
                        'ndc' => (int) $inecRec->lp_votes,
                        'other' => (int) $inecRec->other_votes,
                        'sheet_image_path' => $inecRec->sheet_image_path,
                    ] : null,
                    'has_discrepancy' => ($agentRec && $agentRec->is_verified && $inecRec && ($diffPdp !== 0 || (int) $inecRec->apc_votes !== (int) $agentRec->apc_votes || (int) $inecRec->lp_votes !== (int) $agentRec->lp_votes)),
                    'pdp_diff' => $diffPdp,
                ];
            }

            foreach ($agentRows as $r) {
                if (isset($matchedKeys[$r->id]) || self::normalizeWardKey((string) $r->ward) !== $wardNorm) {
                    continue;
                }
                $dupCode = 'CUSTOM';
                $dupNum = '---';
                if (preg_match('/(11\/\d{2}\/\d{2}\/(\d{3}))/', (string) $r->polling_unit, $dm)) {
                    $dupCode = $dm[1] . ' (EXTRA SHEET)';
                    $dupNum = $dm[2];
                }
                $puItems[] = [
                    'code' => $dupCode,
                    'pu_num' => $dupNum,
                    'name' => $r->polling_unit,
                    'full_label' => $r->polling_unit,
                    'status' => $r->is_verified ? 'VERIFIED' : 'PENDING',
                    'agent' => [
                        'id' => $r->id,
                        'pdp' => (int) $r->pdp_votes,
                        'apc' => (int) $r->apc_votes,
                        'lp' => (int) $r->lp_votes,
                        'ndc' => (int) $r->lp_votes,
                        'other' => (int) $r->other_votes,
                        'submitter' => $r->submitter_name,
                        'sheet_image_path' => $r->sheet_image_path,
                    ],
                    'inec' => null,
                    'has_discrepancy' => false,
                    'pdp_diff' => 0,
                ];
            }

            return response()->json([
                'level' => 'PU',
                'race' => $race,
                'lga' => $lga,
                'ward' => $wardCanon,
                'total_official_pus' => count($officialPus),
                'items' => $puItems,
            ]);
        }

        // LEVEL 2: Wards inside selected LGA
        $wardStats = [];
        $wardInecByLevel = [];
        foreach ($officialTree as $wName => $pus) {
            $wardStats[$wName] = [
                'ward' => $wName,
                'official_pus' => count($pus),
                'verified_pus' => 0,
                'pending_pus' => 0,
                'agent_pdp' => 0,
                'agent_apc' => 0,
                'agent_lp' => 0,
                'agent_other' => 0,
                'inec_pdp' => 0,
                'inec_apc' => 0,
                'inec_entries' => 0,
            ];
            $wardInecByLevel[$wName] = ['WARD' => [], 'PU' => []];
        }

        $wardLookup = [];
        foreach (array_keys($wardStats) as $wName) {
            $wardLookup[self::normalizeWardKey($wName)] = $wName;
        }

        foreach ($agentRows as $r) {
            $rawW = trim((string) $r->ward);
            $canonW = $wardLookup[self::normalizeWardKey($rawW)] ?? $rawW;
            if (!isset($wardStats[$canonW])) {
                $wardStats[$canonW] = [
                    'ward' => $canonW, 'official_pus' => 0, 'verified_pus' => 0, 'pending_pus' => 0,
                    'agent_pdp' => 0, 'agent_apc' => 0, 'agent_lp' => 0, 'agent_other' => 0,
                    'inec_pdp' => 0, 'inec_apc' => 0, 'inec_entries' => 0,
                ];
                $wardInecByLevel[$canonW] = ['WARD' => [], 'PU' => []];
            }
            if ($r->is_verified) {
                $wardStats[$canonW]['verified_pus']++;
                $wardStats[$canonW]['agent_pdp'] += (int) $r->pdp_votes;
                $wardStats[$canonW]['agent_apc'] += (int) $r->apc_votes;
                $wardStats[$canonW]['agent_lp'] += (int) $r->lp_votes;
                $wardStats[$canonW]['agent_other'] += (int) $r->other_votes;
            } else {
                $wardStats[$canonW]['pending_pus']++;
            }
        }

        foreach ($inecRows as $ir) {
            $lvl = strtoupper((string) $ir->level);
            if (!in_array($lvl, ['WARD', 'PU'], true)) {
                continue;
            }
            $rawW = trim((string) $ir->ward);
            if ($rawW === '') {
                continue;
            }
            $canonW = $wardLookup[self::normalizeWardKey($rawW)] ?? $rawW;
            if (!isset($wardInecByLevel[$canonW])) {
                continue;
            }
            $wardInecByLevel[$canonW][$lvl][] = $ir;
        }

        foreach ($wardInecByLevel as $canonW => $buckets) {
            $chosen = !empty($buckets['WARD']) ? $buckets['WARD'] : $buckets['PU'];
            foreach ($chosen as $ir) {
                $wardStats[$canonW]['inec_pdp'] += (int) $ir->pdp_votes;
                $wardStats[$canonW]['inec_apc'] += (int) $ir->apc_votes;
                $wardStats[$canonW]['inec_entries']++;
            }
        }

        return response()->json([
            'level' => 'WARD',
            'race' => $race,
            'lga' => $lga,
            'official_wards' => count($officialTree),
            'items' => array_values($wardStats),
        ]);
    }

    public function verifyAgentSheet(Request $request, int $id)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'pdp_votes' => 'nullable|integer|min:0|max:50000',
            'apc_votes' => 'nullable|integer|min:0|max:50000',
            'lp_votes' => 'nullable|integer|min:0|max:50000',
            'ndc_votes' => 'nullable|integer|min:0|max:50000',
            'other_votes' => 'nullable|integer|min:0|max:50000',
        ]);

        $res = DB::transaction(function () use ($id, $validated) {
            $row = ElectionResult::lockForUpdate()->find($id);
            if (!$row) {
                return null;
            }

            if (array_key_exists('pdp_votes', $validated) && $validated['pdp_votes'] !== null) {
                $row->pdp_votes = (int) $validated['pdp_votes'];
            }
            if (array_key_exists('apc_votes', $validated) && $validated['apc_votes'] !== null) {
                $row->apc_votes = (int) $validated['apc_votes'];
            }
            $thirdVal = $validated['lp_votes'] ?? $validated['ndc_votes'] ?? null;
            if ($thirdVal !== null) {
                $row->lp_votes = (int) $thirdVal;
            }
            if (array_key_exists('other_votes', $validated) && $validated['other_votes'] !== null) {
                $row->other_votes = (int) $validated['other_votes'];
            }

            self::unverifyDuplicatePu(
                (string) $row->lga,
                (string) $row->ward,
                (string) $row->polling_unit,
                $row->id,
                (string) ($row->election_race ?: self::RACE_EBONYI_GOV)
            );

            $row->is_verified = true;
            $row->verified_at = now();
            $row->save();
            return $row;
        });

        if (!$res) {
            return response()->json(['error' => 'Result sheet not found.'], 404);
        }

        $this->bustCaches();

        return response()->json(['success' => true, 'result' => $res]);
    }

    public function storeAdminAgentResult(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $metaMap = $this->metaForRace($race);

        $validated = $request->validate([
            'lga' => 'required|string|max:80',
            'ward' => 'required|string|min:1|max:120',
            'polling_unit' => 'required|string|min:2|max:160',
            'pdp_votes' => 'required|integer|min:0|max:50000',
            'apc_votes' => 'required|integer|min:0|max:50000',
            'lp_votes' => 'nullable|integer|min:0|max:50000',
            'ndc_votes' => 'nullable|integer|min:0|max:50000',
            'other_votes' => 'nullable|integer|min:0|max:50000',
            'total_accredited' => 'nullable|integer|min:0|max:100000',
            'submitter_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:600',
            'sheet_image' => 'nullable|image|max:10240',
        ]);

        $lga = $this->normalizeLga($validated['lga']);
        if (!isset($metaMap[$lga])) {
            return response()->json([
                'error' => $race === self::RACE_OHANIVO_REPS
                    ? 'Please select one of the 3 OHANIVO LGAs (Ohaozara, Onicha, or Ivo).'
                    : 'Please select one of the 13 official Ebonyi State LGAs.',
            ], 422);
        }

        $sheetPath = '/images/landing-profile.png';
        if ($request->hasFile('sheet_image')) {
            $file = $request->file('sheet_image');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $dir = public_path('uploads/community');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'img_' . Str::uuid() . '.' . $ext;
            $file->move($dir, $filename);
            $sheetPath = '/uploads/community/' . $filename;
        }

        $thirdVotes = (int) ($validated['lp_votes'] ?? $validated['ndc_votes'] ?? 0);

        $record = DB::transaction(function () use ($race, $lga, $validated, $sheetPath, $thirdVotes) {
            self::unverifyDuplicatePu($lga, trim($validated['ward']), trim($validated['polling_unit']), null, $race);

            return ElectionResult::create([
                'election_race' => $race,
                'submitter_name' => trim((string) ($validated['submitter_name'] ?? 'Situation Room Desk')),
                'lga' => $lga,
                'ward' => trim($validated['ward']),
                'polling_unit' => trim($validated['polling_unit']),
                'sheet_image_path' => $sheetPath,
                'pdp_votes' => (int) $validated['pdp_votes'],
                'apc_votes' => (int) $validated['apc_votes'],
                'lp_votes' => $thirdVotes,
                'other_votes' => (int) ($validated['other_votes'] ?? 0),
                'total_accredited' => (int) ($validated['total_accredited'] ?? 0),
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'is_verified' => true,
                'verified_at' => now(),
            ]);
        });

        $this->bustCaches();

        return response()->json([
            'success' => true,
            'message' => 'Verified Agent Polling Unit result recorded and counted live.',
            'result' => $record,
        ], 201);
    }

    public function deleteAgentSheet(int $id)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $row = ElectionResult::find($id);
        if (!$row) {
            return response()->json(['error' => 'Form EC8A entry not found.'], 404);
        }

        $imgPath = $row->sheet_image_path;
        $row->delete();
        $this->bustCaches();

        if ($imgPath && str_starts_with($imgPath, '/uploads/community/')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($imgPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true]);
    }

    public function storeInecResult(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $metaMap = $this->metaForRace($race);

        $validated = $request->validate([
            'level' => 'required|string|in:PU,WARD,LGA',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:120',
            'polling_unit' => 'nullable|string|max:160',
            'pdp_votes' => 'required|integer|min:0|max:500000',
            'apc_votes' => 'required|integer|min:0|max:500000',
            'lp_votes' => 'nullable|integer|min:0|max:500000',
            'ndc_votes' => 'nullable|integer|min:0|max:500000',
            'other_votes' => 'nullable|integer|min:0|max:500000',
            'total_accredited' => 'nullable|integer|min:0|max:1000000',
            'source_url' => 'nullable|url|max:255',
            'notes' => 'nullable|string|max:600',
            'sheet_image' => 'nullable|image|max:10240',
        ]);

        $level = strtoupper($validated['level']);
        $lga = $this->normalizeLga($validated['lga']);
        if (!isset($metaMap[$lga])) {
            return response()->json([
                'error' => $race === self::RACE_OHANIVO_REPS
                    ? 'Please select one of the 3 OHANIVO LGAs (Ohaozara, Onicha, or Ivo).'
                    : 'Please select one of the 13 official Ebonyi State LGAs.',
            ], 422);
        }
        $ward = $level === 'LGA' ? null : (trim((string) ($validated['ward'] ?? '')) ?: null);
        $pu = $level === 'PU' ? (trim((string) ($validated['polling_unit'] ?? '')) ?: null) : null;

        if ($level === 'WARD' && !$ward) {
            return response()->json(['error' => 'Please select a Ward for a Ward-level INEC entry.'], 422);
        }
        if ($level === 'PU' && (!$ward || !$pu)) {
            return response()->json(['error' => 'Please select both Ward and Polling Unit for a PU-level INEC entry.'], 422);
        }

        $uploadedSheetPath = null;
        if ($request->hasFile('sheet_image')) {
            $file = $request->file('sheet_image');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $dir = public_path('uploads/community');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'inec_' . Str::uuid() . '.' . $ext;
            $file->move($dir, $filename);
            $uploadedSheetPath = '/uploads/community/' . $filename;
        }

        $existing = InecOfficialResult::where('election_race', $race)
            ->where('level', $level)
            ->where('lga', $lga)
            ->where('ward', $ward)
            ->where('polling_unit', $pu)
            ->first();

        $oldSheetPath = ($uploadedSheetPath !== null && $existing && $existing->sheet_image_path)
            ? $existing->sheet_image_path
            : null;

        $thirdVotes = (int) ($validated['lp_votes'] ?? $validated['ndc_votes'] ?? 0);

        $updatePayload = [
            'pdp_votes' => (int) $validated['pdp_votes'],
            'apc_votes' => (int) $validated['apc_votes'],
            'lp_votes' => $thirdVotes,
            'other_votes' => (int) ($validated['other_votes'] ?? 0),
            'total_accredited' => (int) ($validated['total_accredited'] ?? 0),
            'source_url' => trim((string) ($validated['source_url'] ?? '')) ?: null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ];
        if ($uploadedSheetPath !== null) {
            $updatePayload['sheet_image_path'] = $uploadedSheetPath;
        }

        $entry = InecOfficialResult::updateOrCreate(
            [
                'election_race' => $race,
                'level' => $level,
                'lga' => $lga,
                'ward' => $ward,
                'polling_unit' => $pu,
            ],
            $updatePayload
        );

        if ($oldSheetPath && str_starts_with($oldSheetPath, '/uploads/community/inec_')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($oldSheetPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Official INEC ({$level}) tally saved for {$lga}" . ($ward ? " • {$ward}" : '') . '.',
            'entry' => $entry,
        ]);
    }

    public function deleteInecResult(int $id)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $entry = InecOfficialResult::find($id);
        if (!$entry) {
            return response()->json(['error' => 'INEC entry not found.'], 404);
        }
        $imgPath = $entry->sheet_image_path;
        $entry->delete();

        if ($imgPath && str_starts_with($imgPath, '/uploads/community/inec_')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($imgPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true]);
    }

    public function scanEc8a(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $thirdParty = $race === self::RACE_OHANIVO_REPS ? 'NDC' : 'LP';

        $binary = null;
        $mime = 'image/jpeg';

        if ($request->hasFile('image')) {
            $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp,gif,pdf|max:15360']);
            $file = $request->file('image');
            $realPath = $file->getRealPath();
            $binary = $realPath ? (string) file_get_contents($realPath) : '';
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $realPath ? (string) $finfo->file($realPath) : (string) ($file->getMimeType() ?: 'image/jpeg');
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'], true)) {
                return response()->json(['error' => 'Unsupported file format. Upload a JPG, PNG, WebP, or PDF Form EC8A sheet.'], 422);
            }
        } else {
            $rawPath = trim((string) $request->input('sheet_image_path', ''));
            if (!preg_match('#^/uploads/community/img_[a-f0-9-]+\.(jpg|jpeg|png|webp|gif)$#i', $rawPath)) {
                return response()->json(['error' => 'Please upload a Form EC8A image/PDF or select a valid agent sheet.'], 422);
            }
            $abs = public_path(ltrim($rawPath, '/'));
            if (!file_exists($abs)) {
                return response()->json(['error' => 'Sheet image file was not found on disk.'], 404);
            }
            $binary = (string) file_get_contents($abs);
            $mime = (string) (mime_content_type($abs) ?: 'image/jpeg');
        }

        if ($binary === '') {
            return response()->json(['error' => 'Uploaded file is empty.'], 422);
        }

        $scan = $this->visionReader->scanImageBytes($binary, $mime, $thirdParty);
        if (!empty($scan['lga'])) {
            $scan['lga'] = $this->normalizeLga((string) $scan['lga']);
        }
        return response()->json($scan, $scan['success'] ? 200 : 502);
    }

    /**
     * Batch import reviewed Multi-Sheet AI scans OR official INEC CSV/JSON exports.
     */
    public function bulkImportInecResults(Request $request)
    {
        if (!$this->isWarRoomUnlocked()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $race = $this->resolveRace($request);
        $metaMap = $this->metaForRace($race);

        $rows = [];
        if ($request->hasFile('import_file')) {
            $request->validate(['import_file' => 'required|file|max:5120']);
            $rawText = (string) file_get_contents($request->file('import_file')->getRealPath());
            $ext = strtolower((string) $request->file('import_file')->getClientOriginalExtension());
            $rows = $ext === 'json' || str_starts_with(ltrim($rawText), '[') || str_starts_with(ltrim($rawText), '{')
                ? $this->parseJsonInecRows($rawText)
                : $this->parseCsvInecRows($rawText);
        } elseif ($request->filled('csv_text')) {
            $rawText = trim((string) $request->input('csv_text'));
            $rows = (str_starts_with($rawText, '[') || str_starts_with($rawText, '{'))
                ? $this->parseJsonInecRows($rawText)
                : $this->parseCsvInecRows($rawText);
        } elseif (is_array($request->input('entries'))) {
            $rows = $request->input('entries');
        } else {
            return response()->json(['error' => 'Provide entries[], csv_text, or an uploaded CSV/JSON file.'], 422);
        }

        if (empty($rows)) {
            return response()->json(['error' => 'No valid INEC result rows were found to import.'], 422);
        }
        if (count($rows) > 300) {
            return response()->json(['error' => 'Maximum 300 rows per import batch. Please split larger files.'], 422);
        }

        $imported = 0;
        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $race, $metaMap, &$imported, &$updated, &$errors) {
            foreach ($rows as $idx => $raw) {
                $rowNum = $idx + 1;
                if (!is_array($raw)) {
                    $errors[] = "Row {$rowNum}: Invalid format.";
                    continue;
                }

                $level = strtoupper(trim((string) ($raw['level'] ?? 'PU')));
                if (!in_array($level, ['PU', 'WARD', 'LGA'], true)) {
                    $level = 'PU';
                }

                $lga = $this->normalizeLga((string) ($raw['lga'] ?? ''));
                if (!isset($metaMap[$lga])) {
                    $errors[] = "Row {$rowNum}: Invalid LGA '{$lga}' for " . ($race === self::RACE_OHANIVO_REPS ? 'OHANIVO (use Ohaozara, Onicha, or Ivo)' : 'Ebonyi State') . '.';
                    continue;
                }

                $ward = $level === 'LGA' ? null : (trim((string) ($raw['ward'] ?? '')) ?: null);
                $pu = $level === 'PU' ? (trim((string) ($raw['polling_unit'] ?? $raw['pu'] ?? '')) ?: null) : null;

                if ($level === 'WARD' && !$ward) {
                    $errors[] = "Row {$rowNum} ({$lga}): Ward name is required for WARD-level entries.";
                    continue;
                }
                if ($level === 'PU' && (!$ward || !$pu)) {
                    $errors[] = "Row {$rowNum} ({$lga}): Both Ward and Polling Unit are required for PU-level entries.";
                    continue;
                }

                $pdp = max(0, min(500000, (int) ($raw['pdp_votes'] ?? $raw['pdp'] ?? 0)));
                $apc = max(0, min(500000, (int) ($raw['apc_votes'] ?? $raw['apc'] ?? 0)));
                $third = max(0, min(500000, (int) ($raw['lp_votes'] ?? $raw['ndc_votes'] ?? $raw['third_votes'] ?? $raw['ndc'] ?? $raw['lp'] ?? 0)));
                $other = max(0, min(500000, (int) ($raw['other_votes'] ?? $raw['other'] ?? $raw['others'] ?? 0)));
                $accredited = max(0, min(1000000, (int) ($raw['total_accredited'] ?? $raw['accredited'] ?? 0)));
                $notes = mb_substr(trim((string) ($raw['notes'] ?? '')), 0, 600) ?: null;
                $sourceUrl = trim((string) ($raw['source_url'] ?? ''));
                if ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
                    $sourceUrl = null;
                }

                $exists = InecOfficialResult::where('election_race', $race)
                    ->where('level', $level)
                    ->where('lga', $lga)
                    ->where('ward', $ward)
                    ->where('polling_unit', $pu)
                    ->exists();

                InecOfficialResult::updateOrCreate(
                    [
                        'election_race' => $race,
                        'level'         => $level,
                        'lga'           => $lga,
                        'ward'          => $ward,
                        'polling_unit'  => $pu,
                    ],
                    [
                        'pdp_votes'        => $pdp,
                        'apc_votes'        => $apc,
                        'lp_votes'         => $third,
                        'other_votes'      => $other,
                        'total_accredited' => $accredited,
                        'source_url'       => $sourceUrl ?: null,
                        'notes'            => $notes,
                    ]
                );

                if ($exists) {
                    $updated++;
                } else {
                    $imported++;
                }
            }
        });

        $totalSaved = $imported + $updated;
        if ($totalSaved === 0 && !empty($errors)) {
            return response()->json([
                'success' => false,
                'error'   => $errors[0],
                'errors'  => array_slice($errors, 0, 15),
            ], 422);
        }

        return response()->json([
            'success'  => true,
            'imported' => $imported,
            'updated'  => $updated,
            'skipped'  => count($errors),
            'errors'   => array_slice($errors, 0, 15),
            'message'  => "Saved {$totalSaved} official INEC sheet(s) ({$imported} new, {$updated} updated)" . (count($errors) ? ' • ' . count($errors) . ' skipped.' : ' & ran live Variance Audit!'),
        ]);
    }

    private function parseJsonInecRows(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        if (isset($decoded['entries']) && is_array($decoded['entries'])) {
            return $decoded['entries'];
        }
        if (isset($decoded['results']) && is_array($decoded['results'])) {
            return $decoded['results'];
        }
        return array_is_list($decoded) ? $decoded : [$decoded];
    }

    private function parseCsvInecRows(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        if (count($lines) < 2) {
            return [];
        }
        $headers = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), str_getcsv($lines[0]));
        $out = [];
        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line);
            $row = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $row[$key] = $cols[$idx] ?? '';
                }
            }
            $out[] = $row;
        }
        return $out;
    }

    public static function lgaAliases(string $canonLga): array
    {
        $aliases = [$canonLga];
        if ($canonLga === 'Afikpo South (Edda)') {
            $aliases[] = 'Afikpo South';
        } elseif ($canonLga === 'Onicha') {
            $aliases[] = 'Onicha (Onicha Igboeze)';
        }
        return $aliases;
    }

    public static function normalizeWardKey(string $raw): string
    {
        $s = strtolower(trim($raw));
        $s = str_replace(['"', "'", '’', '‘'], '', $s);
        return preg_replace('/\s+/', ' ', $s) ?? $s;
    }

    private function resolveOfficialWardKey(array $officialTree, string $wardFilter): ?string
    {
        if (isset($officialTree[$wardFilter])) {
            return $wardFilter;
        }
        $target = self::normalizeWardKey($wardFilter);
        foreach (array_keys($officialTree) as $k) {
            if (self::normalizeWardKey((string) $k) === $target) {
                return (string) $k;
            }
        }
        return null;
    }

    public static function unverifyDuplicatePu(
        string $rawLga,
        string $ward,
        string $pollingUnit,
        ?int $excludeId = null,
        string $race = self::RACE_EBONYI_GOV
    ): void {
        $cleanLga = trim($rawLga);
        $low = strtolower($cleanLga);
        if (str_starts_with($low, 'afikpo south') || str_contains($low, 'edda')) {
            $canonLga = 'Afikpo South (Edda)';
        } elseif (str_starts_with($low, 'onicha')) {
            $canonLga = 'Onicha';
        } else {
            $canonLga = $cleanLga;
        }
        $aliases = self::lgaAliases($canonLga);
        $normWard = self::normalizeWardKey($ward);
        $normPu = strtolower(trim($pollingUnit));
        $puCode = '';
        if (preg_match('/(11\/\d{2}\/\d{2}\/\d{3})/', $pollingUnit, $m)) {
            $puCode = $m[1];
        }

        $candidates = ElectionResult::where('election_race', $race)
            ->where('is_verified', true)
            ->whereIn('lga', $aliases)
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get();

        $dupIds = [];
        foreach ($candidates as $c) {
            if ($puCode !== '' && str_contains((string) $c->polling_unit, $puCode)) {
                $dupIds[] = $c->id;
                continue;
            }
            if (self::normalizeWardKey((string) $c->ward) === $normWard && strtolower(trim((string) $c->polling_unit)) === $normPu) {
                $dupIds[] = $c->id;
            }
        }

        if (!empty($dupIds)) {
            ElectionResult::whereIn('id', $dupIds)->update(['is_verified' => false, 'verified_at' => null]);
        }
    }

    private function bustCaches(): void
    {
        Cache::forget(ElectionWarRoomController::PULSE_CACHE_KEY);
        Cache::put(
            ElectionWarRoomController::EC8A_CACHE_VER_KEY,
            ((int) Cache::get(ElectionWarRoomController::EC8A_CACHE_VER_KEY, 1)) + 1,
            86400
        );
    }
}
