<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Ec8aVisionReaderService
{
    /**
     * Read handwritten party vote counts from a Form EC8A / EC8B / EC8C image
     * using Gemini Vision (gemini-2.5-flash with gemini-3.5-flash-lite failover).
     *
     * @return array{
     *   success: bool,
     *   pdp_votes: int,
     *   apc_votes: int,
     *   lp_votes: int,
     *   other_votes: int,
     *   total_accredited: int|null,
     *   pu_code: string|null,
     *   confidence: string,
     *   notes: string,
     *   engine: string,
     *   error?: string
     * }
     */
    public function scanImageBytes(string $binaryBytes, string $mimeType, string $thirdParty = 'LP'): array
    {
        $thirdParty = strtoupper(trim($thirdParty)) === 'NDC' ? 'NDC' : 'LP';

        if (app()->runningUnitTests()) {
            return [
                'success' => true,
                'level' => 'PU',
                'lga' => $thirdParty === 'NDC' ? 'Ohaozara' : 'Onicha',
                'ward' => $thirdParty === 'NDC' ? 'Obiozara' : 'Obeagu-Isu',
                'polling_unit' => $thirdParty === 'NDC' ? 'PU 001 — Central School Obiozara (11/11/04/001)' : 'PU 001 — Obeagu Primary School (11/13/08/001)',
                'pdp_votes' => 312,
                'apc_votes' => 118,
                'lp_votes' => 24,
                'ndc_votes' => 24,
                'other_votes' => 6,
                'total_accredited' => 465,
                'pu_code' => $thirdParty === 'NDC' ? '11/11/04/001' : '11/13/08/001',
                'confidence' => 'high',
                'notes' => "Test-mode Form EC8A Vision extraction ({$thirdParty}).",
                'engine' => 'test-stub',
            ];
        }

        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        if (empty($apiKey)) {
            return [
                'success' => false,
                'pdp_votes' => 0,
                'apc_votes' => 0,
                'lp_votes' => 0,
                'other_votes' => 0,
                'total_accredited' => null,
                'pu_code' => null,
                'confidence' => 'low',
                'notes' => '',
                'engine' => 'unconfigured',
                'error' => 'Gemini API key is not configured on this server.',
            ];
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
        $safeMime = in_array($mimeType, $allowedMimes, true) ? $mimeType : 'image/jpeg';
        $b64 = base64_encode($binaryBytes);

        $thirdPartyDesc = $thirdParty === 'NDC'
            ? '- NDC (National Democratic Congress / third major party labeled NDC) -> lp_votes (non-negative integer)'
            : '- LP (Labour Party) -> lp_votes (non-negative integer)';
        $raceContext = $thirdParty === 'NDC'
            ? 'OHANIVO Federal Constituency (Ohaozara, Onicha & Ivo LGAs, Ebonyi State) House of Representatives election'
            : 'Ebonyi State Governorship election';

        $prompt = <<<PROMPT
You are a precision Nigerian INEC Election Result Sheet (Form EC8A / EC8B / EC8C / IReV PDF or photo) OCR extractor for the {$raceContext}.

Carefully examine the uploaded document and extract the header location + handwritten or printed numerical vote totals:
- level: strictly "PU" (Form EC8A Polling Unit), "WARD" (Form EC8B Ward Collation), or "LGA" (Form EC8C LGA Collation)
- lga: Ebonyi State LGA name if visible (e.g., "Ohaozara", "Onicha", "Ivo", "Abakaliki", "Ikwo", etc.) or null
- ward: Registration Area / Ward name if visible or null
- polling_unit: Polling Unit name/number if visible or null
- PDP (Peoples Democratic Party) -> pdp_votes (non-negative integer)
- APC (All Progressives Congress) -> apc_votes (non-negative integer)
{$thirdPartyDesc}
- Sum of all other minor parties combined -> other_votes (non-negative integer)
- Total accredited voters (if visible on the sheet) -> total_accredited (integer or null)
- INEC Polling Unit / Ward code if visible (e.g., "11/11/04/001") -> pu_code (string or null)
- confidence: strictly "high", "medium", or "low"
- notes: short 1-sentence note flagging any smudged figures, cancellations, altered totals, or confirming legibility.

RULES:
- Cross-check "Votes in Figures" against "Votes in Words" if both appear; if they conflict, flag it clearly in `notes` and set confidence to "low".
- Return ONLY a single valid JSON object with keys: level, lga, ward, polling_unit, pdp_votes, apc_votes, lp_votes, other_votes, total_accredited, pu_code, confidence, notes.
- If the file is NOT a result sheet or numbers are unreadable, set confidence to "low" and explain in `notes`.
PROMPT;

        foreach (['gemini-2.5-flash', 'gemini-3.5-flash-lite'] as $modelId) {
            try {
                $response = Http::timeout(25.0)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelId}:generateContent", [
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $prompt],
                                    [
                                        'inlineData' => [
                                            'mimeType' => $safeMime,
                                            'data' => $b64,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'maxOutputTokens' => 1024,
                            'temperature' => 0.1,
                        ],
                    ]);

                if (!$response->successful()) {
                    Log::warning("EC8A Vision ({$modelId}) HTTP {$response->status()}");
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
                if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $rawText, $m)) {
                    $rawText = trim($m[1]);
                }

                $decoded = json_decode($rawText, true);
                if (!is_array($decoded)) {
                    continue;
                }

                $conf = in_array(strtolower((string) ($decoded['confidence'] ?? '')), ['high', 'medium', 'low'], true)
                    ? strtolower((string) $decoded['confidence'])
                    : 'medium';

                $thirdVal = max(0, min(500000, (int) ($decoded['lp_votes'] ?? $decoded['ndc_votes'] ?? 0)));
                $rawLvl = strtoupper(trim((string) ($decoded['level'] ?? 'PU')));
                $level = in_array($rawLvl, ['PU', 'WARD', 'LGA'], true) ? $rawLvl : 'PU';

                return [
                    'success' => true,
                    'level' => $level,
                    'lga' => !empty($decoded['lga']) ? mb_substr(trim((string) $decoded['lga']), 0, 80) : null,
                    'ward' => !empty($decoded['ward']) ? mb_substr(trim((string) $decoded['ward']), 0, 120) : null,
                    'polling_unit' => !empty($decoded['polling_unit']) ? mb_substr(trim((string) $decoded['polling_unit']), 0, 160) : null,
                    'pdp_votes' => max(0, min(500000, (int) ($decoded['pdp_votes'] ?? 0))),
                    'apc_votes' => max(0, min(500000, (int) ($decoded['apc_votes'] ?? 0))),
                    'lp_votes' => $thirdVal,
                    'ndc_votes' => $thirdVal,
                    'other_votes' => max(0, min(500000, (int) ($decoded['other_votes'] ?? 0))),
                    'total_accredited' => isset($decoded['total_accredited']) && is_numeric($decoded['total_accredited'])
                        ? max(0, min(1000000, (int) $decoded['total_accredited']))
                        : null,
                    'pu_code' => !empty($decoded['pu_code']) ? mb_substr(trim((string) $decoded['pu_code']), 0, 40) : null,
                    'confidence' => $conf,
                    'notes' => mb_substr(trim((string) ($decoded['notes'] ?? 'Extracted via Gemini Vision. Verify against sheet before saving.')), 0, 280),
                    'engine' => $modelId,
                ];
            } catch (\Throwable $e) {
                Log::warning("EC8A Vision ({$modelId}) exception: " . $e->getMessage());
            }
        }

        return [
            'success' => false,
            'pdp_votes' => 0,
            'apc_votes' => 0,
            'lp_votes' => 0,
            'other_votes' => 0,
            'total_accredited' => null,
            'pu_code' => null,
            'confidence' => 'low',
            'notes' => '',
            'engine' => 'failed',
            'error' => 'Could not scan sheet right now. Please enter the figures manually and verify against the photo.',
        ];
    }
}
