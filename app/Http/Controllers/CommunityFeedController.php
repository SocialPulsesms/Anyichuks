<?php

namespace App\Http\Controllers;

use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\CommunityPostLike;
use App\Models\LiveStream;
use App\Services\LiveNewsTickerService;
use App\Services\MovementMemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommunityFeedController extends Controller
{
    public const FEED_CACHE_VER_KEY = 'live_feed_cache_ver';

    public static function bumpFeedCacheVersion(): void
    {
        $ver = (int) Cache::get(self::FEED_CACHE_VER_KEY, 1);
        Cache::put(self::FEED_CACHE_VER_KEY, $ver + 1, 86400);
        Cache::forget(ElectionWarRoomController::PULSE_CACHE_KEY);
    }
    public const EBONYI_LGAS = [
        'Abakaliki',
        'Afikpo North',
        'Afikpo South (Edda)',
        'Ebonyi',
        'Ezza North',
        'Ezza South',
        'Ikwo',
        'Ishielu',
        'Ivo',
        'Izzi',
        'Ohaozara',
        'Ohaukwu',
        'Onicha',
        'Diaspora / Outside Ebonyi',
    ];

    private const ALLOWED_CATEGORIES = [
        'ELECTION_UPDATE',
        'EYEWITNESS_REPORT',
        'RALLY_MOMENT',
        'GENERAL',
    ];

    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/x-m4v' => 'mp4',
        'video/webm' => 'webm',
        'video/x-matroska' => 'webm',
        'audio/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    /**
     * Render the public /live-feed Social & Election Situation Room page.
     */
    public function index(LiveNewsTickerService $newsService)
    {
        $this->expireStaleStreams();
        $lgas = self::EBONYI_LGAS;
        $isAdmin = session('admin_logged_in') === true;
        $breakingHeadlines = $newsService->getHeadlines(16);
        $incidentTypes = ElectionWarRoomController::INCIDENT_TYPES;

        return view('live-feed', compact('lgas', 'isAdmin', 'breakingHeadlines', 'incidentTypes'));
    }

    /**
     * List visible posts with comments, like status, and paginated active live streams.
     * Protected by a 5-second shared cache so 5,000+ Election Day viewers share 1 DB query.
     */
    public function listPosts(Request $request)
    {
        $this->expireStaleStreams();
        $visitorToken = $this->resolveVisitorToken($request);

        $lga = $request->filled('lga') && $request->input('lga') !== 'ALL'
            ? trim((string) $request->input('lga'))
            : 'ALL';
        $category = $request->filled('category') && in_array($request->input('category'), self::ALLOWED_CATEGORIES, true)
            ? (string) $request->input('category')
            : '';
        $mediaType = $request->filled('media_type') && in_array($request->input('media_type'), ['image', 'video', 'live_link'], true)
            ? (string) $request->input('media_type')
            : '';
        $searchQ = $request->filled('q') ? mb_substr(trim((string) $request->input('q')), 0, 100) : '';
        $streamPage = max(1, (int) $request->query('stream_page', 1));
        $streamPerPage = min(24, max(4, (int) $request->query('stream_per_page', 12)));

        $cacheVer = (int) Cache::get(self::FEED_CACHE_VER_KEY, 1);
        $cacheKey = 'live_feed_v' . $cacheVer . '_' . md5(json_encode([$lga, $category, $mediaType, $searchQ, $streamPage, $streamPerPage]));

        $shared = Cache::remember($cacheKey, 5, function () use ($lga, $category, $mediaType, $searchQ, $streamPage, $streamPerPage) {
            $query = CommunityPost::with(['visibleComments'])
                ->where('is_hidden', false)
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at');

            if ($lga !== 'ALL') {
                $query->where('lga', $lga);
            }
            if ($category !== '') {
                $query->where('category', $category);
            }
            if ($mediaType !== '') {
                $query->where('media_type', $mediaType);
            }
            if ($searchQ !== '') {
                $like = '%' . addcslashes($searchQ, '%_\\') . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('body', 'like', $like)
                        ->orWhere('author_name', 'like', $like)
                        ->orWhere('lga', 'like', $like)
                        ->orWhere('ward', 'like', $like)
                        ->orWhere('polling_unit', 'like', $like);
                });
            }

            $posts = $query->take(60)->get();
            $serializedPosts = $posts->map(fn (CommunityPost $post) => $this->serializePost($post, false))->values()->all();

            $streamsQuery = LiveStream::where('status', 'LIVE')
                ->when($lga !== 'ALL', fn ($q) => $q->where('lga', $lga))
                ->orderByDesc('is_accredited')
                ->orderByDesc('created_at');

            $matchingStreamsTotal = (clone $streamsQuery)->count();
            $liveStreams = $streamsQuery
                ->skip(($streamPage - 1) * $streamPerPage)
                ->take($streamPerPage)
                ->get()
                ->map(fn (LiveStream $s) => $this->serializeStream($s))
                ->values()
                ->all();

            $totalActiveStreams = LiveStream::where('status', 'LIVE')->count();

            return [
                'posts' => $serializedPosts,
                'post_ids' => $posts->pluck('id')->all(),
                'live_streams' => $liveStreams,
                'streams_meta' => [
                    'page' => $streamPage,
                    'per_page' => $streamPerPage,
                    'matching_total' => $matchingStreamsTotal,
                    'has_more' => ($streamPage * $streamPerPage) < $matchingStreamsTotal,
                ],
                'stats' => [
                    'total_posts' => CommunityPost::where('is_hidden', false)->count(),
                    'active_streams' => $totalActiveStreams,
                    'election_reports' => CommunityPost::where('is_hidden', false)
                        ->whereIn('category', ['ELECTION_UPDATE', 'EYEWITNESS_REPORT'])
                        ->count(),
                ],
            ];
        });

        // Overlay per-visitor like state cheaply with 1 indexed lookup
        $postIds = $shared['post_ids'];
        $likedLookup = [];
        if (!empty($postIds)) {
            $likedIds = CommunityPostLike::where('visitor_token', $visitorToken)
                ->whereIn('community_post_id', $postIds)
                ->pluck('community_post_id')
                ->all();
            $likedLookup = array_flip($likedIds);
        }

        $formattedPosts = array_map(function (array $p) use ($likedLookup) {
            $p['liked_by_me'] = isset($likedLookup[$p['id']]);
            return $p;
        }, $shared['posts']);

        return response()->json([
            'status' => 'ok',
            'posts' => $formattedPosts,
            'live_streams' => $shared['live_streams'],
            'streams_meta' => $shared['streams_meta'],
            'stats' => $shared['stats'],
        ]);
    }

    /**
     * Chunked media uploader so large phone videos (up to 35MB) upload reliably
     * even on servers where PHP upload_max_filesize is 2MB.
     */
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}$/'],
            'chunk_index' => 'required|integer|min:0|max:45',
            'total_chunks' => 'required|integer|min:1|max:45',
            'chunk' => 'required|file|max:1900', // <= 1.9MB per chunk
        ]);

        $uploadId = (string) $request->input('upload_id');
        $chunkIndex = (int) $request->input('chunk_index');
        $totalChunks = (int) $request->input('total_chunks');

        if ($chunkIndex >= $totalChunks) {
            return response()->json(['error' => 'Invalid chunk index.'], 422);
        }

        $tmpDir = storage_path('app/tmp_chunks');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        // Opportunistically garbage-collect abandoned partial uploads older than 1 hour
        if ($chunkIndex === 0 && Cache::add('tmp_chunks_gc_lock', 1, 300)) {
            foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*.part') ?: [] as $stalePart) {
                if (@filemtime($stalePart) < time() - 3600) {
                    @unlink($stalePart);
                }
            }
        }

        $partFile = $tmpDir . DIRECTORY_SEPARATOR . $uploadId . '.part';
        if ($chunkIndex > 0 && !file_exists($partFile)) {
            return response()->json(['error' => 'Upload session expired or out of order. Please retry.'], 422);
        }
        $chunkContent = file_get_contents($request->file('chunk')->getRealPath());
        if ($chunkContent === false) {
            return response()->json(['error' => 'Could not read upload chunk.'], 422);
        }

        $flags = $chunkIndex === 0 ? LOCK_EX : (FILE_APPEND | LOCK_EX);
        file_put_contents($partFile, $chunkContent, $flags);

        $currentSize = filesize($partFile) ?: 0;
        if ($currentSize > 36 * 1024 * 1024) {
            @unlink($partFile);
            return response()->json(['error' => 'File exceeds maximum 35MB video/photo limit.'], 422);
        }

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'complete' => false,
                'chunk_index' => $chunkIndex,
                'received_bytes' => $currentSize,
            ]);
        }

        // Final chunk received: sniff true MIME type from binary contents (+ magic bytes fallback for MediaRecorder)
        [$mediaType, $ext] = $this->detectSafeMediaType($partFile);
        if (!$mediaType || !$ext) {
            @unlink($partFile);
            return response()->json([
                'error' => 'Unsupported media format. Upload JPG, PNG, WebP, GIF photos or MP4/WebM/MOV videos only.',
            ], 422);
        }

        $destDir = public_path('uploads/community');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $prefix = $mediaType === 'image' ? 'img_' : 'vid_';
        $filename = $prefix . Str::uuid()->toString() . '.' . $ext;
        $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;

        if (!@rename($partFile, $destPath)) {
            copy($partFile, $destPath);
            @unlink($partFile);
        }

        return response()->json([
            'complete' => true,
            'media_type' => $mediaType,
            'media_path' => '/uploads/community/' . $filename,
        ]);
    }

    /**
     * Publish a new community post (text, photo, video, or live video link).
     */
    public function storePost(Request $request)
    {
        $validated = $request->validate([
            'author_name' => 'required|string|min:2|max:80',
            'author_phone' => 'nullable|string|max:35',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:100',
            'polling_unit' => 'nullable|string|max:120',
            'category' => 'nullable|string|in:ELECTION_UPDATE,EYEWITNESS_REPORT,RALLY_MOMENT,GENERAL',
            'body' => 'required|string|min:2|max:2000',
            'uploaded_media_type' => 'nullable|string|in:none,image,video,live_link',
            'uploaded_media_path' => 'nullable|string|max:255',
            'live_embed_url' => 'nullable|string|max:500',
            'media' => 'nullable|file|max:35840',
        ]);

        $mediaType = 'none';
        $mediaPath = null;
        $liveEmbedUrl = null;

        // Option 1: Pre-uploaded chunked media path (strictly verify path, existence & single-post ownership!)
        if (!empty($validated['uploaded_media_path'])) {
            $rawPath = trim((string) $validated['uploaded_media_path']);
            if (
                preg_match('#^/uploads/community/(img|vid)_[a-f0-9-]+\.(jpg|png|webp|gif|mp4|webm|mov)$#i', $rawPath)
                && file_exists(public_path(ltrim($rawPath, '/')))
            ) {
                if (CommunityPost::where('media_path', $rawPath)->exists()) {
                    return response()->json([
                        'error' => 'This uploaded media file has already been published.',
                    ], 409);
                }
                $mediaPath = $rawPath;
                $mediaType = str_starts_with(basename($rawPath), 'vid_') ? 'video' : 'image';
            } else {
                return response()->json(['error' => 'Uploaded media file could not be verified.'], 422);
            }
        } elseif ($request->hasFile('media')) {
            // Option 2: Direct multipart file upload
            $file = $request->file('media');
            [$mediaType, $ext] = $this->detectSafeMediaType($file->getRealPath());

            if (!$mediaType || !$ext) {
                return response()->json([
                    'error' => 'Only JPG, PNG, WebP, GIF photos and MP4, WebM, MOV videos are allowed.',
                ], 422);
            }

            $destDir = public_path('uploads/community');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $filename = ($mediaType === 'image' ? 'img_' : 'vid_') . Str::uuid()->toString() . '.' . $ext;
            $file->move($destDir, $filename);
            $mediaPath = '/uploads/community/' . $filename;
        } elseif (!empty($validated['live_embed_url'])) {
            $sanitized = $this->sanitizeExternalLiveUrl($validated['live_embed_url']);
            if (!$sanitized) {
                return response()->json([
                    'error' => 'Please enter a valid YouTube, Facebook, or TikTok live/video URL.',
                ], 422);
            }
            $mediaType = 'live_link';
            $liveEmbedUrl = $sanitized;
        }

        $isAdmin = session('admin_logged_in') === true;
        [$rawOwnerToken, $ownerTokenHash] = $this->generateOwnerToken();

        $post = CommunityPost::create([
            'author_name' => trim($validated['author_name']),
            'author_phone' => isset($validated['author_phone']) ? trim((string) $validated['author_phone']) : null,
            'lga' => trim($validated['lga']),
            'ward' => isset($validated['ward']) && trim((string) $validated['ward']) !== '' ? trim((string) $validated['ward']) : null,
            'polling_unit' => isset($validated['polling_unit']) && trim((string) $validated['polling_unit']) !== '' ? trim((string) $validated['polling_unit']) : null,
            'category' => $validated['category'] ?? 'ELECTION_UPDATE',
            'body' => trim($validated['body']),
            'media_type' => $mediaType,
            'media_path' => $mediaPath,
            'live_embed_url' => $liveEmbedUrl,
            'is_verified' => $isAdmin,
            'ip_hash' => $this->hashIp($request),
            'owner_token_hash' => $ownerTokenHash,
        ]);

        if ($isAdmin) {
            Cache::forget(LiveNewsTickerService::CACHE_KEY);
        }
        self::bumpFeedCacheVersion();

        $post->load('visibleComments');

        return response()->json([
            'success' => true,
            'post' => $this->serializePost($post, false),
            'owner_token' => $rawOwnerToken, // Revealed once to poster so they can delete their own post/video
        ], 201);
    }

    /**
     * Allow the original poster (verified via cryptographic per-post owner_token)
     * or a logged-in admin to permanently delete a post and its uploaded media.
     */
    public function destroyOwnPost(Request $request, int $id)
    {
        $post = CommunityPost::find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }

        $isAdmin = session('admin_logged_in') === true;
        $providedToken = trim((string) $request->header('X-Post-Owner-Token', $request->input('owner_token', '')));

        $isOwner = $post->owner_token_hash !== null
            && $providedToken !== ''
            && strlen($providedToken) <= 128
            && hash_equals($post->owner_token_hash, $this->hashOwnerToken($providedToken));

        if (!$isAdmin && !$isOwner) {
            return response()->json([
                'error' => 'Only the person who posted this video/update (or an admin) can delete it.',
            ], 403);
        }

        $this->deletePostAndMedia($post);

        return response()->json([
            'success' => true,
            'deleted_id' => $id,
        ]);
    }

    /**
     * Toggle like/unlike atomically for a visitor on a post.
     */
    public function toggleLike(Request $request, int $id)
    {
        $post = CommunityPost::where('is_hidden', false)->find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }

        $visitorToken = $this->resolveVisitorToken($request);

        $result = DB::transaction(function () use ($post, $visitorToken) {
            $existing = CommunityPostLike::where('community_post_id', $post->id)
                ->where('visitor_token', $visitorToken)
                ->first();

            if ($existing) {
                $existing->delete();
                $liked = false;
            } else {
                CommunityPostLike::create([
                    'community_post_id' => $post->id,
                    'visitor_token' => $visitorToken,
                ]);
                $liked = true;
            }

            $count = CommunityPostLike::where('community_post_id', $post->id)->count();
            $post->likes_count = $count;
            $post->save();

            return ['liked' => $liked, 'likes_count' => $count];
        });

        self::bumpFeedCacheVersion();

        return response()->json([
            'success' => true,
            'post_id' => $post->id,
            'liked' => $result['liked'],
            'likes_count' => $result['likes_count'],
        ]);
    }

    /**
     * Add a comment to a community post.
     */
    public function storeComment(Request $request, int $id)
    {
        $post = CommunityPost::where('is_hidden', false)->find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }

        $validated = $request->validate([
            'author_name' => 'required|string|min:2|max:80',
            'body' => 'required|string|min:1|max:800',
        ]);

        $comment = CommunityComment::create([
            'community_post_id' => $post->id,
            'author_name' => trim($validated['author_name']),
            'body' => trim($validated['body']),
            'ip_hash' => $this->hashIp($request),
        ]);
        self::bumpFeedCacheVersion();

        return response()->json([
            'success' => true,
            'comment' => [
                'id' => $comment->id,
                'author_name' => $comment->author_name,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
                'time_ago' => $comment->created_at?->diffForHumans() ?? 'Just now',
            ],
        ], 201);
    }

    /**
     * Increment share counter when a visitor shares a post.
     */
    public function recordShare(int $id)
    {
        $post = CommunityPost::where('is_hidden', false)->find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }

        $post->increment('shares_count');
        $post->refresh();
        self::bumpFeedCacheVersion();

        return response()->json([
            'success' => true,
            'post_id' => $post->id,
            'shares_count' => $post->shares_count,
        ]);
    }

    // =========================================================================
    // GO LIVE BROADCASTING (CAMERA LIVE STREAM + EXTERNAL LIVE LINK)
    // =========================================================================

    /**
     * List currently active live streams (paginated & 5s cached for 100+ concurrent streams).
     */
    public function listStreams(Request $request)
    {
        $this->expireStaleStreams();

        $lga = $request->filled('lga') && $request->input('lga') !== 'ALL'
            ? trim((string) $request->input('lga'))
            : 'ALL';
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(24, max(4, (int) $request->query('per_page', 12)));
        $ver = (int) Cache::get(self::FEED_CACHE_VER_KEY, 1);

        $data = Cache::remember("live_streams_v{$ver}_" . md5("{$lga}|{$page}|{$perPage}"), 5, function () use ($lga, $page, $perPage) {
            $query = LiveStream::where('status', 'LIVE')
                ->when($lga !== 'ALL', fn ($q) => $q->where('lga', $lga))
                ->orderByDesc('is_accredited')
                ->orderByDesc('created_at');

            $total = (clone $query)->count();
            $streams = $query
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get()
                ->map(fn (LiveStream $s) => $this->serializeStream($s))
                ->values();

            return [
                'status' => 'ok',
                'streams' => $streams,
                'total_active_streams' => $total,
                'page' => $page,
                'has_more' => ($page * $perPage) < $total,
            ];
        });

        return response()->json($data);
    }

    /**
     * Start a new live broadcast (Option A: restricted to registered 2027 Movement members or admins).
     */
    public function startStream(Request $request, MovementMemberService $memberService)
    {
        $isAdmin = session('admin_logged_in') === true;
        $member = null;

        $broadcasterTok = trim((string) $request->header('X-Broadcaster-Token', $request->input('broadcaster_token', '')));
        if ($broadcasterTok !== '') {
            $member = $memberService->findByBroadcasterToken($broadcasterTok);
        }
        if (!$member && $request->filled('member_identifier')) {
            $member = $memberService->findByIdentifier((string) $request->input('member_identifier'));
        }

        if ($member && $member->is_banned) {
            return response()->json([
                'error' => 'Your broadcasting privileges have been suspended by the Campaign Situation Room admin.',
                'banned' => true,
            ], 403);
        }

        if (!$isAdmin && !$member) {
            return response()->json([
                'error' => 'Only registered ANYI GA EMEYA 2027 members can Go Live. Verify your phone/email or register in 15 seconds!',
                'requires_registration' => true,
            ], 403);
        }

        $validated = $request->validate([
            'broadcaster_name' => 'required|string|min:2|max:80',
            'lga' => 'required|string|max:80',
            'ward' => 'nullable|string|max:100',
            'polling_unit' => 'nullable|string|max:120',
            'title' => 'required|string|min:3|max:150',
            'stream_mode' => 'required|string|in:CAMERA_LIVE,EXTERNAL_LIVE',
            'embed_url' => 'nullable|string|max:500',
        ]);

        $embedUrl = null;
        if ($validated['stream_mode'] === 'EXTERNAL_LIVE') {
            $embedUrl = $this->sanitizeExternalLiveUrl((string) ($validated['embed_url'] ?? ''));
            if (!$embedUrl) {
                return response()->json([
                    'error' => 'Enter a valid YouTube Live, Facebook Live, or TikTok Live URL.',
                ], 422);
            }
        }

        $streamKey = bin2hex(random_bytes(24));
        $ownerToken = null;
        $savedPost = null;

        $stream = DB::transaction(function () use ($member, $streamKey, $validated, $embedUrl, $isAdmin, $request, &$ownerToken, &$savedPost) {
            $createdStream = LiveStream::create([
                'movement_member_id' => $member?->id,
                'stream_key' => $streamKey,
                'broadcaster_name' => trim($validated['broadcaster_name']),
                'lga' => trim($validated['lga']),
                'ward' => isset($validated['ward']) && trim((string) $validated['ward']) !== '' ? trim((string) $validated['ward']) : null,
                'polling_unit' => isset($validated['polling_unit']) && trim((string) $validated['polling_unit']) !== '' ? trim((string) $validated['polling_unit']) : null,
                'title' => trim($validated['title']),
                'stream_mode' => $validated['stream_mode'],
                'embed_url' => $embedUrl,
                'status' => 'LIVE',
                'is_accredited' => $isAdmin || (bool) ($member?->is_accredited),
                'viewers_count' => 1,
                'last_heartbeat_at' => now(),
                'ip_hash' => $this->hashIp($request),
            ]);

            // Auto-save YouTube/Facebook/TikTok Live broadcasts permanently into the Community Feed
            // so the replay stays playable on Anyigaemeya after the live session ends.
            if ($validated['stream_mode'] === 'EXTERNAL_LIVE' && $embedUrl !== null) {
                $recentDup = CommunityPost::where('media_type', 'live_link')
                    ->where('live_embed_url', $embedUrl)
                    ->where('created_at', '>=', now()->subMinutes(10))
                    ->first();

                if (!$recentDup) {
                    $ownerToken = bin2hex(random_bytes(24));
                    $savedPost = CommunityPost::create([
                        'author_name' => trim($validated['broadcaster_name']),
                        'lga' => trim($validated['lga']),
                        'ward' => isset($validated['ward']) && trim((string) $validated['ward']) !== '' ? trim((string) $validated['ward']) : null,
                        'polling_unit' => isset($validated['polling_unit']) && trim((string) $validated['polling_unit']) !== '' ? trim((string) $validated['polling_unit']) : null,
                        'category' => 'ELECTION_UPDATE',
                        'body' => '🔴 LIVE VIDEO: ' . trim($validated['title']),
                        'media_type' => 'live_link',
                        'live_embed_url' => $embedUrl,
                        'is_verified' => $isAdmin || (bool) ($member?->is_accredited),
                        'ip_hash' => $this->hashIp($request),
                        'owner_token_hash' => $this->hashOwnerToken($ownerToken),
                    ]);
                }
            }

            return $createdStream;
        });

        if ($savedPost && $savedPost->is_verified) {
            Cache::forget(LiveNewsTickerService::CACHE_KEY);
        }

        Cache::put("live_stream_auth_{$stream->id}", [
            'stream_key' => $streamKey,
            'has_frame_path' => false,
            'member_id' => $member?->id,
        ], 180);
        Cache::put("live_stream_hb_{$stream->id}", time(), 180);
        self::bumpFeedCacheVersion();

        return response()->json([
            'success' => true,
            'stream' => $this->serializeStream($stream),
            'stream_key' => $streamKey, // Revealed once to broadcaster only
            'post_id' => $savedPost?->id,
            'owner_token' => $ownerToken,
        ], 201);
    }

    /**
     * Push a live camera frame + zero-MySQL-write heartbeat for an active CAMERA_LIVE stream.
     * Supports 100+ simultaneous broadcasters without hammering MySQL.
     */
    public function pushStreamFrame(Request $request, int $id)
    {
        $providedKey = (string) $request->input('stream_key', '');
        if ($providedKey === '') {
            return response()->json(['error' => 'Invalid broadcast key.'], 403);
        }

        $auth = Cache::get("live_stream_auth_{$id}");
        if (!is_array($auth)) {
            $stream = LiveStream::where('id', $id)->where('status', 'LIVE')->first();
            if (!$stream) {
                return response()->json(['error' => 'Active stream not found.'], 404);
            }
            $auth = [
                'stream_key' => $stream->stream_key,
                'has_frame_path' => !empty($stream->latest_frame_path),
                'member_id' => $stream->movement_member_id,
            ];
            Cache::put("live_stream_auth_{$id}", $auth, 180);
        }

        if (!hash_equals((string) ($auth['stream_key'] ?? ''), $providedKey)) {
            return response()->json(['error' => 'Invalid broadcast key.'], 403);
        }

        $request->validate([
            'frame' => 'required|file|max:1200', // <= 1.2MB compressed JPEG/WebP live frame
        ]);

        $file = $request->file('frame');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($file->getRealPath()) ?: '');
        if (!in_array($mime, ['image/jpeg', 'image/webp', 'image/png'], true)) {
            return response()->json(['error' => 'Invalid live frame image.'], 422);
        }

        $liveDir = public_path('uploads/live');
        if (!is_dir($liveDir)) {
            mkdir($liveDir, 0755, true);
        }

        $ext = $mime === 'image/webp' ? 'webp' : ($mime === 'image/png' ? 'png' : 'jpg');
        $finalName = 'stream_' . $id . '.' . $ext;
        $tmpTarget = $liveDir . DIRECTORY_SEPARATOR . $finalName . '.tmp';
        $finalTarget = $liveDir . DIRECTORY_SEPARATOR . $finalName;

        $bytes = file_get_contents($file->getRealPath());
        if ($bytes !== false) {
            file_put_contents($tmpTarget, $bytes, LOCK_EX);
            @rename($tmpTarget, $finalTarget);
        }

        $framePath = '/uploads/live/' . $finalName;
        $nowTs = time();
        Cache::put("live_stream_hb_{$id}", $nowTs, 180);
        Cache::put("live_stream_frame_{$id}", $framePath, 180);

        // Only write to MySQL ONCE on the very first frame to persist latest_frame_path!
        if (empty($auth['has_frame_path'])) {
            LiveStream::where('id', $id)->where('status', 'LIVE')->update([
                'latest_frame_path' => $framePath,
                'last_heartbeat_at' => now(),
            ]);
            $auth['has_frame_path'] = true;
            Cache::put("live_stream_auth_{$id}", $auth, 180);
            self::bumpFeedCacheVersion();
        }

        return response()->json([
            'success' => true,
            'frame_url' => $framePath . '?t=' . $nowTs,
        ]);
    }

    /**
     * End a live broadcast (optionally saving a recorded replay clip onto the main feed).
     */
    public function endStream(Request $request, int $id)
    {
        $stream = LiveStream::find($id);
        if (!$stream) {
            return response()->json(['error' => 'Stream not found.'], 404);
        }

        $isAdmin = session('admin_logged_in') === true;
        $providedKey = (string) $request->input('stream_key', '');
        if (!$isAdmin && ($providedKey === '' || !hash_equals($stream->stream_key, $providedKey))) {
            return response()->json(['error' => 'Unauthorized to stop this broadcast.'], 403);
        }

        $stream->status = 'ENDED';
        $stream->ended_at = now();
        $stream->save();
        Cache::forget("live_stream_auth_{$stream->id}");
        Cache::forget("live_stream_hb_{$stream->id}");
        self::bumpFeedCacheVersion();

        $savedPost = null;
        $ownerToken = null;
        $replayPath = trim((string) $request->input('replay_media_path', ''));
        if (
            $replayPath !== ''
            && preg_match('#^/uploads/community/vid_[a-f0-9-]+\.(mp4|webm|mov)$#i', $replayPath)
            && file_exists(public_path(ltrim($replayPath, '/')))
        ) {
            // Idempotent guard: avoid duplicate posts if client retries /end with same replay file
            $existingPost = CommunityPost::where('media_path', $replayPath)->first();
            if ($existingPost) {
                $existingPost->load('visibleComments');
                $savedPost = $this->serializePost($existingPost, false);
            } else {
                [$ownerToken, $ownerTokenHash] = $this->generateOwnerToken();
                $post = CommunityPost::create([
                    'author_name' => $stream->broadcaster_name,
                    'lga' => $stream->lga,
                    'ward' => $stream->ward,
                    'polling_unit' => $stream->polling_unit,
                    'category' => 'ELECTION_UPDATE',
                    'body' => "🔴 LIVE REPLAY: {$stream->title}",
                    'media_type' => 'video',
                    'media_path' => $replayPath,
                    'is_verified' => $isAdmin,
                    'ip_hash' => $this->hashIp($request),
                    'owner_token_hash' => $ownerTokenHash,
                ]);
                if ($isAdmin) {
                    Cache::forget(LiveNewsTickerService::CACHE_KEY);
                }
                $post->load('visibleComments');
                $savedPost = $this->serializePost($post, false);
            }
        }

        return response()->json([
            'success' => true,
            'stream_id' => $stream->id,
            'saved_post' => $savedPost,
            'owner_token' => $ownerToken,
        ]);
    }

    // =========================================================================
    // ADMIN MODERATION ENDPOINTS (PROTECTED BY ADMIN SESSION)
    // =========================================================================

    public function adminTogglePin(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $post = CommunityPost::find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }
        $post->is_pinned = !$post->is_pinned;
        $post->save();
        Cache::forget(LiveNewsTickerService::CACHE_KEY);
        self::bumpFeedCacheVersion();

        return response()->json(['success' => true, 'is_pinned' => $post->is_pinned]);
    }

    public function adminToggleVerify(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $post = CommunityPost::find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }
        $post->is_verified = !$post->is_verified;
        $post->save();
        Cache::forget(LiveNewsTickerService::CACHE_KEY);
        self::bumpFeedCacheVersion();

        return response()->json(['success' => true, 'is_verified' => $post->is_verified]);
    }

    public function adminDeletePost(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $post = CommunityPost::find($id);
        if (!$post) {
            return response()->json(['error' => 'Post not found.'], 404);
        }
        $this->deletePostAndMedia($post);

        return response()->json(['success' => true]);
    }

    public function adminDeleteComment(int $id)
    {
        if (session('admin_logged_in') !== true) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $comment = CommunityComment::find($id);
        if (!$comment) {
            return response()->json(['error' => 'Comment not found.'], 404);
        }
        $comment->delete();
        self::bumpFeedCacheVersion();

        return response()->json(['success' => true]);
    }

    // =========================================================================
    // INTERNAL HELPERS
    // =========================================================================

    private function generateOwnerToken(): array
    {
        $raw = bin2hex(random_bytes(24));
        return [$raw, $this->hashOwnerToken($raw)];
    }

    private function hashOwnerToken(string $raw): string
    {
        return hash('sha256', (string) config('app.key') . '|owner|' . $raw);
    }

    private function deletePostAndMedia(CommunityPost $post): void
    {
        $mediaPath = $post->media_path;
        $post->delete();
        Cache::forget(LiveNewsTickerService::CACHE_KEY);
        self::bumpFeedCacheVersion();

        if ($mediaPath && str_starts_with($mediaPath, '/uploads/community/')) {
            $baseDir = realpath(public_path('uploads/community'));
            $full = realpath(public_path(ltrim($mediaPath, '/')));
            if ($baseDir && $full && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR)) {
                @unlink($full);
            }
        }
    }

    private function detectSafeMediaType(string $filePath): array
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) ($finfo->file($filePath) ?: '');

        if (isset(self::IMAGE_MIMES[$detectedMime])) {
            return ['image', self::IMAGE_MIMES[$detectedMime]];
        }
        if (isset(self::VIDEO_MIMES[$detectedMime])) {
            return ['video', self::VIDEO_MIMES[$detectedMime]];
        }

        // Fallback magic-byte sniffing for browser MediaRecorder blobs that finfo marks as application/octet-stream
        $fp = @fopen($filePath, 'rb');
        if ($fp) {
            $head = fread($fp, 16) ?: '';
            fclose($fp);
            // WebM / Matroska EBML header: 1A 45 DF A3
            if (strlen($head) >= 4 && substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
                return ['video', 'webm'];
            }
            // ISO BMFF (MP4 / MOV): 'ftyp' at bytes 4..7
            if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp') {
                $brand = substr($head, 8, 4);
                return ['video', str_starts_with($brand, 'qt') ? 'mov' : 'mp4'];
            }
        }

        return [null, null];
    }

    private function expireStaleStreams(): void
    {
        try {
            // Throttle expiry sweep to at most once every 15s under Election Day load
            if (!app()->runningUnitTests() && !Cache::add('live_expire_gate', 1, 15)) {
                return;
            }

            $cutoffTs = time() - 95;
            $activeCams = LiveStream::where('status', 'LIVE')
                ->where('stream_mode', 'CAMERA_LIVE')
                ->get(['id', 'last_heartbeat_at', 'created_at']);

            $staleIds = [];
            foreach ($activeCams as $cam) {
                $cachedHb = (int) Cache::get("live_stream_hb_{$cam->id}", 0);
                $dbHb = $cam->last_heartbeat_at?->timestamp ?? $cam->created_at?->timestamp ?? 0;
                if (max($cachedHb, $dbHb) < $cutoffTs) {
                    $staleIds[] = $cam->id;
                    Cache::forget("live_stream_auth_{$cam->id}");
                    Cache::forget("live_stream_hb_{$cam->id}");
                }
            }

            if (!empty($staleIds)) {
                LiveStream::whereIn('id', $staleIds)->update(['status' => 'ENDED', 'ended_at' => now()]);
                self::bumpFeedCacheVersion();
            }

            $expiredExternal = LiveStream::where('status', 'LIVE')
                ->where('stream_mode', 'EXTERNAL_LIVE')
                ->where('created_at', '<', now()->subHours(6))
                ->update(['status' => 'ENDED', 'ended_at' => now()]);

            if ($expiredExternal > 0) {
                self::bumpFeedCacheVersion();
            }
        } catch (\Throwable) {
            // Do not crash page render if table isn't migrated yet
        }
    }

    private function resolveVisitorToken(Request $request): string
    {
        $clientToken = trim((string) $request->header('X-Visitor-Token', $request->input('visitor_token', '')));
        if (preg_match('/^[a-zA-Z0-9_-]{12,64}$/', $clientToken)) {
            return hash('sha256', 'vt:' . $clientToken);
        }
        return hash('sha256', 'ip:' . ($request->ip() ?? '0.0.0.0') . '|' . substr((string) $request->userAgent(), 0, 80));
    }

    private function hashIp(Request $request): string
    {
        return hash('sha256', (string) config('app.key') . '|' . ($request->ip() ?? '0.0.0.0'));
    }

    private function sanitizeExternalLiveUrl(string $rawUrl): ?string
    {
        $url = trim($rawUrl);
        if (!str_starts_with($url, 'https://') && !str_starts_with($url, 'http://')) {
            return null;
        }
        $parsed = parse_url($url);
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $allowedHosts = [
            'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be',
            'facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'fb.watch',
            'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com',
        ];
        if (!in_array($host, $allowedHosts, true)) {
            return null;
        }
        return mb_substr($url, 0, 500);
    }

    private function serializePost(CommunityPost $post, bool $likedByMe): array
    {
        return [
            'id' => $post->id,
            'author_name' => $post->author_name,
            'lga' => $post->lga,
            'ward' => $post->ward,
            'polling_unit' => $post->polling_unit,
            'category' => $post->category,
            'body' => $post->body,
            'media_type' => $post->media_type,
            'media_path' => $post->media_path,
            'live_embed_url' => $post->live_embed_url,
            'likes_count' => $post->likes_count,
            'shares_count' => $post->shares_count,
            'liked_by_me' => $likedByMe,
            'is_pinned' => $post->is_pinned,
            'is_verified' => $post->is_verified,
            'created_at' => $post->created_at?->toIso8601String(),
            'time_ago' => $post->created_at?->diffForHumans() ?? 'Just now',
            'comments_count' => $post->visibleComments->count(),
            'comments' => $post->visibleComments->map(fn (CommunityComment $c) => [
                'id' => $c->id,
                'author_name' => $c->author_name,
                'body' => $c->body,
                'created_at' => $c->created_at?->toIso8601String(),
                'time_ago' => $c->created_at?->diffForHumans() ?? 'Just now',
            ])->values()->all(),
        ];
    }

    private function serializeStream(LiveStream $s): array
    {
        $cachedFrame = Cache::get("live_stream_frame_{$s->id}");
        $framePath = is_string($cachedFrame) && $cachedFrame !== '' ? $cachedFrame : $s->latest_frame_path;
        $cachedHb = (int) Cache::get("live_stream_hb_{$s->id}", 0);
        $ts = max($cachedHb, $s->last_heartbeat_at?->timestamp ?? time());

        return [
            'id' => $s->id,
            'movement_member_id' => $s->movement_member_id,
            'broadcaster_name' => $s->broadcaster_name,
            'lga' => $s->lga,
            'ward' => $s->ward,
            'polling_unit' => $s->polling_unit,
            'title' => $s->title,
            'stream_mode' => $s->stream_mode,
            'embed_url' => $s->embed_url,
            'frame_url' => $framePath ? $framePath . '?t=' . $ts : null,
            'status' => $s->status,
            'is_accredited' => (bool) $s->is_accredited,
            'viewers_count' => $s->viewers_count,
            'started_ago' => $s->created_at?->diffForHumans() ?? 'Just now',
        ];
    }
}
