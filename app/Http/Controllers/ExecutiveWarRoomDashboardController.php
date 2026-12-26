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

    public function __construct(private readonly Ec8aVisionReaderService $visionReader)
    {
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

    public function index()
    {
        if (session('admin_logged_in') !== true) {
            return redirect('/contacts-login');
        }

        return view('admin-war-room', [
            'lgas' => array_keys(self::LGA_META),
            'lgaMeta' => self::LGA_META,
            'totalOfficialPus' => 2946,
            'totalOfficialWards' => 171,
        ]);
    }

    public function liveState()
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $agentRows = Schema::hasTable('election_results')
            ? ElectionResult::orderByDesc('created_at')->get()
            : collect();

        $inecRows = Schema::hasTable('inec_official_results')
            ? InecOfficialResult::orderByDesc('updated_at')->get()
            : collect();

        $openSosCount = Schema::hasTable('election_incidents')
            ? ElectionIncident::whereIn('status', ['OPEN', 'DISPATCHED'])->count()
            : 0;

        // Build per-LGA structures
        $lgaAgent = [];
        $lgaInecByLevel = [];
        foreach (self::LGA_META as $lga => $meta) {
            $lgaAgent[$lga] = [
                'pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0,
                'verified_pus' => 0, 'pending_pus' => 0, 'wards_set' => [],
            ];
            $lgaInecByLevel[$lga] = ['LGA' => [], 'WARD' => [], 'PU' => []];
        }

        // Track verified PU keys to flag pending duplicates cleanly
        $verifiedPuKeys = [];
        $pendingQueue = [];

        foreach ($agentRows as $r) {
            $lga = $this->normalizeLga((string) $r->lga);
            if (!isset($lgaAgent[$lga])) {
                continue;
            }
            $puKey = strtolower($lga . '|' . trim((string) $r->ward) . '|' . trim((string) $r->polling_unit));
            if ($r->is_verified) {
                $lgaAgent[$lga]['pdp'] += (int) $r->pdp_votes;
                $lgaAgent[$lga]['apc'] += (int) $r->apc_votes;
                $lgaAgent[$lga]['lp'] += (int) $r->lp_votes;
                $lgaAgent[$lga]['other'] += (int) $r->other_votes;
                $lgaAgent[$lga]['total'] += (int) $r->pdp_votes + (int) $r->apc_votes + (int) $r->lp_votes + (int) $r->other_votes;
                $lgaAgent[$lga]['verified_pus']++;
                if (trim((string) $r->ward) !== '') {
                    $lgaAgent[$lga]['wards_set'][strtolower(trim((string) $r->ward))] = true;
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
                        'other_votes' => (int) $r->other_votes,
                        'notes' => $r->notes,
                        'pu_key' => $puKey,
                        'time_ago' => $r->created_at?->diffForHumans() ?? 'Just now',
                    ];
                }
            }
        }

        // Annotate pending duplicates cleanly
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

        // Assemble LGA comparison, Senatorial Zone momentum, and Constitutional 25% Spread
        $agentTotals = ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0, 'verified_pus' => 0, 'pending_pus' => 0, 'wards_reporting' => 0];
        $inecTotals = ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'total' => 0, 'lgas_reporting' => 0, 'entries_total' => $inecRows->count()];

        $zones = [
            'Ebonyi North'   => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
            'Ebonyi Central' => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
            'Ebonyi South'   => ['pdp' => 0, 'apc' => 0, 'lp' => 0, 'other' => 0, 'verified_pus' => 0, 'official_pus' => 0],
        ];

        $pdpLgas25 = [];
        $apcLgas25 = [];
        $inecPdpLgas25 = [];
        $lgaTable = [];
        $discrepancyAlerts = [];

        $projPdp = 0.0;
        $projApc = 0.0;
        $projLp = 0.0;
        $projOther = 0.0;

        foreach (self::LGA_META as $lga => $meta) {
            $a = $lgaAgent[$lga];
            $zoneName = $meta['zone'];
            $zones[$zoneName]['pdp'] += $a['pdp'];
            $zones[$zoneName]['apc'] += $a['apc'];
            $zones[$zoneName]['lp'] += $a['lp'];
            $zones[$zoneName]['other'] += $a['other'];
            $zones[$zoneName]['verified_pus'] += $a['verified_pus'];
            $zones[$zoneName]['official_pus'] += $meta['pus'];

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
            if ($a['total'] > 0 && $aPdpPct >= 25.0) {
                $pdpLgas25[] = $lga;
            }
            if ($a['total'] > 0 && $aApcPct >= 25.0) {
                $apcLgas25[] = $lga;
            }

            // Per-LGA mathematical projection from verified average votes per PU
            if ($a['verified_pus'] > 0) {
                $scale = $meta['pus'] / $a['verified_pus'];
                $projPdp += $a['pdp'] * $scale;
                $projApc += $a['apc'] * $scale;
                $projLp += $a['lp'] * $scale;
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
            $totalDiff = $iCount > 0 ? ($iTotal - $a['total']) : 0;
            $hasAlert = ($iCount > 0 && $a['verified_pus'] > 0 && ($pdpDiff !== 0 || $apcDiff !== 0 || $totalDiff !== 0));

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
                    'total_diff' => $totalDiff,
                    'agent_verified_pus' => $a['verified_pus'],
                    'official_pus' => $meta['pus'],
                    'is_partial_agent' => ($a['verified_pus'] < $meta['pus']),
                ];
            }

            $lgaTable[] = [
                'lga' => $lga,
                'zone' => $zoneName,
                'official_wards' => $meta['wards'],
                'official_pus' => $meta['pus'],
                'agent' => [
                    'pdp' => $a['pdp'],
                    'apc' => $a['apc'],
                    'lp' => $a['lp'],
                    'other' => $a['other'],
                    'total' => $a['total'],
                    'verified_pus' => $a['verified_pus'],
                    'pending_pus' => $a['pending_pus'],
                    'wards_reporting' => count($a['wards_set']),
                    'coverage_pct' => round(($a['verified_pus'] / $meta['pus']) * 100, 1),
                    'pdp_pct' => $aPdpPct,
                    'apc_pct' => $aApcPct,
                    'has_25pct' => ($a['total'] > 0 && $aPdpPct >= 25.0),
                ],
                'inec' => [
                    'level' => $inecSourceLevel,
                    'entries_count' => $iCount,
                    'pdp' => $iPdp,
                    'apc' => $iApc,
                    'lp' => $iLp,
                    'other' => $iOther,
                    'total' => $iTotal,
                    'pdp_pct' => $iTotal > 0 ? round(($iPdp / $iTotal) * 100, 1) : 0.0,
                ],
                'discrepancy' => [
                    'has_alert' => $hasAlert,
                    'pdp_diff' => $pdpDiff,
                    'apc_diff' => $apcDiff,
                    'total_diff' => $totalDiff,
                ],
            ];
        }

        // Compute Mathematical Projection & Win-Condition Banner
        $coveragePct = round(($agentTotals['verified_pus'] / 2946) * 100, 2);
        $leadVotes = $agentTotals['pdp'] - $agentTotals['apc'];
        $pdpShare = $agentTotals['total'] > 0 ? round(($agentTotals['pdp'] / $agentTotals['total']) * 100, 2) : 0.0;
        $apcShare = $agentTotals['total'] > 0 ? round(($agentTotals['apc'] / $agentTotals['total']) * 100, 2) : 0.0;
        $lpShare = $agentTotals['total'] > 0 ? round(($agentTotals['lp'] / $agentTotals['total']) * 100, 2) : 0.0;

        $projTotal = $projPdp + $projApc + $projLp + $projOther;
        $projMargin = (int) round($projPdp - $projApc);

        if ($agentTotals['verified_pus'] === 0) {
            $statusCode = 'AWAITING_RETURNS';
            $statusLabel = 'Awaiting First Verified Polling Unit Returns';
            $statusNote = 'Upload or verify Form EC8A sheets as polls close to activate live Ebonyi projections.';
        } elseif ($coveragePct >= 55.0 && $leadVotes > 0 && count($pdpLgas25) >= 9 && $pdpShare >= ($apcShare + 5.0)) {
            $statusCode = 'PROJECTED_PDP_VICTORY';
            $statusLabel = 'PROJECTED PDP VICTORY — DR. IFEANYI CHUKWUMA ODII';
            $statusNote = 'Internal Parallel Collation Projection: Constitutional 25% spread met in ' . count($pdpLgas25) . '/13 LGAs (9 required) with strong statewide margin. Subject to Official INEC Declaration.';
        } elseif ($coveragePct < 15.0) {
            $statusCode = 'TOO_EARLY';
            $statusLabel = $leadVotes >= 0 ? 'Early Returns — PDP Ahead (Too Early to Project)' : 'Early Returns — Monitoring Incoming PUs';
            $statusNote = "Early trend from {$agentTotals['verified_pus']} of 2,946 official Polling Units ({$coveragePct}%). Need ≥15% statewide sample for reliable trajectory.";
        } elseif ($leadVotes > 0) {
            $statusCode = 'PDP_LEADING';
            $statusLabel = 'PDP Leading Statewide — Tracking Toward Win Threshold';
            $statusNote = 'PDP meets 25% spread in ' . count($pdpLgas25) . '/9 required LGAs. Continue verifying pending Form EC8A sheets.';
        } elseif ($leadVotes === 0) {
            $statusCode = 'TIGHT_RACE';
            $statusLabel = 'Dead Heat — Mobilize Remaining Polling Units';
            $statusNote = 'Every verified Form EC8A sheet matters right now.';
        } else {
            $statusCode = 'OPPOSITION_LEADING';
            $statusLabel = 'Trailing in Reported PUs — Focus on Silent Stronghold Wards';
            $statusNote = 'Check unreported stronghold LGAs/Wards below and verify pending agent sheets immediately.';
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
            'other_votes' => $ir->other_votes,
            'source_url' => $ir->source_url,
            'sheet_image_path' => $ir->sheet_image_path,
            'notes' => $ir->notes,
            'updated_at' => $ir->updated_at?->diffForHumans() ?? 'Just now',
        ])->values();

        return response()->json([
            'status' => 'ok',
            'synced_at' => now('Africa/Lagos')->format('h:i:s A') . ' WAT',
            'agent_totals' => array_merge($agentTotals, [
                'total_official_pus' => 2946,
                'total_official_wards' => 171,
                'coverage_pct' => $coveragePct,
                'pdp_share' => $pdpShare,
                'apc_share' => $apcShare,
                'lp_share' => $lpShare,
                'lead_votes' => $leadVotes,
            ]),
            'inec_totals' => array_merge($inecTotals, [
                'pdp_share' => $inecTotals['total'] > 0 ? round(($inecTotals['pdp'] / $inecTotals['total']) * 100, 2) : 0.0,
                'apc_share' => $inecTotals['total'] > 0 ? round(($inecTotals['apc'] / $inecTotals['total']) * 100, 2) : 0.0,
                'pdp_lgas_25pct' => $inecPdpLgas25,
            ]),
            'spread' => [
                'required_lgas' => 9,
                'total_lgas' => 13,
                'pdp_lgas_25pct' => $pdpLgas25,
                'pdp_count' => count($pdpLgas25),
                'apc_count' => count($apcLgas25),
            ],
            'projection' => [
                'code' => $statusCode,
                'label' => $statusLabel,
                'note' => $statusNote,
                'projected_pdp' => (int) round($projPdp),
                'projected_apc' => (int) round($projApc),
                'projected_lp' => (int) round($projLp),
                'projected_total' => (int) round($projTotal),
                'projected_margin' => $projMargin,
                'disclaimer' => 'Internal Parallel Collation Projection — Only INEC State Returning Officer legally declares the winner (Electoral Act 2022).',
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
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $lga = $this->normalizeLga((string) $request->query('lga', ''));
        $wardFilter = trim((string) $request->query('ward', ''));

        if (!isset(self::LGA_META[$lga])) {
            return response()->json(['error' => 'Invalid Ebonyi LGA selected.'], 422);
        }

        $slug = self::LGA_META[$lga]['slug'];
        $jsonPath = public_path("data/pu/{$slug}.json");
        $officialTree = file_exists($jsonPath)
            ? (json_decode((string) file_get_contents($jsonPath), true) ?: [])
            : [];

        $lgaAliases = self::lgaAliases($lga);

        $agentRows = Schema::hasTable('election_results')
            ? ElectionResult::whereIn('lga', $lgaAliases)->orderByDesc('is_verified')->orderByDesc('created_at')->get()
            : collect();

        $inecRows = Schema::hasTable('inec_official_results')
            ? InecOfficialResult::whereIn('lga', $lgaAliases)->get()
            : collect();

        // LEVEL 3: Polling Units inside a specific Ward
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
                        'other' => (int) $agentRec->other_votes,
                        'submitter' => $agentRec->submitter_name,
                        'sheet_image_path' => $agentRec->sheet_image_path,
                    ] : null,
                    'inec' => $inecRec ? [
                        'id' => $inecRec->id,
                        'pdp' => (int) $inecRec->pdp_votes,
                        'apc' => (int) $inecRec->apc_votes,
                        'lp' => (int) $inecRec->lp_votes,
                        'other' => (int) $inecRec->other_votes,
                        'sheet_image_path' => $inecRec->sheet_image_path,
                    ] : null,
                    'has_discrepancy' => ($agentRec && $agentRec->is_verified && $inecRec && ($diffPdp !== 0 || (int) $inecRec->apc_votes !== (int) $agentRec->apc_votes)),
                    'pdp_diff' => $diffPdp,
                ];
            }

            // Include any custom/unmatched agent PU submissions in this ward so zero data is hidden
            foreach ($agentRows as $r) {
                if (isset($matchedKeys[$r->id]) || self::normalizeWardKey((string) $r->ward) !== $wardNorm) {
                    continue;
                }
                $puItems[] = [
                    'code' => 'CUSTOM',
                    'pu_num' => '---',
                    'name' => $r->polling_unit,
                    'full_label' => $r->polling_unit,
                    'status' => $r->is_verified ? 'VERIFIED' : 'PENDING',
                    'agent' => [
                        'id' => $r->id,
                        'pdp' => (int) $r->pdp_votes,
                        'apc' => (int) $r->apc_votes,
                        'lp' => (int) $r->lp_votes,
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
                'lga' => $lga,
                'ward' => $wardCanon,
                'total_official_pus' => count($officialPus),
                'items' => $puItems,
            ]);
        }

        // LEVEL 2: Wards inside the selected LGA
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

        // Prevent WARD + PU double-counting: prioritize official WARD total over PU sum per ward!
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
            'lga' => $lga,
            'official_wards' => count($officialTree),
            'items' => array_values($wardStats),
        ]);
    }

    public function verifyAgentSheet(Request $request, int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'pdp_votes' => 'nullable|integer|min:0|max:50000',
            'apc_votes' => 'nullable|integer|min:0|max:50000',
            'lp_votes' => 'nullable|integer|min:0|max:50000',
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
            if (array_key_exists('lp_votes', $validated) && $validated['lp_votes'] !== null) {
                $row->lp_votes = (int) $validated['lp_votes'];
            }
            if (array_key_exists('other_votes', $validated) && $validated['other_votes'] !== null) {
                $row->other_votes = (int) $validated['other_votes'];
            }

            // Enforce strict single-verified-sheet per (lga, ward, polling_unit or PU code) to prevent double-counting!
            self::unverifyDuplicatePu((string) $row->lga, (string) $row->ward, (string) $row->polling_unit, $row->id);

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
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'lga' => 'required|string|max:80',
            'ward' => 'required|string|min:1|max:120',
            'polling_unit' => 'required|string|min:2|max:160',
            'pdp_votes' => 'required|integer|min:0|max:50000',
            'apc_votes' => 'required|integer|min:0|max:50000',
            'lp_votes' => 'nullable|integer|min:0|max:50000',
            'other_votes' => 'nullable|integer|min:0|max:50000',
            'total_accredited' => 'nullable|integer|min:0|max:100000',
            'submitter_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:600',
            'sheet_image' => 'nullable|image|max:10240',
        ]);

        $lga = $this->normalizeLga($validated['lga']);
        if (!isset(self::LGA_META[$lga])) {
            return response()->json(['error' => 'Please select one of the 13 official Ebonyi State LGAs.'], 422);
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

        $record = DB::transaction(function () use ($lga, $validated, $sheetPath) {
            // Unverify any prior sheet for this exact PU (or PU code) so votes are NEVER double-counted
            self::unverifyDuplicatePu($lga, trim($validated['ward']), trim($validated['polling_unit']));

            return ElectionResult::create([
                'submitter_name' => trim((string) ($validated['submitter_name'] ?? 'Situation Room Desk')),
                'lga' => $lga,
                'ward' => trim($validated['ward']),
                'polling_unit' => trim($validated['polling_unit']),
                'sheet_image_path' => $sheetPath,
                'pdp_votes' => (int) $validated['pdp_votes'],
                'apc_votes' => (int) $validated['apc_votes'],
                'lp_votes' => (int) ($validated['lp_votes'] ?? 0),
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

    public function storeInecResult(Request $request)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'level' => 'required|string|in:PU,WARD,LGA',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:120',
            'polling_unit' => 'nullable|string|max:160',
            'pdp_votes' => 'required|integer|min:0|max:500000',
            'apc_votes' => 'required|integer|min:0|max:500000',
            'lp_votes' => 'nullable|integer|min:0|max:500000',
            'other_votes' => 'nullable|integer|min:0|max:500000',
            'total_accredited' => 'nullable|integer|min:0|max:1000000',
            'source_url' => 'nullable|url|max:255',
            'notes' => 'nullable|string|max:600',
            'sheet_image' => 'nullable|image|max:10240',
        ]);

        $level = strtoupper($validated['level']);
        $lga = $this->normalizeLga($validated['lga']);
        if (!isset(self::LGA_META[$lga])) {
            return response()->json(['error' => 'Please select one of the 13 official Ebonyi State LGAs.'], 422);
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

        $existing = InecOfficialResult::where('level', $level)
            ->where('lga', $lga)
            ->where('ward', $ward)
            ->where('polling_unit', $pu)
            ->first();

        $oldSheetPath = ($uploadedSheetPath !== null && $existing && $existing->sheet_image_path)
            ? $existing->sheet_image_path
            : null;

        $updatePayload = [
            'pdp_votes' => (int) $validated['pdp_votes'],
            'apc_votes' => (int) $validated['apc_votes'],
            'lp_votes' => (int) ($validated['lp_votes'] ?? 0),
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
        if (session('admin_logged_in') !== true) {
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
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $binary = null;
        $mime = 'image/jpeg';

        if ($request->hasFile('image')) {
            $request->validate(['image' => 'required|image|max:10240']);
            $file = $request->file('image');
            $binary = (string) file_get_contents($file->getRealPath());
            $mime = (string) ($file->getMimeType() ?: 'image/jpeg');
        } else {
            $rawPath = trim((string) $request->input('sheet_image_path', ''));
            if (!preg_match('#^/uploads/community/img_[a-f0-9-]+\.(jpg|jpeg|png|webp|gif)$#i', $rawPath)) {
                return response()->json(['error' => 'Please upload a Form EC8A image or select a valid agent sheet.'], 422);
            }
            $abs = public_path(ltrim($rawPath, '/'));
            if (!file_exists($abs)) {
                return response()->json(['error' => 'Sheet image file was not found on disk.'], 404);
            }
            $binary = (string) file_get_contents($abs);
            $mime = (string) (mime_content_type($abs) ?: 'image/jpeg');
        }

        if ($binary === '') {
            return response()->json(['error' => 'Uploaded image file is empty.'], 422);
        }

        $scan = $this->visionReader->scanImageBytes($binary, $mime);
        return response()->json($scan, $scan['success'] ? 200 : 502);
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

    /**
     * Authoritative single-verified-PU guard used across ALL verification & direct entry paths
     * so no Polling Unit can ever be double-counted even across LGA aliases or alternate labels.
     */
    public static function unverifyDuplicatePu(string $rawLga, string $ward, string $pollingUnit, ?int $excludeId = null): void
    {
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

        $candidates = ElectionResult::where('is_verified', true)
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
