<?php

namespace App\Services;

use App\Models\CommunityPost;
use App\Models\Mention;
use App\Models\MentionSource;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LiveNewsTickerService
{
    public const CACHE_KEY = 'live_odii_news_ticker_v2';

    private const RSS_FEEDS = [
        'https://news.google.com/rss/search?q=%22Ifeanyi+Odii%22+when:180d&hl=en-NG&gl=NG&ceid=NG:en',
        'https://news.google.com/rss/search?q=%22Anyichuks%22+when:180d&hl=en-NG&gl=NG&ceid=NG:en',
        'https://news.google.com/rss/search?q=%22Ifeanyi+Chukwuma+Odii%22&hl=en-NG&gl=NG&ceid=NG:en',
    ];

    /**
     * Get the freshest headlines about Dr. Ifeanyi Chukwuma Odii strictly sorted
     * newest-first, cached for 5 minutes so page renders stay fast and never block
     * on external RSS network latency.
     */
    public function getHeadlines(int $limit = 18, bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, 300, function () use ($limit, $forceRefresh) {
            // Only pull remote RSS inline on explicit refresh (cron/CLI) or cold-boot empty DB
            if (!app()->runningUnitTests()) {
                $shouldSyncInline = $forceRefresh;
                if (!$shouldSyncInline && Schema::hasTable('mentions')) {
                    $shouldSyncInline = Mention::count() === 0;
                }
                if ($shouldSyncInline) {
                    $this->syncLiveGoogleNewsToDatabase();
                }
            }

            $items = [];
            $seenTitles = [];

            // 1. Verified / Pinned live situation-room posts from /live-feed (newest first)
            try {
                if (Schema::hasTable('community_posts')) {
                    $livePosts = CommunityPost::where('is_hidden', false)
                        ->where(function ($q) {
                            $q->where('is_verified', true)->orWhere('is_pinned', true);
                        })
                        ->orderByDesc('created_at')
                        ->take(5)
                        ->get();

                    foreach ($livePosts as $post) {
                        $summary = Str::limit(preg_replace('/\s+/', ' ', trim((string) $post->body)), 115);
                        $loc = trim($post->lga . ($post->polling_unit ? ' · ' . $post->polling_unit : ''));
                        $title = "{$loc}: {$summary}";
                        $norm = $this->normalizeTitle($title);
                        if (isset($seenTitles[$norm])) continue;
                        $seenTitles[$norm] = true;

                        $createdAt = $post->created_at ?? now();

                        $items[] = [
                            'id' => 'post-' . $post->id,
                            'title' => $title,
                            'url' => '/live-feed#post-' . $post->id,
                            'source' => 'Live Feed',
                            'importance' => 'breaking',
                            'sentiment' => 'positive',
                            'published_at' => $createdAt->toIso8601String(),
                            'published_ts' => $createdAt->timestamp,
                            'date_label' => $this->formatDateLabel($createdAt),
                        ];
                    }
                }
            } catch (\Throwable) {
                // ignore if table not ready
            }

            // 2. Database Mentions strictly sorted MOST RECENT FIRST (published_at DESC)
            try {
                if (Schema::hasTable('mentions')) {
                    $dbMentions = Mention::with('source')
                        ->where(function ($q) {
                            $q->where('entity_confirmed', true)
                              ->orWhere('title', 'like', '%Odii%')
                              ->orWhere('title', 'like', '%Anyichuk%');
                        })
                        ->orderByDesc('published_at')
                        ->orderByDesc('id')
                        ->take(40)
                        ->get();

                    foreach ($dbMentions as $m) {
                        $cleanTitle = trim((string) $m->title);
                        if ($cleanTitle === '') continue;
                        if (!$this->isRelevantHeadline($cleanTitle)) continue;

                        $norm = $this->normalizeTitle($cleanTitle);
                        if (isset($seenTitles[$norm])) continue;
                        $seenTitles[$norm] = true;

                        $pub = $m->published_at ? Carbon::parse($m->published_at) : ($m->created_at ?? now());
                        $isRecent = $pub->greaterThanOrEqualTo(now()->subDays(14));

                        $extractedSource = $this->extractSourceFromTitle($cleanTitle);
                        $dbSource = trim((string) ($m->source?->name ?? ''));
                        $cleanSource = $extractedSource !== 'Media Intel'
                            ? $extractedSource
                            : (($dbSource !== '' && !str_contains($dbSource, 'Google News')) ? $dbSource : 'Nigerian Press');

                        $items[] = [
                            'id' => $m->id,
                            'title' => $cleanTitle,
                            'url' => $m->url ?: '/campaign-2027',
                            'source' => $cleanSource,
                            'importance' => $isRecent ? 'new' : strtolower((string) ($m->importance ?: 'update')),
                            'sentiment' => (string) ($m->sentiment ?: 'positive'),
                            'published_at' => $pub->toIso8601String(),
                            'published_ts' => $pub->timestamp,
                            'date_label' => $this->formatDateLabel($pub),
                        ];
                    }
                }
            } catch (\Throwable) {
                // graceful fallback below
            }

            // Sort merged feed strictly MOST RECENT FIRST
            usort($items, fn (array $a, array $b) => ($b['published_ts'] ?? 0) <=> ($a['published_ts'] ?? 0));
            $items = array_slice($items, 0, $limit);

            if (!empty($items)) {
                return $items;
            }

            // Graceful fallback only when DB is completely empty
            return [
                [
                    'id' => 'fallback-1',
                    'title' => 'Ebonyi 2027: Dr. Ifeanyi Chukwuma Odii ANYI GA EMEYA Movement Gains Nationwide Momentum',
                    'url' => '/campaign-2027',
                    'source' => 'Official Desk',
                    'importance' => 'new',
                    'sentiment' => 'positive',
                    'published_at' => now()->toIso8601String(),
                    'published_ts' => time(),
                    'date_label' => 'Latest',
                ],
                [
                    'id' => 'fallback-2',
                    'title' => 'Ebele & Anyichuks Foundation Expands Free Housing, Medical Outreaches & University Scholarships',
                    'url' => '/#section-philanthropist',
                    'source' => 'Foundation',
                    'importance' => 'update',
                    'sentiment' => 'positive',
                    'published_at' => now()->subHours(2)->toIso8601String(),
                    'published_ts' => now()->subHours(2)->timestamp,
                    'date_label' => 'Latest',
                ],
                [
                    'id' => 'fallback-3',
                    'title' => 'Ebonyi Live Community Feed & Go-Live Situation Room Now Open Across All 13 LGAs',
                    'url' => '/live-feed',
                    'source' => 'Live Feed',
                    'importance' => 'new',
                    'sentiment' => 'positive',
                    'published_at' => now()->subHours(4)->toIso8601String(),
                    'published_ts' => now()->subHours(4)->timestamp,
                    'date_label' => 'Live',
                ],
            ];
        });
    }

    /**
     * Fetch fresh Google News RSS feeds about Dr. Ifeanyi Odii / Anyichuks and
     * store every new verified article in the mentions table.
     */
    public function syncLiveGoogleNewsToDatabase(): int
    {
        if (!Schema::hasTable('mentions') || !Schema::hasTable('mention_sources')) {
            return 0;
        }

        $inserted = 0;

        // Preload recent normalized titles once to avoid N+1 queries inside the RSS loop
        $knownNormTitles = [];
        foreach (Mention::orderByDesc('published_at')->take(80)->pluck('title') as $existingTitle) {
            $knownNormTitles[$this->normalizeTitle((string) $existingTitle)] = true;
        }

        foreach (self::RSS_FEEDS as $feedUrl) {
            try {
                $response = Http::timeout(4.5)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; AnyichuksMediaIntel/2.0)'])
                    ->get($feedUrl);

                if (!$response->successful()) {
                    continue;
                }

                $xml = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
                if (!$xml || !isset($xml->channel->item)) {
                    continue;
                }

                $count = 0;
                foreach ($xml->channel->item as $item) {
                    if ($count >= 15) break;
                    $count++;

                    $title = html_entity_decode(trim((string) $item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $link = trim((string) $item->link);
                    $pubRaw = trim((string) $item->pubDate);
                    $sourceName = trim((string) ($item->source ?? '')) ?: $this->extractSourceFromTitle($title);

                    if ($title === '' || $link === '' || !$this->isRelevantHeadline($title)) {
                        continue;
                    }

                    $cleanUrl = mb_substr($link, 0, 500);
                    $contentHash = hash('sha256', strtolower($cleanUrl));
                    if (Mention::where('content_hash', $contentHash)->orWhere('url', $cleanUrl)->exists()) {
                        continue;
                    }

                    // Skip near-identical headline duplicates across publishers/feeds
                    $norm = $this->normalizeTitle($title);
                    if (isset($knownNormTitles[$norm])) {
                        continue;
                    }

                    try {
                        $publishedAt = $pubRaw !== '' ? Carbon::parse($pubRaw) : now();
                    } catch (\Throwable) {
                        $publishedAt = now();
                    }

                    $domain = strtolower((string) (parse_url($cleanUrl, PHP_URL_HOST) ?: 'news.google.com'));
                    $source = MentionSource::firstOrCreate(
                        ['domain' => $domain],
                        [
                            'name' => mb_substr($sourceName ?: 'Nigerian Press', 0, 120),
                            'logo_url' => 'https://www.google.com/s2/favicons?domain=' . $domain . '&sz=64',
                        ]
                    );

                    try {
                        Mention::create([
                            'mention_source_id' => $source->id,
                            'title' => mb_substr($title, 0, 250),
                            'url' => $cleanUrl,
                            'canonical_url' => $cleanUrl,
                            'description' => mb_substr(strip_tags((string) ($item->description ?? $title)), 0, 500),
                            'matched_keyword' => str_contains(strtolower($title), 'anyichuk') ? 'Anyichuks' : 'Ifeanyi Odii',
                            'content_hash' => $contentHash,
                            'entity_confirmed' => true,
                            'confidence_score' => 0.95,
                            'sentiment' => 'positive',
                            'importance' => $publishedAt->greaterThanOrEqualTo(now()->subDays(7)) ? 'breaking' : 'high',
                            'category' => 'Politics & Governance',
                            'published_at' => $publishedAt,
                            'detected_at' => now(),
                        ]);
                        $knownNormTitles[$norm] = true;
                        $inserted++;
                    } catch (\Throwable) {
                        // Concurrent cron unique-key race: skip duplicate safely and continue
                        continue;
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if ($inserted > 0) {
            Cache::forget(self::CACHE_KEY);
        }

        return $inserted;
    }

    private function isRelevantHeadline(string $title): bool
    {
        $low = strtolower($title);
        return str_contains($low, 'odii') || str_contains($low, 'anyichuk');
    }

    private function normalizeTitle(string $title): string
    {
        // Strip trailing " - Publisher Name" before deduplicating
        $base = preg_replace('/\s+[-–—]\s+[^-–—]{2,45}$/u', '', $title);
        $clean = preg_replace('/[^a-z0-9]+/', '', strtolower((string) $base));
        return substr((string) $clean, 0, 64);
    }

    private function extractSourceFromTitle(string $title): string
    {
        if (preg_match('/\s+[-–—]\s+([^-–—]{2,40})$/u', $title, $m)) {
            return trim($m[1]);
        }
        return 'Media Intel';
    }

    private function formatDateLabel(Carbon $pub): string
    {
        if ($pub->greaterThanOrEqualTo(now()->subDays(2))) {
            return $pub->diffForHumans(null, true) . ' ago';
        }
        return $pub->format('M j, Y');
    }
}
