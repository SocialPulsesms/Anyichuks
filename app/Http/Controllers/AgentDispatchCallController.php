<?php

namespace App\Http\Controllers;

use App\Models\AgentSosMessage;
use App\Models\FieldAgent;
use Illuminate\Http\Request;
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
     * Resolve caller identity for shared private audio clip streaming.
     * Returns ['role' => 'ADMIN'|'AGENT', 'agent' => ?FieldAgent] or null.
     */
    private function resolveParticipant(Request $request, ?int $expectedAgentId = null): ?array
    {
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

    // =========================================================================
    // TWO-WAY INSTANT SOS DISPATCH REPLIES (TEXT + 2G WALKIE-TALKIE CLIPS)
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
     * Ultra-lightweight poll for the Field Agent — checks for new War Room SOS replies / 2G voice clips.
     */
    public function agentDispatchPoll(Request $request)
    {
        $agent = FieldAgentPortalController::resolveActiveAgent($request);
        if (!$agent) {
            return response()->json(['error' => 'Unauthorized or suspended.'], 401);
        }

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

        return response()->json([
            'success'        => true,
            'client_version' => 5,
            'sos_active'     => (bool) $agent->sos_active,
            'unread_count'   => $unreadAdmin->count(),
            'latest_reply'   => $unreadAdmin->last(),
            'messages'       => $recentMessages,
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
}
