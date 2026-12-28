<?php

use App\Models\CommunityPost;
use App\Models\LiveStream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('live feed page renders successfully', function () {
    $res = $this->get('/live-feed');
    $res->assertStatus(200);
    $res->assertSee('Ebonyi Live Community Feed');
    $res->assertSee('13-LGA Ebonyi Live Pulse Board');
    $res->assertSee('Form EC8A Verified Citizen Collation');
    $res->assertSee('Go Live');
    $res->assertDontSee('Upload Form EC8A');
});

test('visitors can publish posts, like/unlike, comment, share, and filter by LGA', function () {
    // 1. Create post
    $create = $this->postJson('/api/live-feed/posts', [
        'author_name' => 'Chinedu Eze',
        'lga' => 'Abakaliki',
        'polling_unit' => 'PU 004, Central School',
        'category' => 'ELECTION_UPDATE',
        'body' => 'Accreditation started smoothly at PU 004 with massive turnout!',
    ]);
    $create->assertStatus(201);
    $postId = $create->json('post.id');
    expect($postId)->toBeInt();

    // 2. Like toggle ON then OFF using consistent visitor token
    $likeOn = $this->withHeaders(['X-Visitor-Token' => 'vt_test_visitor_123456'])
        ->postJson("/api/live-feed/posts/{$postId}/like");
    $likeOn->assertStatus(200)
        ->assertJsonPath('liked', true)
        ->assertJsonPath('likes_count', 1);

    $likeOff = $this->withHeaders(['X-Visitor-Token' => 'vt_test_visitor_123456'])
        ->postJson("/api/live-feed/posts/{$postId}/like");
    $likeOff->assertStatus(200)
        ->assertJsonPath('liked', false)
        ->assertJsonPath('likes_count', 0);

    // 3. Comment
    $cmt = $this->postJson("/api/live-feed/posts/{$postId}/comments", [
        'author_name' => 'Ngozi Okafor',
        'body' => 'God bless Ebonyi! Keep the updates coming!',
    ]);
    $cmt->assertStatus(201)->assertJsonPath('comment.author_name', 'Ngozi Okafor');

    // 4. Share counter
    $share = $this->postJson("/api/live-feed/posts/{$postId}/share");
    $share->assertStatus(200)->assertJsonPath('shares_count', 1);

    // 5. Filter by LGA
    $matching = $this->getJson('/api/live-feed/posts?lga=Abakaliki');
    $matching->assertStatus(200);
    expect(count($matching->json('posts')))->toBe(1);
    expect($matching->json('posts.0.comments_count'))->toBe(1);

    $otherLga = $this->getJson('/api/live-feed/posts?lga=Afikpo%20North');
    $otherLga->assertStatus(200);
    expect(count($otherLga->json('posts')))->toBe(0);
});

test('chunked uploader accepts valid image bytes and blocks malicious php/svg files', function () {
    // 1. Block PHP/HTML disguised as jpg
    $badFile = UploadedFile::fake()->createWithContent('evil.jpg', '<?php system($_GET["c"]); ?>');
    $badRes = $this->post('/api/live-feed/upload-chunk', [
        'upload_id' => 'bad_upload_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'chunk' => $badFile,
    ], ['Accept' => 'application/json']);
    $badRes->assertStatus(422);

    // 2. Accept genuine 1x1 PNG image bytes
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
    $goodFile = UploadedFile::fake()->createWithContent('photo.png', $pngBytes);
    $goodRes = $this->post('/api/live-feed/upload-chunk', [
        'upload_id' => 'good_upload_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'chunk' => $goodFile,
    ], ['Accept' => 'application/json']);
    $goodRes->assertStatus(200)
        ->assertJsonPath('complete', true)
        ->assertJsonPath('media_type', 'image');

    $savedPath = $goodRes->json('media_path');
    expect($savedPath)->toStartWith('/uploads/community/img_');
    expect(file_exists(public_path(ltrim($savedPath, '/'))))->toBeTrue();

    // Cleanup uploaded test file
    @unlink(public_path(ltrim($savedPath, '/')));
});

test('go live camera broadcast enforces Option A member registration, stream key auth and external URL allowlist', function () {
    // 1. Unregistered visitor is blocked from Going Live (Option A)
    $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Random Unregistered Guest',
        'lga' => 'Ikwo',
        'title' => 'Unauthorized Stream',
        'stream_mode' => 'CAMERA_LIVE',
    ])->assertStatus(403)->assertJsonPath('requires_registration', true);

    // 2. Register member in 15s -> unlocks broadcaster_token (and phone normalization works across 080 / +234)
    $reg = $this->postJson('/api/live-feed/member-register', [
        'name' => 'Polling Agent Ikwo',
        'phone' => '08031112233',
        'email' => 'agent.ikwo@example.com',
        'lga' => 'Ikwo',
        'ward' => 'Ward 3',
    ]);
    $reg->assertStatus(201)->assertJsonPath('success', true);
    $memberId = $reg->json('member.id');
    $broadcasterToken = $reg->json('broadcaster_token');
    expect($broadcasterToken)->not->toBeEmpty();

    // Verify phone normalization (+2348031112233 matches 08031112233)
    $verify = $this->postJson('/api/live-feed/member-verify', [
        'identifier' => '+2348031112233',
    ]);
    $verify->assertStatus(200)->assertJsonPath('member.id', $memberId);
    $broadcasterToken = $verify->json('broadcaster_token');

    // 3. Reject untrusted external URL even for registered member
    $badExt = $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Polling Agent Ikwo',
        'lga' => 'Ikwo',
        'title' => 'Test Bad Link',
        'stream_mode' => 'EXTERNAL_LIVE',
        'embed_url' => 'javascript:alert(1)',
    ], ['X-Broadcaster-Token' => $broadcasterToken]);
    $badExt->assertStatus(422);

    // 4. Start genuine camera live broadcast with valid registered token + LGA, Ward & Official Polling Unit
    $start = $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Polling Agent Ikwo',
        'lga' => 'Ikwo',
        'ward' => 'Ekpelu',
        'polling_unit' => 'PU 011 — Community Primary School Ekpelu (11/07/04/011)',
        'title' => 'Live Counting at Ikwo PU 011',
        'stream_mode' => 'CAMERA_LIVE',
    ], ['X-Broadcaster-Token' => $broadcasterToken]);
    $start->assertStatus(201)
        ->assertJsonPath('stream.lga', 'Ikwo')
        ->assertJsonPath('stream.ward', 'Ekpelu')
        ->assertJsonPath('stream.polling_unit', 'PU 011 — Community Primary School Ekpelu (11/07/04/011)');
    $streamId = $start->json('stream.id');
    $streamKey = $start->json('stream_key');
    expect($streamKey)->not->toBeEmpty();

    // Wrong key cannot push frames
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
    $frameFile = UploadedFile::fake()->createWithContent('frame.png', $pngBytes);
    $badFrame = $this->post("/api/live-streams/{$streamId}/frame", [
        'stream_key' => 'wrong-key',
        'frame' => $frameFile,
    ], ['Accept' => 'application/json']);
    $badFrame->assertStatus(403);

    // Valid key pushes live frame
    $goodFrame = $this->post("/api/live-streams/{$streamId}/frame", [
        'stream_key' => $streamKey,
        'frame' => UploadedFile::fake()->createWithContent('frame.png', $pngBytes),
    ], ['Accept' => 'application/json']);
    $goodFrame->assertStatus(200)->assertJsonPath('success', true);

    // Unauthorized guest cannot end stream
    $this->postJson("/api/live-streams/{$streamId}/end", ['stream_key' => 'invalid'])
        ->assertStatus(403);

    // Broadcaster with valid key ends stream cleanly
    $this->postJson("/api/live-streams/{$streamId}/end", ['stream_key' => $streamKey])
        ->assertStatus(200)->assertJsonPath('success', true);

    expect(LiveStream::find($streamId)->status)->toBe('ENDED');

    // Upload a WebM EBML video replay chunk & attach it idempotently to the ended stream
    $webmHeader = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm";
    $webmFile = UploadedFile::fake()->createWithContent('replay.webm', $webmHeader . str_repeat("\x00", 256));
    $upReplay = $this->post('/api/live-feed/upload-chunk', [
        'upload_id' => 'replay_up_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'chunk' => $webmFile,
    ], ['Accept' => 'application/json']);
    $upReplay->assertStatus(200)->assertJsonPath('complete', true)->assertJsonPath('media_type', 'video');
    $replayPath = $upReplay->json('media_path');

    // First attach creates 1 replay post + returns owner_token
    $attach1 = $this->postJson("/api/live-streams/{$streamId}/end", [
        'stream_key' => $streamKey,
        'replay_media_path' => $replayPath,
    ]);
    $attach1->assertStatus(200)->assertJsonPath('saved_post.media_path', $replayPath);
    $replayOwnerToken = $attach1->json('owner_token');
    expect($replayOwnerToken)->not->toBeEmpty();
    $replayPostId = $attach1->json('saved_post.id');

    // Retry with same replay_media_path is idempotent (no duplicate post created)
    $attach2 = $this->postJson("/api/live-streams/{$streamId}/end", [
        'stream_key' => $streamKey,
        'replay_media_path' => $replayPath,
    ]);
    $attach2->assertStatus(200)->assertJsonPath('saved_post.id', $replayPostId);
    expect(CommunityPost::where('media_path', $replayPath)->count())->toBe(1);

    // Stranger cannot delete the live replay video
    $this->deleteJson("/api/live-feed/posts/{$replayPostId}", [], [
        'X-Post-Owner-Token' => 'wrong_forged_token_123456',
    ])->assertStatus(403);
    expect(CommunityPost::find($replayPostId))->not->toBeNull();
    expect(file_exists(public_path(ltrim($replayPath, '/'))))->toBeTrue();

    // Original broadcaster deletes their own live replay video + file cleanly
    $this->deleteJson("/api/live-feed/posts/{$replayPostId}", [], [
        'X-Post-Owner-Token' => $replayOwnerToken,
    ])->assertStatus(200)->assertJsonPath('deleted_id', $replayPostId);

    expect(CommunityPost::find($replayPostId))->toBeNull();
    expect(file_exists(public_path(ltrim($replayPath, '/'))))->toBeFalse();

    @unlink(public_path("uploads/live/stream_{$streamId}.png"));
});

test('original poster can delete their own post via owner token while strangers are blocked', function () {
    $create = $this->postJson('/api/live-feed/posts', [
        'author_name' => 'Chidi Ebonyi',
        'lga' => 'Abakaliki',
        'body' => 'Posting my video update from Abakaliki!',
        'category' => 'ELECTION_UPDATE',
    ]);
    $create->assertStatus(201);
    $postId = $create->json('post.id');
    $ownerToken = $create->json('owner_token');
    expect($ownerToken)->not->toBeEmpty();

    // Public feed never leaks owner_token_hash
    $feed = $this->getJson('/api/live-feed/posts');
    $feed->assertStatus(200);
    expect($feed->json('posts.0'))->not->toHaveKey('owner_token_hash');

    // Missing or wrong token blocked with 403
    $this->deleteJson("/api/live-feed/posts/{$postId}")->assertStatus(403);
    $this->deleteJson("/api/live-feed/posts/{$postId}", [], [
        'X-Post-Owner-Token' => 'forged-token',
    ])->assertStatus(403);
    expect(CommunityPost::find($postId))->not->toBeNull();

    // Valid owner token deletes permanently
    $this->deleteJson("/api/live-feed/posts/{$postId}", [], [
        'X-Post-Owner-Token' => $ownerToken,
    ])->assertStatus(200)->assertJsonPath('success', true);
    expect(CommunityPost::find($postId))->toBeNull();
});

test('admin can accredit and ban broadcasters, immediately terminating active streams', function () {
    $reg = $this->postJson('/api/live-feed/member-register', [
        'name' => 'Onicha Field Agent',
        'phone' => '08095556677',
        'lga' => 'Onicha',
    ])->assertStatus(201);
    $memberId = $reg->json('member.id');
    $tok = $reg->json('broadcaster_token');

    // Guest cannot accredit or ban
    $this->postJson("/api/admin/members/{$memberId}/toggle-accredit")->assertStatus(403);
    $this->postJson("/api/admin/members/{$memberId}/toggle-ban")->assertStatus(403);

    // Admin accredits member
    $this->withSession(['admin_logged_in' => true])
        ->postJson("/api/admin/members/{$memberId}/toggle-accredit")
        ->assertStatus(200)->assertJsonPath('is_accredited', true);

    // Accredited member starts live stream -> carries is_accredited = true
    $start = $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Onicha Field Agent',
        'lga' => 'Onicha',
        'title' => 'Accredited Live Count',
        'stream_mode' => 'CAMERA_LIVE',
    ], ['X-Broadcaster-Token' => $tok]);
    $start->assertStatus(201)->assertJsonPath('stream.is_accredited', true);
    $streamId = $start->json('stream.id');

    // Admin bans member -> active stream immediately ENDED + token revoked + future verify blocked
    $this->withSession(['admin_logged_in' => true])
        ->postJson("/api/admin/members/{$memberId}/toggle-ban")
        ->assertStatus(200)->assertJsonPath('is_banned', true);

    expect(LiveStream::find($streamId)->status)->toBe('ENDED');

    $this->postJson('/api/live-feed/member-verify', ['identifier' => '08095556677'])
        ->assertStatus(403)->assertJsonPath('banned', true);
});

test('Form EC8A collation counts ONLY admin-verified sheets and SOS desk & 13-LGA pulse work end-to-end', function () {
    // Public guest without Field Agent login is blocked with 401
    $this->postJson('/api/election/ec8a', [
        'submitter_name' => 'Random Visitor',
        'lga' => 'Abakaliki',
        'ward' => 'Ward 1',
        'polling_unit' => 'PU 001',
        'sheet_image_path' => '/etc/passwd',
        'pdp_votes' => 450,
        'apc_votes' => 120,
    ])->assertStatus(401);

    // Accredited Field Agent logs in
    $agent = \App\Models\FieldAgent::create([
        'agent_code' => 'AGT-ABA-1001',
        'name' => 'Agent Abakaliki',
        'phone' => '08031234567',
        'phone_normalized' => '2348031234567',
        'pin_hash' => \Illuminate\Support\Facades\Hash::make('123456'),
        'allowed_races' => 'BOTH',
        'is_active' => true,
    ]);
    $agentSession = $this->withSession(['field_agent_id' => $agent->id]);

    // Reject spoofed/non-existent sheet path even for logged-in agent
    $agentSession->postJson('/api/election/ec8a', [
        'submitter_name' => 'Agent Abakaliki',
        'lga' => 'Abakaliki',
        'ward' => 'Ward 1',
        'polling_unit' => 'PU 001',
        'sheet_image_path' => '/etc/passwd',
        'pdp_votes' => 450,
        'apc_votes' => 120,
    ])->assertStatus(422);

    // Upload genuine PNG sheet via chunk uploader
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
    $sheetFile = UploadedFile::fake()->createWithContent('ec8a.png', $pngBytes);
    $up = $agentSession->post('/api/live-feed/upload-chunk', [
        'upload_id' => 'ec8a_up_001',
        'chunk_index' => 0,
        'total_chunks' => 1,
        'chunk' => $sheetFile,
    ], ['Accept' => 'application/json'])->assertStatus(200);
    $sheetPath = $up->json('media_path');

    // Submit Form EC8A -> unverified by default, must NOT count in public tally yet
    $sub = $agentSession->postJson('/api/election/ec8a', [
        'submitter_name' => 'Agent Abakaliki',
        'lga' => 'Abakaliki',
        'ward' => 'Ward 1',
        'polling_unit' => 'PU 001 Central School',
        'sheet_image_path' => $sheetPath,
        'pdp_votes' => 450,
        'apc_votes' => 120,
        'lp_votes' => 30,
    ])->assertStatus(201);
    $ec8aId = $sub->json('result.id');

    // Duplicate double-tap with same sheet_image_path is idempotent (no duplicate row created)
    $dup = $agentSession->postJson('/api/election/ec8a', [
        'submitter_name' => 'Agent Abakaliki',
        'lga' => 'Abakaliki',
        'ward' => 'Ward 1',
        'polling_unit' => 'PU 001 Central School',
        'sheet_image_path' => $sheetPath,
        'pdp_votes' => 450,
        'apc_votes' => 120,
        'lp_votes' => 30,
    ])->assertStatus(200)->assertJsonPath('duplicate', true)->assertJsonPath('result.id', $ec8aId);

    $before = $this->getJson('/api/election/ec8a')->assertStatus(200);
    expect($before->json('tally.pdp'))->toBe(0);
    expect($before->json('tally.pending_sheets'))->toBe(1);

    // Non-admin (including logged-in Field Agent!) blocked from verifying EC8A
    $agentSession->postJson("/api/admin/election/ec8a/{$ec8aId}/toggle-verify")->assertStatus(403);

    // Admin verifies EC8A -> tally immediately reflects 450 PDP / 120 APC / 30 LP
    $this->withSession(['admin_logged_in' => true])
        ->postJson("/api/admin/election/ec8a/{$ec8aId}/toggle-verify")
        ->assertStatus(200)->assertJsonPath('is_verified', true);

    $after = $this->getJson('/api/election/ec8a?lga=Abakaliki')->assertStatus(200);
    expect($after->json('tally.pdp'))->toBe(450);
    expect($after->json('tally.apc'))->toBe(120);
    expect($after->json('tally.verified_sheets'))->toBe(1);

    // Report SOS Incident with GPS
    $sos = $this->postJson('/api/election/incidents', [
        'reporter_name' => 'Observer Ohaozara',
        'reporter_phone' => '08034445566',
        'lga' => 'Ohaozara',
        'ward' => 'Uburu Ward',
        'polling_unit' => 'PU 007',
        'incident_type' => 'BVAS_FAILURE',
        'description' => 'BVAS machine battery died during accreditation.',
        'latitude' => 6.0481,
        'longitude' => 7.7731,
    ])->assertStatus(201);
    $incId = $sos->json('incident_id');

    // 13-LGA Pulse Board reflects verified EC8A in Abakaliki & open incident in Ohaozara
    $pulse = $this->getJson('/api/election/lga-pulse')->assertStatus(200);
    expect($pulse->json('totals.ec8a_verified'))->toBe(1);
    expect($pulse->json('totals.open_incidents'))->toBe(1);

    // Admin updates SOS status & cleans up
    $this->withSession(['admin_logged_in' => true])
        ->postJson("/api/admin/election/incidents/{$incId}/status", ['status' => 'RESOLVED'])
        ->assertStatus(200)->assertJsonPath('status', 'RESOLVED');

    @unlink(public_path(ltrim($sheetPath, '/')));
});

test('direct conversational AI supports 20-turn memory, stays on topic, and extracts on-demand charts safely', function () {
    // Empty message rejected
    $this->postJson('/api/ai-chat', ['message' => ''])->assertStatus(422);

    // Specific question about Engr. Felix Igboke stays strictly on Felix Igboke & OHANIVO (zero forced badges or off-topic follow-ups)
    $felixRes = $this->postJson('/api/ai-chat', [
        'message' => 'Do you think Felix Igboke has a chance to win in OHANIVO?',
        'history' => array_fill(0, 10, ['role' => 'user', 'text' => 'Earlier context turn']),
    ]);

    $felixRes->assertStatus(200)
        ->assertJsonStructure(['reply', 'chart', 'follow_ups', 'cta', 'engine'])
        ->assertJsonPath('summary_badge', null)
        ->assertJsonPath('follow_ups', [])
        ->assertJsonPath('cta', null);

    expect($felixRes->json('reply'))->toContain('Felix Ogbonnaya Igboke');
    expect($felixRes->json('reply'))->toContain('OHANIVO');
    expect($felixRes->json('reply'))->not->toContain('140+ free furnished');

    // Quantitative job breakdown returns on-demand chart
    $jobRes = $this->postJson('/api/ai-chat', [
        'message' => 'Give me a chart breakdown of the 40,000 youth jobs plan',
    ])->assertStatus(200);
    expect($jobRes->json('chart.items'))->toHaveCount(3);

    // Markdown fenced ```chart block extraction & sanitization
    $service = app(\App\Services\AnyichuksAiService::class);
    $parsed = $service->extractChartFromMarkdown(
        "Here is the direct answer.\n\n```chart\n{\"title\":\"Vote Share\",\"items\":[{\"label\":\"Zone A\",\"value\":65,\"display\":\"65%\",\"color\":\"emerald\"},{\"label\":\"Zone B\",\"value\":35,\"display\":\"35%\",\"color\":\"invalid_color\"}]}\n```"
    );
    expect($parsed['reply'])->toBe('Here is the direct answer.');
    expect($parsed['chart']['title'])->toBe('Vote Share');
    expect($parsed['chart']['items'][1]['color'])->toBe('emerald');
});

test('admin moderation endpoints enforce authentication and allow pin/verify/delete', function () {
    $post = CommunityPost::create([
        'author_name' => 'Citizen Reporter',
        'lga' => 'Onicha',
        'body' => 'Peaceful voting ongoing in Isu Onicha!',
        'category' => 'ELECTION_UPDATE',
    ]);

    // Guest blocked
    $this->postJson("/api/admin/live-feed/posts/{$post->id}/toggle-pin")->assertStatus(403);
    $this->deleteJson("/api/admin/live-feed/posts/{$post->id}")->assertStatus(403);

    // Logged-in admin allowed
    session(['admin_logged_in' => true]);
    $this->postJson("/api/admin/live-feed/posts/{$post->id}/toggle-pin")
        ->assertStatus(200)->assertJsonPath('is_pinned', true);
    $this->postJson("/api/admin/live-feed/posts/{$post->id}/toggle-verify")
        ->assertStatus(200)->assertJsonPath('is_verified', true);
    $this->deleteJson("/api/admin/live-feed/posts/{$post->id}")
        ->assertStatus(200)->assertJsonPath('success', true);

    expect(CommunityPost::find($post->id))->toBeNull();
});

test('breaking news API orders headlines strictly newest-first and includes verified live feed updates', function () {
    \Illuminate\Support\Facades\Cache::forget(\App\Services\LiveNewsTickerService::CACHE_KEY);

    $source = \App\Models\MentionSource::create([
        'domain' => 'news.google.com',
        'name' => '""Dr Ifeanyichukwu Odii"" - Google News',
    ]);

    \App\Models\Mention::create([
        'mention_source_id' => $source->id,
        'title' => 'Old 2023 Story About Ifeanyi Odii - Vanguard News',
        'url' => 'https://example.com/old-2023',
        'matched_keyword' => 'Ifeanyi Odii',
        'content_hash' => hash('sha256', 'old-2023'),
        'entity_confirmed' => true,
        'importance' => 'breaking',
        'published_at' => now()->subYears(2),
        'detected_at' => now()->subYears(2),
    ]);

    \App\Models\Mention::create([
        'mention_source_id' => $source->id,
        'title' => 'Brand New Today Story About Dr. Ifeanyi Odii - The Sun Nigeria',
        'url' => 'https://example.com/new-today',
        'matched_keyword' => 'Ifeanyi Odii',
        'content_hash' => hash('sha256', 'new-today'),
        'entity_confirmed' => true,
        'importance' => 'medium',
        'published_at' => now()->subMinutes(10),
        'detected_at' => now()->subMinutes(10),
    ]);

    $post = CommunityPost::create([
        'author_name' => 'Verified Reporter',
        'lga' => 'Abakaliki',
        'body' => 'Just in: massive grassroots rally underway for Anyichuks!',
        'category' => 'ELECTION_UPDATE',
        'is_verified' => true,
    ]);

    $res = $this->getJson('/api/breaking-news');
    $res->assertStatus(200);
    $items = $res->json('items');
    expect($items[0]['title'])->toContain('Abakaliki: Just in: massive grassroots rally');
    expect($items[0]['date_label'])->toContain('ago');
    expect($items[1]['title'])->toBe('Brand New Today Story About Dr. Ifeanyi Odii - The Sun Nigeria');
    expect($items[1]['source'])->toBe('The Sun Nigeria');

    // Admin unverify immediately invalidates ticker cache
    $this->withSession(['admin_logged_in' => true])
        ->postJson("/api/admin/live-feed/posts/{$post->id}/toggle-verify")
        ->assertStatus(200);

    $after = $this->getJson('/api/breaking-news')->json('items');
    expect($after[0]['title'])->toBe('Brand New Today Story About Dr. Ifeanyi Odii - The Sun Nigeria');
});

test('external YouTube/Facebook Live link saves a permanent feed replay post that remains after stream ends and avoids duplicates', function () {
    $reg = $this->postJson('/api/live-feed/member-register', [
        'name' => 'Ifeanyi Streamer',
        'phone' => '08035556677',
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
    ])->assertStatus(201);
    $tok = $reg->json('broadcaster_token');

    $ytUrl = 'https://www.youtube.com/live/dQw4w9WgXcQ';
    $start = $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Ifeanyi Streamer',
        'lga' => 'Onicha',
        'ward' => 'Obeagu-Isu',
        'polling_unit' => 'PU 001',
        'title' => 'Live Counting at Onicha Ward 1',
        'stream_mode' => 'EXTERNAL_LIVE',
        'embed_url' => $ytUrl,
    ], ['X-Broadcaster-Token' => $tok]);

    $start->assertStatus(201)
        ->assertJsonPath('success', true);

    $streamId = $start->json('stream.id');
    $streamKey = $start->json('stream_key');
    $postId = $start->json('post_id');
    $ownerToken = $start->json('owner_token');
    expect($postId)->toBeInt();
    expect($ownerToken)->not->toBeEmpty();

    // Posting the exact same live URL again within 10 minutes does NOT create a duplicate permanent post
    $this->postJson('/api/live-streams/start', [
        'broadcaster_name' => 'Ifeanyi Streamer',
        'lga' => 'Onicha',
        'title' => 'Duplicate Share',
        'stream_mode' => 'EXTERNAL_LIVE',
        'embed_url' => $ytUrl,
    ], ['X-Broadcaster-Token' => $tok])->assertStatus(201);
    expect(CommunityPost::where('live_embed_url', $ytUrl)->count())->toBe(1);

    // End the live banner -> permanent replay post REMAINS in /api/live-feed/posts!
    $this->postJson("/api/live-streams/{$streamId}/end", ['stream_key' => $streamKey])
        ->assertStatus(200);
    expect(LiveStream::find($streamId)->status)->toBe('ENDED');

    $feed = $this->getJson('/api/live-feed/posts?lga=Onicha')->assertStatus(200);
    expect($feed->json('posts.0.id'))->toBe($postId);
    expect($feed->json('posts.0.media_type'))->toBe('live_link');
    expect($feed->json('posts.0.live_embed_url'))->toBe($ytUrl);

    // Original broadcaster can still delete their own saved post via returned owner_token
    $this->deleteJson("/api/live-feed/posts/{$postId}", [], ['X-Post-Owner-Token' => $ownerToken])
        ->assertStatus(200);
    expect(CommunityPost::find($postId))->toBeNull();
});
