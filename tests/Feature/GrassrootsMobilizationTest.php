<?php

use App\Models\GrassrootsMember;
use App\Models\GrassrootsRecruitmentLog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('grassroots mobilization supports registration, referral recruitment, assisted recruitment, privacy-safe portal, complete admin logs, and formula-safe CSV export', function () {
    // 1. Public /grassroots page loads cleanly with Ebonyi ward/PU cascade
    $this->get('/grassroots')
        ->assertStatus(200)
        ->assertSee('Ebonyi Supporters &amp; Recruitment Network', false)
        ->assertSee('/js/ebonyi-wards.js', false);

    // Homepage links prominently to /grassroots
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('/grassroots', false);

    // 2. Member A registers directly with full LGA, Ward, Polling Unit, Community Name, Location & GPS
    $regA = $this->postJson('/api/grassroots/register', [
        'full_name' => 'Chinedu Okafor',
        'phone' => '0803 111 2222',
        'email' => 'chinedu@example.com',
        'lga' => 'Ohaozara',
        'ward' => 'Uburu',
        'polling_unit' => 'PU 001 Uburu Central School',
        'community_name' => 'Uburu Central',
        'location_text' => 'Near Uburu Market Square, Ohaozara',
        'latitude' => 6.04812,
        'longitude' => 7.76891,
        'role' => 'Community Coordinator',
        'has_pvc' => true,
    ])->assertStatus(201)->assertJsonPath('success', true);

    $codeA = (string) $regA->json('member.member_code');
    expect($codeA)->toStartWith('GR-OHA-');
    expect($regA->json('member.invite_url'))->toContain('/grassroots?ref=' . $codeA);

    // Duplicate phone in international format (+234) is rejected with 409 Conflict
    $this->postJson('/api/grassroots/register', [
        'full_name' => 'Chinedu Duplicate',
        'phone' => '+2348031112222',
        'lga' => 'Ohaozara',
        'ward' => 'Uburu',
        'polling_unit' => 'PU 001 Uburu Central School',
        'community_name' => 'Uburu Central',
    ])->assertStatus(409);

    // Invalid recruiter code is rejected with 422 (never silently dropped)
    $this->postJson('/api/grassroots/register', [
        'full_name' => 'Typo Referral',
        'phone' => '0803 222 3333',
        'lga' => 'Abakaliki',
        'ward' => 'Abakpa',
        'polling_unit' => 'PU 002 Abakpa Main',
        'community_name' => 'Abakpa Town',
        'referral_code' => 'GR-FAKE-9999',
    ])->assertStatus(422);

    // Self-referral via own phone is rejected with 422
    $this->postJson('/api/grassroots/register', [
        'full_name' => 'Self Referrer',
        'phone' => '0803 444 5555',
        'lga' => 'Ikwo',
        'ward' => 'Ndufu Alike',
        'polling_unit' => 'PU 003 Alike Hall',
        'community_name' => 'Ndufu Alike',
        'referral_code' => '08034445555',
    ])->assertStatus(422);

    // 3. Public recruiter preview (?ref=CODE) works and NEVER exposes phone or email
    $preview = $this->getJson("/api/grassroots/recruiter/{$codeA}")
        ->assertStatus(200)
        ->assertJsonPath('found', true)
        ->assertJsonPath('recruiter.full_name', 'Chinedu Okafor');
    expect($preview->json('recruiter'))->not->toHaveKey('phone');
    expect($preview->json('recruiter'))->not->toHaveKey('email');

    // 4. Member B registers via Member A's referral link
    $regB = $this->postJson('/api/grassroots/register', [
        'full_name' => 'Ngozi Eze',
        'phone' => '0806 555 6666',
        'lga' => 'Onicha',
        'ward' => 'Isu',
        'polling_unit' => 'PU 008 Isu Square',
        'community_name' => 'Isu Achara',
        'location_text' => 'Isu Junction, Onicha LGA',
        'referral_code' => $codeA,
    ])->assertStatus(201)->assertJsonPath('member.recruited_by.member_code', $codeA);

    // 5. Member C is registered directly on-the-ground by Member A (Recruiter-Assisted mode, using formula-like name + partial GPS to test CSV & GPS safety!)
    $regC = $this->postJson('/api/grassroots/register', [
        'full_name' => '=SUM(1+1) Elder Okoro',
        'phone' => '0809 777 8888',
        'lga' => 'Ohaozara',
        'ward' => 'Obiozara',
        'polling_unit' => 'PU 005 Obiozara Hall',
        'community_name' => 'Obiozara Village',
        'latitude' => 6.05,
        'referral_code' => '08031112222',
        'assisted_by_recruiter' => true,
    ])->assertStatus(201)->assertJsonPath('member.recruited_by.member_code', $codeA);

    // Partial GPS (latitude without longitude) is safely dropped to null/null
    $memberC = GrassrootsMember::find($regC->json('member.id'));
    expect($memberC->latitude)->toBeNull();
    expect($memberC->longitude)->toBeNull();

    $memberA = GrassrootsMember::where('member_code', $codeA)->firstOrFail();
    expect($memberA->recruits_count)->toBe(2);
    expect(GrassrootsRecruitmentLog::count())->toBe(3);
    expect(GrassrootsRecruitmentLog::where('event_type', 'RECRUITED')->count())->toBe(1);
    expect(GrassrootsRecruitmentLog::where('event_type', 'RECRUITER_ASSISTED')->count())->toBe(1);

    // 6. Public stats & leaderboard expose counts cleanly without raw phones
    $stats = $this->getJson('/api/grassroots/stats')->assertStatus(200);
    expect($stats->json('summary.total_members'))->toBe(3);
    expect($stats->json('summary.total_recruiters'))->toBe(1);
    expect($stats->json('summary.total_recruited'))->toBe(2);
    expect($stats->json('top_recruiters.0.full_name'))->toBe('Chinedu Okafor');
    expect($stats->json('top_recruiters.0'))->not->toHaveKey('phone');

    // 7. Member A opens My Recruiter Portal (phone-only hides recruit phones; phone+code shows masked phones)
    $portalPhoneOnly = $this->postJson('/api/grassroots/my-portal', [
        'phone' => '0803 111 2222',
    ])->assertStatus(200)->assertJsonPath('verified_with_code', false);
    expect(count($portalPhoneOnly->json('recruits')))->toBe(2);
    expect($portalPhoneOnly->json('recruits.0.phone_masked'))->toBeNull();

    $portalWithCode = $this->postJson('/api/grassroots/my-portal', [
        'phone' => '0803 111 2222',
        'member_code' => $codeA,
    ])->assertStatus(200)->assertJsonPath('verified_with_code', true);
    expect($portalWithCode->json('recruits.0.phone_masked'))->toContain('***');

    // 8. Admin endpoints strictly block unauthenticated guests, and /war-room-login honors ?next=/admin/grassroots
    $this->get('/admin/grassroots')->assertRedirect('/war-room-login?next=' . urlencode('/admin/grassroots'));
    $this->get('/war-room-login?next=' . urlencode('/admin/grassroots'))
        ->assertStatus(200)
        ->assertSee('value="/admin/grassroots"', false);
    $this->getJson('/api/admin/grassroots/overview')->assertStatus(403);
    $this->get('/api/admin/grassroots/export?type=logs')->assertStatus(403);
    $this->deleteJson("/api/admin/grassroots/members/{$regC->json('member.id')}")->assertStatus(403);

    // 9. Authenticated War Room Admin sees complete recruiters downline tree, members, logs & sidebar
    $adminSession = ['war_room_logged_in' => true];
    $this->withSession($adminSession)
        ->get('/admin/grassroots')
        ->assertStatus(200)
        ->assertSee('id="exec-admin-sidebar"', false)
        ->assertSee('Supporters, Recruiters &amp; Full Activity History', false);

    $overview = $this->withSession($adminSession)
        ->getJson('/api/admin/grassroots/overview')
        ->assertStatus(200);
    expect($overview->json('summary.total_members'))->toBe(3);
    expect($overview->json('summary.total_recruiters'))->toBe(1);
    expect($overview->json('recruiters.0.full_name'))->toBe('Chinedu Okafor');
    expect($overview->json('recruiters.0.community_name'))->toBe('Uburu Central');
    expect(count($overview->json('recruiters.0.recruits')))->toBe(2);
    expect(count($overview->json('logs')))->toBe(3);

    // Searching by recruiter name surfaces their recruited downline in All Members too
    $searchByRecruiter = $this->withSession($adminSession)
        ->getJson('/api/admin/grassroots/overview?q=Chinedu')
        ->assertStatus(200);
    expect(count($searchByRecruiter->json('members')))->toBe(3);

    // 10. CSV Export neutralizes formula injection (=SUM -> '=SUM)
    $csvResp = $this->withSession($adminSession)->get('/api/admin/grassroots/export?type=recruiters');
    $csvResp->assertStatus(200);
    $csvContent = $csvResp->streamedContent();
    expect($csvContent)->toContain("'=SUM(1+1) Elder Okoro");
    expect($csvContent)->toContain('Uburu Central');
    expect($csvContent)->toContain('Obiozara Village');

    // 11. Admin deletion safely decrements parent recruiter count and writes ADMIN_DELETED audit log
    $this->withSession($adminSession)
        ->deleteJson("/api/admin/grassroots/members/{$regC->json('member.id')}")
        ->assertStatus(200);
    expect($memberA->fresh()->recruits_count)->toBe(1);
    expect(GrassrootsRecruitmentLog::where('event_type', 'ADMIN_DELETED')->count())->toBe(1);
});

test('showcase upgrades render cleanly: Digital QR Ambassador ID Card, Ebonyi Blueprint & LGA plan, Printable Manifesto Brief, and War Room TV Mode', function () {
    // 1. Homepage renders Ebonyi Blueprint, 4-pillar tabs, My LGA & Ward lookup, and Manifesto Brief link with zero Tailwind CDN
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('id="ebonyi-blueprint-section"', false)
        ->assertSee('id="bp-lga-select"', false)
        ->assertSee('id="bp-ward-select"', false)
        ->assertSee('window.selectBlueprintPillar', false)
        ->assertSee('href="/manifesto-brief"', false)
        ->assertDontSee('cdn.tailwindcss.com', false);

    // 2. Printable Official Manifesto Brief renders cleanly with zero Tailwind CDN
    $this->get('/manifesto-brief')
        ->assertStatus(200)
        ->assertSee('ANYI G’EMEYA 2027', false)
        ->assertSee('Governor’s Delivery Unit', false)
        ->assertSee('window.print()', false)
        ->assertDontSee('cdn.tailwindcss.com', false);

    // 3. Grassroots page pre-fills ?lga=&ward= and loads self-hosted QR + Digital Ambassador ID Card canvas
    expect(file_exists(public_path('js/qrcode.min.js')))->toBeTrue();
    expect(file_exists(public_path('js/ambassador-card.js')))->toBeTrue();
    $this->get('/grassroots?lga=Ohaozara&ward=Uburu')
        ->assertStatus(200)
        ->assertSee('/js/qrcode.min.js?v=1', false)
        ->assertSee('/js/ambassador-card.js?v=1', false)
        ->assertSee('id="ambassador-card-canvas"', false)
        ->assertSee('id="portal-card-canvas"', false)
        ->assertSee('downloadAmbassadorCard', false)
        ->assertSee('shareAmbassadorCard', false);

    // 4. Executive Boardroom TV Mode present on BOTH War Rooms
    foreach (['/admin/war-room', '/admin/ohanivo-war-room'] as $wrPath) {
        $this->withSession(['war_room_logged_in' => true])
            ->get($wrPath)
            ->assertStatus(200)
            ->assertSee('id="btn-tv-mode"', false)
            ->assertSee('id="tv-broadcast-bar"', false)
            ->assertSee('window.toggleExecutiveTvMode', false);
    }
});
