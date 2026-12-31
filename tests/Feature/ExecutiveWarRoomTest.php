<?php

use App\Models\ElectionResult;
use App\Models\InecOfficialResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('executive war room and INEC endpoints strictly enforce dedicated shared War Room password separate from CRM admin', function () {
    config(['services.war_room.password' => 'test-warroom-secret-2027']);

    // Guests are redirected straight to /war-room-login with target room preserved
    $this->get('/admin/war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/war-room'));
    $this->get('/admin/ohanivo-war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
    $this->getJson('/api/admin/war-room/state')->assertStatus(403);
    $this->getJson('/api/admin/war-room/drilldown?lga=Onicha')->assertStatus(403);
    $this->postJson('/api/admin/war-room/agent-entry', [])->assertStatus(403);
    $this->deleteJson('/api/admin/war-room/agent-sheet/1')->assertStatus(403);
    $this->postJson('/api/admin/war-room/inec-entry', [])->assertStatus(403);
    $this->postJson('/api/admin/war-room/scan-ec8a', [])->assertStatus(403);

    // Even a logged-in CRM Admin CANNOT open either War Room without the dedicated War Room password!
    $crmOnly = $this->withSession(['admin_logged_in' => true]);
    $crmOnly->get('/admin/war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/war-room'));
    $crmOnly->get('/admin/ohanivo-war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
    $crmOnly->getJson('/api/admin/war-room/state')->assertStatus(403);

    // Clear CRM session to test a War-Room-only clerk from a clean guest session
    $this->flushSession();

    // Wrong password rejected with 422
    $this->postJson('/war-room-login', [
        'password' => 'wrong-password',
        'next' => '/admin/ohanivo-war-room',
    ])->assertStatus(422);

    // Open-redirect attack in `next` is safely sanitized back to /admin/war-room
    $this->postJson('/war-room-login', [
        'password' => 'test-warroom-secret-2027',
        'next' => 'https://evil.example.com/steal',
    ])->assertStatus(200)
      ->assertJsonPath('success', true)
      ->assertJsonPath('redirect', '/admin/war-room');

    // Unlocked War Room session can access BOTH Governor & OHANIVO War Rooms, but CANNOT access CRM /contacts-dashboard!
    $this->get('/admin/war-room')->assertStatus(200);
    $this->get('/admin/ohanivo-war-room')->assertStatus(200);
    $this->get('/contacts-dashboard')->assertRedirect('/contacts-login');

    // Locking the War Room immediately revokes access
    $this->post('/war-room-logout', ['next' => '/admin/ohanivo-war-room'])
        ->assertRedirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
    $this->getJson('/api/admin/war-room/state')->assertStatus(403);

    // Home page renders the permanent World Clock without the old scroll auto-hide script
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('id="world-clocks-panel"', false)
        ->assertDontSee('syncClockVisibility');
});

test('executive war room tracks 25% spread, prevents PU double-counting, detects INEC discrepancies, and scans EC8A safely', function () {
    $admin = $this->withSession(['admin_logged_in' => true, 'war_room_logged_in' => true]);

    // War Room dashboard renders cleanly for authenticated admin
    $admin->get('/admin/war-room')
        ->assertStatus(200)
        ->assertSee('EBONYI 2027 ELECTION RESULTS CENTER')
        ->assertSee('INEC Official Monitor');

    // Submit an Agent PU result for Onicha / Obeagu-Isu / PU 001
    $puLabel = 'PU 001 — Obeagu Primary School (11/13/08/001)';
    $admin->postJson('/api/admin/war-room/agent-entry', [
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
        'polling_unit' => $puLabel,
        'pdp_votes' => 400,
        'apc_votes' => 100,
        'lp_votes' => 20,
        'other_votes' => 5,
    ])->assertStatus(201);

    // Submitting a corrected verified result for the EXACT same PU replaces the old one (NO double counting!)
    $admin->postJson('/api/admin/war-room/agent-entry', [
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
        'polling_unit' => $puLabel,
        'pdp_votes' => 450,
        'apc_votes' => 110,
        'lp_votes' => 20,
        'other_votes' => 5,
    ])->assertStatus(201);

    expect(ElectionResult::where('is_verified', true)->count())->toBe(1);

    // Log a conflicting Official INEC LGA figure for Onicha -> triggers Discrepancy Red Alert!
    $inecSave = $admin->postJson('/api/admin/war-room/inec-entry', [
        'level' => 'LGA',
        'lga' => 'Onicha',
        'pdp_votes' => 300,
        'apc_votes' => 260,
        'lp_votes' => 20,
        'other_votes' => 5,
    ])->assertStatus(200)->assertJsonPath('success', true);
    $inecId = $inecSave->json('entry.id');

    $state = $admin->getJson('/api/admin/war-room/state')->assertStatus(200);
    expect($state->json('agent_totals.pdp'))->toBe(450);
    expect($state->json('agent_totals.verified_pus'))->toBe(1);
    expect($state->json('spread.pdp_count'))->toBe(1);
    expect($state->json('inec_totals.pdp'))->toBe(300);
    expect($state->json('discrepancies'))->toHaveCount(1);
    expect($state->json('discrepancies.0.lga'))->toBe('Onicha');
    expect($state->json('discrepancies.0.pdp_diff'))->toBe(-150);

    // Level 2 & Level 3 Drilldown (LGA -> Wards -> Polling Units)
    $wardDrill = $admin->getJson('/api/admin/war-room/drilldown?lga=Onicha')->assertStatus(200);
    expect($wardDrill->json('official_wards'))->toBe(12);

    $puDrill = $admin->getJson('/api/admin/war-room/drilldown?lga=Onicha&ward=Obeagu-Isu')->assertStatus(200);
    expect($puDrill->json('level'))->toBe('PU');
    expect($puDrill->json('total_official_pus'))->toBeGreaterThan(5);

    // Gemini Vision EC8A Scanner rejects path traversal and scans valid image uploads cleanly
    $admin->postJson('/api/admin/war-room/scan-ec8a', [
        'sheet_image_path' => '/../../.env',
    ])->assertStatus(422);

    $fakeSheet = UploadedFile::fake()->image('ec8a_test.jpg', 400, 600);
    $scan = $admin->post('/api/admin/war-room/scan-ec8a', ['image' => $fakeSheet]);
    $scan->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['pdp_votes', 'apc_votes', 'lp_votes', 'other_votes', 'confidence']);

    // Delete INEC entry cleans up ledger cleanly
    $admin->deleteJson("/api/admin/war-room/inec-entry/{$inecId}")->assertStatus(200);
    expect(InecOfficialResult::find($inecId))->toBeNull();

    // Regression 1: Non-Ebonyi LGA rejected cleanly with 422
    $admin->postJson('/api/admin/war-room/agent-entry', [
        'lga' => 'Diaspora',
        'ward' => 'Lagos',
        'polling_unit' => 'PU 001',
        'pdp_votes' => 10,
        'apc_votes' => 5,
    ])->assertStatus(422);

    $admin->postJson('/api/admin/war-room/inec-entry', [
        'level' => 'LGA',
        'lga' => 'InvalidLga',
        'pdp_votes' => 10,
        'apc_votes' => 5,
    ])->assertStatus(422);

    // Regression 2: Quote/case-tolerant Ishielu Azuinyaba 'A' drilldown returns actual official PUs
    $azuDrill = $admin->getJson('/api/admin/war-room/drilldown?lga=Ishielu&ward=' . urlencode("Azuinyaba 'A'"))->assertStatus(200);
    expect($azuDrill->json('total_official_pus'))->toBeGreaterThan(5);

    // Regression 3: Ward-level INEC prioritizes WARD over PU (ZERO double-counting in drilldown!)
    $admin->postJson('/api/admin/war-room/inec-entry', [
        'level' => 'PU',
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
        'polling_unit' => $puLabel,
        'pdp_votes' => 450,
        'apc_votes' => 110,
    ])->assertStatus(200);
    $admin->postJson('/api/admin/war-room/inec-entry', [
        'level' => 'WARD',
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
        'pdp_votes' => 2500,
        'apc_votes' => 900,
    ])->assertStatus(200);

    $wDrill = $admin->getJson('/api/admin/war-room/drilldown?lga=Onicha')->assertStatus(200);
    $obeagu = collect($wDrill->json('items'))->firstWhere('ward', 'Obeagu-Isu');
    expect($obeagu['inec_pdp'])->toBe(2500); // NOT 2500 + 450 = 2950!

    // Regression 4: Legacy CRM toggle-verify also enforces single-verified-PU uniqueness!
    $dupPending = ElectionResult::create([
        'submitter_name' => 'Second Agent',
        'lga' => 'Onicha (Onicha Igboeze)',
        'ward' => 'Obeagu-Isu',
        'polling_unit' => 'PU 001 — Obeagu School (11/13/08/001)',
        'sheet_image_path' => '/images/landing-profile.png',
        'pdp_votes' => 460,
        'apc_votes' => 110,
        'lp_votes' => 20,
        'other_votes' => 5,
        'total_accredited' => 600,
        'is_verified' => false,
    ]);
    $admin->postJson("/api/admin/election/ec8a/{$dupPending->id}/toggle-verify")
        ->assertStatus(200)
        ->assertJsonPath('is_verified', true);
    expect(ElectionResult::where('is_verified', true)->count())->toBe(1);

    // Regression 5: /agent-upload shortcut redirects straight to secured /agent-login?race=EBONYI_GOV
    $this->get('/agent-upload')->assertRedirect('/agent-login?race=EBONYI_GOV');

    // Regression 6: INEC entry saves & cleans up uploaded sheet_image safely
    $inecSheet = UploadedFile::fake()->image('inec_ec8c.jpg', 500, 700);
    $inecWithImg = $admin->post('/api/admin/war-room/inec-entry', [
        'level' => 'LGA',
        'lga' => 'Ikwo',
        'pdp_votes' => 12000,
        'apc_votes' => 8000,
        'sheet_image' => $inecSheet,
    ])->assertStatus(200);
    $savedPath = (string) $inecWithImg->json('entry.sheet_image_path');
    expect($savedPath)->toStartWith('/uploads/community/inec_');
    expect(file_exists(public_path(ltrim($savedPath, '/'))))->toBeTrue();

    $savedId = (int) $inecWithImg->json('entry.id');
    $admin->deleteJson("/api/admin/war-room/inec-entry/{$savedId}")->assertStatus(200);
    expect(file_exists(public_path(ltrim($savedPath, '/'))))->toBeFalse();
});

test('OHANIVO Jan 16 War Room tracks PDP, APC & NDC across Ohaozara, Onicha & Ivo with strict race isolation from Governorship', function () {
    // Guest redirected on /admin/ohanivo-war-room to /war-room-login, and /ohanivo-upload redirects to secured /agent-login?race=OHANIVO_REPS
    $this->get('/admin/ohanivo-war-room')->assertRedirect('/war-room-login?next=' . urlencode('/admin/ohanivo-war-room'));
    $this->get('/ohanivo-upload')->assertRedirect('/agent-login?race=OHANIVO_REPS');

    // Unauthenticated guest blocked from /api/ohanivo/ec8a with 401
    $this->post('/api/ohanivo/ec8a', [
        'submitter_name' => 'Unauthenticated Guest',
        'lga' => 'Ohaozara',
        'ward' => 'Obiozara',
        'polling_unit' => 'PU 001',
        'pdp_votes' => 100,
        'apc_votes' => 50,
        'sheet_image' => UploadedFile::fake()->image('guest.jpg', 300, 300),
    ])->assertStatus(401);

    // Accredited OHANIVO Field Agent session
    $ohAgent = \App\Models\FieldAgent::create([
        'agent_code' => 'AGT-OHA-2002',
        'name' => 'Ohaozara Field Agent',
        'phone' => '08037778899',
        'phone_normalized' => '2348037778899',
        'pin_hash' => \Illuminate\Support\Facades\Hash::make('654321'),
        'allowed_races' => 'OHANIVO_REPS',
        'is_active' => true,
    ]);
    $ohSession = $this->withSession(['field_agent_id' => $ohAgent->id]);

    // Accredited OHANIVO field agent rejects non-OHANIVO LGA (e.g., Abakaliki)
    $ohSession->post('/api/ohanivo/ec8a', [
        'submitter_name' => 'Test Agent',
        'lga' => 'Abakaliki',
        'ward' => 'Abakpa',
        'polling_unit' => 'PU 001',
        'pdp_votes' => 100,
        'apc_votes' => 50,
        'ndc_votes' => 30,
        'sheet_image' => UploadedFile::fake()->image('bad.jpg', 300, 300),
    ])->assertStatus(422);

    // Accredited OHANIVO field agent submits a valid Ohaozara PU sheet -> enters OHANIVO pending queue (NOT Governorship!)
    $agentSheet = UploadedFile::fake()->image('oh_ec8a.jpg', 400, 500);
    $pub = $ohSession->post('/api/ohanivo/ec8a', [
        'submitter_name' => 'Ohaozara Field Agent',
        'lga' => 'Ohaozara',
        'ward' => 'Obiozara',
        'polling_unit' => 'PU 001 — Central School Obiozara (11/11/04/001)',
        'pdp_votes' => 420,
        'apc_votes' => 130,
        'ndc_votes' => 95,
        'other_votes' => 10,
        'sheet_image' => $agentSheet,
    ])->assertStatus(201);
    $ohResId = (int) $pub->json('result_id');
    $uploadedFile = (string) ElectionResult::find($ohResId)->sheet_image_path;

    $admin = $this->withSession(['admin_logged_in' => true, 'war_room_logged_in' => true]);
    $admin->get('/admin/ohanivo-war-room')
        ->assertStatus(200)
        ->assertSee('OHANIVO ELECTION RESULTS CENTER')
        ->assertSee('Engr. Felix Igboke')
        ->assertSee('NDC');

    // Verify queued OHANIVO sheet -> counts ONLY in OHANIVO_REPS (511 PUs), ZERO bleed into EBONYI_GOV (2,946 PUs)!
    $admin->postJson("/api/admin/war-room/verify/{$ohResId}", [
        'pdp_votes' => 420,
        'apc_votes' => 130,
        'ndc_votes' => 95,
        'other_votes' => 10,
    ])->assertStatus(200);

    $ohState = $admin->getJson('/api/admin/war-room/state?race=OHANIVO_REPS')->assertStatus(200);
    expect($ohState->json('agent_totals.total_official_pus'))->toBe(511);
    expect($ohState->json('agent_totals.total_official_wards'))->toBe(34);
    expect($ohState->json('agent_totals.pdp'))->toBe(420);
    expect($ohState->json('agent_totals.apc'))->toBe(130);
    expect($ohState->json('agent_totals.ndc'))->toBe(95);
    expect(count($ohState->json('lgas')))->toBe(3);

    $govState = $admin->getJson('/api/admin/war-room/state?race=EBONYI_GOV')->assertStatus(200);
    expect($govState->json('agent_totals.pdp'))->toBe(0);
    expect($govState->json('agent_totals.verified_pus'))->toBe(0);

    // Regression 7: Discrepancy Alert surfaces APC / NDC inflation even when PDP matches exactly!
    $admin->postJson('/api/admin/war-room/inec-entry', [
        'race' => 'OHANIVO_REPS',
        'level' => 'LGA',
        'lga' => 'Ohaozara',
        'pdp_votes' => 420,
        'apc_votes' => 180,
        'ndc_votes' => 295,
        'other_votes' => 10,
    ])->assertStatus(200);

    $ohAlertState = $admin->getJson('/api/admin/war-room/state?race=OHANIVO_REPS')->assertStatus(200);
    expect($ohAlertState->json('discrepancies'))->toHaveCount(1);
    expect($ohAlertState->json('discrepancies.0.pdp_diff'))->toBe(0);
    expect($ohAlertState->json('discrepancies.0.apc_diff'))->toBe(50);
    expect($ohAlertState->json('discrepancies.0.third_diff'))->toBe(200);

    // Regression 8: CRM Form EC8A Desk clearly labels OHANIVO sheets with OHANIVO badge & NDC (not LP)
    $admin->get('/contacts-dashboard')
        ->assertStatus(200)
        ->assertSee('OHANIVO')
        ->assertSee('NDC');

    // Clean up test uploaded file via War-Room-scoped delete endpoint (works even without CRM admin_logged_in!)
    $warRoomOnly = $this->withSession(['war_room_logged_in' => true]);
    $warRoomOnly->deleteJson("/api/admin/war-room/agent-sheet/{$ohResId}")->assertStatus(200);
    expect(file_exists(public_path(ltrim($uploadedFile, '/'))))->toBeFalse();
});

test('INEC Express Multi-Sheet AI scanner accepts PDFs and bulk importer saves JSON & CSV atomically with race isolation', function () {
    // Unauthenticated guest blocked
    $this->postJson('/api/admin/war-room/inec-bulk-import', ['race' => 'OHANIVO_REPS', 'entries' => []])->assertStatus(403);

    $warRoom = $this->withSession(['war_room_logged_in' => true]);

    // Gemini Vision scanner accepts official INEC IReV PDF files & returns structured location + votes
    $fakePdf = UploadedFile::fake()->createWithContent('irev_ec8a.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $warRoom->post('/api/admin/war-room/scan-ec8a', [
        'race' => 'OHANIVO_REPS',
        'image' => $fakePdf,
    ], ['Accept' => 'application/json'])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('lga', 'Ohaozara')
        ->assertJsonStructure(['level', 'lga', 'ward', 'polling_unit', 'pdp_votes', 'apc_votes', 'ndc_votes', 'confidence']);

    // Bulk JSON import for OHANIVO: imports Ohaozara & Ivo, skips invalid non-Ohanivo Abakaliki row cleanly!
    $batch = $warRoom->postJson('/api/admin/war-room/inec-bulk-import', [
        'race' => 'OHANIVO_REPS',
        'entries' => [
            ['level' => 'PU', 'lga' => 'Ohaozara', 'ward' => 'Obiozara', 'polling_unit' => 'PU 001', 'pdp_votes' => 420, 'apc_votes' => 110, 'ndc_votes' => 40, 'other_votes' => 5],
            ['level' => 'PU', 'lga' => 'Ivo', 'ward' => 'Akaeze Ukwu', 'polling_unit' => 'PU 002', 'pdp_votes' => 380, 'apc_votes' => 95, 'ndc_votes' => 35, 'other_votes' => 2],
            ['level' => 'PU', 'lga' => 'Abakaliki', 'ward' => 'Abakpa', 'polling_unit' => 'PU 001', 'pdp_votes' => 999, 'apc_votes' => 10],
        ],
    ])->assertStatus(200)
      ->assertJsonPath('imported', 2)
      ->assertJsonPath('skipped', 1);

    // CSV bulk import updates existing Ohaozara PU idempotently (ZERO double counting!) and adds Onicha LGA
    $csv = "level,lga,ward,polling_unit,pdp,apc,ndc,other,notes\n"
         . "PU,Ohaozara,Obiozara,PU 001,450,110,40,5,Updated IReV\n"
         . "LGA,Onicha,,,12000,4500,900,100,Official EC8C\n";

    $warRoom->postJson('/api/admin/war-room/inec-bulk-import', [
        'race' => 'OHANIVO_REPS',
        'csv_text' => $csv,
    ])->assertStatus(200)
      ->assertJsonPath('imported', 1)
      ->assertJsonPath('updated', 1)
      ->assertJsonPath('skipped', 0);

    // Verify OHANIVO INEC totals = 450 (Ohaozara updated) + 380 (Ivo) + 12000 (Onicha) = 12830 PDP, ZERO bleed into EBONYI_GOV!
    $ohState = $warRoom->getJson('/api/admin/war-room/state?race=OHANIVO_REPS')->assertStatus(200);
    expect($ohState->json('inec_totals.pdp'))->toBe(12830);

    $govState = $warRoom->getJson('/api/admin/war-room/state?race=EBONYI_GOV')->assertStatus(200);
    expect($govState->json('inec_totals.pdp'))->toBe(0);
});
