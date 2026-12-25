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
     * Generate an executive-grade, multi-turn AI response with optional structured
     * visual chart data, contextual follow-up prompts, and safe platform CTA.
     *
     * @param  string  $userMessage
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{
     *   reply: string,
     *   summary_badge: string,
     *   chart: array|null,
     *   follow_ups: array<int, string>,
     *   cta: array{label: string, url: string}|null,
     *   engine: string
     * }
     */
    public function respond(string $userMessage, array $history = []): array
    {
        $cleanMessage = mb_substr(trim($userMessage), 0, 1200);
        $cleanHistory = $this->sanitizeHistory($history);
        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');

        // Only cache single-turn stateless prompts for 15 minutes; multi-turn stays dynamic
        $cacheKey = empty($cleanHistory)
            ? 'anyichuks_ai_v3_' . md5(strtolower($cleanMessage))
            : null;

        if ($cacheKey && !app()->runningUnitTests() && ($cached = Cache::get($cacheKey))) {
            return $cached;
        }

        if (!empty($apiKey) && !app()->runningUnitTests()) {
            $aiResult = $this->callGeminiExecutiveEngine($apiKey, $cleanMessage, $cleanHistory);
            if ($aiResult !== null) {
                if ($cacheKey) {
                    Cache::put($cacheKey, $aiResult, 900);
                }
                return $aiResult;
            }
        }

        return $this->buildStructuredFallback($cleanMessage);
    }

    private function callGeminiExecutiveEngine(string $apiKey, string $userMessage, array $history): ?array
    {
        try {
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

            $response = Http::timeout(16.0)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'reply' => ['type' => 'STRING'],
                                'summary_badge' => ['type' => 'STRING'],
                                'chart' => [
                                    'type' => 'OBJECT',
                                    'nullable' => true,
                                    'properties' => [
                                        'title' => ['type' => 'STRING'],
                                        'subtitle' => ['type' => 'STRING'],
                                        'items' => [
                                            'type' => 'ARRAY',
                                            'items' => [
                                                'type' => 'OBJECT',
                                                'properties' => [
                                                    'label' => ['type' => 'STRING'],
                                                    'value' => ['type' => 'NUMBER'],
                                                    'display' => ['type' => 'STRING'],
                                                    'color' => ['type' => 'STRING'],
                                                ],
                                                'required' => ['label', 'value', 'display', 'color'],
                                            ],
                                        ],
                                    ],
                                    'required' => ['title', 'items'],
                                ],
                                'follow_ups' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'STRING'],
                                ],
                                'cta' => [
                                    'type' => 'OBJECT',
                                    'nullable' => true,
                                    'properties' => [
                                        'label' => ['type' => 'STRING'],
                                        'url' => ['type' => 'STRING'],
                                    ],
                                    'required' => ['label', 'url'],
                                ],
                            ],
                            'required' => ['reply', 'summary_badge', 'follow_ups'],
                        ],
                        'thinkingConfig' => [
                            'thinkingBudget' => 256,
                        ],
                        'maxOutputTokens' => 4096,
                        'temperature' => 0.55,
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('Anyichuks AI Gemini HTTP ' . $response->status() . ': ' . mb_substr($response->body(), 0, 240));
                return null;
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
                return null;
            }

            // Strip optional markdown code fences if present
            if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $rawText, $m)) {
                $rawText = trim($m[1]);
            }

            $parsed = json_decode($rawText, true);
            if (!is_array($parsed) || empty($parsed['reply'])) {
                Log::warning('Anyichuks AI JSON parse failed (len=' . strlen($rawText) . ', finish=' . ($response->json('candidates.0.finishReason') ?? 'unknown') . ')');
                // Never expose raw JSON braces to visitors; fall back cleanly
                if (str_starts_with($rawText, '{')) {
                    return null;
                }
                return [
                    'reply' => $rawText,
                    'summary_badge' => 'Executive Briefing',
                    'chart' => null,
                    'follow_ups' => $this->defaultFollowUps(),
                    'cta' => null,
                    'engine' => 'gemini-2.5-flash',
                ];
            }

            return [
                'reply' => trim((string) $parsed['reply']),
                'summary_badge' => mb_substr(trim((string) ($parsed['summary_badge'] ?? 'Executive Briefing')), 0, 40),
                'chart' => $this->sanitizeChart($parsed['chart'] ?? null),
                'follow_ups' => $this->sanitizeFollowUps($parsed['follow_ups'] ?? []),
                'cta' => $this->sanitizeCta($parsed['cta'] ?? null),
                'engine' => 'gemini-2.5-flash',
            ];
        } catch (\Throwable $e) {
            Log::warning('Anyichuks AI call exception: ' . $e->getMessage());
            return null;
        }
    }

    private function buildLivePlatformContext(): string
    {
        return Cache::remember('anyichuks_ai_live_ctx_v1', 300, function () {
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
                : '- Momentum growing across all 13 LGAs of Ebonyi State ahead of February 6, 2027.';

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

            return "LIVE PLATFORM SNAPSHOT (Current Date: " . now('Africa/Lagos')->format('F j, Y') . "):\n"
                . "- Ebonyi State Governorship Election Date: Saturday, February 6, 2027 ({$daysLeft} days remaining).\n"
                . "- Official Website: https://anyigaemeya.org (Live Feed & Election Command Room at /live-feed, 2027 War Room at /campaign-2027, Press Centre at /press, Official Office at /contact).\n"
                . "- Active Digital Movement Members Synced: {$memberCount}+ registered online ambassadors; Live Feed posts: {$postCount}.\n"
                . "- Latest Verified Headlines About Dr. Odii:\n{$newsBlock}";
        });
    }

    private function buildSystemInstruction(string $liveContext): string
    {
        return <<<PROMPT
You are the Senior Executive AI Representative & Policy Strategist for **Dr. Ifeanyi Chukwuma Odii (MFR)** — popularly known as **Anyichuks** — the Peoples Democratic Party (PDP) Governorship Candidate for Ebonyi State in the **February 6, 2027** election, leading the **ANYI GA EMEYA 2027** movement.

VOICE, INTELLIGENCE & CALIBER:
- Speak like a brilliant, composed, Harvard/Oxford-caliber Chief of Staff and economic strategist — NEVER sound generic, robotic, sycophantic, or like a scripted FAQ bot.
- Directly address the exact nuance of what the user asked. If they ask a tough or skeptical question (funding, feasibility, 2023 election, why trust a politician, security, debt), answer with grounded economic logic, private-sector proof, and calm statesmanship — NEVER insult opponents or make fabricated claims.
- Match the user's language effortlessly:
  • English → Sharp, articulate executive prose with clean structure.
  • Asụsụ Igbo → Rich, natural, respectful Igbo (e.g., *Ndewo nwanne m*, *Ndị be anyị*, *Anyị ga-emeya*).
  • Nigerian Pidgin → Warm, smart, respectful Nigerian Pidgin if the user writes in Pidgin.
- Keep answers **crisp, punchy, and effortless to read** (typically **70–135 words** max unless the user explicitly asks for a deep dive): 1 sharp opening sentence + 3 concise bullet points (`- `) with **bold** key figures. NEVER write long essays or walls of text!

AUTHORITATIVE DOSSIER (USE ONLY VERIFIED FACTS — DO NOT INVENT NUMBERS):
1. **Biography & Origin:** Born April 17, 1977, in Isu, Onicha Igboeze (Onicha LGA, Ebonyi South), Ebonyi State. Self-made industrialist, investor, and unifier. Married to **Chief Dr. Mrs. Ebelechukwu Odii (Ebele Odii)**, renowned humanitarian and co-founder of the Ebele & Anyichuks Foundation.
2. **Unified 2027 Ebonyi PDP Ticket & Key Allies:**
   - **Chief Engr. Felix Ogbonnaya Igboke:** The PDP House of Representatives Candidate for **OHANIVO Federal Constituency** (Ohaozara, Onicha Igboeze & Ivo LGAs). A seasoned grassroots builder from Isu, Onicha Igboeze—former Councillor, Development Centre Coordinator, Chairman of Onicha LGA, and former Ebonyi State Commissioner for Project Monitoring—who returned to the PDP with massive support across Ohaozara, Onicha Igboeze, and Ivo to champion rural roads, electricity, youth skill centres, and strong federal representation alongside Dr. Odii's governorship bid.
3. **Private-Sector Industrial Track Record (20+ Years):**
   - Founder & Chairman, **Orient Global Group** (Orient Global Manufacturing, Orient Haulage & Logistics, Purity Agro-Allied Ltd).
   - President & CEO, **Ultimus Holdings** (Ultimus Construction, Ultimus Properties, Ultimus Global Integrated — owners of The Classroom by Ultimus and Viarmor Healthcare Ltd).
   - Built multi-billion-naira enterprises across manufacturing, logistics, construction, real estate, healthcare, and trade spanning Nigeria and Sub-Saharan Africa.
3. **Philanthropy (100% Privately Funded Before Public Office — Ebele & Anyichuks Foundation):**
   - **140+ modern furnished bungalows** built and donated free with title to indigent widows and vulnerable families across all 13 LGAs of Ebonyi State.
   - **1,000+ full university scholarships** (AE-FUNAI, EBSU, UNN, and international institutions).
   - **10,000+ free WAEC/JAMB sponsorships** and textbooks.
   - Solar-powered clean water boreholes, free medical outreaches/surgical subsidies, schools, and community churches across rural wards.
4. **ANYI GA EMEYA 2027 Governorship Blueprint (All 13 LGAs & 171 Wards):**
   - **Industrialization & Jobs:** 40,000 direct jobs via local value-added mineral processing (limestone, lead, zinc, salt) and agro-processing — ending raw-material export.
   - **Agriculture & Food Security:** 3 Senatorial Automated Rice Milling & Destoning Complexes (Izzi, Ikwo, Onicha); ₦20 Billion Agricultural Revolving Fund (single-digit micro-credit & tractor leasing); subsidized seedlings & state off-taker guarantee.
   - **Civil Service & Retirees:** Automated salary payment on the 25th of every month; ring-fenced structured liquidation of pension & gratuity arrears; merit-based promotions; civil service health insurance.
   - **Youth & Digital Economy:** 3 Senatorial ICT & Innovation Hubs (Abakaliki, Afikpo, Onueke) teaching software engineering, AI, cybersecurity & creative tech; 10,000 non-repayable youth enterprise seed grants.
   - **Healthcare & Education:** Solar-powered, fully staffed Primary Healthcare Centre in all 171 wards; teacher welfare and technical/STEM upgrades.
   - **Infrastructure & Security:** Durable rural farm-to-market feeder roads across all 13 LGAs, solar micro-grids for night markets/PHCs, clean water reticulation, and strengthened collaboration with security agencies & community vigilantes to end rural insecurity.
   - **All 13 Ebonyi LGAs:** Abakaliki, Afikpo North, Afikpo South (Edda), Ebonyi, Ezza North, Ezza South, Ikwo, Ishielu, Ivo, Izzi, Ohaozara, Ohaukwu, Onicha.

{$liveContext}

JSON OUTPUT RULES:
- `reply`: Clean Markdown answer (use `**bold**` and `- ` bullet points; no HTML tags).
- `summary_badge`: Crisp 2–4 word executive category label (e.g., `"Economic Strategy"`, `"Philanthropic Proof"`, `"Live Media Desk"`, `"Civil Service Plan"`).
- `chart`: Include an inline data chart ONLY when quantitative breakdown genuinely illuminates the answer (3 to 5 items max, positive `value` numbers, short `label`, formatted `display` string like `"16,000"` or `"₦20B"`, and `color` strictly one of `"emerald"`, `"amber"`, `"cyan"`, `"rose"`). Set `chart` to `null` for simple greetings or non-numerical questions.
- `follow_ups`: Exactly 3 sharp, natural follow-up questions the user might genuinely want to ask next (in the same language as the user).
- `cta`: Optional single relevant internal link ONLY when helpful — allowed URLs are strictly `/live-feed`, `/campaign-2027`, `/press`, `/contact`, or `null`.
PROMPT;
    }

    private function sanitizeHistory(array $history): array
    {
        $clean = [];
        foreach (array_slice($history, -8) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $role = ($item['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = mb_substr(trim((string) ($item['text'] ?? '')), 0, 900);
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

    private function sanitizeFollowUps(mixed $followUps): array
    {
        if (!is_array($followUps)) {
            return $this->defaultFollowUps();
        }
        $clean = [];
        foreach (array_slice($followUps, 0, 3) as $q) {
            $s = mb_substr(trim((string) $q), 0, 110);
            if ($s !== '') {
                $clean[] = $s;
            }
        }
        return !empty($clean) ? $clean : $this->defaultFollowUps();
    }

    private function sanitizeCta(mixed $cta): ?array
    {
        if (!is_array($cta)) {
            return null;
        }
        $allowedUrls = ['/live-feed', '/campaign-2027', '/press', '/contact'];
        $url = trim((string) ($cta['url'] ?? ''));
        $label = mb_substr(trim((string) ($cta['label'] ?? '')), 0, 48);
        if ($label === '' || !in_array($url, $allowedUrls, true)) {
            return null;
        }
        return ['label' => $label, 'url' => $url];
    }

    private function defaultFollowUps(): array
    {
        return [
            'How will Dr. Odii fund 40,000 jobs in Ebonyi?',
            'What is the Ebele & Anyichuks Foundation track record?',
            'How does the Feb 6, 2027 Live Command Room work?',
        ];
    }

    /**
     * Intelligent structured fallback used in unit tests or if Gemini API is unreachable.
     */
    private function buildStructuredFallback(string $userMessage): array
    {
        $q = strtolower(trim($userMessage));

        if (str_contains($q, 'wife') || str_contains($q, 'ebele') || str_contains($q, 'family') || str_contains($q, 'nwunye')) {
            return [
                'reply' => "Dr. Ifeanyi Chukwuma Odii is married to **Chief Dr. Mrs. Ebelechukwu Odii (Ebele Odii)**, a widely respected humanitarian and co-founder of the **Ebele & Anyichuks Foundation**.\n\n- **Widow Protection & Housing:** She directly championed the foundation's flagship initiative that has built and donated **140+ free furnished homes** to indigent widows across all 13 LGAs.\n- **Women & Maternal Welfare:** Ahead of 2027, she is leading grassroots advocacy for maternal health clinics, girl-child scholarships, and women's cooperative micro-grants across all 171 wards.",
                'summary_badge' => 'Family & Humanitarian Leadership',
                'chart' => null,
                'follow_ups' => [
                    'Show me the Foundation impact numbers across Ebonyi',
                    'What is Dr. Odii’s plan for women traders and farmers?',
                    'How can I join the 2027 Movement?',
                ],
                'cta' => ['label' => 'Explore 2027 War Room', 'url' => '/campaign-2027'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        if (str_contains($q, 'widow') || str_contains($q, 'house') || str_contains($q, 'philanthrop') || str_contains($q, 'scholarship') || str_contains($q, 'foundation')) {
            return [
                'reply' => "What sets **Dr. Ifeanyi Chukwuma Odii** apart is verifiable delivery **before** holding public office. Funded 100% from private enterprise earnings through the **Ebele & Anyichuks Foundation**, his record includes:\n\n- **140+ Modern Furnished Homes** donated free with title to indigent widows across all 13 LGAs of Ebonyi State.\n- **1,000+ University Scholarships** across AE-FUNAI, EBSU, UNN, and international institutions.\n- **10,000+ WAEC & JAMB Sponsorships** relieving low-income parents of exam burdens.\n- **Rural Solar Boreholes, Schools & Free Medical Outreaches** reaching underserved wards.",
                'summary_badge' => 'Philanthropic Proof',
                'chart' => [
                    'title' => 'Ebele & Anyichuks Foundation — Verified Private Impact',
                    'subtitle' => 'Delivered purely from private earnings prior to public office',
                    'items' => [
                        ['label' => 'WAEC / JAMB Sponsorships', 'value' => 10000, 'display' => '10,000+', 'color' => 'emerald'],
                        ['label' => 'University Scholarships', 'value' => 1000, 'display' => '1,000+', 'color' => 'cyan'],
                        ['label' => 'Free Furnished Widow Homes', 'value' => 140, 'display' => '140+', 'color' => 'amber'],
                    ],
                ],
                'follow_ups' => [
                    'How will he scale social impact as Governor in 2027?',
                    'Tell me about Orient Global & Ultimus Holdings',
                    'What is his plan for healthcare in all 171 wards?',
                ],
                'cta' => ['label' => 'View Official Press Dossier', 'url' => '/press'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        if (str_contains($q, 'job') || str_contains($q, 'youth') || str_contains($q, 'tech') || str_contains($q, 'industry') || str_contains($q, 'business') || str_contains($q, 'orient') || str_contains($q, 'ultimus')) {
            return [
                'reply' => "Dr. Odii approaches Ebonyi's economy as a proven industrial builder—Founder of **Orient Global Group** and CEO of **Ultimus Holdings**—not a career politician:\n\n- **40,000 Direct Industrial Jobs:** Processing Ebonyi's limestone, lead, zinc, and salt locally instead of exporting raw wealth.\n- **3 Senatorial ICT & Innovation Hubs** (Abakaliki, Afikpo, Onueke) providing free certified training in software, AI, and cybersecurity.\n- **10,000 Youth Enterprise Seed Grants** backing young founders, artisans, and agribusiness startups across all 13 LGAs.",
                'summary_badge' => 'Industrialization & Jobs',
                'chart' => [
                    'title' => 'ANYI GA EMEYA 2027 — Target Job & Youth Empowerment Mix',
                    'subtitle' => 'Private-sector-led industrialization across all 3 Senatorial Zones',
                    'items' => [
                        ['label' => 'Mineral & Agro Processing', 'value' => 18000, 'display' => '18,000', 'color' => 'emerald'],
                        ['label' => 'Youth Enterprise Grants', 'value' => 10000, 'display' => '10,000', 'color' => 'amber'],
                        ['label' => 'Tech, Construction & Logistics', 'value' => 12000, 'display' => '12,000', 'color' => 'cyan'],
                    ],
                ],
                'follow_ups' => [
                    'What is his plan for Ebonyi rice farmers?',
                    'How will he guarantee civil service salaries on the 25th?',
                    'Tell me about his private business background',
                ],
                'cta' => ['label' => 'Open 2027 Blueprint', 'url' => '/campaign-2027'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        if (str_contains($q, 'salary') || str_contains($q, 'pension') || str_contains($q, 'civil') || str_contains($q, 'worker') || str_contains($q, 'gratuity')) {
            return [
                'reply' => "Under the **ANYI GA EMEYA 2027** governance contract, Ebonyi civil servants and retirees will never beg for what they lawfully earned:\n\n- **Automated 25th-of-Month Salaries:** Predictable, uninterrupted monthly pay for all state and LGA personnel.\n- **Ring-Fenced Pension & Gratuity Liquidation:** Dedicated monthly allocation to systematically clear accumulated retiree arrears.\n- **Merit-Based Promotions & Health Coverage:** Transparent career progression and comprehensive civil service health insurance.",
                'summary_badge' => 'Civil Service Compact',
                'chart' => null,
                'follow_ups' => [
                    'How will Dr. Odii grow Ebonyi state revenue to fund this?',
                    'What is his plan for teachers and schools?',
                    'Kedu atụmatụ ya n’Asụsụ Igbo?',
                ],
                'cta' => ['label' => 'Join 2027 Movement', 'url' => '/campaign-2027'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        if (str_contains($q, 'agric') || str_contains($q, 'rice') || str_contains($q, 'farm')) {
            return [
                'reply' => "Ebonyi rice should be a multi-billion-naira export powerhouse—not sold raw at giveaway harvest prices. Dr. Odii's agro-industrial plan delivers:\n\n- **3 Senatorial Automated Rice Complexes** (Izzi, Ikwo, Onicha) for modern parboiling, destoning, and export packaging.\n- **₦20 Billion Agricultural Revolving Fund** offering single-digit credit and tractor leasing to verified farmer cooperatives.\n- **Guaranteed Off-Taker Pricing & Rural Feeder Roads** so farmers earn fair margins across all 13 LGAs.",
                'summary_badge' => 'Agro-Industrial Blueprint',
                'chart' => [
                    'title' => 'Ebonyi Agro-Industrial Pillars (2027)',
                    'subtitle' => 'Turning Ebonyi farming into commercial wealth',
                    'items' => [
                        ['label' => 'Agri Revolving Fund (₦B)', 'value' => 20, 'display' => '₦20B', 'color' => 'emerald'],
                        ['label' => 'LGAs Covered with Feeder Roads', 'value' => 13, 'display' => '13 LGAs', 'color' => 'amber'],
                        ['label' => 'Senatorial Mega Rice Hubs', 'value' => 3, 'display' => '3 Hubs', 'color' => 'cyan'],
                    ],
                ],
                'follow_ups' => [
                    'How do farmers qualify for the ₦20B revolving fund?',
                    'What is his plan for rural roads and electricity?',
                    'What is the latest news on his 2027 campaign?',
                ],
                'cta' => ['label' => 'Explore Ebonyi Live Feed', 'url' => '/live-feed'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        if (str_contains($q, 'kedu') || str_contains($q, 'ndewo') || str_contains($q, 'igbo') || str_contains($q, 'nwanne')) {
            return [
                'reply' => "Ndewo nwanne m! Nnọọ na ụlọ nzukọ **ANYI GA EMEYA 2027**.\n\n**Dr. Ifeanyi Chukwuma Odii (Anyichuks)** bụ nwa afọ Ebonyi si Isu, Onicha Igboeze, onye jirila akụ na ụba ya rụọrọ ndị inyom di ha nwụrụ karịrị **ụlọ 140 n'efu** tupu ọ banye n'ọchịchị.\n\n- **Ụgwọ Ọrụ:** Ịkwụ ndị ọrụ gọọmentị ụgwọ n'ụbọchị 25 nke ọnwa ọ bụla na ịkwụsị ụgwọ pension.\n- **Ọrụ Ndị Ntorobịa:** Ọrụ **40,000** na ebe nkuzi teknụzụ n'Abakaliki, Afikpo, na Onueke.\n- **Ọrụ Ugbo:** Ego nkwado **₦20 Billion** na ebe nhazi osikapa ọgbara ọhụrụ n'Izzi, Ikwo, na Onicha.\n\nNtuli aka Gọvanọ Ebonyi bụ **February 6, 2027** — ka anyị jikọọ aka!",
                'summary_badge' => 'Asụsụ Igbo Briefing',
                'chart' => null,
                'follow_ups' => [
                    'Kedu atụmatụ ya maka ndị ọrụ ugbo n’Ebonyi?',
                    'Kedu ihe Ebele & Anyichuks Foundation merela?',
                    'Kedu ka m ga-esi sonye na 2027 Movement?',
                ],
                'cta' => ['label' => 'Open Ebonyi Live Feed', 'url' => '/live-feed'],
                'engine' => 'executive-knowledge-engine',
            ];
        }

        return [
            'reply' => "Welcome! **Dr. Ifeanyi Chukwuma Odii (Anyichuks)** is the PDP Governorship Candidate for Ebonyi State ahead of the **February 6, 2027** election, leading the **ANYI GA EMEYA 2027** movement.\n\n- **Proven Private Builder:** 20+ years scaling **Orient Global Group** and **Ultimus Holdings** across Nigeria and Sub-Saharan Africa.\n- **Unmatched Private Philanthropy:** **140+ free furnished homes** for widows, **1,000+ university scholarships**, and **10,000+ WAEC/JAMB grants** via the Ebele & Anyichuks Foundation.\n- **2027 Priorities:** 40,000 industrial jobs, automated 25th-of-month salaries, ₦20B agro-revolving fund, and solar-powered healthcare across all 171 wards.\n\nAsk me anything—about his policy plans for your specific LGA, economic funding, latest news, or how to join the Election Day Live Command Room.",
            'summary_badge' => 'Executive Overview',
            'chart' => [
                'title' => 'ANYI GA EMEYA 2027 — Core Targets Snapshot',
                'subtitle' => 'Countdown active to Saturday, February 6, 2027',
                'items' => [
                    ['label' => 'Direct Industrial Jobs', 'value' => 40000, 'display' => '40,000', 'color' => 'emerald'],
                    ['label' => 'Youth Enterprise Seed Grants', 'value' => 10000, 'display' => '10,000', 'color' => 'amber'],
                    ['label' => 'Ward Solar Healthcare Centres', 'value' => 171, 'display' => '171 Wards', 'color' => 'cyan'],
                ],
            ],
            'follow_ups' => $this->defaultFollowUps(),
            'cta' => ['label' => 'Visit Live Command Room', 'url' => '/live-feed'],
            'engine' => 'executive-knowledge-engine',
        ];
    }
}
