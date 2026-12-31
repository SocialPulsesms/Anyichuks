<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use App\Models\Mention;

Route::get('/', function () {
    $cacheKey = 'homepage_html_v3_' . @filemtime(resource_path('views/welcome.blade.php')) . '_' . @filemtime(public_path('build/manifest.json'));

    if (app()->runningUnitTests()) {
        $breakingNews = app(\App\Services\LiveNewsTickerService::class)->getHeadlines(18);
        $html = view('welcome', compact('breakingNews'))->render();
    } else {
        $html = Cache::remember($cacheKey, 120, function () {
            $breakingNews = app(\App\Services\LiveNewsTickerService::class)->getHeadlines(18);
            return view('welcome', compact('breakingNews'))->render();
        });
    }

    return response($html, 200, [
        'Content-Type'  => 'text/html; charset=UTF-8',
        'Cache-Control' => 'public, max-age=60, s-maxage=120, stale-while-revalidate=300',
        'Vary'          => 'Accept-Encoding',
    ]);
})->withoutMiddleware('web');

Route::get('/api/breaking-news', function () {
    $breakingNews = app(\App\Services\LiveNewsTickerService::class)->getHeadlines(18);
    return response()->json([
        'status' => 'success',
        'count' => count($breakingNews),
        'items' => $breakingNews
    ], 200, [
        'Cache-Control' => 'public, max-age=60, s-maxage=120, stale-while-revalidate=180',
    ]);
})->withoutMiddleware('web');

Route::get('/contact', function () {
    return view('contact');
});

Route::post('/api/ai-chat', function (Request $request, \App\Services\AnyichuksAiService $aiService) {
    $validated = $request->validate([
        'message' => 'required|string|min:1|max:2500',
        'history' => 'nullable|array|max:24',
        'history.*.role' => 'nullable|string|in:user,model,assistant',
        'history.*.text' => 'nullable|string|max:2000',
    ]);

    $history = array_map(function ($turn) {
        $role = ($turn['role'] ?? 'user') === 'user' ? 'user' : 'model';
        return ['role' => $role, 'text' => (string) ($turn['text'] ?? '')];
    }, $validated['history'] ?? []);

    $result = $aiService->respond($validated['message'], $history);

    return response()->json($result);
})->middleware('throttle:30,1');

// GET /contacts-login: render the secret login screen
Route::get('/contacts-login', function () {
    if (session('admin_logged_in') === true) {
        return redirect('/contacts-dashboard');
    }
    return view('contacts-login');
});

// POST /contacts-login: process login credentials (timing-safe + throttled + live .env read)
Route::post('/contacts-login', function (Request $request) {
    $password = (string) $request->input('password', '');
    $correctPassword = (string) config('services.admin.password', '');
    if (!app()->runningUnitTests() && is_file(base_path('.env')) && is_readable(base_path('.env'))) {
        foreach ((@file(base_path('.env'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) as $line) {
            $trimmed = trim($line);
            if (!str_starts_with($trimmed, 'ADMIN_PASSWORD=')) {
                continue;
            }
            $val = trim(substr($trimmed, strlen('ADMIN_PASSWORD=')));
            if (strlen($val) >= 2 && (
                ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                ($val[0] === "'" && $val[strlen($val) - 1] === "'")
            )) {
                $val = substr($val, 1, -1);
            }
            $correctPassword = $val;
            break;
        }
    }

    if ($correctPassword !== '' && hash_equals($correctPassword, $password)) {
        $request->session()->regenerate();
        session(['admin_logged_in' => true]);
        return response()->json(['success' => true]);
    }

    return response()->json([
        'success' => false,
        'error' => 'Incorrect administrative password. Access denied.'
    ], 422);
})->middleware('throttle:10,1');

// POST /contacts-logout: log out the administrator (locks CRM & War Rooms)
Route::post('/contacts-logout', function () {
    session()->forget(['admin_logged_in', 'war_room_logged_in']);
    return redirect('/');
});

// GET /contacts-dashboard: secret administrative page to view requests (Protected)
Route::get('/contacts-dashboard', function () {
    if (session('admin_logged_in') !== true) {
        return redirect('/contacts-login');
    }

    $filePath = storage_path('app/contacts.json');
    $contacts = [];
    if (file_exists($filePath)) {
        $contacts = json_decode(file_get_contents($filePath), true) ?: [];
    }

    // Load Campaign Volunteers
    $vPath = storage_path('app/campaign_volunteers.json');
    $volunteers = [];
    if (file_exists($vPath)) {
        $volunteers = json_decode(file_get_contents($vPath), true) ?: [];
    }
    usort($volunteers, function ($a, $b) {
        return strtotime($b['created_at'] ?? 'now') - strtotime($a['created_at'] ?? 'now');
    });

    // Sort contacts by newest first
    usort($contacts, function ($a, $b) {
        return strtotime($b['created_at'] ?? 'now') - strtotime($a['created_at'] ?? 'now');
    });

    // Load Live Feed Posts, Active Streams, Members, Form EC8A Sheets & SOS Incidents for Admin
    $communityPosts = collect();
    $liveStreams = collect();
    $movementMembers = collect();
    $ec8aResults = collect();
    $electionIncidents = collect();
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('movement_members')) {
            app(\App\Services\MovementMemberService::class)->syncFromVolunteerJson(true);
            $movementMembers = \App\Models\MovementMember::orderByDesc('is_accredited')
                ->orderByDesc('created_at')
                ->take(200)
                ->get();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('community_posts')) {
            $communityPosts = \App\Models\CommunityPost::withCount('comments')
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at')
                ->take(50)
                ->get();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('live_streams')) {
            $liveStreams = \App\Models\LiveStream::where('status', 'LIVE')
                ->orderByDesc('created_at')
                ->take(30)
                ->get();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('election_results')) {
            $ec8aResults = \App\Models\ElectionResult::orderBy('is_verified')
                ->orderByDesc('created_at')
                ->take(80)
                ->get();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('election_incidents')) {
            $electionIncidents = \App\Models\ElectionIncident::orderByRaw("CASE status WHEN 'OPEN' THEN 0 WHEN 'DISPATCHED' THEN 1 ELSE 2 END")
                ->orderByDesc('created_at')
                ->take(80)
                ->get();
        }
    } catch (\Throwable) {
        // graceful fallback
    }

    return view('contacts-dashboard', compact(
        'contacts',
        'volunteers',
        'communityPosts',
        'liveStreams',
        'movementMembers',
        'ec8aResults',
        'electionIncidents'
    ));
});

// POST /api/contacts: save a new contact request to server JSON database
Route::post('/api/contacts', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'phone' => 'required|string|max:50',
        'location' => 'required|string|max:255',
        'reason' => 'required|string|max:255',
        'message' => 'required|string|max:2000',
    ]);

    $filePath = storage_path('app/contacts.json');
    $dirPath = dirname($filePath);
    
    if (!is_dir($dirPath)) {
        mkdir($dirPath, 0755, true);
    }

    $contacts = [];
    if (file_exists($filePath)) {
        $contacts = json_decode(file_get_contents($filePath), true) ?: [];
    }

    // Generate a unique Reference ID
    $refId = 'ANYI-' . rand(10000, 99999) . '-26';

    $newRecord = [
        'id' => $refId,
        'name' => $validated['name'],
        'email' => $validated['email'],
        'phone' => $validated['phone'],
        'location' => $validated['location'],
        'reason' => $validated['reason'],
        'message' => $validated['message'],
        'created_at' => now()->toDateTimeString(),
        'replies' => [], // Empty replies list by default
    ];

    $contacts[] = $newRecord;
    file_put_contents($filePath, json_encode($contacts, JSON_PRETTY_PRINT), LOCK_EX);

    return response()->json([
        'success' => true,
        'ref_id' => $refId,
        'name' => $validated['name'],
        'email' => $validated['email'],
        'reason' => $validated['reason']
    ]);
})->middleware('throttle:15,1');

// DELETE /api/contacts/{id}: remove a contact request from server (Protected)
Route::delete('/api/contacts/{id}', function ($id) {
    if (session('admin_logged_in') !== true) {
        return response()->json(['error' => 'Unauthorized.'], 403);
    }

    $filePath = storage_path('app/contacts.json');
    
    if (!file_exists($filePath)) {
        return response()->json(['error' => 'No records found.'], 404);
    }

    $contacts = json_decode(file_get_contents($filePath), true) ?: [];
    $filtered = array_filter($contacts, function ($item) use ($id) {
        return ($item['id'] ?? '') !== $id;
    });

    // Reset array keys
    $filtered = array_values($filtered);
    file_put_contents($filePath, json_encode($filtered, JSON_PRETTY_PRINT), LOCK_EX);

    return response()->json(['success' => true]);
});

// POST /api/contacts/{id}/reply: reply to a request and send email (Protected)
Route::post('/api/contacts/{id}/reply', function (Request $request, $id) {
    if (session('admin_logged_in') !== true) {
        return response()->json(['error' => 'Unauthorized.'], 403);
    }

    $request->validate([
        'reply' => 'required|string|max:3000',
    ]);

    $replyText = $request->input('reply');
    $filePath = storage_path('app/contacts.json');

    if (!file_exists($filePath)) {
        return response()->json(['error' => 'No records found.'], 404);
    }

    $contacts = json_decode(file_get_contents($filePath), true) ?: [];
    $found = false;
    $clientEmail = '';
    $clientName = '';

    foreach ($contacts as &$item) {
        if (($item['id'] ?? '') === $id) {
            $found = true;
            $clientName = $item['name'] ?? 'Valued Client';
            $clientEmail = $item['email'] ?? '';
            
            // Ensure replies array exists
            if (!isset($item['replies']) || !is_array($item['replies'])) {
                $item['replies'] = [];
            }

            $item['replies'][] = [
                'message' => $replyText,
                'created_at' => now()->toDateTimeString(),
            ];
            break;
        }
    }

    if (!$found) {
        return response()->json(['error' => 'Record not found.'], 404);
    }

    // Save changes back to server database file
    file_put_contents($filePath, json_encode($contacts, JSON_PRETTY_PRINT), LOCK_EX);

    // Send email using Laravel's mail client (gracefully logged in dev environment, sent in production)
    if (!empty($clientEmail)) {
        try {
            Mail::raw("Dear {$clientName},\n\nDr. Ifeanyi Chukwuma Odii has replied to your contact inquiry (Ref: {$id}):\n\n\"{$replyText}\"\n\nBest regards,\nExecutive Office of Dr. Ifeanyi Chukwuma Odii", function ($message) use ($clientEmail, $id) {
                $message->to($clientEmail)
                        ->subject("Reply to Contact Inquiry - Dr. Ifeanyi Chukwuma Odii");
            });
        } catch (\Exception $e) {
            // Log exception but do not fail the request
            Log::error("Failed sending email reply to {$clientEmail}: " . $e->getMessage());
        }
    }

    return response()->json(['success' => true]);
});

// --- EXECUTIVE HEADQUARTERS & MEDIA INTELLIGENCE ROUTES ---
use App\Http\Controllers\CommunityFeedController;
use App\Http\Controllers\ElectionWarRoomController;
use App\Http\Controllers\ExecutiveWarRoomDashboardController;
use App\Http\Controllers\FieldAgentPortalController;
use App\Http\Controllers\MediaIntelligenceController;
use App\Http\Controllers\PressController;
use App\Http\Controllers\ExecutiveSearchController;
use App\Http\Controllers\ImpactMapController;
use App\Http\Controllers\SystemHealthController;

// --- COMMUNITY SOCIAL FEED & ELECTION DAY GO-LIVE SITUATION ROOM ---
Route::get('/live-feed', [CommunityFeedController::class, 'index']);
Route::get('/agent-upload', fn () => redirect('/agent-login?race=EBONYI_GOV'));

// --- SECURED ACCREDITED FIELD AGENT PORTAL (PHONE + 6-DIGIT PIN, IGBOKE & ANYICHUKS) ---
Route::get('/agent-login', [FieldAgentPortalController::class, 'showLogin']);
Route::post('/agent-login', [FieldAgentPortalController::class, 'login'])->middleware('throttle:10,1,agent_web_login');
Route::post('/agent-logout', [FieldAgentPortalController::class, 'logout']);
Route::get('/agent-portal', [FieldAgentPortalController::class, 'portal']);
Route::get('/download/agent-apk', [FieldAgentPortalController::class, 'downloadAndroidApk']);
Route::get('/download/iphone-app', [FieldAgentPortalController::class, 'downloadIphoneProfile']);
Route::post('/api/agent/mobile-login', [FieldAgentPortalController::class, 'mobileLogin'])->middleware('throttle:15,1,agent_mobile_login');
Route::get('/api/agent/csrf-token', [FieldAgentPortalController::class, 'csrfToken']);
Route::post('/api/agent/shift', [FieldAgentPortalController::class, 'updateShift'])->middleware('throttle:60,1,agent_shift');
Route::post('/api/agent/location-pings', [FieldAgentPortalController::class, 'storeLocationPings'])->middleware('throttle:120,1,agent_location_pings');
Route::post('/api/agent/heartbeat', [FieldAgentPortalController::class, 'heartbeat'])->middleware('throttle:120,1,agent_heartbeat');
Route::post('/api/agent/panic-sos', [FieldAgentPortalController::class, 'triggerPanicSos'])->middleware('throttle:20,1,agent_panic_sos');
Route::post('/api/agent/ec8a', [FieldAgentPortalController::class, 'storeEc8a'])->middleware('throttle:40,1,agent_ec8a');
Route::post('/api/agent/media-chunk', [FieldAgentPortalController::class, 'uploadMediaChunk'])->middleware('throttle:240,1,agent_media_chunk');
Route::post('/api/agent/reports', [FieldAgentPortalController::class, 'storeReport'])->middleware('throttle:40,1,agent_reports');
Route::get('/api/agent/my-submissions', [FieldAgentPortalController::class, 'mySubmissions']);

// Admin / War Room: Unlimited Accredited Agent Management, Live GPS Map & Private Field Media Desk
Route::get('/admin/agent-gps-map', [FieldAgentPortalController::class, 'adminLiveMapPage']);
Route::get('/admin/offline-agents', [FieldAgentPortalController::class, 'adminOfflineAgentsPage']);
Route::get('/api/admin/agents', [FieldAgentPortalController::class, 'adminListAgents']);
Route::get('/api/admin/agents/live-map', [FieldAgentPortalController::class, 'adminLiveMap']);
Route::get('/api/admin/agents/{id}/trail', [FieldAgentPortalController::class, 'adminAgentTrail']);
Route::post('/api/admin/agents/{id}/clear-sos', [FieldAgentPortalController::class, 'adminClearAgentSos']);
Route::post('/api/admin/agents/{id}/pin-recovery-location', [FieldAgentPortalController::class, 'adminPinRecoveryLocation'])->middleware('throttle:30,1,pin_recovery_loc');

// Two-Way SOS Dispatch Replies (Text + 2G Walkie-Talkie Voice Clips) & In-App Low-Bandwidth Voice Calls
// Each route uses an isolated named throttle bucket so polling never collides with Answer/Start/End on shared WiFi/NAT!
Route::post('/api/admin/agents/{id}/sos-reply', [\App\Http\Controllers\AgentDispatchCallController::class, 'adminSendSosReply'])->middleware('throttle:120,1,sos_reply');
Route::get('/api/admin/agents/{id}/sos-messages', [\App\Http\Controllers\AgentDispatchCallController::class, 'adminListSosMessages']);
Route::post('/api/agent/sos-ack', [\App\Http\Controllers\AgentDispatchCallController::class, 'agentAckOrReply'])->middleware('throttle:120,1,sos_ack');
Route::get('/api/agent/dispatch-poll', [\App\Http\Controllers\AgentDispatchCallController::class, 'agentDispatchPoll'])->middleware('throttle:300,1,dispatch_poll');
Route::post('/api/agent/call/start', [\App\Http\Controllers\AgentDispatchCallController::class, 'agentStartCall'])->middleware('throttle:60,1,agent_call_start');
Route::post('/api/admin/agents/{id}/call/start', [\App\Http\Controllers\AgentDispatchCallController::class, 'adminStartCall'])->middleware('throttle:120,1,admin_call_start');
Route::post('/api/call/{id}/answer', [\App\Http\Controllers\AgentDispatchCallController::class, 'answerCall'])->middleware('throttle:120,1,call_answer');
Route::post('/api/call/{id}/ice', [\App\Http\Controllers\AgentDispatchCallController::class, 'postIceAndLocation'])->middleware('throttle:600,1,call_ice');
Route::get('/api/call/{id}/state', [\App\Http\Controllers\AgentDispatchCallController::class, 'callState'])->middleware('throttle:600,1,call_state');
Route::post('/api/call/{id}/end', [\App\Http\Controllers\AgentDispatchCallController::class, 'endCall'])->middleware('throttle:120,1,call_end');
Route::post('/api/call/{id}/audio/push', [\App\Http\Controllers\AgentDispatchCallController::class, 'pushAudioFrame']);
Route::get('/api/call/{id}/audio/pull', [\App\Http\Controllers\AgentDispatchCallController::class, 'pullAudioFrames']);
Route::get('/api/admin/calls/active', [\App\Http\Controllers\AgentDispatchCallController::class, 'adminActiveCalls']);
Route::get('/api/call/voice-clip/{messageId}', [\App\Http\Controllers\AgentDispatchCallController::class, 'streamVoiceClip']);
Route::post('/api/admin/agents', [FieldAgentPortalController::class, 'adminCreateAgent'])->middleware('throttle:60,1,admin_create_agent');
Route::post('/api/admin/agents/{id}/toggle-active', [FieldAgentPortalController::class, 'adminToggleAgent']);
Route::post('/api/admin/agents/{id}/reset-pin', [FieldAgentPortalController::class, 'adminResetAgentPin']);
Route::post('/api/admin/agents/{id}/recovery', [FieldAgentPortalController::class, 'adminUpdateRecovery']);
Route::delete('/api/admin/agents/{id}', [FieldAgentPortalController::class, 'adminDeleteAgent']);
Route::get('/api/admin/field-reports', [FieldAgentPortalController::class, 'adminListFieldReports']);
Route::post('/api/admin/field-reports/{id}/status', [FieldAgentPortalController::class, 'adminUpdateFieldReportStatus']);
Route::post('/api/admin/field-reports/{id}/publish', [FieldAgentPortalController::class, 'adminPublishFieldReport']);
Route::delete('/api/admin/field-reports/{id}', [FieldAgentPortalController::class, 'adminDeleteFieldReport']);
Route::get('/api/live-feed/posts', [CommunityFeedController::class, 'listPosts']);
Route::post('/api/live-feed/upload-chunk', [CommunityFeedController::class, 'uploadChunk'])->middleware('throttle:240,1');
Route::post('/api/live-feed/posts', [CommunityFeedController::class, 'storePost'])->middleware('throttle:30,1');
Route::delete('/api/live-feed/posts/{id}', [CommunityFeedController::class, 'destroyOwnPost'])->middleware('throttle:30,1');
Route::post('/api/live-feed/posts/{id}/like', [CommunityFeedController::class, 'toggleLike'])->middleware('throttle:120,1');
Route::post('/api/live-feed/posts/{id}/comments', [CommunityFeedController::class, 'storeComment'])->middleware('throttle:40,1');
Route::post('/api/live-feed/posts/{id}/share', [CommunityFeedController::class, 'recordShare'])->middleware('throttle:120,1');

// Option A: Registered Member Verification & 15-Second Signup for Go Live
Route::post('/api/live-feed/member-verify', [ElectionWarRoomController::class, 'verifyMember'])->middleware('throttle:30,1');
Route::post('/api/live-feed/member-register', [ElectionWarRoomController::class, 'registerMember'])->middleware('throttle:25,1');

// Live Streams (NAT-safe high-capacity frame push for 100+ simultaneous mobile broadcasters)
Route::get('/api/live-streams', [CommunityFeedController::class, 'listStreams']);
Route::post('/api/live-streams/start', [CommunityFeedController::class, 'startStream'])->middleware('throttle:30,1');
Route::post('/api/live-streams/{id}/frame', [CommunityFeedController::class, 'pushStreamFrame'])->middleware('throttle:600,1');
Route::post('/api/live-streams/{id}/end', [CommunityFeedController::class, 'endStream'])->middleware('throttle:60,1');

// Election Day War Room: 13-LGA Pulse, Form EC8A Collation Portal & SOS Incident Desk
Route::get('/api/election/lga-pulse', [ElectionWarRoomController::class, 'lgaPulse']);
Route::get('/api/election/ec8a', [ElectionWarRoomController::class, 'listEc8a']);
Route::post('/api/election/ec8a', [ElectionWarRoomController::class, 'storeEc8a'])->middleware('throttle:30,1');
Route::post('/api/election/incidents', [ElectionWarRoomController::class, 'storeIncident'])->middleware('throttle:30,1');

// Admin Moderation & Election Desk Controls
Route::post('/api/admin/live-feed/posts/{id}/toggle-pin', [CommunityFeedController::class, 'adminTogglePin']);
Route::post('/api/admin/live-feed/posts/{id}/toggle-verify', [CommunityFeedController::class, 'adminToggleVerify']);
Route::delete('/api/admin/live-feed/posts/{id}', [CommunityFeedController::class, 'adminDeletePost']);
Route::delete('/api/admin/live-feed/comments/{id}', [CommunityFeedController::class, 'adminDeleteComment']);
Route::post('/api/admin/members/{id}/toggle-accredit', [ElectionWarRoomController::class, 'adminToggleMemberAccredit']);
Route::post('/api/admin/members/{id}/toggle-ban', [ElectionWarRoomController::class, 'adminToggleMemberBan']);
Route::post('/api/admin/election/ec8a/{id}/toggle-verify', [ElectionWarRoomController::class, 'adminToggleVerifyEc8a']);
Route::delete('/api/admin/election/ec8a/{id}', [ElectionWarRoomController::class, 'adminDeleteEc8a']);
Route::post('/api/admin/election/incidents/{id}/status', [ElectionWarRoomController::class, 'adminUpdateIncidentStatus']);
Route::delete('/api/admin/election/incidents/{id}', [ElectionWarRoomController::class, 'adminDeleteIncident']);

// Executive Side-by-Side Election War Rooms (Dedicated Shared War Room Password Lock)
Route::get('/war-room-login', [ExecutiveWarRoomDashboardController::class, 'showLogin']);
Route::post('/war-room-login', [ExecutiveWarRoomDashboardController::class, 'authenticate'])->middleware('throttle:10,1');
Route::post('/war-room-logout', [ExecutiveWarRoomDashboardController::class, 'logout']);

Route::get('/admin/war-room', [ExecutiveWarRoomDashboardController::class, 'index']);
Route::get('/admin/ohanivo-war-room', [ExecutiveWarRoomDashboardController::class, 'ohanivoIndex']);
Route::get('/ohanivo-upload', fn () => redirect('/agent-login?race=OHANIVO_REPS'));
Route::post('/api/ohanivo/ec8a', [ExecutiveWarRoomDashboardController::class, 'storeOhanivoPublicEc8a'])->middleware('throttle:30,1');

Route::get('/api/admin/war-room/state', [ExecutiveWarRoomDashboardController::class, 'liveState']);
Route::get('/api/admin/war-room/drilldown', [ExecutiveWarRoomDashboardController::class, 'drilldown']);
Route::post('/api/admin/war-room/verify/{id}', [ExecutiveWarRoomDashboardController::class, 'verifyAgentSheet']);
Route::post('/api/admin/war-room/agent-entry', [ExecutiveWarRoomDashboardController::class, 'storeAdminAgentResult']);
Route::delete('/api/admin/war-room/agent-sheet/{id}', [ExecutiveWarRoomDashboardController::class, 'deleteAgentSheet']);
Route::post('/api/admin/war-room/inec-entry', [ExecutiveWarRoomDashboardController::class, 'storeInecResult']);
Route::post('/api/admin/war-room/inec-bulk-import', [ExecutiveWarRoomDashboardController::class, 'bulkImportInecResults'])->middleware('throttle:30,1');
Route::delete('/api/admin/war-room/inec-entry/{id}', [ExecutiveWarRoomDashboardController::class, 'deleteInecResult']);
Route::post('/api/admin/war-room/scan-ec8a', [ExecutiveWarRoomDashboardController::class, 'scanEc8a'])->middleware('throttle:60,1');

Route::get('/press', [PressController::class, 'index']);
Route::get('/press/download/{id}', [PressController::class, 'downloadAsset']);
Route::get('/api/search', [ExecutiveSearchController::class, 'search']);
Route::get('/api/impact-map', [ImpactMapController::class, 'data']);
Route::get('/admin/system-health', [SystemHealthController::class, 'index']);

Route::get('/admin/media-intelligence', [MediaIntelligenceController::class, 'dashboard']);
Route::get('/admin/media-intelligence/health', [MediaIntelligenceController::class, 'health']);
Route::get('/api/media-intelligence/stream', [MediaIntelligenceController::class, 'stream']);
Route::post('/api/media-intelligence/run-scan', [MediaIntelligenceController::class, 'runScanNow']);
Route::post('/api/media-intelligence/sentiment/{id}', [MediaIntelligenceController::class, 'overrideSentiment']);
Route::post('/api/media-intelligence/keywords', [MediaIntelligenceController::class, 'manageKeywords']);
Route::post('/api/media-intelligence/providers/{id}', [MediaIntelligenceController::class, 'manageProviders']);
Route::post('/api/media-intelligence/alert-rules', [MediaIntelligenceController::class, 'manageAlertRules']);
Route::post('/api/media-intelligence/alerts/dismiss', [MediaIntelligenceController::class, 'dismissAlerts']);

// --- ANYI GA EMEYA 2027 CAMPAIGN ROUTES ---
Route::post('/api/campaign/volunteer', function (Request $request) {
    $name = trim($request->input('name', ''));
    $phone = trim($request->input('phone', ''));
    $email = trim($request->input('email', ''));
    $lga = trim($request->input('lga', ''));
    $ward = trim($request->input('ward', ''));
    $pollingUnit = mb_substr(trim((string) $request->input('polling_unit', '')), 0, 140);
    $role = trim($request->input('role', 'Grassroots Mobilizer'));

    if (empty($name) || empty($phone) || empty($lga)) {
        return response()->json(['error' => 'Full Name, Phone/WhatsApp number, and LGA are required.'], 422);
    }

    $filePath = storage_path('app/campaign_volunteers.json');
    if (!file_exists(dirname($filePath))) {
        mkdir(dirname($filePath), 0755, true);
    }

    $volunteers = [];
    if (file_exists($filePath)) {
        $volunteers = json_decode(file_get_contents($filePath), true) ?: [];
    }

    // Check if phone already registered
    foreach ($volunteers as $v) {
        if ($v['phone'] === $phone) {
            return response()->json([
                'success' => true,
                'message' => "Welcome back, {$v['name']}! You are already registered as an ANYI GA EMEYA 2027 Ambassador.",
                'registration_id' => $v['registration_id'],
                'data' => $v
            ]);
        }
    }

    $registrationId = 'ANYI27-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $lga), 0, 3)) . '-' . rand(1000, 9999);

    $newVolunteer = [
        'registration_id' => $registrationId,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'lga' => $lga,
        'ward' => $ward,
        'polling_unit' => $pollingUnit,
        'role' => $role,
        'created_at' => now()->toIso8601String()
    ];

    $volunteers[] = $newVolunteer;
    file_put_contents($filePath, json_encode($volunteers, JSON_PRETTY_PRINT), LOCK_EX);

    // Also mirror into movement_members DB so newly registered homepage volunteers can Go Live instantly!
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('movement_members')) {
            $normPhone = \App\Models\MovementMember::normalizePhone($phone);
            if (strlen($normPhone) >= 7) {
                \App\Models\MovementMember::firstOrCreate(
                    ['phone_normalized' => $normPhone],
                    [
                        'registration_id' => $registrationId,
                        'name' => mb_substr($name, 0, 120),
                        'phone' => mb_substr($phone, 0, 40),
                        'email' => $email !== '' ? mb_substr(strtolower($email), 0, 160) : null,
                        'lga' => mb_substr($lga, 0, 80),
                        'ward' => $ward !== '' ? mb_substr($ward, 0, 100) : null,
                        'role' => mb_substr($role, 0, 100),
                    ]
                );
            }
        }
    } catch (\Throwable) {
        // non-blocking mirror
    }

    return response()->json([
        'success' => true,
        'message' => "Congratulations {$name}! You have officially registered as an ANYI GA EMEYA 2027 Ambassador.",
        'registration_id' => $registrationId,
        'total_volunteers' => count($volunteers),
        'data' => $newVolunteer
    ]);
})->middleware('throttle:20,1');

Route::get('/api/campaign/volunteer-stats', function () {
    $filePath = storage_path('app/campaign_volunteers.json');
    $volunteers = [];
    if (file_exists($filePath)) {
        $volunteers = json_decode(file_get_contents($filePath), true) ?: [];
    }

    $lgaCounts = [];
    foreach ($volunteers as $v) {
        $lga = $v['lga'] ?: 'General';
        $lgaCounts[$lga] = ($lgaCounts[$lga] ?? 0) + 1;
    }

    return response()->json([
        'total' => count($volunteers),
        'base_target' => 50000,
        'lga_breakdown' => $lgaCounts
    ]);
});

// Dedicated Campaign Hub 2027
Route::get('/campaign-2027', function () {
    $breakingNews = app(\App\Services\LiveNewsTickerService::class)->getHeadlines(18);
    return view('campaign-2027', compact('breakingNews'));
});

// Grassroots Mobilization & Referral Recruitment System (Public + Protected Admin Logs)
Route::get('/grassroots', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'publicPage']);
Route::get('/api/grassroots/stats', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'publicStats'])
    ->middleware('throttle:60,1,gr_stats');
Route::get('/api/grassroots/recruiter/{code}', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'lookupRecruiter'])
    ->middleware('throttle:60,1,gr_ref');
Route::post('/api/grassroots/register', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'register'])
    ->middleware('throttle:25,1,gr_reg');
Route::post('/api/grassroots/my-portal', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'myPortal'])
    ->middleware('throttle:30,1,gr_portal');

Route::get('/admin/grassroots', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'adminDashboard']);
Route::get('/api/admin/grassroots/overview', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'adminOverview']);
Route::get('/api/admin/grassroots/export', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'adminExportCsv']);
Route::delete('/api/admin/grassroots/members/{id}', [\App\Http\Controllers\GrassrootsMobilizationController::class, 'adminDeleteMember'])
    ->whereNumber('id');



// Campaign Contribution Pledge & Receipt Generator (Pillar 5)
Route::post('/api/campaign/contribute', function (Request $request) {
    $validated = $request->validate([
        'donor_name' => 'nullable|string|max:120',
        'donor_email' => 'nullable|email|max:255',
        'amount' => 'required|numeric|min:1|max:50000000',
        'currency' => 'nullable|string|in:NGN,USD,GBP,EUR',
        'location' => 'nullable|string|max:120',
        'payment_method' => 'nullable|string|max:60',
    ]);

    $donorName = trim((string) ($validated['donor_name'] ?? 'Anonymous Supporter')) ?: 'Anonymous Supporter';
    $donorEmail = trim((string) ($validated['donor_email'] ?? ''));
    $amount = round((float) $validated['amount'], 2);
    $currency = strtoupper(trim((string) ($validated['currency'] ?? 'NGN')));
    $location = trim((string) ($validated['location'] ?? 'Ebonyi / Diaspora'));
    $paymentMethod = trim((string) ($validated['payment_method'] ?? 'Bank Transfer / Paystack'));

    $receiptId = 'ANYI27-PLG-' . random_int(100000, 999999);

    $filePath = storage_path('app/campaign_contributions.json');
    if (!file_exists(dirname($filePath))) {
        mkdir(dirname($filePath), 0755, true);
    }

    $donations = [];
    if (file_exists($filePath)) {
        $donations = json_decode(file_get_contents($filePath), true) ?: [];
    }

    $donationRecord = [
        'receipt_id' => $receiptId,
        'donor_name' => $donorName,
        'donor_email' => $donorEmail,
        'amount' => $amount,
        'currency' => $currency,
        'location' => $location,
        'payment_method' => $paymentMethod,
        'status' => 'Pledge Recorded • Pending Confirmation',
        'timestamp' => now()->toIso8601String()
    ];

    $donations[] = $donationRecord;
    file_put_contents($filePath, json_encode($donations, JSON_PRETTY_PRINT), LOCK_EX);

    return response()->json([
        'success' => true,
        'message' => "Thank you {$donorName}! Your campaign pledge ({$receiptId}) has been recorded by the 2027 Finance Desk.",
        'receipt_id' => $receiptId,
        'receipt' => $donationRecord
    ]);
})->middleware('throttle:15,1');

// SMS & Voice Rally Notification Signup (Pillar 3)
Route::post('/api/campaign/sms-signup', function (Request $request) {
    $validated = $request->validate([
        'phone' => 'required|string|min:7|max:30',
        'community' => 'nullable|string|max:120',
    ]);
    $phone = trim($validated['phone']);
    $community = trim((string) ($validated['community'] ?? 'Ebonyi State')) ?: 'Ebonyi State';

    $filePath = storage_path('app/sms_subscribers.json');
    if (!file_exists(dirname($filePath))) {
        mkdir(dirname($filePath), 0755, true);
    }
    $subs = file_exists($filePath) ? (json_decode(file_get_contents($filePath), true) ?: []) : [];
    $exists = false;
    foreach ($subs as $s) {
        if (($s['phone'] ?? '') === $phone) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        $subs[] = [
            'phone' => $phone,
            'community' => $community,
            'created_at' => now()->toIso8601String(),
        ];
        file_put_contents($filePath, json_encode($subs, JSON_PRETTY_PRINT), LOCK_EX);
    }

    return response()->json([
        'success' => true,
        'message' => "You have been enrolled in Anyi Ga Emeya instant rally SMS broadcasts for {$community}."
    ]);
})->middleware('throttle:20,1');

Route::get('/sitemap.xml', function () {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $xml .= '<url><loc>' . config('app.url') . '/</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>1.0</priority></url>';
    $xml .= '<url><loc>' . config('app.url') . '/campaign-2027</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>0.95</priority></url>';
    $xml .= '<url><loc>' . config('app.url') . '/grassroots</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>0.95</priority></url>';
    $xml .= '<url><loc>' . config('app.url') . '/contact</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>0.8</priority></url>';
    $xml .= '<url><loc>' . config('app.url') . '/live-feed</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>0.95</priority></url>';
    $xml .= '<url><loc>' . config('app.url') . '/press</loc><lastmod>' . now()->toIso8601String() . '</lastmod><priority>0.9</priority></url>';
    $xml .= '</urlset>';
    return response($xml, 200, ['Content-Type' => 'application/xml']);
});

Route::get('/robots.txt', function () {
    $text = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /contacts-dashboard\nDisallow: /contacts-login\nDisallow: /war-room-login\nDisallow: /agent-login\nDisallow: /agent-portal\n\nSitemap: " . config('app.url') . "/sitemap.xml";
    return response($text, 200, ['Content-Type' => 'text/plain']);
});

