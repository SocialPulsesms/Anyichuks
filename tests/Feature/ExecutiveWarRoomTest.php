<?php

use App\Models\ElectionResult;
use App\Models\InecOfficialResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('executive war room and INEC endpoints strictly enforce admin authentication', function () {
    $this->get('/admin/war-room')->assertRedirect('/contacts-login');
    $this->getJson('/api/admin/war-room/state')->assertStatus(403);
    $this->getJson('/api/admin/war-room/drilldown?lga=Onicha')->assertStatus(403);
    $this->postJson('/api/admin/war-room/agent-entry', [])->assertStatus(403);
    $this->postJson('/api/admin/war-room/inec-entry', [])->assertStatus(403);
    $this->postJson('/api/admin/war-room/scan-ec8a', [])->assertStatus(403);
});

test('executive war room tracks 25% spread, prevents PU double-counting, detects INEC discrepancies, and scans EC8A safely', function () {
    $admin = $this->withSession(['admin_logged_in' => true]);

    // War Room dashboard renders cleanly for authenticated admin
    $admin->get('/admin/war-room')
        ->assertStatus(200)
        ->assertSee('EBONYI 2027 EXECUTIVE WAR ROOM')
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
});
