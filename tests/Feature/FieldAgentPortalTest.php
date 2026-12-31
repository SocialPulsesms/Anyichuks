<?php

use App\Models\AgentFieldReport;
use App\Models\CommunityPost;
use App\Models\ElectionIncident;
use App\Models\ElectionResult;
use App\Models\FieldAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('public visitors cannot access agent portal or upload EC8A/media/reports without credentials', function () {
    $this->get('/agent-login')->assertStatus(200)->assertSee('Accredited Field Agent Login');
    $this->get('/agent-portal')->assertRedirect('/agent-login');
    $this->get('/agent-upload')->assertRedirect('/agent-login?race=EBONYI_GOV');
    $this->get('/ohanivo-upload')->assertRedirect('/agent-login?race=OHANIVO_REPS');

    $this->postJson('/api/agent/ec8a', [])->assertStatus(401);
    $this->postJson('/api/agent/reports', [])->assertStatus(401);
    $this->postJson('/api/agent/media-chunk', [])->assertStatus(401);
    $this->getJson('/api/agent/my-submissions')->assertStatus(401);
    $this->postJson('/api/election/ec8a', [])->assertStatus(401);
    $this->postJson('/api/ohanivo/ec8a', [])->assertStatus(401);

    // Public admin agent endpoints reject unauthenticated guests
    $this->getJson('/api/admin/agents')->assertStatus(403);
    $this->postJson('/api/admin/agents', [])->assertStatus(403);
    $this->getJson('/api/admin/field-reports')->assertStatus(403);

    // Public robots.txt disallows private agent & war room paths
    $this->get('/robots.txt')
        ->assertStatus(200)
        ->assertSee('Disallow: /agent-login')
        ->assertSee('Disallow: /agent-portal')
        ->assertSee('Disallow: /war-room-login');
});

test('admin can create unlimited accredited agents, never leaks pin_hash, and agents log in via normalized phone + 6-digit PIN', function () {
    $warRoom = $this->withSession(['war_room_logged_in' => true]);

    // Create Agent A with BOTH races (auto-generated 6-digit PIN)
    $createA = $warRoom->postJson('/api/admin/agents', [
        'name' => 'Chukwuma Okafor',
        'phone' => '0803 111 2222',
        'allowed_races' => 'BOTH',
        'assigned_lga' => 'Ohaozara',
        'assigned_ward' => 'Obiozara',
        'assigned_polling_unit' => 'PU 001',
    ])->assertStatus(201)->assertJsonPath('success', true);

    $pinA = (string) $createA->json('issued_pin');
    expect($pinA)->toMatch('/^\d{6}$/');
    expect($createA->json('whatsapp_message'))->toContain($pinA);
    expect($createA->json('agent'))->not->toHaveKey('pin_hash');

    // Duplicate phone rejected cleanly
    $warRoom->postJson('/api/admin/agents', [
        'name' => 'Duplicate Phone',
        'phone' => '+2348031112222',
        'allowed_races' => 'BOTH',
    ])->assertStatus(422);

    // Igboke-only (OHANIVO_REPS) agent rejects non-Ohanivo LGA (e.g. Abakaliki)
    $warRoom->postJson('/api/admin/agents', [
        'name' => 'Wrong LGA Agent',
        'phone' => '08091110000',
        'allowed_races' => 'OHANIVO_REPS',
        'assigned_lga' => 'Abakaliki',
    ])->assertStatus(422);

    // Create Agent B restricted ONLY to OHANIVO_REPS with custom PIN -> tailored Igboke WhatsApp invite
    $createB = $warRoom->postJson('/api/admin/agents', [
        'name' => 'Ngozi Igboke',
        'phone' => '08094445555',
        'pin' => '778899',
        'allowed_races' => 'OHANIVO_REPS',
        'assigned_lga' => 'Ivo',
        'assigned_ward' => 'Akaeze Ukwu',
        'assigned_polling_unit' => 'PU 001 — Central School Akaeze',
    ])->assertStatus(201)->assertJsonPath('issued_pin', '778899');
    expect($createB->json('whatsapp_message'))->toContain('ENGR. FELIX IGBOKE');
    expect($createB->json('whatsapp_message'))->toContain('/agent-login?race=OHANIVO_REPS');
    expect($createB->json('whatsapp_message'))->toContain('PU 001');

    // List agents never leaks pin_hash
    $list = $warRoom->getJson('/api/admin/agents')->assertStatus(200);
    expect($list->json('total'))->toBe(2);
    expect($list->json('active'))->toBe(2);
    expect($list->json('agents.0'))->not->toHaveKey('pin_hash');

    // Flush War Room session and test Agent A login from clean guest session using +234 format!
    $this->flushSession();

    // Wrong PIN fails
    $this->postJson('/agent-login', [
        'phone' => '+2348031112222',
        'pin' => '000000',
    ])->assertStatus(422);

    // Valid Phone (+234 normalized against 0803) + 6-digit PIN succeeds
    $this->postJson('/agent-login', [
        'phone' => '+2348031112222',
        'pin' => $pinA,
        'race' => 'OHANIVO_REPS',
    ])->assertStatus(200)
      ->assertJsonPath('success', true)
      ->assertJsonPath('redirect', '/agent-portal?race=OHANIVO_REPS');

    // Logged-in Field Agent can view /agent-portal, but CANNOT access War Room, CRM, or Admin APIs!
    $this->get('/agent-portal')->assertStatus(200)
        ->assertSee('Chukwuma Okafor')
        ->assertSee('Felix Ogbonnaya Igboke')
        ->assertSee('Dr. Ifeanyi Chukwuma Odii');

    $this->get('/admin/war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/war-room'));
    $this->get('/admin/ohanivo-war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
    $this->get('/contacts-dashboard')->assertRedirect('/contacts-login');
    $this->getJson('/api/admin/agents')->assertStatus(403);
    $this->getJson('/api/admin/field-reports')->assertStatus(403);
});

test('dual-race uploads enforce strict race permissions, magic-byte validation, cross-agent isolation, and instant suspension', function () {
    $warRoom = $this->withSession(['war_room_logged_in' => true]);

    $a = $warRoom->postJson('/api/admin/agents', [
        'name' => 'Agent Dual Race',
        'phone' => '08030001111',
        'pin' => '112233',
        'allowed_races' => 'BOTH',
    ])->assertStatus(201)->json('agent');

    $b = $warRoom->postJson('/api/admin/agents', [
        'name' => 'Agent Ohanivo Only',
        'phone' => '08030002222',
        'pin' => '445566',
        'allowed_races' => 'OHANIVO_REPS',
    ])->assertStatus(201)->json('agent');

    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');

    // 1. Agent B (OHANIVO_REPS only) is blocked from submitting to EBONYI_GOV (403)
    $this->flushSession();
    $this->withSession(['field_agent_id' => $b['id']])->post('/api/agent/ec8a', [
        'election_race' => 'EBONYI_GOV',
        'lga' => 'Abakaliki',
        'ward' => 'Abakpa',
        'polling_unit' => 'PU 001',
        'pdp_votes' => 100,
        'apc_votes' => 50,
        'sheet_image' => UploadedFile::fake()->createWithContent('sheet.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(403);

    // 2. Agent B submits Ohanivo EC8A with non-Ohanivo LGA -> blocked 422
    $this->withSession(['field_agent_id' => $b['id']])->post('/api/agent/ec8a', [
        'election_race' => 'OHANIVO_REPS',
        'lga' => 'Abakaliki',
        'ward' => 'Abakpa',
        'polling_unit' => 'PU 001',
        'pdp_votes' => 100,
        'apc_votes' => 50,
        'sheet_image' => UploadedFile::fake()->createWithContent('sheet.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(422);

    // 3. Agent B submits valid Ohanivo EC8A -> queued for Ohanivo War Room (unverified)
    $ohSub = $this->withSession(['field_agent_id' => $b['id']])->post('/api/agent/ec8a', [
        'election_race' => 'OHANIVO_REPS',
        'lga' => 'Onicha',
        'ward' => 'Isu',
        'polling_unit' => 'PU 002 Central School',
        'pdp_votes' => 350,
        'apc_votes' => 120,
        'third_votes' => 80,
        'sheet_image' => UploadedFile::fake()->createWithContent('oh_sheet.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(201);
    $ohSheetPath = ElectionResult::find($ohSub->json('result.id'))->sheet_image_path;

    // 4. Agent A uploads malicious PHP disguised as video -> rejected 422 by magic-byte finfo
    $this->flushSession();
    $this->withSession(['field_agent_id' => $a['id']])->post('/api/agent/media-chunk', [
        'upload_id' => 'malicious_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'media_kind' => 'video',
        'chunk' => UploadedFile::fake()->createWithContent('evil.mp4', '<?php phpinfo(); ?>'),
    ], ['Accept' => 'application/json'])->assertStatus(422);

    // 5. Agent A uploads genuine WebM video chunk + submits private MEDIA report for EBONYI_GOV
    $webmHeader = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm";
    $chunkUp = $this->withSession(['field_agent_id' => $a['id']])->post('/api/agent/media-chunk', [
        'upload_id' => 'vid_test_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'media_kind' => 'video',
        'chunk' => UploadedFile::fake()->createWithContent('rally.webm', $webmHeader . str_repeat("\x00", 256)),
    ], ['Accept' => 'application/json'])->assertStatus(200)->assertJsonPath('complete', true);
    $videoPath = (string) $chunkUp->json('media_path');
    expect($videoPath)->toStartWith('/uploads/agent-media/vid_a' . $a['id'] . '_');

    // Cross-agent media theft blocked: Agent B cannot attach Agent A's uploaded video path!
    $this->flushSession();
    $this->withSession(['field_agent_id' => $b['id']])->postJson('/api/agent/reports', [
        'election_race' => 'OHANIVO_REPS',
        'report_type' => 'MEDIA',
        'lga' => 'Onicha',
        'title' => 'Attempted cross-agent media attach',
        'media_path' => $videoPath,
    ])->assertStatus(422);

    $this->flushSession();
    $repA = $this->withSession(['field_agent_id' => $a['id']])->postJson('/api/agent/reports', [
        'election_race' => 'EBONYI_GOV',
        'report_type' => 'MEDIA',
        'category' => 'SORTING_COUNTING',
        'lga' => 'Ikwo',
        'ward' => 'Ekpelu',
        'polling_unit' => 'PU 005',
        'title' => 'Peaceful Vote Counting Video at Ikwo PU 005',
        'notes' => 'PDP leading clearly with full agent presence.',
        'media_path' => $videoPath,
    ])->assertStatus(201);
    $repAId = (int) $repA->json('report.id');

    // Agent A also submits an Ohanivo SOS report -> mirrors into ElectionIncident automatically!
    $sosA = $this->withSession(['field_agent_id' => $a['id']])->postJson('/api/agent/reports', [
        'election_race' => 'OHANIVO_REPS',
        'report_type' => 'SOS',
        'category' => 'SOS_INCIDENT',
        'severity' => 'CRITICAL',
        'lga' => 'Ohaozara',
        'ward' => 'Uburu',
        'title' => 'BVAS Delay at Uburu PU 003',
        'notes' => 'Requesting rapid legal observer backup.',
    ])->assertStatus(201);
    $sosAId = (int) $sosA->json('report.id');
    expect(ElectionIncident::where('lga', 'Ohaozara')->count())->toBe(1);

    // 6. Strict cross-agent isolation: Agent B ONLY sees their own Ohanivo EC8A, NEVER Agent A's video/SOS!
    $this->flushSession();
    $mineB = $this->withSession(['field_agent_id' => $b['id']])->getJson('/api/agent/my-submissions')->assertStatus(200);
    expect(count($mineB->json('ec8a')))->toBe(1);
    expect(count($mineB->json('reports')))->toBe(0);

    $this->flushSession();
    $mineA = $this->withSession(['field_agent_id' => $a['id']])->getJson('/api/agent/my-submissions')->assertStatus(200);
    expect(count($mineA->json('ec8a')))->toBe(0);
    expect(count($mineA->json('reports')))->toBe(2);

    // 7. War Room Private Media Desk filters strictly by race!
    $this->flushSession();
    $govReports = $this->withSession(['war_room_logged_in' => true])->getJson('/api/admin/field-reports?race=EBONYI_GOV')->assertStatus(200);
    expect($govReports->json('counts.total'))->toBe(1);
    expect($govReports->json('counts.videos'))->toBe(1);
    expect($govReports->json('reports.0.id'))->toBe($repAId);

    $ohReports = $this->withSession(['war_room_logged_in' => true])->getJson('/api/admin/field-reports?race=OHANIVO_REPS')->assertStatus(200);
    expect($ohReports->json('counts.total'))->toBe(1);
    expect($ohReports->json('counts.sos'))->toBe(1);
    expect($ohReports->json('reports.0.id'))->toBe($sosAId);

    // 8. Admin updates status & publishes Agent A's video to public /live-feed idempotently (no duplicate posts!)
    $this->withSession(['war_room_logged_in' => true])->postJson("/api/admin/field-reports/{$repAId}/status", ['status' => 'REVIEWED'])
        ->assertStatus(200)->assertJsonPath('status', 'REVIEWED');

    $pub1 = $this->withSession(['war_room_logged_in' => true])->postJson("/api/admin/field-reports/{$repAId}/publish")->assertStatus(200);
    $postId = (int) $pub1->json('post_id');
    expect(CommunityPost::find($postId)->media_path)->toBe($videoPath);

    // Re-clicking Publish is idempotent and returns same post_id (never duplicates!)
    $pub2 = $this->withSession(['war_room_logged_in' => true])->postJson("/api/admin/field-reports/{$repAId}/publish")->assertStatus(200);
    expect($pub2->json('post_id'))->toBe($postId);
    expect(CommunityPost::where('media_path', $videoPath)->count())->toBe(1);

    // 9. Instant Suspension: Admin suspends Agent A -> Agent A's active session is immediately blocked (401)!
    $this->withSession(['war_room_logged_in' => true])->postJson("/api/admin/agents/{$a['id']}/toggle-active")
        ->assertStatus(200)->assertJsonPath('is_active', false);

    $this->flushSession();
    $this->withSession(['field_agent_id' => $a['id']])
        ->getJson('/api/agent/my-submissions')
        ->assertStatus(401);

    // Reset PIN returns a brand-new 6-digit PIN
    $this->flushSession();
    $reset = $this->withSession(['war_room_logged_in' => true])->postJson("/api/admin/agents/{$b['id']}/reset-pin")->assertStatus(200);
    expect((string) $reset->json('issued_pin'))->toMatch('/^\d{6}$/');

    // Delete unpublished SOS report cleans up cleanly; delete published report preserves live feed video file
    $this->withSession(['war_room_logged_in' => true])->deleteJson("/api/admin/field-reports/{$sosAId}")->assertStatus(200);
    expect(AgentFieldReport::find($sosAId))->toBeNull();

    $this->withSession(['war_room_logged_in' => true])->deleteJson("/api/admin/field-reports/{$repAId}")->assertStatus(200);
    expect(file_exists(public_path(ltrim($videoPath, '/'))))->toBeTrue();

    // Cleanup test files
    @unlink(public_path(ltrim($videoPath, '/')));
    if ($ohSheetPath) {
        @unlink(public_path(ltrim($ohSheetPath, '/')));
    }
});

test('ultra-lite 2G agent portal has zero external CDNs, caches offline PWA assets, and enforces offline sync idempotency', function () {
    // Static offline assets exist on disk
    expect(file_exists(public_path('css/agent-lite.css')))->toBeTrue();
    expect(file_exists(public_path('agent-sw.js')))->toBeTrue();
    expect(file_exists(public_path('agent-manifest.json')))->toBeTrue();

    // /agent-login loads ZERO external Tailwind/Google Font CDNs
    $this->get('/agent-login')
        ->assertStatus(200)
        ->assertSee('/css/agent-lite.css', false)
        ->assertSee('/agent-manifest.json', false)
        ->assertSee('/agent-sw.js', false)
        ->assertDontSee('cdn.tailwindcss.com', false)
        ->assertDontSee('fonts.googleapis.com', false);

    // Guest blocked from CSRF refresh endpoint
    $this->getJson('/api/agent/csrf-token')->assertStatus(401);

    $agent = FieldAgent::create([
        'agent_code' => 'AGT-OHA-9901',
        'name' => 'Village Offline Agent',
        'phone' => '08039990001',
        'phone_normalized' => '2348039990001',
        'pin_hash' => \Illuminate\Support\Facades\Hash::make('123456'),
        'allowed_races' => 'BOTH',
        'is_active' => true,
    ]);

    // /agent-portal loads ZERO external CDNs and exposes Offline Outbox + SMS Fallback
    $this->withSession(['field_agent_id' => $agent->id])
        ->get('/agent-portal')
        ->assertStatus(200)
        ->assertSee('/css/agent-lite.css', false)
        ->assertSee('anyichuks_agent_outbox_v1', false)
        ->assertSee('openOfflineSmsEc8a', false)
        ->assertDontSee('cdn.tailwindcss.com', false)
        ->assertDontSee('fonts.googleapis.com', false);

    // Active agent refreshes CSRF cleanly before syncing queued offline uploads
    $this->withSession(['field_agent_id' => $agent->id])
        ->getJson('/api/agent/csrf-token')
        ->assertStatus(200)
        ->assertJsonPath('active', true)
        ->assertJsonStructure(['csrf_token', 'agent_code']);

    // Offline retry idempotency for Form EC8A (same client_submission_id never duplicates!)
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
    $ec1 = $this->withSession(['field_agent_id' => $agent->id])->post('/api/agent/ec8a', [
        'election_race' => 'OHANIVO_REPS',
        'lga' => 'Ohaozara',
        'ward' => 'Obiozara',
        'polling_unit' => 'PU 001 Village School',
        'pdp_votes' => 410,
        'apc_votes' => 90,
        'third_votes' => 30,
        'client_submission_id' => 'ec8a_offline_retry_01',
        'sheet_image' => UploadedFile::fake()->createWithContent('ec8a1.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(201);
    $ecId = $ec1->json('result.id');
    $sheetPath = $ec1->json('result.sheet_image_path');

    $ec2 = $this->withSession(['field_agent_id' => $agent->id])->post('/api/agent/ec8a', [
        'election_race' => 'OHANIVO_REPS',
        'lga' => 'Ohaozara',
        'ward' => 'Obiozara',
        'polling_unit' => 'PU 001 Village School',
        'pdp_votes' => 410,
        'apc_votes' => 90,
        'third_votes' => 30,
        'client_submission_id' => 'ec8a_offline_retry_01',
        'sheet_image' => UploadedFile::fake()->createWithContent('ec8a1.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(200)->assertJsonPath('duplicate', true)->assertJsonPath('result.id', $ecId);
    expect(ElectionResult::where('field_agent_id', $agent->id)->count())->toBe(1);

    // Offline retry idempotency for Field/SOS Reports
    $rp1 = $this->withSession(['field_agent_id' => $agent->id])->postJson('/api/agent/reports', [
        'election_race' => 'EBONYI_GOV',
        'report_type' => 'SOS',
        'severity' => 'CRITICAL',
        'lga' => 'Ikwo',
        'title' => 'Offline Village SOS Test',
        'notes' => 'Saved offline and synced on 2G',
        'client_submission_id' => 'rep_offline_retry_01',
    ])->assertStatus(201);
    $rpId = $rp1->json('report.id');

    $this->withSession(['field_agent_id' => $agent->id])->postJson('/api/agent/reports', [
        'election_race' => 'EBONYI_GOV',
        'report_type' => 'SOS',
        'severity' => 'CRITICAL',
        'lga' => 'Ikwo',
        'title' => 'Offline Village SOS Test',
        'notes' => 'Saved offline and synced on 2G',
        'client_submission_id' => 'rep_offline_retry_01',
    ])->assertStatus(200)->assertJsonPath('duplicate', true)->assertJsonPath('report.id', $rpId);
    expect(AgentFieldReport::where('field_agent_id', $agent->id)->count())->toBe(1);

    if ($sheetPath) {
        @unlink(public_path(ltrim($sheetPath, '/')));
    }
});

test('mobile Bearer auth, shift consent, idempotent offline GPS batch sync, panic SOS, instant revocation, APK download, and executive sidebar work end-to-end', function () {
    // 1. Create active agent via War Room
    $warRoom = $this->withSession(['war_room_logged_in' => true]);
    $created = $warRoom->postJson('/api/admin/agents', [
        'name' => 'Android Field Tracker',
        'phone' => '0803 777 8888',
        'pin' => '654321',
        'allowed_races' => 'BOTH',
        'assigned_lga' => 'Ohaozara',
        'assigned_ward' => 'Uburu',
        'assigned_polling_unit' => 'PU 004 Central Square',
        'device_platform' => 'ANDROID',
        'recovery_email' => 'ohaozara.ops1@anyigaemeya.org',
    ])->assertStatus(201)->json('agent');

    expect($created['recovery_email'])->toBe('ohaozara.ops1@anyigaemeya.org');
    expect($created['device_platform'])->toBe('ANDROID');

    // Admin can update recovery email & platform cleanly; invalid email rejected 422
    $warRoom->postJson("/api/admin/agents/{$created['id']}/recovery", [
        'recovery_email' => 'not-an-email',
    ])->assertStatus(422);

    $warRoom->postJson("/api/admin/agents/{$created['id']}/recovery", [
        'recovery_email' => 'uburu.ios1@anyigaemeya.org',
        'device_platform' => 'IOS',
    ])->assertStatus(200)
      ->assertJsonPath('recovery_email', 'uburu.ios1@anyigaemeya.org')
      ->assertJsonPath('device_platform', 'IOS');

    $this->flushSession();

    // Guest cannot modify recovery email
    $this->postJson("/api/admin/agents/{$created['id']}/recovery", [
        'recovery_email' => 'hacker@evil.com',
    ])->assertStatus(403);

    // 2. Unauthenticated callers are rejected from all GPS & Admin Live Map endpoints
    $this->postJson('/api/agent/shift', ['action' => 'clock_in'])->assertStatus(401);
    $this->postJson('/api/agent/location-pings', ['latitude' => 6.05, 'longitude' => 7.77])->assertStatus(401);
    $this->postJson('/api/agent/panic-sos', [])->assertStatus(401);
    $this->getJson('/api/admin/agents/live-map')->assertStatus(403);
    $this->getJson("/api/admin/agents/{$created['id']}/trail")->assertStatus(403);
    $this->postJson("/api/admin/agents/{$created['id']}/clear-sos")->assertStatus(403);

    // 3. Mobile login issues Bearer token and NEVER leaks pin_hash or api_token_hash
    $this->postJson('/api/agent/mobile-login', ['phone' => '+2348037778888', 'pin' => '000000'])->assertStatus(422);
    $login = $this->postJson('/api/agent/mobile-login', [
        'phone' => '+2348037778888',
        'pin' => '654321',
    ])->assertStatus(200)->assertJsonPath('success', true);

    $token = (string) $login->json('token');
    expect($token)->toStartWith('agt_');
    expect($login->json('agent'))->not->toHaveKey('pin_hash');
    expect($login->json('agent'))->not->toHaveKey('api_token_hash');

    $this->flushSession();
    $bearer = ['Authorization' => 'Bearer ' . $token];

    // 4. First clock-in requires explicit safety tracking consent
    $this->postJson('/api/agent/shift', ['action' => 'clock_in'], $bearer)->assertStatus(422);
    $this->postJson('/api/agent/shift', [
        'action' => 'clock_in',
        'consent_accepted' => true,
        'latitude' => 6.0512,
        'longitude' => 7.7715,
        'accuracy' => 15,
        'battery_pct' => 84,
        'is_charging' => false,
        'source' => 'ANDROID_APK',
    ], $bearer)->assertStatus(200)->assertJsonPath('is_on_shift', true);

    // 5. Offline batch ping sync is strictly idempotent and prevents stale batches from rewinding live marker
    $nowIso = now()->toIso8601String();
    $olderIso = now()->subMinutes(45)->toIso8601String();
    $batch = [
        'pings' => [
            [
                'client_ping_id' => 'apk_ping_newer_01',
                'latitude' => 6.0620,
                'longitude' => 7.7820,
                'accuracy' => 12,
                'battery_pct' => 18,
                'is_charging' => false,
                'source' => 'ANDROID_APK',
                'recorded_at' => $nowIso,
            ],
            [
                'client_ping_id' => 'apk_ping_older_01',
                'latitude' => 6.0100,
                'longitude' => 7.7100,
                'accuracy' => 25,
                'battery_pct' => 45,
                'is_charging' => false,
                'source' => 'ANDROID_APK',
                'recorded_at' => $olderIso,
            ],
        ],
    ];
    $this->postJson('/api/agent/location-pings', $batch, $bearer)
        ->assertStatus(200)
        ->assertJsonPath('saved', 2)
        ->assertJsonPath('duplicates', 0);

    // Replay exact same batch -> 0 saved, 2 duplicates!
    $this->postJson('/api/agent/location-pings', $batch, $bearer)
        ->assertStatus(200)
        ->assertJsonPath('saved', 0)
        ->assertJsonPath('duplicates', 2);

    // Sending a late older ping does NOT rewind last_lat backwards from 6.0620 to 5.9999
    $this->postJson('/api/agent/location-pings', [
        'client_ping_id' => 'apk_ping_stale_02',
        'latitude' => 5.9999,
        'longitude' => 7.5555,
        'battery_pct' => 90,
        'source' => 'ANDROID_APK',
        'recorded_at' => now()->subHours(2)->toIso8601String(),
    ], $bearer)->assertStatus(200)->assertJsonPath('saved', 1);

    $freshAgent = FieldAgent::find($created['id']);
    expect(round((float) $freshAgent->last_lat, 4))->toBe(6.062);
    expect($freshAgent->last_battery)->toBe(18);

    // 6. Panic SOS sets sos_active = true and creates CRITICAL ElectionIncident; rapid double-tap updates GPS without flooding incidents!
    $this->postJson('/api/agent/panic-sos', [
        'latitude' => 6.0625,
        'longitude' => 7.7825,
        'battery_pct' => 17,
        'note' => 'Ballot box harassment at PU 004',
        'source' => 'ANDROID_APK',
    ], $bearer)->assertStatus(201)->assertJsonPath('success', true);
    $this->postJson('/api/agent/panic-sos', [
        'latitude' => 6.0630,
        'longitude' => 7.7830,
        'battery_pct' => 16,
        'note' => 'Ballot box harassment at PU 004 - urgent update',
        'source' => 'ANDROID_APK',
    ], $bearer)->assertStatus(201)->assertJsonPath('success', true);
    expect(ElectionIncident::where('incident_type', '🚨 AGENT PANIC SOS')->count())->toBe(1);
    expect(ElectionIncident::where('incident_type', '🚨 AGENT PANIC SOS')->first()->description)->toContain('urgent update');

    // Malformed recorded_at (array) is ignored safely without 500, and >100 ping batch is rejected 422
    $this->postJson('/api/agent/location-pings', [
        'pings' => [[
            'client_ping_id' => 'malformed_ts_01',
            'latitude' => 6.0631,
            'longitude' => 7.7831,
            'recorded_at' => ['bad' => 'array'],
        ]],
    ], $bearer)->assertStatus(200)->assertJsonPath('saved', 1);

    $tooMany = array_fill(0, 101, ['latitude' => 6.06, 'longitude' => 7.78]);
    $this->postJson('/api/agent/location-pings', ['pings' => $tooMany], $bearer)->assertStatus(422);

    // 7. War Room Live Map & Trail APIs return accurate SOS + Low Battery status and Clear SOS works
    $map = $this->withSession(['war_room_logged_in' => true])
        ->getJson('/api/admin/agents/live-map?race=OHANIVO_REPS')
        ->assertStatus(200);
    expect($map->json('summary.sos'))->toBe(1);
    expect($map->json('summary.low_battery'))->toBe(1);
    expect($map->json('agents.0.status'))->toBe('SOS');

    $trail = $this->withSession(['war_room_logged_in' => true])
        ->getJson("/api/admin/agents/{$created['id']}/trail")
        ->assertStatus(200);
    expect(count($trail->json('pings')))->toBeGreaterThanOrEqual(4);

    $this->withSession(['war_room_logged_in' => true])
        ->postJson("/api/admin/agents/{$created['id']}/clear-sos")
        ->assertStatus(200);
    expect(FieldAgent::find($created['id'])->sos_active)->toBeFalse();

    // 7b. Offline -> Back Online automatic transition: when agent goes offline (>5m) they appear offline; heartbeat immediately flips them back to Live Online!
    FieldAgent::where('id', $created['id'])->update(['last_seen_at' => now()->subMinutes(10), 'last_battery' => 65]);
    $offlineMap = $this->withSession(['war_room_logged_in' => true])
        ->getJson('/api/admin/agents/live-map?race=OHANIVO_REPS')
        ->assertStatus(200);
    expect($offlineMap->json('agents.0.is_online'))->toBeFalse();
    expect($offlineMap->json('agents.0.status'))->toBe('OFFLINE');

    $this->flushSession();
    $this->postJson('/api/agent/heartbeat', [
        'latitude' => 6.0640,
        'longitude' => 7.7840,
        'battery_pct' => 64,
        'is_charging' => false,
    ], $bearer)->assertStatus(200)->assertJsonPath('is_online', true);

    $backOnlineMap = $this->withSession(['war_room_logged_in' => true])
        ->getJson('/api/admin/agents/live-map?race=OHANIVO_REPS')
        ->assertStatus(200);
    expect($backOnlineMap->json('agents.0.is_online'))->toBeTrue();
    expect($backOnlineMap->json('agents.0.status'))->toBe('ONLINE');

    // 7c. Real-time movement signal telemetry: two recent pings 30s apart ~350m NE -> detected as MOVING with speed, heading & recent_path!
    $this->flushSession();
    $this->postJson('/api/agent/location-pings', [
        'pings' => [
            [
                'client_ping_id' => 'move_sig_t1',
                'latitude' => 6.3200,
                'longitude' => 8.1100,
                'battery_pct' => 63,
                'source' => 'ANDROID_APK',
                'recorded_at' => now()->subSeconds(35)->toIso8601String(),
            ],
            [
                'client_ping_id' => 'move_sig_t2',
                'latitude' => 6.3225,
                'longitude' => 8.1125,
                'battery_pct' => 63,
                'source' => 'ANDROID_APK',
                'recorded_at' => now()->toIso8601String(),
            ],
        ],
    ], $bearer)->assertStatus(200)->assertJsonPath('saved', 2);

    $movingMap = $this->withSession(['war_room_logged_in' => true])
        ->getJson('/api/admin/agents/live-map?race=OHANIVO_REPS')
        ->assertStatus(200);
    expect($movingMap->json('summary.moving'))->toBe(1);
    expect($movingMap->json('agents.0.is_moving'))->toBeTrue();
    expect($movingMap->json('agents.0.heading_cardinal'))->toBe('NE');
    expect($movingMap->json('agents.0.movement_mode'))->toBe('MOVING_VEHICLE');
    expect(count($movingMap->json('agents.0.recent_path')))->toBeGreaterThanOrEqual(2);

    // 7d. GPS teleport glitch (100km jump in 15s -> >20,000 km/h) is safely filtered out as stationary, NOT false moving alert!
    $this->flushSession();
    $this->postJson('/api/agent/location-pings', [
        'pings' => [[
            'client_ping_id' => 'teleport_glitch_01',
            'latitude' => 7.3500,
            'longitude' => 8.9500,
            'battery_pct' => 62,
            'source' => 'ANDROID_APK',
            'recorded_at' => now()->addSeconds(15)->toIso8601String(),
        ]],
    ], $bearer)->assertStatus(200);
    $glitchMap = $this->withSession(['war_room_logged_in' => true])
        ->getJson('/api/admin/agents/live-map?race=OHANIVO_REPS')
        ->assertStatus(200);
    expect($glitchMap->json('summary.moving'))->toBe(0);
    expect($glitchMap->json('agents.0.is_moving'))->toBeFalse();

    // 8. Instant Suspension revokes mobile Bearer token immediately (401 on next ping!)
    $this->withSession(['war_room_logged_in' => true])
        ->postJson("/api/admin/agents/{$created['id']}/toggle-active")
        ->assertStatus(200)->assertJsonPath('is_active', false);

    $this->flushSession();
    $this->postJson('/api/agent/location-pings', [
        'latitude' => 6.07,
        'longitude' => 7.79,
    ], $bearer)->assertStatus(401);

    // Suspended agent also cannot re-login via mobile-login (403)
    $this->postJson('/api/agent/mobile-login', [
        'phone' => '08037778888',
        'pin' => '654321',
    ])->assertStatus(403);

    // 9. Signed Android APK & Apple iPhone Home Screen Web Clip (.mobileconfig) are served cleanly & exposed on Homepage
    $apkResp = $this->get('/download/agent-apk')->assertStatus(200);
    expect($apkResp->headers->get('Content-Type'))->toContain('application/vnd.android.package-archive');

    $iosResp = $this->get('/download/iphone-app')->assertStatus(200);
    expect($iosResp->headers->get('Content-Type'))->toContain('application/x-apple-aspen-config');
    $xml = simplexml_load_string($iosResp->getContent());
    expect($xml)->not->toBeFalse();
    expect($iosResp->getContent())->toContain('com.apple.webClip.managed');
    expect($iosResp->getContent())->toContain('<string>Anyichuks Agent</string>');

    expect(file_exists(public_path('images/app-icon-192.png')))->toBeTrue();
    expect(file_exists(public_path('images/app-icon-512.png')))->toBeTrue();
    $manifest = json_decode((string) file_get_contents(public_path('agent-manifest.json')), true);
    expect($manifest['display'] ?? null)->toBe('standalone');
    expect($manifest['icons'][0]['src'] ?? null)->toBe('/images/app-icon-192.png');

    $this->get('/')
        ->assertStatus(200)
        ->assertSee('id="anyichuks-install-banner"', false)
        ->assertSee('Install Anyichuks App', false)
        ->assertSee('/agent-manifest.json?v=2', false)
        ->assertSee('triggerAnyichuksInstall', false)
        ->assertSee('/download/agent-apk', false)
        ->assertSee('/download/iphone-app', false)
        ->assertSee('openIosInstallModal', false);

    // 10. Dedicated /admin/agent-gps-map (Live) & /admin/offline-agents (Offline/Dead Phones) enforce auth, zero CARTO API-key tiles, in-dashboard road navigation arrows, and sidebar renders across ALL Admin panels
    expect(file_exists(public_path('js/agent-navigator.js')))->toBeTrue();
    $this->get('/admin/agent-gps-map')->assertRedirect('/war-room-login?next=' . urlencode('/admin/agent-gps-map'));
    $this->get('/admin/offline-agents')->assertRedirect('/war-room-login?next=' . urlencode('/admin/offline-agents'));
    $this->get('/admin/agent-media')->assertRedirect('/war-room-login?next=' . urlencode('/admin/agent-media'));

    $adminSession = ['war_room_logged_in' => true, 'admin_logged_in' => true];
    foreach (['/admin/agent-gps-map', '/admin/offline-agents'] as $navPath) {
        $this->withSession($adminSession)
            ->get($navPath)
            ->assertStatus(200)
            ->assertSee('/js/agent-navigator.js?v=4', false)
            ->assertSee('id="nav-guidance-panel"', false)
            ->assertSee('window.navigateToAgent', false)
            ->assertSee('window.toggleFollowAgent', false)
            ->assertDontSee('href="https://maps.google.com', false);
    }

    $this->withSession($adminSession)
        ->getJson('/api/admin/field-reports?race=ALL&type=VIDEO')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    foreach ([
        '/admin/war-room',
        '/admin/ohanivo-war-room',
        '/admin/agent-gps-map',
        '/admin/offline-agents',
        '/admin/agent-media',
        '/admin/grassroots',
        '/contacts-dashboard',
        '/admin/media-intelligence',
        '/admin/media-intelligence/health',
        '/admin/system-health',
    ] as $adminPath) {
        $this->withSession($adminSession)
            ->get($adminPath)
            ->assertStatus(200)
            ->assertSee('id="exec-admin-sidebar"', false)
            ->assertSee('/admin/agent-gps-map', false)
            ->assertSee('/admin/offline-agents', false)
            ->assertSee('/admin/agent-media', false)
            ->assertSee('/download/agent-apk', false)
            ->assertDontSee('#agent-media-desk', false)
            ->assertDontSee('cartocdn.com', false);
    }

    foreach (['/', '/agent-login', '/live-feed', '/campaign-2027', '/grassroots', '/press', '/contact'] as $publicPath) {
        $this->get($publicPath)->assertStatus(200);
    }
});

test('in-app phone recovery hub pins Find My / Find Phone locations safely, download dock sits in right sidebar, and homepage uses stateless edge caching + WebP', function () {
    $agent = FieldAgent::create([
        'agent_code'       => 'AGT-REC-7701',
        'name'             => 'Dead Battery Agent',
        'phone'            => '08035556666',
        'phone_normalized' => '2348035556666',
        'pin_hash'         => \Illuminate\Support\Facades\Hash::make('123456'),
        'allowed_races'    => 'EBONYI_GOV',
        'assigned_lga'     => 'Abakaliki',
        'device_platform'  => 'IOS',
        'recovery_email'   => 'abakaliki.agent7@anyigaemeya.org',
        'is_active'        => true,
        'is_on_shift'      => false,
        'last_battery'     => 4,
        'last_seen_at'     => now()->subHours(2),
    ]);

    // 1. Auth & validation guards on /api/admin/agents/{id}/pin-recovery-location
    $this->postJson("/api/admin/agents/{$agent->id}/pin-recovery-location", [
        'latitude'  => 6.32485,
        'longitude' => 8.11368,
        'provider'  => 'APPLE_FIND_MY',
    ])->assertStatus(403);

    $admin = $this->withSession(['war_room_logged_in' => true]);

    // Null-island (0, 0) rejected
    $admin->postJson("/api/admin/agents/{$agent->id}/pin-recovery-location", [
        'latitude'  => 0,
        'longitude' => 0,
        'provider'  => 'APPLE_FIND_MY',
    ])->assertStatus(422);

    // Invalid provider / out-of-range coords rejected
    $admin->postJson("/api/admin/agents/{$agent->id}/pin-recovery-location", [
        'latitude'  => 95.5,
        'longitude' => 8.11,
        'provider'  => 'UNKNOWN_TOOL',
    ])->assertStatus(422);

    // Non-existent agent returns 404
    $admin->postJson('/api/admin/agents/999999/pin-recovery-location', [
        'latitude'  => 6.32485,
        'longitude' => 8.11368,
        'provider'  => 'GOOGLE_FIND_PHONE',
    ])->assertStatus(404);

    // Valid Apple Find My pin persists location & audit trail WITHOUT falsely marking offline phone online!
    $admin->postJson("/api/admin/agents/{$agent->id}/pin-recovery-location", [
        'latitude'  => 6.32485,
        'longitude' => 8.11368,
        'provider'  => 'APPLE_FIND_MY',
        'note'      => 'Spotted near Abakaliki Town Hall',
    ])->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('agent.provider', 'APPLE_FIND_MY');

    $agent->refresh();
    expect((float) $agent->last_lat)->toBe(6.32485);
    expect((float) $agent->last_lng)->toBe(8.11368);
    expect($agent->gps_status)->toBe('RECOVERY_PIN');
    expect((bool) $agent->is_on_shift)->toBeFalse();
    expect(\App\Models\AgentLocationPing::where('field_agent_id', $agent->id)->where('source', 'APPLE_FIND_MY')->count())->toBe(1);

    // 2. Both GPS dashboards render the In-App Phone Finder Hub modal
    foreach (['/admin/offline-agents', '/admin/agent-gps-map'] as $dash) {
        $admin->get($dash)
            ->assertStatus(200)
            ->assertSee('id="device-recovery-hub-modal"', false)
            ->assertSee('openPhoneRecoveryHub', false)
            ->assertSee('pin-recovery-location', false);
    }

    // 3. Homepage places download bar on the RIGHT sidebar (not centered), uses WebP hero, compiled Vite CSS (no Tailwind Play CDN), and public edge cache headers with zero cookies
    $home = $this->get('/')->assertStatus(200);
    $home->assertSee('id="anyichuks-install-banner"', false)
        ->assertSee('id="anyichuks-install-mini-pill"', false)
        ->assertSee('right-3 md:right-4 lg:right-6', false)
        ->assertDontSee('bottom-4 left-1/2 -translate-x-1/2', false)
        ->assertSee('landing-profile.webp', false)
        ->assertSee('app-icon-192.webp', false);

    if (file_exists(public_path('build/manifest.json'))) {
        $home->assertDontSee('cdn.tailwindcss.com', false);
    }

    expect((string) $home->headers->get('Cache-Control'))->toContain('public');
    expect((string) $home->headers->get('Cache-Control'))->toContain('s-maxage=120');
    expect($home->headers->getCookies())->toBeEmpty();

    $news = $this->get('/api/breaking-news')->assertStatus(200);
    expect((string) $news->headers->get('Cache-Control'))->toContain('public');
    expect($news->headers->getCookies())->toBeEmpty();
});

test('agent login persists across expired sessions via 90-day HttpOnly cookie and revokes immediately on logout, suspend, or PIN reset', function () {
    $agent = FieldAgent::create([
        'agent_code'       => 'AGT-PER-8801',
        'name'             => 'Persistent Field Agent',
        'phone'            => '08031112222',
        'phone_normalized' => '2348031112222',
        'pin_hash'         => \Illuminate\Support\Facades\Hash::make('246810'),
        'allowed_races'    => 'BOTH',
        'assigned_lga'     => 'Ikwo',
        'is_active'        => true,
    ]);

    // 1. Web login sets persistent 90-day HttpOnly cookie + hashed DB token (never raw, never leaked in JSON)
    $loginRes = $this->postJson('/agent-login', [
        'phone' => '0803 111 2222',
        'pin'   => '246810',
    ])->assertStatus(200)->assertJsonPath('success', true);

    $rememberCookie = collect($loginRes->headers->getCookies())
        ->first(fn ($c) => $c->getName() === \App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME);
    expect($rememberCookie)->not->toBeNull();
    expect($rememberCookie->isHttpOnly())->toBeTrue();

    $rawCookieValue = $rememberCookie->getValue();
    $agent->refresh();
    expect($agent->remember_token_hash)->not->toBeNull();
    expect($agent->remember_token_hash)->not->toContain($rawCookieValue);
    expect(array_key_exists('remember_token_hash', $agent->toArray()))->toBeFalse();

    // 2. Simulate Laravel 2-hour session expiry / browser restart: clear session completely, send ONLY the persistent cookie!
    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->get('/agent-portal')
        ->assertStatus(200)
        ->assertSee('Persistent Field Agent', false);

    // /agent-login also auto-redirects straight to /agent-portal when persistent cookie is present
    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->get('/agent-login')
        ->assertRedirect('/agent-portal');

    // /api/agent/heartbeat & /api/agent/csrf-token auto-rehydrate seamlessly after session expiry
    $this->flushSession();
    $this->withCredentials()
        ->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->postJson('/api/agent/heartbeat', ['battery_pct' => 84, 'latitude' => 6.325, 'longitude' => 8.114])
        ->assertStatus(200)
        ->assertJsonPath('is_online', true);

    $this->flushSession();
    $this->withCredentials()
        ->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->getJson('/api/agent/csrf-token')
        ->assertStatus(200)
        ->assertJsonPath('active', true);

    // 3. Tampered persistent cookie is rejected
    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, "{$agent->id}|" . str_repeat('a', 64))
        ->get('/agent-portal')
        ->assertRedirect('/agent-login');

    // 4. Explicit Sign Out revokes remember_token_hash in DB so even a replayed copy of the old cookie is rejected!
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->post('/agent-logout')
        ->assertRedirect('/agent-login');

    $agent->refresh();
    expect($agent->remember_token_hash)->toBeNull();

    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $rawCookieValue)
        ->get('/agent-portal')
        ->assertRedirect('/agent-login');

    // 5. Re-login, then Admin Suspend immediately revokes persistent cookie
    $login2 = $this->postJson('/agent-login', ['phone' => '08031112222', 'pin' => '246810'])->assertStatus(200);
    $cookie2 = collect($login2->headers->getCookies())
        ->first(fn ($c) => $c->getName() === \App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME)
        ->getValue();

    $this->withSession(['war_room_logged_in' => true])
        ->postJson("/api/admin/agents/{$agent->id}/toggle-active")
        ->assertStatus(200)
        ->assertJsonPath('is_active', false);

    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $cookie2)
        ->get('/agent-portal')
        ->assertRedirect('/agent-login');

    // 6. Reactivate + re-login, then Admin Reset PIN immediately revokes persistent cookie
    $this->withSession(['war_room_logged_in' => true])
        ->postJson("/api/admin/agents/{$agent->id}/toggle-active")
        ->assertStatus(200)
        ->assertJsonPath('is_active', true);

    $login3 = $this->postJson('/agent-login', ['phone' => '08031112222', 'pin' => '246810'])->assertStatus(200);
    $cookie3 = collect($login3->headers->getCookies())
        ->first(fn ($c) => $c->getName() === \App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME)
        ->getValue();

    $this->withSession(['war_room_logged_in' => true])
        ->postJson("/api/admin/agents/{$agent->id}/reset-pin")
        ->assertStatus(200);

    $this->flushSession();
    $this->withUnencryptedCookie(\App\Http\Controllers\FieldAgentPortalController::REMEMBER_COOKIE_NAME, $cookie3)
        ->get('/agent-portal')
        ->assertRedirect('/agent-login');
});

test('two-way SOS dispatch reply and 2G voice clip controls work cleanly while in-app voice call is fully removed', function () {
    $agentA = FieldAgent::create([
        'agent_code'       => 'AGT-SOS-9101',
        'name'             => 'SOS Caller Agent',
        'phone'            => '08039101111',
        'phone_normalized' => '2348039101111',
        'pin_hash'         => \Illuminate\Support\Facades\Hash::make('112233'),
        'allowed_races'    => 'BOTH',
        'assigned_lga'     => 'Onicha',
        'is_active'        => true,
        'sos_active'       => true,
        'sos_note'         => 'Need urgent backup at PU 002',
        'sos_triggered_at' => now(),
    ]);

    $adminSession = ['war_room_logged_in' => true];

    // 1. Guest blocked from sending SOS reply; empty reply rejected with 422
    $this->postJson("/api/admin/agents/{$agentA->id}/sos-reply", ['body' => 'Fake'])->assertStatus(403);
    $this->withSession($adminSession)->postJson("/api/admin/agents/{$agentA->id}/sos-reply", [])->assertStatus(422);

    // 2. Admin sends instant SOS reply to Agent A
    $replyId = $this->withSession($adminSession)
        ->postJson("/api/admin/agents/{$agentA->id}/sos-reply", [
            'body' => 'SOS RECEIVED — Backup team is 4 minutes away!',
        ])
        ->assertStatus(201)
        ->assertJsonPath('message.sender_role', 'ADMIN')
        ->json('message.id');

    // 3. Agent A sees unread reply via ultra-light /api/agent/dispatch-poll AND /api/agent/heartbeat
    $this->withSession(['field_agent_id' => $agentA->id])
        ->getJson('/api/agent/dispatch-poll')
        ->assertStatus(200)
        ->assertJsonPath('client_version', 5)
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('latest_reply.id', $replyId);

    $this->withSession(['field_agent_id' => $agentA->id])
        ->postJson('/api/agent/heartbeat', ['battery_pct' => 70])
        ->assertStatus(200)
        ->assertJsonPath('unread_sos_replies', 1);

    // 4. Agent A acknowledges reply & sends text back; War Room sees acknowledged=true
    $this->withSession(['field_agent_id' => $agentA->id])
        ->postJson('/api/agent/sos-ack', [
            'ack_message_id' => $replyId,
            'body'           => 'Copy that, staying near primary school gate.',
            'latitude'       => 6.1421,
            'longitude'      => 7.8234,
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->withSession($adminSession)
        ->getJson("/api/admin/agents/{$agentA->id}/sos-messages")
        ->assertStatus(200)
        ->assertJsonPath('messages.0.acknowledged', true)
        ->assertJsonPath('messages.1.sender_role', 'AGENT');

    $this->withSession($adminSession)
        ->getJson('/api/admin/agents/live-map')
        ->assertStatus(200)
        ->assertJsonPath('agents.0.sos_reply_acked', true);

    // 5. Removed in-app voice call endpoints return 404 and Python relay script is removed
    $this->withSession($adminSession)->getJson('/api/admin/calls/active')->assertStatus(404);
    $this->withSession(['field_agent_id' => $agentA->id])->postJson('/api/agent/call/start')->assertStatus(404);
    expect(file_exists(base_path('services/voice_relay.py')))->toBeFalse();

    // 6. Views render SOS reply & 2G voice clip controls with zero in-app voice call UI
    foreach (['/admin/agent-gps-map', '/admin/offline-agents'] as $path) {
        $this->withSession($adminSession)
            ->get($path)
            ->assertStatus(200)
            ->assertSee('/js/agent-voice-dispatch.js?v=5', false)
            ->assertSee('id="wr-sos-reply-modal"', false)
            ->assertSee('window.openSosReplyHub', false)
            ->assertDontSee('wrStartInAppCall', false)
            ->assertDontSee('wr-incoming-call-banner', false)
            ->assertDontSee('wr-active-call-bar', false);
    }

    $this->withSession(['field_agent_id' => $agentA->id])
        ->get('/agent-portal')
        ->assertStatus(200)
        ->assertSee('/js/agent-voice-dispatch.js?v=5', false)
        ->assertSee('agentToggleWalkieClip', false)
        ->assertSee('id="agent-sos-reply-box"', false)
        ->assertSee('triggerAgentPanicSos', false)
        ->assertSee('sendOfflineSmsGps', false)
        ->assertDontSee('agentStartCommandCall', false)
        ->assertDontSee('agent-incoming-call-box', false)
        ->assertDontSee('agent-active-call-box', false)
        ->assertDontSee('cdn.tailwindcss.com', false);
});

test('offline resumable chunked upload supports PDF documents/files, blocks unsafe HTML/PHP payloads, recovers missing chunks with 409, and publishes cleanly', function () {
    $agent = FieldAgent::create([
        'agent_code'       => 'AGT-DOC-8811',
        'name'             => 'Village Field Agent',
        'phone'            => '08038811999',
        'phone_normalized' => '2348038811999',
        'pin_hash'         => \Illuminate\Support\Facades\Hash::make('123456'),
        'allowed_races'    => 'EBONYI_GOV',
        'assigned_lga'     => 'Ikwo',
        'is_active'        => true,
    ]);

    $agentSession = ['field_agent_id' => $agent->id];
    $adminSession = ['war_room_logged_in' => true];

    // 1. Missing chunk recovery: sending chunk 1 of 2 without chunk 0 returns HTTP 409 reset_required
    $fakePdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    $this->withSession($agentSession)
        ->post('/api/agent/media-chunk', [
            'upload_id'    => 'misschunk01',
            'chunk_index'  => 1,
            'total_chunks' => 2,
            'media_kind'   => 'file',
            'chunk'        => \Illuminate\Http\UploadedFile::fake()->createWithContent('part1.bin', $fakePdf),
        ])
        ->assertStatus(409)
        ->assertJsonPath('reset_required', true);

    // 2. Security: unsafe HTML/PHP disguised as media_kind='file' is rejected with HTTP 422
    $this->withSession($agentSession)
        ->post('/api/agent/media-chunk', [
            'upload_id'    => 'badhtml0001',
            'chunk_index'  => 0,
            'total_chunks' => 1,
            'media_kind'   => 'file',
            'chunk'        => \Illuminate\Http\UploadedFile::fake()->createWithContent('evil.pdf', '<html><script>alert(1)</script></html>'),
        ])
        ->assertStatus(422);

    // 3. Valid 2-chunk PDF upload -> assembled media_type='file' -> storeReport -> idempotent retry
    $part0 = substr($fakePdf, 0, 20);
    $part1 = substr($fakePdf, 20);

    $this->withSession($agentSession)
        ->post('/api/agent/media-chunk', [
            'upload_id'    => 'validpdf001',
            'chunk_index'  => 0,
            'total_chunks' => 2,
            'media_kind'   => 'file',
            'chunk'        => \Illuminate\Http\UploadedFile::fake()->createWithContent('p0.bin', $part0),
        ])
        ->assertStatus(200)
        ->assertJsonPath('complete', false);

    $finalChunk = $this->withSession($agentSession)
        ->post('/api/agent/media-chunk', [
            'upload_id'    => 'validpdf001',
            'chunk_index'  => 1,
            'total_chunks' => 2,
            'media_kind'   => 'file',
            'chunk'        => \Illuminate\Http\UploadedFile::fake()->createWithContent('p1.bin', $part1),
        ])
        ->assertStatus(200)
        ->assertJsonPath('complete', true)
        ->assertJsonPath('media_type', 'file');

    $mediaPath = $finalChunk->json('media_path');
    expect($mediaPath)->toStartWith('/uploads/agent-media/doc_a' . $agent->id . '_');
    expect($mediaPath)->toEndWith('.pdf');

    $created = $this->withSession($agentSession)
        ->postJson('/api/agent/reports', [
            'election_race'        => 'EBONYI_GOV',
            'report_type'          => 'MEDIA',
            'category'             => 'COUNTING',
            'lga'                  => 'Ikwo',
            'ward'                 => 'Ekpaomaka',
            'title'                => 'Signed Ward PDF Summary',
            'notes'                => 'Uploaded from village once network returned.',
            'media_path'           => $mediaPath,
            'client_submission_id' => 'med_offline_pdf_001',
        ])
        ->assertStatus(201)
        ->assertJsonPath('report.media_type', 'file');

    $reportId = $created->json('report.id');

    // Duplicate retry with identical client_submission_id returns duplicate:true without creating a second row
    $this->withSession($agentSession)
        ->postJson('/api/agent/reports', [
            'election_race'        => 'EBONYI_GOV',
            'report_type'          => 'MEDIA',
            'category'             => 'COUNTING',
            'lga'                  => 'Ikwo',
            'title'                => 'Signed Ward PDF Summary',
            'media_path'           => $mediaPath,
            'client_submission_id' => 'med_offline_pdf_001',
        ])
        ->assertStatus(200)
        ->assertJsonPath('duplicate', true);

    expect(\App\Models\AgentFieldReport::where('field_agent_id', $agent->id)->count())->toBe(1);

    // 4. Appears in /api/admin/field-reports?race=ALL&type=FILE with counts.files === 1
    $list = $this->withSession($adminSession)
        ->getJson('/api/admin/field-reports?race=ALL&type=FILE')
        ->assertStatus(200)
        ->assertJsonPath('counts.files', 1)
        ->assertJsonPath('reports.0.id', $reportId);
    expect($list->json('reports.0.media_type'))->toBe('file');

    // 5. Publishing a document report to public feed strips non-visual file path so <img>/<video> never break
    $pub = $this->withSession($adminSession)
        ->postJson("/api/admin/field-reports/{$reportId}/publish")
        ->assertStatus(200);
    $post = \App\Models\CommunityPost::find($pub->json('post_id'));
    expect($post)->not->toBeNull();
    expect($post->media_type)->toBe('none');
    expect($post->media_path)->toBeNull();

    // 6. UI assertions on /agent-portal, /admin/agent-media, and inline War Room media desks
    $this->withSession($agentSession)
        ->get('/agent-portal')
        ->assertStatus(200)
        ->assertSee('/agent-sw.js?v=4', false)
        ->assertSee('anyichuks-outbox-sync', false)
        ->assertSee('id="media-doc-prev"', false)
        ->assertSee('Upload Videos, Photos &amp; Files (Works 100% Offline!)', false)
        ->assertSee('permanentFailed', false)
        ->assertSee('didChunkReset', false)
        ->assertSee('QuotaExceededError', false)
        ->assertDontSee('Videos need a brief 3G/4G signal to upload', false);

    $this->withSession($adminSession)
        ->get('/admin/agent-media')
        ->assertStatus(200)
        ->assertSee('id="stat-files"', false)
        ->assertSee('value="FILE"', false);

    foreach (['/admin/war-room', '/admin/ohanivo-war-room'] as $wrPath) {
        $this->withSession($adminSession)
            ->get($wrPath)
            ->assertStatus(200)
            ->assertSee('id="fr-cnt-files"', false)
            ->assertSee('value="FILE"', false);
    }

    // Clean up test uploaded PDF artifact
    @unlink(public_path(ltrim($mediaPath, '/')));
});
