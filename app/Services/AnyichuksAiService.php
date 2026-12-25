<?php

namespace App\Services;

use App\Models\CommunityPost;
use App\Models\MovementMember;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AnyichuksAiService
{
    public function __construct(private readonly LiveNewsTickerService $newsService)
    {
    }

    /**
     * Generate a direct, intelligent, multi-turn conversational AI response
     * that answers ONLY the exact question asked without jumping off-topic.
     *
     * @param  string  $userMessage
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{
     *   reply: string,
     *   chart: array|null,
     *   summary_badge: string|null,
     *   follow_ups: array<int, string>,
     *   cta: array{label: string, url: string}|null,
     *   engine: string
     * }
     */
    public function respond(string $userMessage, array $history = []): array
    {
        $cleanMessage = mb_substr(trim($userMessage), 0, 2500);
        $cleanHistory = $this->sanitizeHistory($history);
        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');

        if (!empty($apiKey) && !app()->runningUnitTests()) {
            $aiResult = $this->callGeminiConversationalEngine($apiKey, $cleanMessage, $cleanHistory);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        return $this->buildDirectFallback($cleanMessage);
    }

    /**
     * Extract an optional fenced ```chart { ... } ``` JSON block from Markdown text.
     * Public so unit tests can verify parsing & sanitization directly.
     *
     * @return array{reply: string, chart: array|null}
     */
    public function extractChartFromMarkdown(string $rawText): array
    {
        $chart = null;
        $cleaned = preg_replace_callback('/```chart\s*(\{.*?\})\s*```/is', function ($matches) use (&$chart) {
            if ($chart === null) {
                $decoded = json_decode(trim($matches[1]), true);
                $chart = $this->sanitizeChart($decoded);
            }
            return '';
        }, $rawText);

        return [
            'reply' => trim((string) ($cleaned ?? $rawText)),
            'chart' => $chart,
        ];
    }

    private function callGeminiConversationalEngine(string $apiKey, string $userMessage, array $history): ?array
    {
        $liveContext = $this->buildLivePlatformContext();
        $systemPrompt = $this->buildSystemInstruction($liveContext);

        $contents = [];
        foreach ($history as $turn) {
            $contents[] = [
                'role' => $turn['role'],
                'parts' => [['text' => $turn['text']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        // Primary model + fast reliable fallback if primary hits temporary 429/503 demand spike
        $models = [
            ['id' => 'gemini-2.5-flash', 'thinkingBudget' => 512],
            ['id' => 'gemini-3.5-flash-lite', 'thinkingBudget' => null],
        ];

        foreach ($models as $spec) {
            $modelId = $spec['id'];
            try {
                $genConfig = [
                    'maxOutputTokens' => 4096,
                    'temperature' => 0.7,
                ];
                if ($spec['thinkingBudget'] !== null) {
                    $genConfig['thinkingConfig'] = [
                        'thinkingBudget' => $spec['thinkingBudget'],
                    ];
                }

                $response = Http::timeout(22.0)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelId}:generateContent", [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemPrompt]],
                        ],
                        'contents' => $contents,
                        'generationConfig' => $genConfig,
                    ]);

                if (!$response->successful()) {
                    Log::warning("Anyichuks AI ({$modelId}) HTTP {$response->status()}: " . mb_substr($response->body(), 0, 220));
                    continue;
                }

                $parts = $response->json('candidates.0.content.parts', []);
                $rawText = '';
                foreach ($parts as $part) {
                    if (!empty($part['text']) && empty($part['thought'])) {
                        $rawText .= $part['text'];
                    }
                }
                $rawText = trim($rawText);
                if ($rawText === '') {
                    continue;
                }

                $extracted = $this->extractChartFromMarkdown($rawText);
                if ($extracted['reply'] === '') {
                    continue;
                }

                return [
                    'reply' => $extracted['reply'],
                    'chart' => $extracted['chart'],
                    'summary_badge' => null,
                    'follow_ups' => [],
                    'cta' => null,
                    'engine' => $modelId,
                ];
            } catch (\Throwable $e) {
                Log::warning("Anyichuks AI ({$modelId}) exception: " . $e->getMessage());
            }
        }

        return null;
    }

    private function buildLivePlatformContext(): string
    {
        return Cache::remember('anyichuks_ai_live_ctx_v2', 300, function () {
            $electionDate = Carbon::parse('2027-02-06 08:00:00', 'Africa/Lagos');
            $daysLeft = max(0, (int) now('Africa/Lagos')->diffInDays($electionDate, false));

            $headlines = $this->newsService->getHeadlines(5);
            $newsLines = [];
            foreach ($headlines as $h) {
                $t = trim((string) ($h['title'] ?? ''));
                $d = trim((string) ($h['date_label'] ?? ''));
                if ($t !== '') {
                    $newsLines[] = "- {$t}" . ($d !== '' ? " ({$d})" : '');
                }
            }
            $newsBlock = !empty($newsLines)
                ? implode("\n", $newsLines)
                : '- No external news headlines cached right now.';

            $memberCount = 0;
            $postCount = 0;
            try {
                if (Schema::hasTable('movement_members')) {
                    $memberCount = MovementMember::count();
                }
                if (Schema::hasTable('community_posts')) {
                    $postCount = CommunityPost::where('is_hidden', false)->count();
                }
            } catch (\Throwable) {
            }

            return "LIVE CONTEXT (Today: " . now('Africa/Lagos')->format('F j, Y') . " — reference ONLY if the user asks about current dates, news, or platform stats):\n"
                . "- Ebonyi State Governorship Election Date: Saturday, February 6, 2027 ({$daysLeft} days away).\n"
                . "- Platform Pages on anyigaemeya.org: /live-feed (Live Feed & Election Command Room), /campaign-2027 (2027 War Room), /press (Press Centre), /contact (AI & Contact Office).\n"
                . "- Registered Online Movement Members: {$memberCount}; Live Feed Posts: {$postCount}.\n"
                . "- Latest Synced Headlines About Dr. Odii:\n{$newsBlock}";
        });
    }

    private function buildSystemInstruction(string $liveContext): string
    {
        return <<<PROMPT
You are **Anyichuks AI**, a highly intelligent, articulate, natural conversational AI assistant hosted on the official digital platform of **Dr. Ifeanyi Chukwuma Odii (Anyichuks)**.

CORE CONVERSATION RULES (FOLLOW STRICTLY — THIS IS YOUR #1 PRIORITY):
1. **Stay 100% on the User's Exact Question — ZERO Topic-Jumping:**
   - Answer ONLY the specific question the user asked, directly, thoughtfully, and thoroughly—just like chatting with a world-class AI assistant.
   - **NEVER** pivot into Dr. Odii's biography, campaign slogans, 40,000 jobs, 140 widow homes, or 2027 election pitches unless the user specifically asked about Dr. Odii or that topic.
   - If the user asks about a completely different person, topic, subject, writing task, business question, general knowledge, history, technology, or Nigerian/Ebonyi politics (e.g., Engr. Felix Ogbonnaya Igboke's election chances, Ebonyi geography, drafting a speech, translating Igbo, explaining an economic policy), answer THAT specific question with full intelligence, honesty, and depth—do NOT drag the reply back to unrelated campaign talking points.
   - Never end replies with unsolicited campaign plugs, forced follow-up question lists, or "Ask me about X!" unless the user asks what else you can do.
2. **High-Caliber, Natural Human Intelligence:**
   - Think carefully and give sharp, well-reasoned, balanced, genuinely helpful answers.
   - For analytical or political questions (e.g., "Does X have a chance to win?"), give a realistic, nuanced, intelligent breakdown of strengths, real challenges, and decisive factors—never empty hype or robotic PR fluff.
   - Match the length and structure to the question: concise and crisp for quick factual questions; clear, well-structured Markdown (headings, bold key points, bullets, or tables) for deeper questions.
   - Remember and build smoothly on earlier turns in the conversation without repeating yourself.
   - Match the user's language naturally: fluent English, rich natural Asụsụ Igbo, or smart Nigerian Pidgin.
3. **On-Demand Visual Charts (ONLY When Requested or Clearly Helpful):**
   - For normal conversation, opinions, analysis, or explanations, write pure natural Markdown and do **NOT** include a chart.
   - ONLY when the user explicitly asks for a chart, graph, or numerical breakdown—or when comparing clear quantitative figures directly answers their question—append a single fenced JSON block at the very end using this exact format:
```chart
{"title":"Short Chart Title","subtitle":"Optional one-line note","items":[{"label":"Item 1","value":100,"display":"100","color":"emerald"},{"label":"Item 2","value":60,"display":"60","color":"amber"}]}
```
   - Allowed colors are strictly: `emerald`, `amber`, `cyan`, `rose` (2 to 5 items max, positive numeric `value`).

VERIFIED REFERENCE KNOWLEDGE (DRAW FROM THIS ONLY WHEN RELEVANT TO THE USER'S QUESTION — DO NOT INVENT NUMBERS):
- **Dr. Ifeanyi Chukwuma Odii (MFR) / "Anyichuks":** Born April 17, 1977, in Isu, Onicha Igboeze (Onicha LGA, Ebonyi South). PDP Governorship Candidate for Ebonyi State (election: Saturday, February 6, 2027; movement: ANYI GA EMEYA 2027). Married to Chief Dr. Mrs. Ebelechukwu Odii (Ebele Odii), co-founder of the Ebele & Anyichuks Foundation.
- **Dr. Odii's Private Businesses (20+ Years):** Founder & Chairman of Orient Global Group (Orient Global Manufacturing, Orient Haulage & Logistics, Purity Agro-Allied Ltd); President & CEO of Ultimus Holdings (Ultimus Construction, Ultimus Properties, Ultimus Global Integrated — The Classroom by Ultimus, Viarmor Healthcare Ltd).
- **Ebele & Anyichuks Foundation (Privately Funded Before Public Office):** 140+ free furnished modern bungalows donated with title to indigent widows across all 13 Ebonyi LGAs; 1,000+ university scholarships (AE-FUNAI, EBSU, UNN & abroad); 10,000+ WAEC/JAMB sponsorships; solar boreholes, schools, community churches, and free medical outreaches.
- **Dr. Odii's 2027 Policy Blueprint (All 13 LGAs & 171 Wards):** 40,000 direct jobs via local mineral (limestone, lead, zinc, salt) and agro processing; 3 Senatorial Automated Rice Complexes (Izzi, Ikwo, Onicha) + ₦20B Agricultural Revolving Fund; automated civil service salary payment on the 25th of every month + structured pension/gratuity liquidation; 3 Senatorial ICT & Innovation Hubs (Abakaliki, Afikpo, Onueke) + 10,000 youth enterprise seed grants; solar-powered staffed Primary Healthcare Centres across all 171 wards; rural feeder roads and community security collaboration.
- **Chief Engr. Felix Ogbonnaya Igboke:** PDP House of Representatives Candidate for OHANIVO Federal Constituency (Ohaozara, Onicha Igboeze & Ivo LGAs). From Isu, Onicha Igboeze; civil engineer and seasoned grassroots administrator—former Councillor, Development Centre Coordinator, Chairman of Onicha LGA, and former Ebonyi State Commissioner for Project Monitoring—running on rural roads, electrification, youth skill centres, women's trade empowerment, and federal representation.
- **All 13 Ebonyi LGAs:** Abakaliki, Afikpo North, Afikpo South (Edda), Ebonyi, Ezza North, Ezza South, Ikwo, Ishielu, Ivo, Izzi, Ohaozara, Ohaukwu, Onicha (Onicha Igboeze).

{$liveContext}
PROMPT;
    }

    private function sanitizeHistory(array $history): array
    {
        $clean = [];
        foreach (array_slice($history, -20) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $role = ($item['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = mb_substr(trim((string) ($item['text'] ?? '')), 0, 2000);
            if ($text !== '') {
                $clean[] = ['role' => $role, 'text' => $text];
            }
        }
        return $clean;
    }

    private function sanitizeChart(mixed $chart): ?array
    {
        if (!is_array($chart) || empty($chart['title']) || empty($chart['items']) || !is_array($chart['items'])) {
            return null;
        }
        $allowedColors = ['emerald', 'amber', 'cyan', 'rose'];
        $items = [];
        foreach (array_slice($chart['items'], 0, 5) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $label = mb_substr(trim((string) ($it['label'] ?? '')), 0, 48);
            $val = is_numeric($it['value'] ?? null) ? (float) $it['value'] : 0;
            $display = mb_substr(trim((string) ($it['display'] ?? (string) $val)), 0, 24);
            $color = in_array($it['color'] ?? '', $allowedColors, true) ? $it['color'] : 'emerald';
            if ($label !== '' && $val > 0) {
                $items[] = [
                    'label' => $label,
                    'value' => $val,
                    'display' => $display,
                    'color' => $color,
                ];
            }
        }
        if (count($items) < 2) {
            return null;
        }
        return [
            'title' => mb_substr(trim((string) $chart['title']), 0, 80),
            'subtitle' => mb_substr(trim((string) ($chart['subtitle'] ?? '')), 0, 100),
            'items' => $items,
        ];
    }

    /**
     * Focused local fallback used in unit tests or only if all Gemini endpoints are unreachable.
     */
    private function buildDirectFallback(string $userMessage): array
    {
        $q = strtolower(trim($userMessage));

        if (str_contains($q, 'felix') || str_contains($q, 'igboke') || str_contains($q, 'ohanivo')) {
            return [
                'reply' => "**Chief Engr. Felix Ogbonnaya Igboke** is the PDP House of Representatives candidate for **OHANIVO Federal Constituency** (Ohaozara, Onicha Igboeze, and Ivo LGAs).\n\n**Key Strengths:**\n- **Deep grassroots pedigree:** Having served as Councillor, Development Centre Coordinator, Chairman of Onicha LGA, and Ebonyi State Commissioner for Project Monitoring, he has strong name recognition across wards.\n- **Engineering & delivery profile:** Voters in rural Ohaozara, Onicha Igboeze, and Ivo respond strongly to practical infrastructure priorities like feeder roads, rural electrification, and youth skill centres.\n\n**Decisive Factors for Victory:**\n- **Cross-LGA coalition:** Winning OHANIVO requires strong turnout not only in his home base of Onicha Igboeze, but balanced grassroots mobilization in both Ohaozara and Ivo.\n- **Party unity & polling-unit protection:** Keeping PDP ward structures united and defending votes at the polling units on election day will be decisive.",
                'chart' => null,
                'summary_badge' => null,
                'follow_ups' => [],
                'cta' => null,
                'engine' => 'local-fallback',
            ];
        }

        if (str_contains($q, 'orient') || str_contains($q, 'ultimus') || str_contains($q, 'business')) {
            return [
                'reply' => "**Orient Global Group** is a multi-sector Nigerian conglomerate founded and chaired by Dr. Ifeanyi Chukwuma Odii, spanning Orient Global Manufacturing, Orient Haulage & Logistics, and Purity Agro-Allied Ltd. He also serves as President & CEO of **Ultimus Holdings**, which operates Ultimus Construction, Ultimus Properties, The Classroom by Ultimus, and Viarmor Healthcare Ltd across Nigeria and Sub-Saharan Africa.",
                'chart' => null,
                'summary_badge' => null,
                'follow_ups' => [],
                'cta' => null,
                'engine' => 'local-fallback',
            ];
        }

        if (str_contains($q, 'job') || str_contains($q, '40,000') || str_contains($q, '40000') || str_contains($q, 'youth')) {
            $wantChart = str_contains($q, 'chart') || str_contains($q, 'breakdown') || str_contains($q, 'job');
            return [
                'reply' => "Dr. Odii's job-creation plan targets **40,000 direct jobs** in Ebonyi State by shifting from raw-material export to local value-added processing:\n\n- **Mineral & Agro Processing (18,000 jobs):** Local processing hubs for Ebonyi's limestone, lead, zinc, salt, and agricultural output.\n- **Tech, Construction & Logistics (12,000 jobs):** 3 Senatorial ICT & Innovation Hubs in Abakaliki, Afikpo, and Onueke paired with rural infrastructure projects.\n- **Youth Enterprise Seed Grants (10,000 grants):** Non-repayable startup capital for young founders, artisans, and agribusinesses across all 13 LGAs.",
                'chart' => $wantChart ? [
                    'title' => 'Ebonyi 2027 — Target Job & Youth Empowerment Breakdown',
                    'subtitle' => '40,000 direct jobs & enterprise grants across 3 Senatorial Zones',
                    'items' => [
                        ['label' => 'Mineral & Agro Processing', 'value' => 18000, 'display' => '18,000', 'color' => 'emerald'],
                        ['label' => 'Tech, Construction & Logistics', 'value' => 12000, 'display' => '12,000', 'color' => 'cyan'],
                        ['label' => 'Youth Enterprise Grants', 'value' => 10000, 'display' => '10,000', 'color' => 'amber'],
                    ],
                ] : null,
                'summary_badge' => null,
                'follow_ups' => [],
                'cta' => null,
                'engine' => 'local-fallback',
            ];
        }

        if (str_contains($q, 'widow') || str_contains($q, 'foundation') || str_contains($q, 'scholarship') || str_contains($q, '140')) {
            return [
                'reply' => "Through the privately funded **Ebele & Anyichuks Foundation**, Dr. Ifeanyi Chukwuma Odii and Chief Dr. Mrs. Ebelechukwu Odii have delivered:\n\n- **140+ free furnished modern bungalows** donated with title to indigent widows across all 13 LGAs of Ebonyi State.\n- **1,000+ university scholarships** across AE-FUNAI, EBSU, UNN, and overseas institutions.\n- **10,000+ WAEC & JAMB exam sponsorships**, solar boreholes, schools, and free medical outreaches.",
                'chart' => null,
                'summary_badge' => null,
                'follow_ups' => [],
                'cta' => null,
                'engine' => 'local-fallback',
            ];
        }

        return [
            'reply' => "I'm having a brief delay reaching the live AI engine right now—please send your question again in a few seconds and I'll give you a full, direct answer.",
            'chart' => null,
            'summary_badge' => null,
            'follow_ups' => [],
            'cta' => null,
            'engine' => 'local-fallback',
        ];
    }
}
