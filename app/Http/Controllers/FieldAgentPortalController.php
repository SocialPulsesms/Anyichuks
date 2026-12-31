<?php

namespace App\Http\Controllers;

use App\Models\AgentFieldReport;
use App\Models\AgentLocationPing;
use App\Models\CommunityPost;
use App\Models\ElectionIncident;
use App\Models\ElectionResult;
use App\Models\FieldAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FieldAgentPortalController extends Controller
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const VIDEO_MIMES = [
        'video/mp4'        => 'mp4',
        'video/x-m4v'      => 'mp4',
        'video/webm'       => 'webm',
        'video/quicktime'  => 'mov',
        'video/3gpp'       => '3gp',
    ];

    private const FILE_MIMES = [
        'application/pdf'                                                     => 'pdf',
        'application/msword'                                                  => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel'                                            => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'   => 'xlsx',
        'text/plain'                                                          => 'txt',
        'text/csv'                                                            => 'csv',
        'audio/mpeg'                                                          => 'mp3',
        'audio/mp4'                                                           => 'm4a',
        'audio/x-m4a'                                                         => 'm4a',
        'audio/ogg'                                                           => 'ogg',
        'application/ogg'                                                     => 'ogg',
        'audio/wav'                                                           => 'wav',
        'audio/x-wav'                                                         => 'wav',
        'audio/webm'                                                          => 'webm',
    ];

    private const MAX_IMAGE_BYTES = 15 * 1024 * 1024; // 15 MB
    private const MAX_VIDEO_BYTES = 60 * 1024 * 1024; // 60 MB
    private const MAX_FILE_BYTES  = 20 * 1024 * 1024; // 20 MB

    /**
     * Strictly validate safe document/audio extensions using magic-byte MIME detection.
     * Generic ZIP archives are rejected unless confirmed to be real DOCX or XLSX packages.
     */
    private function detectSafeDocumentExt(string $filePath, string $detectedMime): ?string
    {
        $cleanMime = strtolower(trim(explode(';', $detectedMime)[0]));
        if (isset(self::FILE_MIMES[$cleanMime])) {
            return self::FILE_MIMES[$cleanMime];
        }
        if ($cleanMime === 'application/zip' && class_exists(\ZipArchive::class) && is_file($filePath)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath, \ZipArchive::RDONLY) === true) {
                $isDocx = $zip->locateName('word/document.xml') !== false;
                $isXlsx = $zip->locateName('xl/workbook.xml') !== false;
                $zip->close();
                if ($isDocx) {
                    return 'docx';
                }
                if ($isXlsx) {
                    return 'xlsx';
                }
            }
        }
        return null;
    }

    private const ALLOWED_CATEGORIES = [
        'ACCREDITATION',
        'VOTING',
        'COUNTING',
        'INCIDENT',
        'VICTORY',
        'GENERAL',
    ];

    private const ALLOWED_SEVERITIES = ['NORMAL', 'HIGH', 'CRITICAL'];
    public const REMEMBER_COOKIE_NAME = 'anyichuks_agent_remember';
    private const REMEMBER_COOKIE_MINUTES = 60 * 24 * 90; // 90 days persistent login

    private static function queueRememberCookie(int $agentId, string $rawToken, ?Request $request = null): void
    {
        $req = $request ?? request();
        $secure = $req ? ($req->isSecure() || str_starts_with((string) config('app.url'), 'https://')) : true;
        if (app()->runningUnitTests()) {
            $secure = false;
        }
        Cookie::queue(
            Cookie::make(
                self::REMEMBER_COOKIE_NAME,
                $agentId . '|' . $rawToken,
                self::REMEMBER_COOKIE_MINUTES,
                '/',
                null,
                $secure,
                true,  // HttpOnly
                false,
                'lax'
            )
        );
    }

    /**
     * Resolve the currently authenticated & ACTIVE field agent via ANY of:
     *   1) Native Android/iOS app `Authorization: Bearer <token>` header, OR
     *   2) Active Web Browser Session (`field_agent_id`), OR
     *   3) Persistent 90-day HttpOnly Remember Cookie (`anyichuks_agent_remember`)
     *      — automatically rehydrating the browser session across restarts/timeouts.
     * Immediately revokes session & cookie if the agent has been suspended, deleted, or signed out.
     */
    public static function resolveActiveAgent(?Request $request = null): ?FieldAgent
    {
        if (!Schema::hasTable('field_agents')) {
            return null;
        }

        // 1. Check Bearer token from Native Android / iOS Agent App first
        $req = $request ?? request();
        $authHeader = $req ? trim((string) $req->header('Authorization', '')) : '';
        if (stripos($authHeader, 'Bearer ') === 0) {
            $rawToken = trim(substr($authHeader, 7));
            if (strlen($rawToken) >= 24 && Schema::hasColumn('field_agents', 'api_token_hash')) {
                $hash = hash('sha256', $rawToken);
                $agent = FieldAgent::where('api_token_hash', $hash)->first();
                if ($agent && $agent->is_active) {
                    return $agent;
                }
                return null;
            }
        }

        // 2. Check active Web Browser Session
        $agentId = session('field_agent_id');
        if ($agentId) {
            $agent = FieldAgent::find($agentId);
            if ($agent && $agent->is_active) {
                return $agent;
            }
            session()->forget(['field_agent_id', 'field_agent_race_hint']);
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return null;
        }

        // 3. Persistent 90-day HttpOnly Remember Cookie auto-rehydration
        $cookieVal = $req ? (string) $req->cookie(self::REMEMBER_COOKIE_NAME, '') : '';
        if ($cookieVal !== '' && str_contains($cookieVal, '|') && Schema::hasColumn('field_agents', 'remember_token_hash')) {
            [$idPart, $rawToken] = explode('|', $cookieVal, 2);
            if (ctype_digit($idPart) && strlen($rawToken) >= 48) {
                $agent = FieldAgent::find((int) $idPart);
                if (
                    $agent
                    && $agent->is_active
                    && is_string($agent->remember_token_hash)
                    && $agent->remember_token_hash !== ''
                    && hash_equals($agent->remember_token_hash, hash('sha256', $rawToken))
                ) {
                    session(['field_agent_id' => $agent->id]);
                    // Slide the 90-day persistent cookie forward so active agents never expire
                    self::queueRememberCookie($agent->id, $rawToken, $req);
                    return $agent;
                }
            }
            // Invalid, revoked, or suspended persistent cookie -> purge immediately
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
        }

        return null;
    }

    private function isAdminOrWarRoom(): bool
    {
        return session('admin_logged_in') === true || session('war_room_logged_in') === true;
    }

    private function normalizeLga(string $raw): string
    {
        $clean = trim($raw);
        if (isset(ExecutiveWarRoomDashboardController::LGA_META[$clean])) {
            return $clean;
        }
        $low = strtolower($clean);
        if (str_starts_with($low, 'afikpo south') || str_contains($low, 'edda')) {
            return 'Afikpo South (Edda)';
        }
        if (str_starts_with($low, 'onicha')) {
            return 'Onicha';
        }
        foreach (array_keys(ExecutiveWarRoomDashboardController::LGA_META) as $k) {
            if (strtolower($k) === $low) {
                return $k;
            }
        }
        return $clean;
    }

    private function sanitizeRace(?string $raw): string
    {
        $clean = strtoupper(trim((string) $raw));
        return $clean === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            ? ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            : ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV;
    }

    // =========================================================================
    // AGENT AUTHENTICATION (PHONE + 6-DIGIT PIN)
    // =========================================================================

    public function showLogin(Request $request)
    {
        $raceHint = strtoupper(trim((string) $request->query('race', '')));
        if (in_array($raceHint, [ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS, ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV], true)) {
            session(['field_agent_race_hint' => $raceHint]);
        }

        if (self::resolveActiveAgent()) {
            return redirect('/agent-portal');
        }

        return view('agent-login', [
            'raceHint' => session('field_agent_race_hint', ''),
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:7|max:40',
            'pin'   => 'required|string|regex:/^\d{6}$/',
        ]);

        if (!Schema::hasTable('field_agents')) {
            return response()->json(['success' => false, 'error' => 'Agent portal is initializing. Please retry shortly.'], 503);
        }

        $normalized = FieldAgent::normalizePhone($validated['phone']);
        $agent = FieldAgent::where('phone_normalized', $normalized)->first();

        if (!$agent || !Hash::check($validated['pin'], $agent->pin_hash)) {
            return response()->json([
                'success' => false,
                'error'   => 'Invalid phone number or 6-digit Agent PIN. Please check your WhatsApp accreditation details.',
            ], 422);
        }

        if (!$agent->is_active) {
            return response()->json([
                'success' => false,
                'error'   => 'Your Field Agent access has been suspended by the Situation Room Admin.',
            ], 403);
        }

        $raceParam = strtoupper(trim((string) $request->input('race', (string) session('field_agent_race_hint', ''))));
        $validRaceParam = in_array($raceParam, [
            ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS,
            ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV,
        ], true) ? $raceParam : '';

        $request->session()->regenerate();
        session(['field_agent_id' => $agent->id]);
        if ($validRaceParam !== '') {
            session(['field_agent_race_hint' => $validRaceParam]);
        }
        $updates = [
            'last_login_at' => now(),
            'last_seen_at'  => now(),
        ];
        if (Schema::hasColumn('field_agents', 'remember_token_hash')) {
            $rawRemember = bin2hex(random_bytes(32));
            $updates['remember_token_hash'] = hash('sha256', $rawRemember);
            self::queueRememberCookie($agent->id, $rawRemember, $request);
        }
        $agent->forceFill($updates)->save();

        return response()->json([
            'success'  => true,
            'redirect' => $validRaceParam !== '' ? '/agent-portal?race=' . $validRaceParam : '/agent-portal',
            'agent'    => [
                'agent_code'    => $agent->agent_code,
                'name'          => $agent->name,
                'allowed_races' => $agent->allowed_races,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $agent = self::resolveActiveAgent($request);
        if ($agent && Schema::hasColumn('field_agents', 'remember_token_hash')) {
            $agent->remember_token_hash = null;
            $agent->save();
        }
        session()->forget(['field_agent_id', 'field_agent_race_hint']);
        $request->session()->regenerateToken();
        Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
        return redirect('/agent-login');
    }

    // =========================================================================
    // SECURED DUAL-RACE AGENT PORTAL WORKSPACE (IGBOKE + ANYICHUKS)
    // =========================================================================

    public function portal(Request $request)
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return redirect('/agent-login');
        }
        if (Schema::hasColumn('field_agents', 'last_seen_at')) {
            $agent->forceFill(['last_seen_at' => now()])->save();
        }

        $defaultRace = ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS;
        $hint = strtoupper(trim((string) $request->query('race', (string) session('field_agent_race_hint', ''))));
        if ($hint === ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV && $agent->canAccessRace(ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV)) {
            $defaultRace = ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV;
        } elseif ($hint === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS && $agent->canAccessRace(ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS)) {
            $defaultRace = ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS;
        } elseif (!$agent->canAccessRace(ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS)) {
            $defaultRace = ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV;
        }

        return view('agent-portal', [
            'agent'        => $agent,
            'defaultRace'  => $defaultRace,
            'allLgas'      => array_keys(ExecutiveWarRoomDashboardController::LGA_META),
            'ohanivoLgas'  => array_keys(ExecutiveWarRoomDashboardController::OHANIVO_LGA_META),
            'canOhanivo'   => $agent->canAccessRace(ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS),
            'canEbonyiGov' => $agent->canAccessRace(ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV),
        ]);
    }

    public function csrfToken()
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return response()->json(['active' => false, 'error' => 'Session expired or suspended.'], 401);
        }

        return response()->json([
            'active'     => true,
            'csrf_token' => csrf_token(),
            'agent_code' => $agent->agent_code,
        ]);
    }

    // =========================================================================
    // AUTHENTICATED AGENT FORM EC8A UPLOAD (IGBOKE & ANYICHUKS)
    // =========================================================================

    public function storeEc8a(Request $request)
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return response()->json(['error' => 'Session expired or suspended. Please log in again.'], 401);
        }

        $validated = $request->validate([
            'election_race'        => 'required|string|in:OHANIVO_REPS,EBONYI_GOV',
            'lga'                  => 'required|string|max:80',
            'ward'                 => 'required|string|min:1|max:120',
            'polling_unit'         => 'required|string|min:2|max:160',
            'pdp_votes'            => 'required|integer|min:0|max:50000',
            'apc_votes'            => 'required|integer|min:0|max:50000',
            'third_votes'          => 'nullable|integer|min:0|max:50000',
            'other_votes'          => 'nullable|integer|min:0|max:50000',
            'total_accredited'     => 'nullable|integer|min:0|max:100000',
            'notes'                => 'nullable|string|max:600',
            'sheet_image'          => 'required|file|max:15360',
            'client_submission_id' => 'nullable|string|regex:/^[a-zA-Z0-9_-]{8,64}$/',
        ]);

        // Offline Auto-Sync idempotency guard: prevent duplicate EC8A sheets on flaky 2G/3G retries
        $clientSubId = trim((string) ($validated['client_submission_id'] ?? ''));
        $idemCacheKey = $clientSubId !== '' ? 'agent_ec8a_idem_' . $agent->id . '_' . $clientSubId : null;
        if ($idemCacheKey !== null) {
            $existingId = Cache::get($idemCacheKey);
            if ($existingId && ($existing = ElectionResult::find($existingId))) {
                return response()->json([
                    'success'   => true,
                    'duplicate' => true,
                    'message'   => 'Already delivered to the War Room (duplicate retry prevented).',
                    'result'    => [
                        'id'               => $existing->id,
                        'election_race'    => $existing->election_race,
                        'lga'              => $existing->lga,
                        'ward'             => $existing->ward,
                        'polling_unit'     => $existing->polling_unit,
                        'sheet_image_path' => $existing->sheet_image_path,
                        'pdp_votes'        => $existing->pdp_votes,
                        'apc_votes'        => $existing->apc_votes,
                        'third_votes'      => $existing->lp_votes,
                        'is_verified'      => (bool) $existing->is_verified,
                    ],
                ], 200);
            }
        }

        $race = $this->sanitizeRace($validated['election_race']);
        if (!$agent->canAccessRace($race)) {
            return response()->json(['error' => 'Your agent accreditation is not assigned to this election race.'], 403);
        }

        $lga = $this->normalizeLga($validated['lga']);
        $allowedMeta = $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            ? ExecutiveWarRoomDashboardController::OHANIVO_LGA_META
            : ExecutiveWarRoomDashboardController::LGA_META;

        if (!isset($allowedMeta[$lga])) {
            return response()->json([
                'error' => $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
                    ? 'For Ohanivo Election (Igboke), please choose Ohaozara, Onicha, or Ivo.'
                    : 'Please select a valid Ebonyi State LGA.',
            ], 422);
        }

        // Strict magic-byte image inspection (never trust filename extension alone)
        $file = $request->file('sheet_image');
        $tmpPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $tmpPath ? (string) $finfo->file($tmpPath) : '';
        if (!isset(self::IMAGE_MIMES[$detectedMime])) {
            return response()->json(['error' => 'Invalid Form EC8A image. Please upload a clear JPG, PNG, or WebP photo.'], 422);
        }

        $ext = self::IMAGE_MIMES[$detectedMime];
        $dir = public_path('uploads/community');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'img_' . Str::uuid() . '.' . $ext;
        $file->move($dir, $filename);
        $sheetPath = '/uploads/community/' . $filename;

        $result = ElectionResult::create([
            'election_race'    => $race,
            'field_agent_id'   => $agent->id,
            'submitter_name'   => $agent->name . ' (' . $agent->agent_code . ')',
            'submitter_phone'  => $agent->phone,
            'lga'              => $lga,
            'ward'             => trim($validated['ward']),
            'polling_unit'     => trim($validated['polling_unit']),
            'sheet_image_path' => $sheetPath,
            'pdp_votes'        => (int) $validated['pdp_votes'],
            'apc_votes'        => (int) $validated['apc_votes'],
            'lp_votes'         => (int) ($validated['third_votes'] ?? 0), // LP for Ebonyi Gov, NDC for Ohanivo
            'other_votes'      => (int) ($validated['other_votes'] ?? 0),
            'total_accredited' => (int) ($validated['total_accredited'] ?? 0),
            'notes'            => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            'is_verified'      => false, // Always verified by Situation Room Desk before counting in totals
            'verified_at'      => null,
            'ip_hash'          => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
        ]);

        if ($idemCacheKey !== null) {
            Cache::put($idemCacheKey, $result->id, now()->addHours(24));
        }

        ElectionWarRoomController::bumpEc8aCache();

        $raceLabel = $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            ? 'Ohanivo War Room (Engr. Felix Igboke)'
            : 'Ebonyi Governorship War Room (Dr. Ifeanyi Odii)';

        return response()->json([
            'success' => true,
            'message' => "Form EC8A sheet received and routed securely to {$raceLabel} for confirmation.",
            'result'  => [
                'id'               => $result->id,
                'election_race'    => $result->election_race,
                'lga'              => $result->lga,
                'ward'             => $result->ward,
                'polling_unit'     => $result->polling_unit,
                'sheet_image_path' => $result->sheet_image_path,
                'pdp_votes'        => $result->pdp_votes,
                'apc_votes'        => $result->apc_votes,
                'third_votes'      => $result->lp_votes,
                'is_verified'      => false,
            ],
        ], 201);
    }

    // =========================================================================
    // AUTHENTICATED AGENT CHUNKED VIDEO / PHOTO UPLOADER (3G/4G SAFE)
    // =========================================================================

    public function uploadMediaChunk(Request $request)
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return response()->json(['error' => 'Session expired or suspended. Please log in again.'], 401);
        }

        // Opportunistically garbage-collect abandoned village chunk folders older than 48 hours (at most once/hour)
        if (!app()->runningUnitTests() && Cache::add('agent_chunks_gc_lock', 1, 3600)) {
            $chunksRoot = storage_path('app/agent_chunks');
            if (is_dir($chunksRoot)) {
                $cutoff = time() - 172800; // 48 hours
                foreach (glob($chunksRoot . '/a*', GLOB_ONLYDIR) ?: [] as $dir) {
                    $mtime = @filemtime($dir);
                    if ($mtime !== false && $mtime < $cutoff) {
                        $this->cleanupDir($dir);
                    }
                }
            }
        }

        $validated = $request->validate([
            'upload_id'    => 'required|string|regex:/^[a-zA-Z0-9_-]{8,64}$/',
            'chunk_index'  => 'required|integer|min:0|max:200',
            'total_chunks' => 'required|integer|min:1|max:200',
            'media_kind'   => 'required|string|in:image,video,file',
            'chunk'        => 'required|file|max:2560', // max ~2.5MB per chunk
        ]);

        $uploadId = $validated['upload_id'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $mediaKind = $validated['media_kind'];

        if ($chunkIndex >= $totalChunks) {
            return response()->json(['error' => 'Invalid chunk index.'], 422);
        }

        // Scope temp folder strictly to this agent's ID so agents can never collide or tamper with each other's chunks
        $tmpDir = storage_path('app/agent_chunks/a' . $agent->id . '_' . $uploadId);
        if ($chunkIndex === 0 && is_dir($tmpDir)) {
            $this->cleanupDir($tmpDir);
        }
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $request->file('chunk')->move($tmpDir, sprintf('part_%04d', $chunkIndex));

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'success'  => true,
                'complete' => false,
                'received' => $chunkIndex + 1,
            ]);
        }

        // Assemble final file cleanly and enforce strict size + magic-byte MIME verification
        $maxBytes = $mediaKind === 'video'
            ? self::MAX_VIDEO_BYTES
            : ($mediaKind === 'file' ? self::MAX_FILE_BYTES : self::MAX_IMAGE_BYTES);
        $assembledTmp = $tmpDir . '/assembled.bin';
        $out = fopen($assembledTmp, 'wb');
        if (!$out) {
            return response()->json(['error' => 'Could not assemble media upload.'], 500);
        }

        $totalSize = 0;
        for ($i = 0; $i < $totalChunks; $i++) {
            $partPath = $tmpDir . '/' . sprintf('part_%04d', $i);
            if (!is_file($partPath)) {
                fclose($out);
                $this->cleanupDir($tmpDir);
                return response()->json([
                    'error'          => 'Missing upload chunk #' . $i . '. Restarting cleanly.',
                    'reset_required' => true,
                ], 409);
            }
            $totalSize += filesize($partPath);
            if ($totalSize > $maxBytes) {
                fclose($out);
                $this->cleanupDir($tmpDir);
                return response()->json([
                    'error' => $mediaKind === 'video'
                        ? 'Video exceeds the 60 MB maximum limit.'
                        : ($mediaKind === 'file'
                            ? 'File exceeds the 20 MB maximum limit.'
                            : 'Photo exceeds the 15 MB maximum limit.'),
                ], 422);
            }
            $in = fopen($partPath, 'rb');
            if ($in) {
                stream_copy_to_stream($in, $out);
                fclose($in);
            }
        }
        fclose($out);

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($assembledTmp);
        if ($mediaKind === 'file') {
            $ext = $this->detectSafeDocumentExt($assembledTmp, $detectedMime);
            if ($ext === null) {
                $this->cleanupDir($tmpDir);
                return response()->json([
                    'error' => 'Unsupported file format. Upload PDF, Word (DOC/DOCX), Excel (XLS/XLSX), TXT, CSV, or Audio (MP3/M4A/OGG/WAV).',
                ], 422);
            }
            $prefix = 'doc_a' . $agent->id . '_';
        } else {
            $allowedMap = $mediaKind === 'video' ? self::VIDEO_MIMES : self::IMAGE_MIMES;
            if (!isset($allowedMap[$detectedMime])) {
                $this->cleanupDir($tmpDir);
                return response()->json([
                    'error' => $mediaKind === 'video'
                        ? 'Unsupported video format. Please upload MP4, MOV, WebM, or 3GP video.'
                        : 'Unsupported photo format. Please upload JPG, PNG, or WebP photo.',
                ], 422);
            }
            $ext = $allowedMap[$detectedMime];
            $prefix = ($mediaKind === 'video' ? 'vid' : 'pic') . '_a' . $agent->id . '_';
        }

        $destDir = public_path('uploads/agent-media');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        $finalName = $prefix . Str::uuid() . '.' . $ext;
        rename($assembledTmp, $destDir . '/' . $finalName);
        $this->cleanupDir($tmpDir);

        return response()->json([
            'success'    => true,
            'complete'   => true,
            'media_type' => $mediaKind,
            'media_path' => '/uploads/agent-media/' . $finalName,
            'media_mime' => $detectedMime,
            'media_size' => $totalSize,
        ]);
    }

    // =========================================================================
    // AUTHENTICATED AGENT FIELD VIDEOS, PHOTOS & SITUATION / SOS REPORTS
    // =========================================================================

    public function storeReport(Request $request)
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return response()->json(['error' => 'Session expired or suspended. Please log in again.'], 401);
        }

        $validated = $request->validate([
            'election_race'        => 'required|string|in:OHANIVO_REPS,EBONYI_GOV',
            'report_type'          => 'required|string|in:MEDIA,REPORT,SOS',
            'category'             => 'nullable|string|max:40',
            'severity'             => 'nullable|string|in:NORMAL,HIGH,CRITICAL',
            'lga'                  => 'required|string|max:80',
            'ward'                 => 'nullable|string|max:120',
            'polling_unit'         => 'nullable|string|max:160',
            'title'                => 'required|string|min:3|max:160',
            'notes'                => 'nullable|string|max:2000',
            'media_path'           => 'nullable|string|max:255',
            'media_file'           => 'nullable|file|max:61440',
            'client_submission_id' => 'nullable|string|regex:/^[a-zA-Z0-9_-]{8,64}$/',
        ]);

        // Offline Auto-Sync idempotency guard for Field / SOS Reports
        $clientSubId = trim((string) ($validated['client_submission_id'] ?? ''));
        $idemCacheKey = $clientSubId !== '' ? 'agent_rep_idem_' . $agent->id . '_' . $clientSubId : null;
        if ($idemCacheKey !== null) {
            $existingId = Cache::get($idemCacheKey);
            if ($existingId && ($existing = AgentFieldReport::find($existingId))) {
                return response()->json([
                    'success'   => true,
                    'duplicate' => true,
                    'message'   => 'Report already delivered to the War Room (duplicate retry prevented).',
                    'report'    => $existing,
                ], 200);
            }
        }

        $race = $this->sanitizeRace($validated['election_race']);
        if (!$agent->canAccessRace($race)) {
            return response()->json(['error' => 'Your agent accreditation is not assigned to this election race.'], 403);
        }

        $lga = $this->normalizeLga($validated['lga']);
        $allowedMeta = $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            ? ExecutiveWarRoomDashboardController::OHANIVO_LGA_META
            : ExecutiveWarRoomDashboardController::LGA_META;

        if (!isset($allowedMeta[$lga])) {
            return response()->json([
                'error' => $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
                    ? 'For Ohanivo Election (Igboke), please choose Ohaozara, Onicha, or Ivo.'
                    : 'Please select a valid Ebonyi State LGA.',
            ], 422);
        }

        $category = strtoupper(trim((string) ($validated['category'] ?? 'GENERAL')));
        if (!in_array($category, self::ALLOWED_CATEGORIES, true)) {
            $category = 'GENERAL';
        }
        $severity = strtoupper(trim((string) ($validated['severity'] ?? 'NORMAL')));
        if (!in_array($severity, self::ALLOWED_SEVERITIES, true)) {
            $severity = 'NORMAL';
        }

        $mediaType = 'none';
        $mediaPath = null;
        $mediaMime = null;
        $mediaSize = 0;

        if ($request->hasFile('media_file')) {
            $file = $request->file('media_file');
            $tmpPath = $file->getRealPath();
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $tmpPath ? (string) $finfo->file($tmpPath) : '';
            $fileSize = (int) $file->getSize();

            if (isset(self::IMAGE_MIMES[$detectedMime])) {
                if ($fileSize > self::MAX_IMAGE_BYTES) {
                    return response()->json(['error' => 'Photo exceeds 15 MB limit.'], 422);
                }
                $ext = self::IMAGE_MIMES[$detectedMime];
                $mediaType = 'image';
                $prefix = 'pic_';
            } elseif (isset(self::VIDEO_MIMES[$detectedMime])) {
                if ($fileSize > self::MAX_VIDEO_BYTES) {
                    return response()->json(['error' => 'Video exceeds 60 MB limit.'], 422);
                }
                $ext = self::VIDEO_MIMES[$detectedMime];
                $mediaType = 'video';
                $prefix = 'vid_';
            } elseif (($docExt = $this->detectSafeDocumentExt($tmpPath, $detectedMime)) !== null) {
                if ($fileSize > self::MAX_FILE_BYTES) {
                    return response()->json(['error' => 'File exceeds 20 MB limit.'], 422);
                }
                $ext = $docExt;
                $mediaType = 'file';
                $prefix = 'doc_';
            } else {
                return response()->json(['error' => 'Unsupported file format. Upload a photo (JPG/PNG/WebP), video (MP4/MOV/WebM/3GP), or safe document/audio (PDF/DOC/DOCX/XLS/XLSX/TXT/CSV/MP3/M4A/OGG/WAV).'], 422);
            }

            $destDir = public_path('uploads/agent-media');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $finalName = $prefix . 'a' . $agent->id . '_' . Str::uuid() . '.' . $ext;
            $file->move($destDir, $finalName);
            $mediaPath = '/uploads/agent-media/' . $finalName;
            $mediaMime = $detectedMime;
            $mediaSize = $fileSize;
        } elseif (!empty($validated['media_path'])) {
            $candidate = trim((string) $validated['media_path']);
            $ownerRegex = '#^/uploads/agent-media/(pic|vid|doc)_a' . (int) $agent->id . '_[a-f0-9-]+\.(jpg|png|webp|mp4|webm|mov|3gp|pdf|doc|docx|xls|xlsx|txt|csv|mp3|m4a|ogg|wav)$#i';
            if (
                !preg_match($ownerRegex, $candidate, $m)
                || !is_file(public_path(ltrim($candidate, '/')))
            ) {
                return response()->json(['error' => 'Attached media file could not be verified for your agent account. Please upload again.'], 422);
            }
            $mediaPath = $candidate;
            $tag = strtolower($m[1]);
            $mediaType = $tag === 'vid' ? 'video' : ($tag === 'doc' ? 'file' : 'image');
            $full = public_path(ltrim($candidate, '/'));
            $mediaSize = (int) filesize($full);
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mediaMime = (string) $finfo->file($full);
        }

        if ($validated['report_type'] === 'MEDIA' && $mediaPath === null) {
            return response()->json(['error' => 'Please attach a photo or video before submitting field media.'], 422);
        }

        $report = DB::transaction(function () use ($agent, $race, $validated, $category, $severity, $lga, $mediaType, $mediaPath, $mediaMime, $mediaSize, $request) {
            $rec = AgentFieldReport::create([
                'field_agent_id' => $agent->id,
                'election_race'  => $race,
                'report_type'    => $validated['report_type'],
                'category'       => $category,
                'severity'       => $severity,
                'lga'            => $lga,
                'ward'           => isset($validated['ward']) ? trim((string) $validated['ward']) : null,
                'polling_unit'   => isset($validated['polling_unit']) ? trim((string) $validated['polling_unit']) : null,
                'title'          => trim($validated['title']),
                'notes'          => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
                'media_type'     => $mediaType,
                'media_path'     => $mediaPath,
                'media_mime'     => $mediaMime,
                'media_size'     => $mediaSize,
                'status'         => 'RECEIVED',
                'ip_hash'        => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
            ]);

            // Mirror SOS or Critical field alerts directly into the Election Incident Desk
            if (($validated['report_type'] === 'SOS' || $severity === 'CRITICAL') && Schema::hasTable('election_incidents')) {
                ElectionIncident::create([
                    'reporter_name'  => $agent->name . ' (' . $agent->agent_code . ')',
                    'reporter_phone' => $agent->phone,
                    'lga'            => $lga,
                    'ward'           => isset($validated['ward']) ? trim((string) $validated['ward']) : null,
                    'polling_unit'   => isset($validated['polling_unit']) ? trim((string) $validated['polling_unit']) : null,
                    'incident_type'  => '[' . ($race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS ? 'OHANIVO' : 'GOV') . '] ' . mb_substr(trim($validated['title']), 0, 70),
                    'severity'       => $severity === 'NORMAL' ? 'HIGH' : $severity,
                    'description'    => trim((string) ($validated['notes'] ?: $validated['title'])),
                    'evidence_path'  => $mediaPath,
                    'status'         => 'OPEN',
                    'ip_hash'        => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
                ]);
            }

            return $rec;
        });

        if ($idemCacheKey !== null) {
            Cache::put($idemCacheKey, $report->id, now()->addHours(24));
        }

        $raceLabel = $race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
            ? 'Ohanivo War Room (Engr. Felix Igboke)'
            : 'Ebonyi Governorship War Room (Dr. Ifeanyi Odii)';

        return response()->json([
            'success' => true,
            'message' => "Uploaded privately to {$raceLabel}! Only the Situation Room Team can view this.",
            'report'  => $report,
        ], 201);
    }

    public function mySubmissions()
    {
        $agent = self::resolveActiveAgent();
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $ec8a = ElectionResult::where('field_agent_id', $agent->id)
            ->orderByDesc('created_at')
            ->take(40)
            ->get()
            ->map(fn (ElectionResult $r) => [
                'id'               => $r->id,
                'election_race'    => $r->election_race,
                'lga'              => $r->lga,
                'ward'             => $r->ward,
                'polling_unit'     => $r->polling_unit,
                'pdp_votes'        => $r->pdp_votes,
                'apc_votes'        => $r->apc_votes,
                'third_votes'      => $r->lp_votes,
                'other_votes'      => $r->other_votes,
                'sheet_image_path' => $r->sheet_image_path,
                'is_verified'      => $r->is_verified,
                'time_ago'         => $r->created_at?->diffForHumans() ?? 'Just now',
            ])
            ->values();

        $reports = AgentFieldReport::where('field_agent_id', $agent->id)
            ->orderByDesc('created_at')
            ->take(40)
            ->get()
            ->map(fn (AgentFieldReport $rep) => [
                'id'                   => $rep->id,
                'election_race'        => $rep->election_race,
                'report_type'          => $rep->report_type,
                'category'             => $rep->category,
                'severity'             => $rep->severity,
                'lga'                  => $rep->lga,
                'ward'                 => $rep->ward,
                'polling_unit'         => $rep->polling_unit,
                'title'                => $rep->title,
                'notes'                => $rep->notes,
                'media_type'           => $rep->media_type,
                'media_path'           => $rep->media_path,
                'status'               => $rep->status,
                'is_published_to_feed' => $rep->is_published_to_feed,
                'time_ago'             => $rep->created_at?->diffForHumans() ?? 'Just now',
            ])
            ->values();

        return response()->json([
            'success' => true,
            'ec8a'    => $ec8a,
            'reports' => $reports,
        ]);
    }

    // =========================================================================
    // ADMIN / WAR ROOM: UNLIMITED AGENT MANAGEMENT & PRIVATE MEDIA MODERATION
    // =========================================================================

    public function adminListAgents(Request $request)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Admin or War Room login required.'], 403);
        }
        if (!Schema::hasTable('field_agents')) {
            return response()->json(['success' => true, 'total' => 0, 'active' => 0, 'agents' => []]);
        }

        $q = trim((string) $request->query('q', ''));
        $raceFilter = strtoupper(trim((string) $request->query('race', 'ALL')));

        $query = FieldAgent::withCount(['results', 'fieldReports'])
            ->orderByDesc('is_active')
            ->orderByDesc('created_at');

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('agent_code', 'like', $like)
                    ->orWhere('assigned_lga', 'like', $like)
                    ->orWhere('assigned_ward', 'like', $like)
                    ->orWhere('assigned_polling_unit', 'like', $like);
            });
        }
        if (in_array($raceFilter, ['OHANIVO_REPS', 'EBONYI_GOV'], true)) {
            $query->whereIn('allowed_races', ['BOTH', $raceFilter]);
        }

        $agents = $query->take(500)->get()->map(fn (FieldAgent $a) => [
            'id'                    => $a->id,
            'agent_code'            => $a->agent_code,
            'name'                  => $a->name,
            'phone'                 => $a->phone,
            'allowed_races'         => $a->allowed_races,
            'assigned_lga'          => $a->assigned_lga,
            'assigned_ward'         => $a->assigned_ward,
            'assigned_polling_unit' => $a->assigned_polling_unit,
            'role_title'            => $a->role_title,
            'device_platform'       => $a->device_platform ?: 'ANDROID',
            'recovery_email'        => $a->recovery_email,
            'is_active'             => $a->is_active,
            'results_count'         => (int) $a->results_count,
            'reports_count'         => (int) $a->field_reports_count,
            'last_login_ago'        => $a->last_login_at?->diffForHumans() ?? 'Never logged in',
            'created_at'            => $a->created_at?->format('M j, g:i A') ?? '',
        ])->values();

        return response()->json([
            'success' => true,
            'total'   => FieldAgent::count(),
            'active'  => FieldAgent::where('is_active', true)->count(),
            'agents'  => $agents,
        ]);
    }

    public function adminCreateAgent(Request $request)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Admin or War Room login required.'], 403);
        }

        $validated = $request->validate([
            'name'                  => 'required|string|min:2|max:120',
            'phone'                 => 'required|string|min:7|max:40',
            'pin'                   => 'nullable|string|regex:/^\d{6}$/',
            'allowed_races'         => 'nullable|string|in:BOTH,OHANIVO_REPS,EBONYI_GOV',
            'assigned_lga'          => 'nullable|string|max:80',
            'assigned_ward'         => 'nullable|string|max:120',
            'assigned_polling_unit' => 'nullable|string|max:160',
            'role_title'            => 'nullable|string|max:80',
            'device_platform'       => 'nullable|string|in:ANDROID,IOS',
            'recovery_email'        => 'nullable|email:rfc|max:160',
        ]);

        $normalized = FieldAgent::normalizePhone($validated['phone']);
        if (strlen($normalized) < 7) {
            return response()->json(['error' => 'Please enter a valid Nigerian or international phone number.'], 422);
        }

        if (FieldAgent::where('phone_normalized', $normalized)->exists()) {
            return response()->json(['error' => 'An accredited agent with this phone number already exists. Use Reset PIN if they forgot their PIN.'], 422);
        }

        $allowedRaces = $validated['allowed_races'] ?? FieldAgent::RACE_BOTH;
        $lga = !empty($validated['assigned_lga']) ? $this->normalizeLga($validated['assigned_lga']) : null;
        if ($lga !== null && $allowedRaces === FieldAgent::RACE_OHANIVO_REPS && !isset(ExecutiveWarRoomDashboardController::OHANIVO_LGA_META[$lga])) {
            return response()->json([
                'error' => 'For Engr. Felix Igboke (Ohanivo Only), please select Ohaozara, Onicha, or Ivo.',
            ], 422);
        }

        $plainPin = !empty($validated['pin'])
            ? (string) $validated['pin']
            : str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $lgaPrefix = $lga ? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $lga), 0, 3)) : 'EBN';
        do {
            $agentCode = 'AGT-' . $lgaPrefix . '-' . random_int(1000, 9999);
        } while (FieldAgent::where('agent_code', $agentCode)->exists());

        $recoveryEmail = isset($validated['recovery_email']) && trim((string) $validated['recovery_email']) !== ''
            ? strtolower(trim((string) $validated['recovery_email']))
            : null;
        $devicePlatform = strtoupper((string) ($validated['device_platform'] ?? 'ANDROID')) === 'IOS' ? 'IOS' : 'ANDROID';

        $createAttrs = [
            'agent_code'            => $agentCode,
            'name'                  => trim($validated['name']),
            'phone'                 => trim($validated['phone']),
            'phone_normalized'      => $normalized,
            'pin_hash'              => Hash::make($plainPin),
            'allowed_races'         => $allowedRaces,
            'assigned_lga'          => $lga,
            'assigned_ward'         => isset($validated['assigned_ward']) ? trim((string) $validated['assigned_ward']) : null,
            'assigned_polling_unit' => isset($validated['assigned_polling_unit']) ? trim((string) $validated['assigned_polling_unit']) : null,
            'role_title'            => trim((string) ($validated['role_title'] ?? 'Polling Unit Agent')) ?: 'Polling Unit Agent',
            'is_active'             => true,
        ];
        if (Schema::hasColumn('field_agents', 'device_platform')) {
            $createAttrs['device_platform'] = $devicePlatform;
        }
        if (Schema::hasColumn('field_agents', 'recovery_email')) {
            $createAttrs['recovery_email'] = $recoveryEmail;
        }

        $agent = FieldAgent::create($createAttrs);

        if ($allowedRaces === FieldAgent::RACE_OHANIVO_REPS) {
            $header = 'OHANIVO ELECTION (ENGR. FELIX IGBOKE) — FIELD AGENT ACCESS';
            $loginUrl = url('/agent-login?race=OHANIVO_REPS');
        } elseif ($allowedRaces === FieldAgent::RACE_EBONYI_GOV) {
            $header = 'ANYI GA EMEYA 2027 (DR. IFEANYI ODII) — FIELD AGENT ACCESS';
            $loginUrl = url('/agent-login?race=EBONYI_GOV');
        } else {
            $header = 'IGBOKE (OHANIVO) & ANYICHUKS (EBONYI 2027) — FIELD AGENT ACCESS';
            $loginUrl = url('/agent-login');
        }

        $locLine = $agent->assigned_lga
            ? "\nAssigned Post: " . trim($agent->assigned_lga . ($agent->assigned_ward ? ' • ' . $agent->assigned_ward : '') . ($agent->assigned_polling_unit ? ' • ' . $agent->assigned_polling_unit : ''))
            : '';

        $apkUrl = url('/download/agent-apk');
        $whatsappMessage = "{$header}\n"
            . "Name: {$agent->name}\n"
            . "Agent ID: {$agent->agent_code}{$locLine}\n"
            . "Android App (Recommended): {$apkUrl}\n"
            . "Web Portal (iPhone/Browser): {$loginUrl}\n"
            . "Phone: {$agent->phone}\n"
            . "6-Digit PIN: {$plainPin}\n"
            . "Install the app, sign in with your Phone & PIN, tap 'Clock In GPS' and select 'Allow all the time' to activate live & offline tracking.";

        return response()->json([
            'success'          => true,
            'message'          => "Accredited Agent {$agent->name} ({$agent->agent_code}) created! Copy their 6-digit PIN below.",
            'issued_pin'       => $plainPin,
            'whatsapp_message' => $whatsappMessage,
            'agent'            => $agent,
        ], 201);
    }

    public function adminToggleAgent(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }
        $agent->is_active = !$agent->is_active;
        if (!$agent->is_active) {
            if (Schema::hasColumn('field_agents', 'api_token_hash')) {
                $agent->api_token_hash = null;
                $agent->is_on_shift = false;
            }
            if (Schema::hasColumn('field_agents', 'remember_token_hash')) {
                $agent->remember_token_hash = null;
            }
        }
        $agent->save();

        return response()->json([
            'success'   => true,
            'is_active' => $agent->is_active,
            'message'   => $agent->is_active
                ? "Agent {$agent->name} reactivated."
                : "Agent {$agent->name} suspended immediately — active sessions blocked.",
        ]);
    }

    public function adminResetAgentPin(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $plainPin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $agent->pin_hash = Hash::make($plainPin);
        if (Schema::hasColumn('field_agents', 'api_token_hash')) {
            $agent->api_token_hash = null;
        }
        if (Schema::hasColumn('field_agents', 'remember_token_hash')) {
            $agent->remember_token_hash = null;
        }
        $agent->save();

        $loginUrl = url('/agent-login');
        $whatsappMessage = "ANYI GA EMEYA / OHANIVO — NEW AGENT PIN\n"
            . "Name: {$agent->name} ({$agent->agent_code})\n"
            . "Login Link: {$loginUrl}\n"
            . "Phone: {$agent->phone}\n"
            . "New 6-Digit PIN: {$plainPin}";

        return response()->json([
            'success'          => true,
            'issued_pin'       => $plainPin,
            'whatsapp_message' => $whatsappMessage,
            'message'          => "New 6-digit PIN generated for {$agent->name}.",
        ]);
    }

    public function adminUpdateRecovery(Request $request, int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $validated = $request->validate([
            'recovery_email'  => 'nullable|email:rfc|max:160',
            'device_platform' => 'nullable|string|in:ANDROID,IOS',
        ]);

        if (Schema::hasColumn('field_agents', 'recovery_email')) {
            $rawEmail = isset($validated['recovery_email']) ? strtolower(trim((string) $validated['recovery_email'])) : '';
            $agent->recovery_email = $rawEmail !== '' ? $rawEmail : null;
        }
        if (Schema::hasColumn('field_agents', 'device_platform') && !empty($validated['device_platform'])) {
            $agent->device_platform = strtoupper($validated['device_platform']) === 'IOS' ? 'IOS' : 'ANDROID';
        }
        $agent->save();

        return response()->json([
            'success'         => true,
            'recovery_email'  => $agent->recovery_email,
            'device_platform' => $agent->device_platform ?: 'ANDROID',
            'message'         => $agent->recovery_email
                ? "Recovery account ({$agent->recovery_email}) saved for {$agent->name}."
                : "Recovery email cleared for {$agent->name}.",
        ]);
    }

    public function adminDeleteAgent(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }
        $audioPaths = Schema::hasTable('agent_sos_messages')
            ? \App\Models\AgentSosMessage::where('field_agent_id', $agent->id)
                ->whereNotNull('audio_path')
                ->pluck('audio_path')
                ->all()
            : [];

        $agent->delete();

        foreach ($audioPaths as $relPath) {
            $full = storage_path('app/private/' . ltrim((string) $relPath, '/'));
            if (is_file($full)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true, 'deleted_id' => $id]);
    }

    public function adminListFieldReports(Request $request)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        if (!Schema::hasTable('agent_field_reports')) {
            return response()->json(['success' => true, 'reports' => [], 'counts' => ['total' => 0, 'videos' => 0, 'images' => 0, 'sos' => 0]]);
        }

        $rawRace = strtoupper(trim((string) $request->query('race', ExecutiveWarRoomDashboardController::RACE_EBONYI_GOV)));
        $isAllRaces = $rawRace === 'ALL';
        $race = $isAllRaces ? 'ALL' : $this->sanitizeRace($rawRace);
        $lga = trim((string) $request->query('lga', 'ALL'));
        $type = strtoupper(trim((string) $request->query('type', 'ALL')));

        $base = AgentFieldReport::with('agent');
        if (!$isAllRaces) {
            $base->where('election_race', $race);
        }
        if ($lga !== '' && $lga !== 'ALL') {
            $base->where('lga', $lga);
        }
        if (in_array($type, ['MEDIA', 'REPORT', 'SOS'], true)) {
            $base->where('report_type', $type);
        } elseif ($type === 'VIDEO') {
            $base->where('media_type', 'video');
        } elseif ($type === 'IMAGE') {
            $base->where('media_type', 'image');
        } elseif ($type === 'FILE') {
            $base->where('media_type', 'file');
        }

        $reports = (clone $base)->orderByDesc('created_at')->take(80)->get()->map(fn (AgentFieldReport $r) => [
            'id'                   => $r->id,
            'election_race'        => $r->election_race,
            'agent_name'           => $r->agent?->name ?? 'Accredited Agent',
            'agent_code'           => $r->agent?->agent_code ?? 'AGENT',
            'agent_phone'          => $r->agent?->phone ?? '',
            'report_type'          => $r->report_type,
            'category'             => $r->category,
            'severity'             => $r->severity,
            'lga'                  => $r->lga,
            'ward'                 => $r->ward,
            'polling_unit'         => $r->polling_unit,
            'title'                => $r->title,
            'notes'                => $r->notes,
            'media_type'           => $r->media_type,
            'media_path'           => $r->media_path,
            'media_size'           => $r->media_size,
            'status'               => $r->status,
            'is_published_to_feed' => $r->is_published_to_feed,
            'time_ago'             => $r->created_at?->diffForHumans() ?? 'Just now',
        ])->values();

        $raceAll = $isAllRaces
            ? AgentFieldReport::query()
            : AgentFieldReport::where('election_race', $race);

        return response()->json([
            'success' => true,
            'counts'  => [
                'total'  => (clone $raceAll)->count(),
                'videos' => (clone $raceAll)->where('media_type', 'video')->count(),
                'images' => (clone $raceAll)->where('media_type', 'image')->count(),
                'files'  => (clone $raceAll)->where('media_type', 'file')->count(),
                'sos'    => (clone $raceAll)->where('report_type', 'SOS')->count(),
            ],
            'reports' => $reports,
        ]);
    }

    public function adminUpdateFieldReportStatus(Request $request, int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $validated = $request->validate([
            'status' => 'required|string|in:RECEIVED,REVIEWED,DISPATCHED',
        ]);
        $rep = AgentFieldReport::find($id);
        if (!$rep) {
            return response()->json(['error' => 'Report not found.'], 404);
        }
        $rep->status = $validated['status'];
        $rep->save();

        return response()->json(['success' => true, 'status' => $rep->status]);
    }

    public function adminPublishFieldReport(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $outcome = DB::transaction(function () use ($id) {
            $rep = AgentFieldReport::with('agent')->lockForUpdate()->find($id);
            if (!$rep) {
                return ['not_found' => true];
            }
            if ($rep->is_published_to_feed && $rep->published_post_id) {
                return ['already' => true, 'report' => $rep];
            }

            $raceTag = $rep->election_race === ExecutiveWarRoomDashboardController::RACE_OHANIVO_REPS
                ? 'OHANIVO • Engr. Felix Igboke'
                : 'Ebonyi 2027 • Dr. Ifeanyi Odii';
            $body = trim($rep->title . ($rep->notes ? "\n\n" . $rep->notes : '') . "\n\n[" . $raceTag . ']');

            $isFeedVisual = in_array($rep->media_type, ['image', 'video'], true);
            $post = CommunityPost::create([
                'author_name'   => ($rep->agent?->name ?: 'Accredited Field Agent') . ' (Official Agent)',
                'author_role'   => 'Accredited Field Agent',
                'lga'           => $rep->lga,
                'ward'          => $rep->ward,
                'category'      => $rep->category === 'VICTORY' ? 'RALLY_MOMENT' : 'ELECTION_UPDATE',
                'body'          => mb_substr($body, 0, 2000),
                'media_type'    => $isFeedVisual ? $rep->media_type : 'none',
                'media_path'    => $isFeedVisual ? $rep->media_path : null,
                'media_mime'    => $isFeedVisual ? $rep->media_mime : null,
                'media_size'    => $isFeedVisual ? $rep->media_size : 0,
                'is_verified'   => true,
                'is_pinned'     => false,
                'is_hidden'     => false,
                'ip_hash'       => $rep->ip_hash,
            ]);

            $rep->is_published_to_feed = true;
            $rep->published_post_id = $post->id;
            $rep->status = 'REVIEWED';
            $rep->save();

            CommunityFeedController::bumpFeedCacheVersion();

            return ['published' => true, 'report' => $rep, 'post_id' => $post->id];
        });

        if (!empty($outcome['not_found'])) {
            return response()->json(['error' => 'Report not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => !empty($outcome['already'])
                ? 'Already published to the public Live Feed.'
                : 'Published to public /live-feed with Verified Official Agent badge!',
            'post_id' => $outcome['post_id'] ?? $outcome['report']->published_post_id,
        ]);
    }

    public function adminDeleteFieldReport(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $rep = AgentFieldReport::find($id);
        if (!$rep) {
            return response()->json(['error' => 'Report not found.'], 404);
        }

        $mediaPath = (string) ($rep->media_path ?? '');
        $wasPublished = (bool) $rep->is_published_to_feed;
        $rep->delete();

        // Only remove local media file if it was NOT published to public community_posts
        if (!$wasPublished && str_starts_with($mediaPath, '/uploads/agent-media/')) {
            $full = public_path(ltrim($mediaPath, '/'));
            if (is_file($full)) {
                @unlink($full);
            }
        }

        return response()->json(['success' => true, 'deleted_id' => $id]);
    }

    // =========================================================================
    // NATIVE ANDROID / iOS MOBILE AUTH + LIVE & OFFLINE GPS SHIFT TRACKING
    // =========================================================================

    public function mobileLogin(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:7|max:40',
            'pin'   => 'required|string|regex:/^\d{6}$/',
        ]);

        if (!Schema::hasTable('field_agents')) {
            return response()->json(['success' => false, 'error' => 'Agent portal initializing.'], 503);
        }

        $normalized = FieldAgent::normalizePhone($validated['phone']);
        $agent = FieldAgent::where('phone_normalized', $normalized)->first();

        if (!$agent || !Hash::check($validated['pin'], $agent->pin_hash)) {
            return response()->json([
                'success' => false,
                'error'   => 'Invalid phone number or 6-digit Agent PIN.',
            ], 422);
        }

        if (!$agent->is_active) {
            return response()->json([
                'success' => false,
                'error'   => 'Your Field Agent access has been suspended by the Situation Room Admin.',
            ], 403);
        }

        $plainToken = 'agt_' . bin2hex(random_bytes(28));
        $updates = [
            'api_token_hash' => hash('sha256', $plainToken),
            'last_login_at'  => now(),
            'last_seen_at'   => now(),
        ];
        if (Schema::hasColumn('field_agents', 'remember_token_hash')) {
            $rawRemember = bin2hex(random_bytes(32));
            $updates['remember_token_hash'] = hash('sha256', $rawRemember);
            self::queueRememberCookie($agent->id, $rawRemember, $request);
        }
        $agent->forceFill($updates)->save();

        // Also seed web session if called from an in-app WebView
        session(['field_agent_id' => $agent->id]);

        return response()->json([
            'success' => true,
            'token'   => $plainToken,
            'agent'   => [
                'id'                    => $agent->id,
                'agent_code'            => $agent->agent_code,
                'name'                  => $agent->name,
                'phone'                 => $agent->phone,
                'allowed_races'         => $agent->allowed_races,
                'assigned_lga'          => $agent->assigned_lga,
                'assigned_ward'         => $agent->assigned_ward,
                'assigned_polling_unit' => $agent->assigned_polling_unit,
                'is_on_shift'           => (bool) $agent->is_on_shift,
                'sos_active'            => (bool) $agent->sos_active,
            ],
        ]);
    }

    public function updateShift(Request $request)
    {
        $agent = self::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $validated = $request->validate([
            'action'           => 'required|string|in:clock_in,clock_out,checkin',
            'consent_accepted' => 'nullable|boolean',
            'latitude'         => 'nullable|numeric|between:-90,90',
            'longitude'        => 'nullable|numeric|between:-180,180',
            'accuracy'         => 'nullable|integer|min:0|max:50000',
            'battery_pct'      => 'nullable|integer|min:0|max:100',
            'is_charging'      => 'nullable|boolean',
            'election_race'    => 'nullable|string|in:OHANIVO_REPS,EBONYI_GOV',
            'source'           => 'nullable|string|in:WEB,ANDROID_APK,IOS_APP',
        ]);

        $action = $validated['action'];
        $now = now();

        if ($action === 'clock_in') {
            if (empty($validated['consent_accepted']) && !$agent->shift_consent_at) {
                return response()->json([
                    'error' => 'Please confirm safety & shift location tracking consent before clocking in.',
                ], 422);
            }
            $agent->is_on_shift = true;
            $agent->shift_consent_at = $agent->shift_consent_at ?? $now;
            $agent->shift_started_at = $now;
            $agent->last_checkin_at = $now;
            $agent->gps_status = 'ACTIVE';
        } elseif ($action === 'clock_out') {
            $agent->is_on_shift = false;
            $agent->gps_status = 'OFF_SHIFT';
        } else {
            // Safety Check-In ("I'm Safe")
            $agent->last_checkin_at = $now;
            if ($agent->is_on_shift) {
                $agent->gps_status = 'ACTIVE';
            }
        }

        $agent->last_seen_at = $now;
        if (isset($validated['battery_pct'])) {
            $agent->last_battery = (int) $validated['battery_pct'];
        }
        if (array_key_exists('is_charging', $validated) && $validated['is_charging'] !== null) {
            $agent->is_charging = (bool) $validated['is_charging'];
        }

        if (isset($validated['latitude'], $validated['longitude'])) {
            $agent->last_lat = (float) $validated['latitude'];
            $agent->last_lng = (float) $validated['longitude'];
            if (isset($validated['accuracy'])) {
                $agent->last_accuracy = (int) $validated['accuracy'];
            }

            if (Schema::hasTable('agent_location_pings')) {
                AgentLocationPing::create([
                    'field_agent_id' => $agent->id,
                    'election_race'  => $validated['election_race'] ?? ($agent->allowed_races === FieldAgent::RACE_OHANIVO_REPS ? 'OHANIVO_REPS' : 'EBONYI_GOV'),
                    'client_ping_id' => 'sh_' . $action . '_' . Str::uuid(),
                    'latitude'       => (float) $validated['latitude'],
                    'longitude'      => (float) $validated['longitude'],
                    'accuracy'       => isset($validated['accuracy']) ? (int) $validated['accuracy'] : null,
                    'battery_pct'    => isset($validated['battery_pct']) ? (int) $validated['battery_pct'] : null,
                    'is_charging'    => (bool) ($validated['is_charging'] ?? false),
                    'is_sos'         => false,
                    'source'         => $validated['source'] ?? 'WEB',
                    'recorded_at'    => $now,
                    'created_at'     => $now,
                ]);
            }
        }

        $agent->save();

        return response()->json([
            'success'         => true,
            'is_on_shift'     => (bool) $agent->is_on_shift,
            'last_checkin_at' => $agent->last_checkin_at?->toIso8601String(),
            'message'         => $action === 'clock_in'
                ? 'Shift started! Live safety & GPS tracking is now ON.'
                : ($action === 'clock_out'
                    ? 'Shift ended. Background location tracking paused cleanly.'
                    : 'Safety check-in recorded! War Room knows you are safe.'),
        ]);
    }

    public function storeLocationPings(Request $request)
    {
        $agent = self::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        // Accept either a batch `pings: [...]` (offline sync) OR a single top-level ping object
        $rawPings = $request->input('pings');
        if (!is_array($rawPings)) {
            $rawPings = [[
                'client_ping_id' => $request->input('client_ping_id'),
                'latitude'       => $request->input('latitude'),
                'longitude'      => $request->input('longitude'),
                'accuracy'       => $request->input('accuracy'),
                'battery_pct'    => $request->input('battery_pct'),
                'is_charging'    => $request->input('is_charging'),
                'is_sos'         => $request->input('is_sos'),
                'recorded_at'    => $request->input('recorded_at'),
                'election_race'  => $request->input('election_race'),
                'source'         => $request->input('source'),
            ]];
        }

        if (count($rawPings) === 0 || count($rawPings) > 100) {
            return response()->json(['error' => 'Send between 1 and 100 location pings per batch.'], 422);
        }

        $saved = 0;
        $duplicates = 0;
        $latestPing = null;
        $existingLatestRecordedAt = AgentLocationPing::where('field_agent_id', $agent->id)->max('recorded_at');
        $existingLatestCarbon = $existingLatestRecordedAt ? \Illuminate\Support\Carbon::parse($existingLatestRecordedAt) : null;

        DB::transaction(function () use ($agent, $rawPings, $existingLatestCarbon, &$saved, &$duplicates, &$latestPing) {
            foreach ($rawPings as $p) {
                if (!is_array($p) || !isset($p['latitude'], $p['longitude']) || !is_numeric($p['latitude']) || !is_numeric($p['longitude'])) {
                    continue;
                }
                $lat = (float) $p['latitude'];
                $lng = (float) $p['longitude'];
                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                    continue;
                }

                $clientPingId = isset($p['client_ping_id']) ? mb_substr(trim((string) $p['client_ping_id']), 0, 64) : null;
                if ($clientPingId === '') {
                    $clientPingId = null;
                }

                $recordedAt = now();
                if (!empty($p['recorded_at']) && is_string($p['recorded_at'])) {
                    try {
                        $parsed = \Illuminate\Support\Carbon::parse($p['recorded_at']);
                        if ($parsed->greaterThan(now()->subDays(7)) && $parsed->lessThan(now()->addMinutes(15))) {
                            $recordedAt = $parsed;
                        }
                    } catch (\Throwable) {
                        $recordedAt = now();
                    }
                }

                $acc = isset($p['accuracy']) && is_numeric($p['accuracy']) ? max(0, min(50000, (int) $p['accuracy'])) : null;
                $bat = isset($p['battery_pct']) && is_numeric($p['battery_pct']) ? max(0, min(100, (int) $p['battery_pct'])) : null;
                $chg = (bool) ($p['is_charging'] ?? false);
                $sos = (bool) ($p['is_sos'] ?? false);
                $rawSrc = strtoupper(is_string($p['source'] ?? null) ? $p['source'] : 'WEB');
                $src = in_array($rawSrc, ['WEB', 'ANDROID_APK', 'IOS_APP'], true) ? $rawSrc : 'WEB';
                $race = isset($p['election_race']) && in_array($p['election_race'], ['OHANIVO_REPS', 'EBONYI_GOV'], true)
                    ? $p['election_race']
                    : ($agent->allowed_races === FieldAgent::RACE_OHANIVO_REPS ? 'OHANIVO_REPS' : 'EBONYI_GOV');

                // Atomic concurrency-safe insert (never throws on parallel 2G retries with same client_ping_id)
                $inserted = DB::table('agent_location_pings')->insertOrIgnore([
                    'field_agent_id' => $agent->id,
                    'election_race'  => $race,
                    'client_ping_id' => $clientPingId,
                    'latitude'       => $lat,
                    'longitude'      => $lng,
                    'accuracy'       => $acc,
                    'battery_pct'    => $bat,
                    'is_charging'    => $chg,
                    'is_sos'         => $sos,
                    'source'         => $src,
                    'recorded_at'    => $recordedAt,
                    'created_at'     => now(),
                ]);

                if ($inserted === 0) {
                    $duplicates++;
                    continue;
                }

                $saved++;
                if (!$latestPing || $recordedAt->greaterThanOrEqualTo($latestPing['recorded_at'])) {
                    $latestPing = [
                        'latitude'    => $lat,
                        'longitude'   => $lng,
                        'accuracy'    => $acc,
                        'battery_pct' => $bat,
                        'is_charging' => $chg,
                        'recorded_at' => $recordedAt,
                    ];
                }
            }

            if ($latestPing) {
                // Only advance live marker if this batch's newest ping is >= previously stored latest ping (prevents stale offline batch rewinding live position)
                if (!$existingLatestCarbon || $latestPing['recorded_at']->greaterThanOrEqualTo($existingLatestCarbon)) {
                    $agent->last_lat = $latestPing['latitude'];
                    $agent->last_lng = $latestPing['longitude'];
                    if ($latestPing['accuracy'] !== null) {
                        $agent->last_accuracy = $latestPing['accuracy'];
                    }
                    if ($latestPing['battery_pct'] !== null) {
                        $agent->last_battery = $latestPing['battery_pct'];
                    }
                    $agent->is_charging = $latestPing['is_charging'];
                }
                $agent->gps_status = $agent->is_on_shift ? 'ACTIVE' : 'ONLINE';
                $agent->last_seen_at = now();
                $agent->save();
            }
        });

        return response()->json([
            'success'    => true,
            'saved'      => $saved,
            'duplicates' => $duplicates,
        ]);
    }

    /**
     * Lightweight online heartbeat fired immediately when an agent's phone boots,
     * wakes up, or regains signal — flips them from Offline back to Live Online within seconds.
     */
    public function heartbeat(Request $request)
    {
        $agent = self::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $validated = $request->validate([
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
            'accuracy'    => 'nullable|integer|min:0|max:50000',
            'battery_pct' => 'nullable|integer|min:0|max:100',
            'is_charging' => 'nullable|boolean',
        ]);

        $agent->last_seen_at = now();
        if (isset($validated['battery_pct'])) {
            $agent->last_battery = (int) $validated['battery_pct'];
        }
        if (array_key_exists('is_charging', $validated) && $validated['is_charging'] !== null) {
            $agent->is_charging = (bool) $validated['is_charging'];
        }
        if (isset($validated['latitude'], $validated['longitude'])) {
            $lat = (float) $validated['latitude'];
            $lng = (float) $validated['longitude'];
            if (!(abs($lat) < 0.0001 && abs($lng) < 0.0001)) {
                $agent->last_lat = $lat;
                $agent->last_lng = $lng;
                if (isset($validated['accuracy'])) {
                    $agent->last_accuracy = (int) $validated['accuracy'];
                }
            }
        }
        if (!$agent->sos_active) {
            $agent->gps_status = $agent->is_on_shift ? 'ACTIVE' : 'ONLINE';
        }
        $agent->save();

        $unreadSosCount = Schema::hasTable('agent_sos_messages')
            ? \App\Models\AgentSosMessage::where('field_agent_id', $agent->id)
                ->where('sender_role', 'ADMIN')
                ->whereNull('acknowledged_at')
                ->count()
            : 0;

        return response()->json([
            'success'            => true,
            'is_online'          => true,
            'is_on_shift'        => (bool) $agent->is_on_shift,
            'last_seen'          => $agent->last_seen_at->toIso8601String(),
            'unread_sos_replies' => $unreadSosCount,
        ]);
    }

    public function triggerPanicSos(Request $request)
    {
        $agent = self::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $validated = $request->validate([
            'latitude'      => 'nullable|numeric|between:-90,90',
            'longitude'     => 'nullable|numeric|between:-180,180',
            'accuracy'      => 'nullable|integer|min:0|max:50000',
            'battery_pct'   => 'nullable|integer|min:0|max:100',
            'note'          => 'nullable|string|max:300',
            'election_race' => 'nullable|string|in:OHANIVO_REPS,EBONYI_GOV',
            'source'        => 'nullable|string|in:WEB,ANDROID_APK,IOS_APP',
        ]);

        $now = now();
        $race = $validated['election_race']
            ?? ($agent->allowed_races === FieldAgent::RACE_OHANIVO_REPS ? 'OHANIVO_REPS' : 'EBONYI_GOV');
        $note = trim((string) ($validated['note'] ?? 'EMERGENCY PANIC SOS TRIGGERED BY FIELD AGENT'));
        if ($note === '') {
            $note = 'EMERGENCY PANIC SOS TRIGGERED BY FIELD AGENT';
        }

        DB::transaction(function () use ($agent, $validated, $race, $note, $now, $request) {
            $locked = FieldAgent::lockForUpdate()->find($agent->id) ?? $agent;
            $alreadyRecentSos = $locked->sos_active
                && $locked->sos_triggered_at !== null
                && $locked->sos_triggered_at->greaterThan($now->copy()->subMinutes(5));

            $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : $locked->last_lat;
            $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : $locked->last_lng;

            $locked->sos_active = true;
            if (!$alreadyRecentSos) {
                $locked->sos_triggered_at = $now;
            }
            $locked->sos_note = $note;
            $locked->is_on_shift = true;
            $locked->gps_status = 'SOS';
            $locked->last_seen_at = $now;
            if ($lat !== null && $lng !== null) {
                $locked->last_lat = $lat;
                $locked->last_lng = $lng;
            }
            if (isset($validated['battery_pct'])) {
                $locked->last_battery = (int) $validated['battery_pct'];
            }
            $locked->save();

            if ($lat !== null && $lng !== null && Schema::hasTable('agent_location_pings')) {
                AgentLocationPing::create([
                    'field_agent_id' => $locked->id,
                    'election_race'  => $race,
                    'client_ping_id' => 'sos_' . Str::uuid(),
                    'latitude'       => $lat,
                    'longitude'      => $lng,
                    'accuracy'       => isset($validated['accuracy']) ? (int) $validated['accuracy'] : null,
                    'battery_pct'    => isset($validated['battery_pct']) ? (int) $validated['battery_pct'] : $locked->last_battery,
                    'is_charging'    => (bool) $locked->is_charging,
                    'is_sos'         => true,
                    'source'         => $validated['source'] ?? 'WEB',
                    'recorded_at'    => $now,
                    'created_at'     => $now,
                ]);
            }

            if (Schema::hasTable('election_incidents')) {
                $desc = $note . ($lat !== null && $lng !== null ? " | GPS: https://maps.google.com/?q={$lat},{$lng}" : '');
                if ($alreadyRecentSos) {
                    $existing = ElectionIncident::where('reporter_phone', $locked->phone)
                        ->where('incident_type', '🚨 AGENT PANIC SOS')
                        ->where('status', 'OPEN')
                        ->orderByDesc('id')
                        ->first();
                    if ($existing) {
                        $existing->update([
                            'description' => $desc,
                            'latitude'    => $lat,
                            'longitude'   => $lng,
                        ]);
                        return;
                    }
                }

                ElectionIncident::create([
                    'reporter_name'  => $locked->name . ' (' . $locked->agent_code . ')',
                    'reporter_phone' => $locked->phone,
                    'lga'            => $locked->assigned_lga ?: 'Ebonyi',
                    'ward'           => $locked->assigned_ward,
                    'polling_unit'   => $locked->assigned_polling_unit,
                    'incident_type'  => '🚨 AGENT PANIC SOS',
                    'severity'       => 'CRITICAL',
                    'description'    => $desc,
                    'latitude'       => $lat,
                    'longitude'      => $lng,
                    'status'         => 'OPEN',
                    'ip_hash'        => hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0')),
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => '🚨 EMERGENCY PANIC SOS SENT! Situation Room has your exact GPS and is dispatching help immediately.',
        ], 201);
    }

    public function adminLiveMapPage()
    {
        if (!$this->isAdminOrWarRoom()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/agent-gps-map'));
        }

        return view('admin-agent-gps-map');
    }

    public function adminOfflineAgentsPage()
    {
        if (!$this->isAdminOrWarRoom()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/offline-agents'));
        }

        return view('admin-offline-agents');
    }

    public function adminAgentMediaPage()
    {
        if (!$this->isAdminOrWarRoom()) {
            return redirect('/war-room-login?next=' . urlencode('/admin/agent-media'));
        }

        return view('admin-agent-media');
    }

    public function adminLiveMap(Request $request)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        if (!Schema::hasTable('field_agents')) {
            return response()->json(['success' => true, 'summary' => ['total' => 0, 'on_shift' => 0, 'online' => 0, 'moving' => 0, 'low_battery' => 0, 'sos' => 0, 'silent' => 0], 'agents' => []]);
        }

        $race = strtoupper(trim((string) $request->query('race', 'ALL')));
        $q = FieldAgent::where('is_active', true)->orderByDesc('sos_active')->orderByDesc('is_on_shift')->orderByDesc('last_seen_at');
        if (in_array($race, ['OHANIVO_REPS', 'EBONYI_GOV'], true)) {
            $q->whereIn('allowed_races', ['BOTH', $race]);
        }

        $now = now();
        $summary = ['total' => 0, 'on_shift' => 0, 'online' => 0, 'moving' => 0, 'low_battery' => 0, 'sos' => 0, 'silent' => 0];

        $rawAgents = $q->take(500)->get();

        // Single batched query for recent GPS pings (last 10 mins, bounded to 4,000 rows for Election Day scale)
        $recentPingsByAgent = collect();
        $latestReplyByAgent = collect();
        if ($rawAgents->isNotEmpty()) {
            $agentIds = $rawAgents->pluck('id')->all();
            if (Schema::hasTable('agent_location_pings')) {
                $recentPingsByAgent = AgentLocationPing::whereIn('field_agent_id', $agentIds)
                    ->where('recorded_at', '>=', $now->copy()->subMinutes(10))
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->limit(4000)
                    ->get(['field_agent_id', 'latitude', 'longitude', 'recorded_at'])
                    ->groupBy('field_agent_id');
            }
            if (Schema::hasTable('agent_sos_messages')) {
                $latestReplyByAgent = \App\Models\AgentSosMessage::whereIn('field_agent_id', $agentIds)
                    ->where('sender_role', 'ADMIN')
                    ->orderByDesc('id')
                    ->limit(500)
                    ->get(['id', 'field_agent_id', 'body', 'message_type', 'acknowledged_at', 'created_at'])
                    ->groupBy('field_agent_id')
                    ->map(fn ($grp) => $grp->first());
            }
        }

        $haversineMeters = static function (float $lat1, float $lng1, float $lat2, float $lng2): float {
            $r = 6371000.0;
            $dLat = deg2rad($lat2 - $lat1);
            $dLng = deg2rad($lng2 - $lng1);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
            return $r * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
        };

        $bearingDeg = static function (float $lat1, float $lng1, float $lat2, float $lng2): int {
            $dLng = deg2rad($lng2 - $lng1);
            $y = sin($dLng) * cos(deg2rad($lat2));
            $x = cos(deg2rad($lat1)) * sin(deg2rad($lat2)) - sin(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos($dLng);
            return ((int) round(rad2deg(atan2($y, $x))) + 360) % 360;
        };

        $cardinal = static function (int $deg): string {
            $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
            return $dirs[(int) round($deg / 45) % 8];
        };

        $agents = $rawAgents->map(function (FieldAgent $a) use ($now, &$summary, $recentPingsByAgent, $latestReplyByAgent, $haversineMeters, $bearingDeg, $cardinal) {
            $summary['total']++;
            $secsAgo = $a->last_seen_at ? max(0, (int) $a->last_seen_at->diffInSeconds($now)) : null;
            $minsAgo = $secsAgo !== null ? intdiv($secsAgo, 60) : null;
            $isOnline = $secsAgo !== null && $secsAgo <= 300; // 5-min live heartbeat window
            $isSilent = $a->is_on_shift && ($minsAgo === null || $minsAgo >= 30);
            $isLowBat = $a->last_battery !== null && $a->last_battery <= 20;

            // Compute live movement telemetry from recent pings when online
            $isMoving = false;
            $movedMeters = 0;
            $speedKmh = 0.0;
            $headingDeg = null;
            $headingCardinal = null;
            $movementMode = 'STATIONARY';
            $recentPath = [];

            if ($isOnline && $recentPingsByAgent->has($a->id)) {
                $pings = $recentPingsByAgent->get($a->id)->take(8)->values();
                $recentPath = $pings->reverse()->values()->map(fn ($p) => [(float) $p->latitude, (float) $p->longitude])->all();

                if ($pings->count() >= 2) {
                    $latest = $pings[0];
                    // Pick an earlier ping within the last 5 minutes that is at least 10s older (or fallback to pings[1])
                    $prev = $pings[1];
                    for ($i = 1; $i < $pings->count(); $i++) {
                        $dtCand = ($latest->recorded_at && $pings[$i]->recorded_at)
                            ? abs($latest->recorded_at->diffInSeconds($pings[$i]->recorded_at))
                            : 0;
                        if ($dtCand >= 10 && $dtCand <= 300) {
                            $prev = $pings[$i];
                            break;
                        }
                    }

                    $dist = $haversineMeters((float) $prev->latitude, (float) $prev->longitude, (float) $latest->latitude, (float) $latest->longitude);
                    $dtSec = ($latest->recorded_at && $prev->recorded_at)
                        ? max(1, (int) abs($latest->recorded_at->diffInSeconds($prev->recorded_at)))
                        : 60;
                    $latestAgeSec = $latest->recorded_at ? max(0, (int) $latest->recorded_at->diffInSeconds($now)) : 999;
                    $calcSpeedKmh = round(($dist / $dtSec) * 3.6, 1);

                    // Require >= 20m displacement within the last 4 mins and plausible road speed (<= 180 km/h) to filter GPS jitter
                    if ($latestAgeSec <= 240 && $dist >= 20.0 && $calcSpeedKmh <= 180.0) {
                        $isMoving = true;
                        $movedMeters = (int) round($dist);
                        $speedKmh = $calcSpeedKmh;
                        $headingDeg = $bearingDeg((float) $prev->latitude, (float) $prev->longitude, (float) $latest->latitude, (float) $latest->longitude);
                        $headingCardinal = $cardinal($headingDeg);
                        $movementMode = $speedKmh >= 15.0 ? 'MOVING_VEHICLE' : 'MOVING_FOOT';
                        $summary['moving']++;
                    }
                }
            }

            if ($a->is_on_shift) {
                $summary['on_shift']++;
            }
            if ($isOnline) {
                $summary['online']++;
            }
            if ($isLowBat) {
                $summary['low_battery']++;
            }
            if ($a->sos_active) {
                $summary['sos']++;
            }
            if ($isSilent) {
                $summary['silent']++;
            }

            $status = 'OFF_SHIFT';
            if ($a->sos_active) {
                $status = 'SOS';
            } elseif ($isSilent) {
                $status = 'SILENT';
            } elseif ($isOnline && $isLowBat) {
                $status = 'LOW_BATTERY';
            } elseif ($isOnline) {
                $status = 'ONLINE';
            } elseif ($a->is_on_shift) {
                $status = 'OFFLINE';
            }

            return [
                'id'                    => $a->id,
                'agent_code'            => $a->agent_code,
                'name'                  => $a->name,
                'phone'                 => $a->phone,
                'allowed_races'         => $a->allowed_races,
                'assigned_lga'          => $a->assigned_lga,
                'assigned_ward'         => $a->assigned_ward,
                'assigned_polling_unit' => $a->assigned_polling_unit,
                'device_platform'       => $a->device_platform ?: 'ANDROID',
                'recovery_email'        => $a->recovery_email,
                'is_on_shift'           => (bool) $a->is_on_shift,
                'is_online'             => $isOnline,
                'is_moving'             => $isMoving,
                'moved_meters'          => $movedMeters,
                'speed_kmh'             => $speedKmh,
                'heading_deg'           => $headingDeg,
                'heading_cardinal'      => $headingCardinal,
                'movement_mode'         => $movementMode,
                'recent_path'           => $isMoving ? $recentPath : [],
                'minutes_since_seen'    => $minsAgo,
                'likely_dead_battery'   => !$isOnline && $a->last_battery !== null && $a->last_battery <= 15 && !$a->is_charging,
                'status'                => $status,
                'lat'                   => $a->last_lat,
                'lng'                   => $a->last_lng,
                'accuracy'              => $a->last_accuracy,
                'battery_pct'           => $a->last_battery,
                'is_charging'           => (bool) $a->is_charging,
                'sos_active'            => (bool) $a->sos_active,
                'sos_note'              => $a->sos_note,
                'sos_ago'               => $a->sos_triggered_at?->diffForHumans(),
                'latest_sos_reply'      => $latestReplyByAgent->get($a->id)?->body,
                'sos_reply_acked'       => $latestReplyByAgent->get($a->id)?->acknowledged_at !== null,
                'sos_reply_ago'         => $latestReplyByAgent->get($a->id)?->created_at?->diffForHumans(),
                'last_seen_ago'         => $a->last_seen_at?->diffForHumans() ?? 'No GPS ping yet',
                'last_checkin_ago'      => $a->last_checkin_at?->diffForHumans() ?? 'No check-in yet',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'agents'  => $agents,
        ]);
    }

    public function adminAgentTrail(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $pings = Schema::hasTable('agent_location_pings')
            ? AgentLocationPing::where('field_agent_id', $agent->id)
                ->orderByDesc('recorded_at')
                ->take(120)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AgentLocationPing $p) => [
                    'lat'         => $p->latitude,
                    'lng'         => $p->longitude,
                    'accuracy'    => $p->accuracy,
                    'battery_pct' => $p->battery_pct,
                    'is_sos'      => $p->is_sos,
                    'source'      => $p->source,
                    'time'        => $p->recorded_at?->format('g:i A') ?? '',
                ])
            : collect();

        return response()->json([
            'success' => true,
            'agent'   => [
                'id'         => $agent->id,
                'name'       => $agent->name,
                'agent_code' => $agent->agent_code,
            ],
            'pings'   => $pings,
        ]);
    }

    public function adminClearAgentSos(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }
        $agent->sos_active = false;
        $agent->sos_note = null;
        if ($agent->is_on_shift) {
            $agent->gps_status = 'ACTIVE';
        }
        $agent->save();

        return response()->json(['success' => true, 'message' => "SOS alert cleared for {$agent->name}."]);
    }

    /**
     * Pin a recovered phone coordinate discovered via Google Find Phone (Android)
     * or Apple Find My (iPhone) directly onto the War Room map without falsely
     * marking an offline/dead phone as actively on-shift online.
     */
    public function adminPinRecoveryLocation(Request $request, int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'provider'  => 'required|string|in:GOOGLE_FIND_PHONE,APPLE_FIND_MY,MANUAL_RECOVERY',
            'note'      => 'nullable|string|max:220',
        ]);

        $lat = round((float) $validated['latitude'], 7);
        $lng = round((float) $validated['longitude'], 7);

        if (abs($lat) < 0.0001 && abs($lng) < 0.0001) {
            return response()->json(['error' => 'Invalid GPS coordinates (0, 0). Please paste valid phone coordinates.'], 422);
        }

        $provider = (string) $validated['provider'];
        $note = trim((string) ($validated['note'] ?? ''));

        $agent = DB::transaction(function () use ($id, $lat, $lng, $provider) {
            $locked = FieldAgent::whereKey($id)->lockForUpdate()->first();
            if (!$locked) {
                return null;
            }

            $locked->last_lat = $lat;
            $locked->last_lng = $lng;
            $locked->last_accuracy = 15;
            if (!$locked->is_on_shift || !$locked->last_seen_at || $locked->last_seen_at->lt(now()->subMinutes(10))) {
                $locked->gps_status = 'RECOVERY_PIN';
            }
            $locked->save();

            if (Schema::hasTable('agent_location_pings')) {
                DB::table('agent_location_pings')->insertOrIgnore([
                    'field_agent_id' => $locked->id,
                    'client_ping_id' => 'rec-' . Str::uuid()->toString(),
                    'latitude'       => $lat,
                    'longitude'      => $lng,
                    'accuracy'       => 15,
                    'battery_pct'    => $locked->last_battery,
                    'is_charging'    => (bool) $locked->is_charging,
                    'is_sos'         => false,
                    'source'         => $provider,
                    'recorded_at'    => now(),
                    'created_at'     => now(),
                ]);
            }

            return $locked;
        });

        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $providerLabel = match ($provider) {
            'GOOGLE_FIND_PHONE' => 'Google Find Phone (Android)',
            'APPLE_FIND_MY'     => 'Apple Find My (iPhone)',
            default             => 'Phone Finder Recovery',
        };

        return response()->json([
            'success'  => true,
            'message'  => "Pinned {$agent->name}'s location from {$providerLabel}" . ($note !== '' ? " ({$note})" : '') . '.',
            'agent'    => [
                'id'         => $agent->id,
                'name'       => $agent->name,
                'agent_code' => $agent->agent_code,
                'lat'        => $agent->last_lat,
                'lng'        => $agent->last_lng,
                'provider'   => $provider,
            ],
        ]);
    }

    public function downloadAndroidApk()
    {
        $apkPath = public_path('downloads/AnyichuksAgent.apk');
        if (!is_file($apkPath)) {
            return response()->json(['error' => 'Android APK build is being prepared. Please use /agent-login in your browser meanwhile.'], 404);
        }

        return response()->download($apkPath, 'AnyichuksAgent-FieldTracker.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    /**
     * Serve an Apple iOS Web Clip Configuration Profile (.mobileconfig).
     * When tapped on an iPhone in Safari, iOS downloads the profile and installs a
     * full-screen standalone "Anyichuks Agent" app icon directly onto the iPhone Home Screen.
     */
    public function downloadIphoneProfile()
    {
        $iconPath = public_path('images/apple-touch-icon.png');
        if (!is_file($iconPath)) {
            $iconPath = public_path('images/favicon.jpg');
        }
        $iconXml = '';
        if (is_file($iconPath)) {
            $b64 = chunk_split(base64_encode((string) file_get_contents($iconPath)), 76, "\n");
            $iconXml = "\t\t\t<key>Icon</key>\n\t\t\t<data>\n" . trim($b64) . "\n\t\t\t</data>\n";
        }

        $targetUrl = htmlspecialchars(url('/agent-login'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
	<key>PayloadContent</key>
	<array>
		<dict>
			<key>FullScreen</key>
			<true/>
{$iconXml}			<key>IsRemovable</key>
			<true/>
			<key>Label</key>
			<string>Anyichuks Agent</string>
			<key>PayloadDescription</key>
			<string>Adds the official Anyi Ga Emeya 2027 Field Agent App icon directly to your iPhone Home Screen.</string>
			<key>PayloadDisplayName</key>
			<string>Anyichuks Agent App</string>
			<key>PayloadIdentifier</key>
			<string>org.anyigaemeya.agent.webclip</string>
			<key>PayloadType</key>
			<string>com.apple.webClip.managed</string>
			<key>PayloadUUID</key>
			<string>A2027001-EB01-4F27-9A11-000000000002</string>
			<key>PayloadVersion</key>
			<integer>1</integer>
			<key>Precomposed</key>
			<true/>
			<key>URL</key>
			<string>{$targetUrl}</string>
		</dict>
	</array>
	<key>PayloadDescription</key>
	<string>Official Anyi Ga Emeya 2027 Field Agent App for Ebonyi State &amp; Ohanivo. Installs the full-screen app icon directly onto your iPhone Home Screen.</string>
	<key>PayloadDisplayName</key>
	<string>Anyichuks 2027 Field Agent App</string>
	<key>PayloadIdentifier</key>
	<string>org.anyigaemeya.agent.profile</string>
	<key>PayloadOrganization</key>
	<string>Anyi Ga Emeya 2027 Campaign</string>
	<key>PayloadRemovalDisallowed</key>
	<false/>
	<key>PayloadType</key>
	<string>Configuration</string>
	<key>PayloadUUID</key>
	<string>A2027001-EB01-4F27-9A11-000000000001</string>
	<key>PayloadVersion</key>
	<integer>1</integer>
</dict>
</plist>
XML;

        return response($xml, 200, [
            'Content-Type'           => 'application/x-apple-aspen-config',
            'Content-Disposition'    => 'attachment; filename="AnyichuksAgent-iPhone.mobileconfig"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            @unlink($dir . '/' . $f);
        }
        @rmdir($dir);
    }
}
