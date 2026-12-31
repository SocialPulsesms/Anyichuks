<?php

namespace App\Http\Controllers;

use App\Models\AgentSosMessage;
use App\Models\AgentVoiceCall;
use App\Models\FieldAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AgentDispatchCallController extends Controller
{
    private const ALLOWED_AUDIO_MIMES = [
        'audio/webm'       => 'webm',
        'video/webm'       => 'webm',
        'audio/ogg'        => 'ogg',
        'application/ogg'  => 'ogg',
        'audio/mp4'        => 'm4a',
        'audio/x-m4a'      => 'm4a',
        'audio/aac'        => 'aac',
        'audio/mpeg'       => 'mp3',
        'audio/wav'        => 'wav',
        'audio/x-wav'      => 'wav',
    ];

    private function isAdminOrWarRoom(): bool
    {
        return session('admin_logged_in') === true || session('war_room_logged_in') === true;
    }

    /**
     * Resolve caller identity for shared call/audio endpoints.
     * Returns ['role' => 'ADMIN'|'AGENT', 'agent' => ?FieldAgent] or null.
     */
    private function resolveParticipant(Request $request, ?int $expectedAgentId = null): ?array
    {
        // Check agent auth first if Bearer header present or explicitly acting as agent
        $agent = FieldAgentPortalController::resolveActiveAgent($request);
        $isAdmin = $this->isAdminOrWarRoom();

        $hintRole = strtoupper((string) $request->header('X-Dispatch-Role', $request->input('role', '')));
        if ($hintRole === 'ADMIN' && $isAdmin) {
            return ['role' => 'ADMIN', 'agent' => null];
        }
        if ($hintRole === 'AGENT' && $agent) {
            if ($expectedAgentId !== null && (int) $agent->id !== $expectedAgentId) {
                return null;
            }
            return ['role' => 'AGENT', 'agent' => $agent];
        }

        if ($isAdmin) {
            return ['role' => 'ADMIN', 'agent' => null];
        }
        if ($agent) {
            if ($expectedAgentId !== null && (int) $agent->id !== $expectedAgentId) {
                return null;
            }
            return ['role' => 'AGENT', 'agent' => $agent];
        }
        return null;
    }

    private function expireStaleRingingCalls(): void
    {
        if (!Schema::hasTable('agent_voice_calls')) {
            return;
        }
        // Run cleanup at most once every 15 seconds across all concurrent pollers,
        // and update strictly by primary key ID to eliminate InnoDB gap-lock deadlocks!
        if (!app()->runningUnitTests() && !\Illuminate\Support\Facades\Cache::add('voice_calls_expire_sweep_lock', 1, 15)) {
            return;
        }
        try {
            $missedIds = AgentVoiceCall::where('status', 'RINGING')
                ->where('created_at', '<', now()->subSeconds(75))
                ->pluck('id');
            if ($missedIds->isNotEmpty()) {
                AgentVoiceCall::whereIn('id', $missedIds)
                    ->where('status', 'RINGING')
                    ->update([
                        'status'   => 'MISSED',
                        'ended_at' => now(),
                    ]);
            }

            $abandonedIds = AgentVoiceCall::where('status', 'ACTIVE')
                ->where('updated_at', '<', now()->subMinutes(20))
                ->pluck('id');
            if ($abandonedIds->isNotEmpty()) {
                AgentVoiceCall::whereIn('id', $abandonedIds)
                    ->where('status', 'ACTIVE')
                    ->update([
                        'status'   => 'ENDED',
                        'ended_at' => now(),
                    ]);
            }
        } catch (\Throwable) {
            // Never fail a live call state/poll request due to a concurrent expiry sweep
        }
    }

    private function storePrivateAudioClip(\Illuminate\Http\UploadedFile $file): array
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? (string) finfo_file($finfo, $file->getRealPath()) : (string) $file->getMimeType();
        if ($finfo) {
            finfo_close($finfo);
        }
        $cleanMime = strtolower(trim(explode(';', $realMime)[0]));
        if (!isset(self::ALLOWED_AUDIO_MIMES[$cleanMime])) {
            abort(422, 'Unsupported audio format for voice clip.');
        }

        $ext = self::ALLOWED_AUDIO_MIMES[$cleanMime];
        $dir = storage_path('app/private/sos_audio');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $filename = 'clip_' . Str::uuid()->toString() . '.' . $ext;
        $file->move($dir, $filename);

        return [
            'path' => 'sos_audio/' . $filename,
            'mime' => $cleanMime === 'video/webm' ? 'audio/webm' : $cleanMime,
        ];
    }

    private function formatMessage(AgentSosMessage $m): array
    {
        return [
            'id'                 => $m->id,
            'field_agent_id'     => $m->field_agent_id,
            'sender_role'        => $m->sender_role,
            'message_type'       => $m->message_type,
            'body'               => $m->body,
            'audio_url'          => $m->audio_path ? '/api/call/voice-clip/' . $m->id : null,
            'audio_mime'         => $m->audio_mime,
            'audio_duration_sec' => $m->audio_duration_sec,
            'lat'                => $m->latitude,
            'lng'                => $m->longitude,
            'acknowledged'       => $m->acknowledged_at !== null,
            'acknowledged_ago'   => $m->acknowledged_at?->diffForHumans(),
            'time_ago'           => $m->created_at?->diffForHumans() ?? 'just now',
            'time_short'         => $m->created_at?->format('g:i A') ?? '',
            'created_at'         => $m->created_at?->toIso8601String(),
        ];
    }

    private function formatCall(AgentVoiceCall $c, bool $includeSdp = false): array
    {
        $agent = $c->relationLoaded('agent') ? $c->agent : null;
        $data = [
            'id'             => $c->id,
            'call_code'      => $c->call_code,
            'field_agent_id' => $c->field_agent_id,
            'agent_name'     => $agent?->name,
            'agent_code'     => $agent?->agent_code,
            'agent_phone'    => $agent?->phone,
            'agent_lga'      => $agent?->assigned_lga,
            'agent_ward'     => $agent?->assigned_ward,
            'agent_pu'       => $agent?->assigned_polling_unit,
            'initiated_by'   => $c->initiated_by,
            'status'         => $c->status,
            'lat'            => $c->last_lat ?? $agent?->last_lat,
            'lng'            => $c->last_lng ?? $agent?->last_lng,
            'battery_pct'    => $agent?->last_battery,
            'sos_active'     => (bool) ($agent?->sos_active ?? false),
            'duration_sec'   => (int) $c->duration_sec,
            'started_ago'    => $c->started_at?->diffForHumans() ?? $c->created_at?->diffForHumans() ?? 'just now',
        ];

        if ($includeSdp) {
            $data['offer_sdp'] = $c->offer_sdp;
            $data['answer_sdp'] = $c->answer_sdp;
            $data['caller_ice'] = json_decode((string) ($c->caller_ice_json ?: '[]'), true) ?: [];
            $data['callee_ice'] = json_decode((string) ($c->callee_ice_json ?: '[]'), true) ?: [];
        }

        return $data;
    }

    // =========================================================================
    // 1. TWO-WAY INSTANT SOS DISPATCH REPLIES (TEXT + 2G WALKIE-TALKIE CLIPS)
    // =========================================================================

    public function adminSendSosReply(Request $request, int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $validated = $request->validate([
            'body'               => 'nullable|string|max:600',
            'audio_clip'         => 'nullable|file|max:2048',
            'audio_duration_sec' => 'nullable|integer|min:1|max:120',
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $hasAudio = $request->hasFile('audio_clip');
        if ($body === '' && !$hasAudio) {
            return response()->json(['error' => 'Please enter a reply message or record a voice clip.'], 422);
        }

        $audioMeta = null;
        if ($hasAudio) {
            $audioMeta = $this->storePrivateAudioClip($request->file('audio_clip'));
        }

        try {
            $msg = AgentSosMessage::create([
                'field_agent_id'     => $agent->id,
                'sender_role'        => 'ADMIN',
                'message_type'       => $audioMeta ? 'VOICE_CLIP' : 'TEXT',
                'body'               => $body !== '' ? $body : ($audioMeta ? 'Command Centre Voice Dispatch' : null),
                'audio_path'         => $audioMeta['path'] ?? null,
                'audio_mime'         => $audioMeta['mime'] ?? null,
                'audio_duration_sec' => $validated['audio_duration_sec'] ?? null,
            ]);
        } catch (\Throwable $e) {
            if ($audioMeta && !empty($audioMeta['path'])) {
                @unlink(storage_path('app/private/' . ltrim($audioMeta['path'], '/')));
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($msg),
        ], 201);
    }

    public function adminListSosMessages(int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found.'], 404);
        }

        $messages = Schema::hasTable('agent_sos_messages')
            ? AgentSosMessage::where('field_agent_id', $agent->id)
                ->orderByDesc('id')
                ->take(30)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AgentSosMessage $m) => $this->formatMessage($m))
            : collect();

        return response()->json([
            'success'  => true,
            'agent'    => [
                'id'         => $agent->id,
                'name'       => $agent->name,
                'agent_code' => $agent->agent_code,
                'sos_active' => (bool) $agent->sos_active,
                'sos_note'   => $agent->sos_note,
            ],
            'messages' => $messages,
        ]);
    }

    public function agentAckOrReply(Request $request)
    {
        $agent = FieldAgentPortalController::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $validated = $request->validate([
            'ack_message_id'     => 'nullable|integer',
            'body'               => 'nullable|string|max:600',
            'audio_clip'         => 'nullable|file|max:2048',
            'audio_duration_sec' => 'nullable|integer|min:1|max:120',
            'latitude'           => 'nullable|numeric|between:-90,90',
            'longitude'          => 'nullable|numeric|between:-180,180',
            'mark_safe'          => 'nullable|boolean',
        ]);

        // Acknowledge all unread admin replies up to ack_message_id (or all unread)
        if (!empty($validated['ack_message_id'])) {
            AgentSosMessage::where('field_agent_id', $agent->id)
                ->where('sender_role', 'ADMIN')
                ->where('id', '<=', (int) $validated['ack_message_id'])
                ->whereNull('acknowledged_at')
                ->update(['acknowledged_at' => now()]);
        } elseif (!$request->hasFile('audio_clip') && trim((string) ($validated['body'] ?? '')) === '') {
            AgentSosMessage::where('field_agent_id', $agent->id)
                ->where('sender_role', 'ADMIN')
                ->whereNull('acknowledged_at')
                ->update(['acknowledged_at' => now()]);
        }

        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : null;
        if ($lat !== null && $lng !== null && !(abs($lat) < 0.0001 && abs($lng) < 0.0001)) {
            $agent->last_lat = $lat;
            $agent->last_lng = $lng;
            $agent->last_seen_at = now();
        }
        if (!empty($validated['mark_safe'])) {
            $agent->sos_active = false;
            $agent->sos_note = null;
        }
        $agent->save();

        $created = null;
        $body = trim((string) ($validated['body'] ?? ''));
        $hasAudio = $request->hasFile('audio_clip');
        if ($body !== '' || $hasAudio) {
            $audioMeta = $hasAudio ? $this->storePrivateAudioClip($request->file('audio_clip')) : null;
            try {
                $created = AgentSosMessage::create([
                    'field_agent_id'     => $agent->id,
                    'sender_role'        => 'AGENT',
                    'message_type'       => $audioMeta ? 'VOICE_CLIP' : 'TEXT',
                    'body'               => $body !== '' ? $body : ($audioMeta ? 'Field Agent Voice Clip' : null),
                    'audio_path'         => $audioMeta['path'] ?? null,
                    'audio_mime'         => $audioMeta['mime'] ?? null,
                    'audio_duration_sec' => $validated['audio_duration_sec'] ?? null,
                    'latitude'           => $lat,
                    'longitude'          => $lng,
                ]);
            } catch (\Throwable $e) {
                if ($audioMeta && !empty($audioMeta['path'])) {
                    @unlink(storage_path('app/private/' . ltrim($audioMeta['path'], '/')));
                }
                throw $e;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $created ? $this->formatMessage($created) : null,
        ]);
    }

    /**
     * Ultra-lightweight poll for the Field Agent (~300 bytes on idle) — checks for:
     *   - New War Room SOS replies / 2G voice clips
     *   - Incoming ringing or active In-App Voice Call from Command Centre
     */
    public function agentDispatchPoll(Request $request)
    {
        $agent = FieldAgentPortalController::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $this->expireStaleRingingCalls();

        $recentMessages = Schema::hasTable('agent_sos_messages')
            ? AgentSosMessage::where('field_agent_id', $agent->id)
                ->orderByDesc('id')
                ->take(12)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AgentSosMessage $m) => $this->formatMessage($m))
            : collect();

        $unreadAdmin = $recentMessages->filter(fn ($m) => $m['sender_role'] === 'ADMIN' && !$m['acknowledged'])->values();

        $incomingOrActiveCall = Schema::hasTable('agent_voice_calls')
            ? AgentVoiceCall::with('agent')
                ->where('field_agent_id', $agent->id)
                ->whereIn('status', ['RINGING', 'ACTIVE'])
                ->orderByDesc('id')
                ->first()
            : null;

        return response()->json([
            'success'        => true,
            'client_version' => 4,
            'sos_active'     => (bool) $agent->sos_active,
            'unread_count'   => $unreadAdmin->count(),
            'latest_reply'   => $unreadAdmin->last(),
            'messages'       => $recentMessages,
            'active_call'    => $incomingOrActiveCall ? $this->formatCall($incomingOrActiveCall, true) : null,
        ]);
    }

    // =========================================================================
    // 2. ULTRA-LOW-BANDWIDTH IN-APP VOICE CALL + LIVE GPS TRACKING DURING CALL
    // =========================================================================

    public function agentStartCall(Request $request)
    {
        $agent = FieldAgentPortalController::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

        $validated = $request->validate([
            'offer_sdp'   => 'nullable|string|max:32000',
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
            'accuracy'    => 'nullable|integer|min:0|max:50000',
            'battery_pct' => 'nullable|integer|min:0|max:100',
        ]);

        $this->expireStaleRingingCalls();

        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : null;
        $validGps = $lat !== null && $lng !== null && !(abs($lat) < 0.0001 && abs($lng) < 0.0001);

        $call = DB::transaction(function () use ($agent, $validated, $lat, $lng, $validGps) {
            // Close any previous open call for this agent cleanly
            AgentVoiceCall::where('field_agent_id', $agent->id)
                ->whereIn('status', ['RINGING', 'ACTIVE'])
                ->lockForUpdate()
                ->update(['status' => 'ENDED', 'ended_at' => now()]);

            $agent->last_seen_at = now();
            if ($validGps) {
                $agent->last_lat = $lat;
                $agent->last_lng = $lng;
                if (isset($validated['accuracy'])) {
                    $agent->last_accuracy = (int) $validated['accuracy'];
                }
            }
            if (isset($validated['battery_pct'])) {
                $agent->last_battery = (int) $validated['battery_pct'];
            }
            $agent->save();

            if ($validGps && Schema::hasTable('agent_location_pings')) {
                DB::table('agent_location_pings')->insertOrIgnore([
                    'field_agent_id' => $agent->id,
                    'client_ping_id' => 'call_' . Str::uuid()->toString(),
                    'latitude'       => $lat,
                    'longitude'      => $lng,
                    'accuracy'       => $validated['accuracy'] ?? null,
                    'battery_pct'    => $agent->last_battery,
                    'is_charging'    => (bool) $agent->is_charging,
                    'is_sos'         => (bool) $agent->sos_active,
                    'source'         => 'IN_APP_CALL',
                    'recorded_at'    => now(),
                    'created_at'     => now(),
                ]);
            }

            return AgentVoiceCall::create([
                'call_code'       => 'CALL-' . strtoupper(Str::random(8)),
                'field_agent_id'  => $agent->id,
                'initiated_by'    => 'AGENT',
                'status'          => 'RINGING',
                'offer_sdp'       => $validated['offer_sdp'] ?? null,
                'caller_ice_json' => '[]',
                'callee_ice_json' => '[]',
                'last_lat'        => $validGps ? $lat : $agent->last_lat,
                'last_lng'        => $validGps ? $lng : $agent->last_lng,
                'started_at'      => now(),
            ]);
        });

        $call->load('agent');

        return response()->json([
            'success' => true,
            'call'    => $this->formatCall($call, true),
        ], 201);
    }

    public function adminStartCall(Request $request, int $id)
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $agent = FieldAgent::find($id);
        if (!$agent || !$agent->is_active) {
            return response()->json(['error' => 'Active agent not found.'], 404);
        }

        $validated = $request->validate([
            'offer_sdp' => 'nullable|string|max:32000',
        ]);

        $this->expireStaleRingingCalls();

        $call = DB::transaction(function () use ($agent, $validated) {
            AgentVoiceCall::where('field_agent_id', $agent->id)
                ->whereIn('status', ['RINGING', 'ACTIVE'])
                ->lockForUpdate()
                ->update(['status' => 'ENDED', 'ended_at' => now()]);

            return AgentVoiceCall::create([
                'call_code'       => 'CALL-' . strtoupper(Str::random(8)),
                'field_agent_id'  => $agent->id,
                'initiated_by'    => 'ADMIN',
                'status'          => 'RINGING',
                'offer_sdp'       => $validated['offer_sdp'] ?? null,
                'caller_ice_json' => '[]',
                'callee_ice_json' => '[]',
                'last_lat'        => $agent->last_lat,
                'last_lng'        => $agent->last_lng,
                'started_at'      => now(),
            ]);
        });

        $call->load('agent');

        return response()->json([
            'success' => true,
            'call'    => $this->formatCall($call, true),
        ], 201);
    }

    public function answerCall(Request $request, int $id)
    {
        $call = AgentVoiceCall::with('agent')->find($id);
        if (!$call) {
            return response()->json(['error' => 'Call not found.'], 404);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        // Only the callee (opposite of initiated_by) should answer a ringing call
        if ($participant['role'] === $call->initiated_by) {
            return response()->json(['error' => 'Caller cannot answer their own call.'], 422);
        }

        $validated = $request->validate([
            'answer_sdp' => 'nullable|string|max:32000',
            'latitude'   => 'nullable|numeric|between:-90,90',
            'longitude'  => 'nullable|numeric|between:-180,180',
        ]);

        $outcome = DB::transaction(function () use ($id, $validated, $participant) {
            $locked = AgentVoiceCall::whereKey($id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, ['ENDED', 'MISSED', 'DECLINED'], true)) {
                return ['error' => 'Call already ended.', 'call' => null];
            }
            if ($locked->status !== 'RINGING') {
                return ['error' => 'Call was already answered on another session.', 'call' => null];
            }
            $locked->status = 'ACTIVE';
            $locked->answered_at = now();
            if (!empty($validated['answer_sdp'])) {
                $locked->answer_sdp = $validated['answer_sdp'];
            }
            if ($participant['role'] === 'AGENT' && isset($validated['latitude'], $validated['longitude'])) {
                $lat = (float) $validated['latitude'];
                $lng = (float) $validated['longitude'];
                if (!(abs($lat) < 0.0001 && abs($lng) < 0.0001)) {
                    $locked->last_lat = $lat;
                    $locked->last_lng = $lng;
                    if ($participant['agent']) {
                        $participant['agent']->forceFill([
                            'last_lat'     => $lat,
                            'last_lng'     => $lng,
                            'last_seen_at' => now(),
                        ])->save();
                    }
                }
            }
            $locked->save();
            return ['error' => null, 'call' => $locked];
        });

        if (!$outcome['call']) {
            return response()->json(['error' => $outcome['error'] ?? 'Call unavailable.'], 409);
        }

        $updated = $outcome['call'];
        $updated->load('agent');
        return response()->json([
            'success' => true,
            'call'    => $this->formatCall($updated, true),
        ]);
    }

    public function postIceAndLocation(Request $request, int $id)
    {
        $call = AgentVoiceCall::find($id);
        if (!$call) {
            return response()->json(['error' => 'Call not found.'], 404);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'candidates'  => 'nullable|array|max:30',
            'candidates.*'=> 'array',
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
            'accuracy'    => 'nullable|integer|min:0|max:50000',
            'battery_pct' => 'nullable|integer|min:0|max:100',
        ]);

        $newCandidates = $validated['candidates'] ?? [];
        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : null;
        $validGps = $participant['role'] === 'AGENT' && $lat !== null && $lng !== null && !(abs($lat) < 0.0001 && abs($lng) < 0.0001);

        DB::transaction(function () use ($id, $participant, $newCandidates, $validGps, $lat, $lng, $validated) {
            $locked = AgentVoiceCall::whereKey($id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, ['ENDED', 'MISSED', 'DECLINED'], true)) {
                return;
            }

            if (!empty($newCandidates)) {
                $col = ($participant['role'] === $locked->initiated_by) ? 'caller_ice_json' : 'callee_ice_json';
                $existing = json_decode((string) ($locked->$col ?: '[]'), true) ?: [];
                $merged = array_slice(array_merge($existing, $newCandidates), -60);
                $locked->$col = json_encode($merged);
            }

            if ($validGps) {
                $locked->last_lat = $lat;
                $locked->last_lng = $lng;
                if ($participant['agent']) {
                    $agent = $participant['agent'];
                    $agent->last_lat = $lat;
                    $agent->last_lng = $lng;
                    $agent->last_seen_at = now();
                    if (isset($validated['accuracy'])) {
                        $agent->last_accuracy = (int) $validated['accuracy'];
                    }
                    if (isset($validated['battery_pct'])) {
                        $agent->last_battery = (int) $validated['battery_pct'];
                    }
                    $agent->save();

                    if (Schema::hasTable('agent_location_pings')) {
                        DB::table('agent_location_pings')->insertOrIgnore([
                            'field_agent_id' => $agent->id,
                            'client_ping_id' => 'call_' . Str::uuid()->toString(),
                            'latitude'       => $lat,
                            'longitude'      => $lng,
                            'accuracy'       => $validated['accuracy'] ?? null,
                            'battery_pct'    => $agent->last_battery,
                            'is_charging'    => (bool) $agent->is_charging,
                            'is_sos'         => (bool) $agent->sos_active,
                            'source'         => 'IN_APP_CALL',
                            'recorded_at'    => now(),
                            'created_at'     => now(),
                        ]);
                    }
                }
            }

            $locked->touch();
            $locked->save();
        });

        return response()->json(['success' => true]);
    }

    public function callState(Request $request, int $id)
    {
        $this->expireStaleRingingCalls();
        $call = AgentVoiceCall::with('agent')->find($id);
        if (!$call) {
            return response()->json(['error' => 'Call not found.'], 404);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $latestAgentClip = Schema::hasTable('agent_sos_messages')
            ? AgentSosMessage::where('field_agent_id', $call->field_agent_id)
                ->where('sender_role', 'AGENT')
                ->where('message_type', 'VOICE_CLIP')
                ->where('created_at', '>=', now()->subMinutes(3))
                ->orderByDesc('id')
                ->first()
            : null;

        return response()->json([
            'success'           => true,
            'call'              => $this->formatCall($call, true),
            'latest_agent_clip' => $latestAgentClip ? $this->formatMessage($latestAgentClip) : null,
        ]);
    }

    public function endCall(Request $request, int $id)
    {
        $call = AgentVoiceCall::find($id);
        if (!$call) {
            return response()->json(['error' => 'Call not found.'], 404);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $reason = strtoupper((string) $request->input('reason', 'ENDED'));
        $targetStatus = ($reason === 'DECLINED' && $call->status === 'RINGING') ? 'DECLINED' : 'ENDED';

        DB::transaction(function () use ($id, $targetStatus) {
            $locked = AgentVoiceCall::whereKey($id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, ['ENDED', 'MISSED', 'DECLINED'], true)) {
                return;
            }
            $locked->status = $targetStatus;
            $locked->ended_at = now();
            if ($locked->answered_at) {
                $locked->duration_sec = max(1, (int) abs(now()->diffInSeconds($locked->answered_at)));
            }
            $locked->save();
        });

        // Free Python RAM relay room immediately on call end
        if (!app()->runningUnitTests()) {
            try {
                \Illuminate\Support\Facades\Http::timeout(1)
                    ->withHeaders(['X-Relay-Secret' => $this->relaySecret()])
                    ->post($this->relayBaseUrl() . "/clear?call={$id}");
            } catch (\Throwable) {}
        }

        return response()->json(['success' => true, 'status' => $targetStatus]);
    }

    public function adminActiveCalls()
    {
        if (!$this->isAdminOrWarRoom()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $this->expireStaleRingingCalls();

        $calls = Schema::hasTable('agent_voice_calls')
            ? AgentVoiceCall::with('agent')
                ->whereIn('status', ['RINGING', 'ACTIVE'])
                ->orderByDesc('id')
                ->take(10)
                ->get()
                ->map(fn (AgentVoiceCall $c) => $this->formatCall($c, true))
                ->values()
            : collect();

        return response()->json([
            'success' => true,
            'calls'   => $calls,
        ]);
    }

    /**
     * Auth-gated streaming for private 2G Walkie-Talkie voice clips.
     * Strictly accessible ONLY to War Room Admin or the owning active field agent.
     */
    public function streamVoiceClip(Request $request, int $messageId)
    {
        $msg = AgentSosMessage::find($messageId);
        if (!$msg || !$msg->audio_path) {
            abort(404);
        }

        $participant = $this->resolveParticipant($request, (int) $msg->field_agent_id);
        if (!$participant) {
            abort(403, 'Unauthorized.');
        }

        $fullPath = storage_path('app/private/' . ltrim($msg->audio_path, '/'));
        if (!is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Content-Type'  => $msg->audio_mime ?: 'audio/webm',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    // =========================================================================
    // 3. PYTHON REAL-TIME LIVE VOICE RELAY BRIDGE (8 kHz G.711 MU-LAW OVER HTTPS)
    //    Firewall-proof full-duplex live voice over standard port 443!
    // =========================================================================

    private function relaySecret(): string
    {
        $configured = trim((string) config('services.voice_relay.secret', ''));
        if ($configured !== '') {
            return $configured;
        }
        return hash('sha256', (string) config('app.key') . '|anyichuks_voice_relay_v1');
    }

    private function relayBaseUrl(): string
    {
        return rtrim((string) config('services.voice_relay.url', 'http://127.0.0.1:8765'), '/');
    }

    /**
     * Push a ~250ms 8 kHz G.711 mu-law live audio frame (~2 KB) into the Python RAM relay.
     * Falls back seamlessly to local cache ring buffer if the Python daemon isn't running locally.
     */
    public function pushAudioFrame(Request $request, int $id)
    {
        $call = AgentVoiceCall::find($id);
        if (!$call || in_array($call->status, ['ENDED', 'MISSED', 'DECLINED'], true)) {
            return response()->json(['error' => 'Call is not active.'], 409);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'data'  => 'required|string|max:48000',
            'sr'    => 'nullable|integer|min:8000|max:24000',
            'codec' => 'nullable|string|in:mulaw,pcm8',
        ]);

        $role = $participant['role'];
        $sr = (int) ($validated['sr'] ?? 8000);
        $codec = (string) ($validated['codec'] ?? 'mulaw');

        // Release PHP session lock immediately before forwarding to Python relay so concurrent push & pull never block!
        if ($request->hasSession()) {
            $request->session()->save();
        }

        // Primary: local Python 3 real-time voice relay daemon (sub-millisecond RAM relay)
        if (!app()->runningUnitTests()) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(2)
                    ->withHeaders(['X-Relay-Secret' => $this->relaySecret()])
                    ->post($this->relayBaseUrl() . "/push?call={$id}&role={$role}", [
                        'data'  => $validated['data'],
                        'sr'    => $sr,
                        'codec' => $codec,
                    ]);
                if ($resp->successful()) {
                    return response()->json([
                        'success' => true,
                        'engine'  => 'python',
                        'seq'     => $resp->json('seq', 0),
                    ]);
                }
            } catch (\Throwable) {
                // Fall through cleanly to local fallback buffer
            }
        }

        // Fallback ring buffer (used in unit tests or if Python relay is restarting)
        $key = "voice_fallback_call_{$id}_{$role}";
        $seqKey = "voice_fallback_seq_{$id}";
        $seq = (int) \Illuminate\Support\Facades\Cache::increment($seqKey);
        $list = \Illuminate\Support\Facades\Cache::get($key, []);
        $list[] = [
            'seq'   => $seq,
            'codec' => $codec,
            'sr'    => $sr,
            'data'  => $validated['data'],
            'ts'    => round(microtime(true), 3),
        ];
        if (count($list) > 25) {
            $list = array_slice($list, -25);
        }
        \Illuminate\Support\Facades\Cache::put($key, $list, 180);

        return response()->json([
            'success' => true,
            'engine'  => 'fallback',
            'seq'     => $seq,
        ]);
    }

    /**
     * Long-poll live incoming voice frames from the Python RAM relay for the opposite participant.
     */
    public function pullAudioFrames(Request $request, int $id)
    {
        $call = AgentVoiceCall::find($id);
        if (!$call) {
            return response()->json(['error' => 'Call not found.'], 404);
        }

        $participant = $this->resolveParticipant($request, (int) $call->field_agent_id);
        if (!$participant) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        if (in_array($call->status, ['ENDED', 'MISSED', 'DECLINED'], true)) {
            return response()->json(['success' => true, 'ended' => true, 'frames' => [], 'last_seq' => 0]);
        }

        $role = $participant['role'];
        $after = max(0, (int) $request->query('after', 0));
        $wait = min(2.0, max(0.1, (float) $request->query('wait', 1.6)));

        // Release PHP session lock before long-polling Python so pushAudioFrame & callState run in parallel!
        if ($request->hasSession()) {
            $request->session()->save();
        }

        if (!app()->runningUnitTests()) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(4)
                    ->withHeaders(['X-Relay-Secret' => $this->relaySecret()])
                    ->get($this->relayBaseUrl() . "/pull?call={$id}&role={$role}&after={$after}&wait={$wait}");
                if ($resp->successful()) {
                    return response()->json([
                        'success'  => true,
                        'engine'   => 'python',
                        'ended'    => false,
                        'frames'   => $resp->json('frames', []),
                        'last_seq' => (int) $resp->json('last_seq', $after),
                    ]);
                }
            } catch (\Throwable) {
                // Fall through cleanly to local fallback buffer
            }
        }

        $peerRole = $role === 'ADMIN' ? 'AGENT' : 'ADMIN';
        $list = \Illuminate\Support\Facades\Cache::get("voice_fallback_call_{$id}_{$peerRole}", []);
        $frames = array_values(array_filter($list, fn ($f) => (int) ($f['seq'] ?? 0) > $after));
        $lastSeq = !empty($frames) ? (int) end($frames)['seq'] : $after;

        return response()->json([
            'success'  => true,
            'engine'   => 'fallback',
            'ended'    => false,
            'frames'   => $frames,
            'last_seq' => $lastSeq,
        ]);
    }
}
