<script src="/js/agent-voice-dispatch.js?v=4"></script>

<!-- Incoming Agent Call Ringing Alert (Top-Right Floating Toast) -->
<div id="wr-incoming-call-banner"
    class="hidden fixed top-4 right-4 z-[140] w-[calc(100%-32px)] max-w-md rounded-3xl bg-gradient-to-br from-[#072B1B] via-[#0B1F2E] to-[#1A0810] border-2 border-[#22E57A] p-4 shadow-[0_24px_70px_rgba(0,0,0,0.85)] space-y-3">
    <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-11 h-11 rounded-2xl bg-[#22E57A]/20 border-2 border-[#22E57A] flex items-center justify-center text-xl animate-bounce shrink-0">📞</span>
            <div class="min-w-0">
                <div class="text-[10px] font-black uppercase tracking-widest text-[#22E57A]">INCOMING IN-APP AGENT CALL</div>
                <div id="wr-inc-name" class="text-base font-black text-white truncate">Field Agent</div>
                <div id="wr-inc-meta" class="text-[11px] text-zinc-300 truncate">Calling Command Centre...</div>
            </div>
        </div>
        <span id="wr-inc-sos-tag" class="hidden px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black animate-pulse shrink-0">🚨 SOS</span>
    </div>
    <div class="grid grid-cols-2 gap-2">
        <button type="button" onclick="window.wrAnswerIncomingCall()"
            class="py-2.5 px-3 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] font-black text-xs cursor-pointer shadow-lg">
            ✅ Answer &amp; Track Live
        </button>
        <button type="button" onclick="window.wrDeclineIncomingCall()"
            class="py-2.5 px-3 rounded-xl bg-rose-600/85 hover:bg-rose-500 text-white font-black text-xs cursor-pointer">
            ✕ Decline
        </button>
    </div>
</div>

<!-- Active In-App Voice Call + Live Caller GPS Tracker Bar (Stays right over the map!) -->
<div id="wr-active-call-bar"
    class="hidden fixed bottom-4 right-4 z-[135] w-[calc(100%-32px)] max-w-lg rounded-3xl bg-[#041911]/95 backdrop-blur-xl border-2 border-cyan-400/70 p-4 shadow-[0_24px_75px_rgba(0,0,0,0.88)] space-y-2.5">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-3 h-3 rounded-full bg-rose-500 animate-ping shrink-0"></span>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="wr-call-title" class="text-sm font-black text-white truncate">Active Voice Line</span>
                    <span id="wr-call-timer" class="px-2 py-0.5 rounded-full bg-black/50 border border-white/15 font-mono-num text-[11px] font-black text-[#22E57A]">00:00</span>
                </div>
                <div id="wr-call-sub" class="text-[11px] text-cyan-200 font-semibold truncate">Connecting low-bandwidth audio + live GPS...</div>
            </div>
        </div>
        <span id="wr-call-net-pill" class="px-2 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/50 text-[10px] font-black text-cyan-200 shrink-0">14kbps Voice</span>
    </div>

    <!-- Live Interactive Audio Level Meters (You vs Agent on Ground) -->
    <div id="wr-call-meters" class="grid grid-cols-2 gap-2 text-[10px]">
        <div class="rounded-xl bg-black/45 border border-white/10 px-2.5 py-1.5 space-y-1">
            <div class="flex items-center justify-between text-zinc-300 font-bold">
                <span>🎤 Your Mic</span>
                <span id="wr-sent-cnt" class="font-mono-num text-[#22E57A]">↑ 0</span>
            </div>
            <div class="h-1.5 rounded-full bg-white/10 overflow-hidden">
                <div id="wr-mic-bar" class="h-full bg-[#22E57A] transition-all duration-75" style="width:0%"></div>
            </div>
        </div>
        <div class="rounded-xl bg-black/45 border border-white/10 px-2.5 py-1.5 space-y-1">
            <div class="flex items-center justify-between text-zinc-300 font-bold">
                <span>🔊 Agent Voice</span>
                <span id="wr-recv-cnt" class="font-mono-num text-cyan-300">↓ 0</span>
            </div>
            <div class="h-1.5 rounded-full bg-white/10 overflow-hidden">
                <div id="wr-remote-bar" class="h-full bg-cyan-400 transition-all duration-75" style="width:0%"></div>
            </div>
        </div>
    </div>
    <div id="wr-call-mic-warn" class="hidden rounded-xl bg-amber-500/20 border border-amber-400/50 px-2.5 py-1.5 text-[11px] font-bold text-amber-200"></div>

    <div id="wr-call-clip-wrap" class="hidden rounded-xl bg-amber-500/15 border border-amber-400/40 px-2.5 py-2 space-y-1">
        <div id="wr-call-clip-label" class="text-[10px] font-black text-amber-200">📻 Incoming 2G Voice Clip from Agent</div>
        <audio id="wr-call-clip-audio" controls class="w-full h-8"></audio>
    </div>

    <div class="flex items-center gap-1.5 flex-wrap">
        <button type="button" id="wr-call-mute-btn" onclick="window.wrToggleCallMute()"
            class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold cursor-pointer">
            🔇 Mute
        </button>
        <button type="button" id="wr-call-speaker-btn" onclick="window.wrTestSpeaker()"
            class="px-2.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/35 border border-cyan-400/45 text-cyan-200 text-xs font-extrabold cursor-pointer">
            🔊 Test Speaker
        </button>
        <button type="button" id="wr-call-walkie-btn" onclick="window.wrToggleCallWalkieClip()"
            class="px-3 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold cursor-pointer">
            📻 2G Voice Clip
        </button>
        <button type="button" id="wr-call-track-btn" onclick="window.wrTrackActiveCaller()"
            class="px-3 py-2 rounded-xl bg-[#22E57A]/20 hover:bg-[#22E57A]/35 border border-[#22E57A]/45 text-[#22E57A] text-xs font-extrabold cursor-pointer">
            🎯 Follow Caller
        </button>
        <button type="button" id="wr-call-nav-btn" onclick="window.wrNavigateActiveCaller()"
            class="px-3 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-xs font-black cursor-pointer">
            🧭 Directions
        </button>
        <button type="button" onclick="window.wrEndActiveCall()"
            class="ml-auto px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-black cursor-pointer">
            🔴 End Call
        </button>
    </div>
</div>

<!-- Instant Two-Way SOS Reply & 2G Voice Dispatch Modal -->
<div id="wr-sos-reply-modal" onclick="if (event.target === this) window.closeSosReplyHub();"
    class="fixed inset-0 z-[132] hidden items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-md">
    <div class="w-full max-w-xl max-h-[90vh] flex flex-col rounded-3xl bg-[#071610] border border-rose-500/50 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-[#1B0910] border-b border-white/10 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-widest">⚡ INSTANT SOS DISPATCH</span>
                    <span id="sos-hub-status" class="text-[11px] font-bold text-amber-300"></span>
                </div>
                <h3 id="sos-hub-title" class="text-base sm:text-lg font-black text-white truncate mt-1">Reply to Agent</h3>
                <div id="sos-hub-note" class="text-xs text-rose-200 mt-0.5"></div>
            </div>
            <button type="button" onclick="window.closeSosReplyHub()"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer shrink-0">✕</button>
        </div>

        <!-- Quick 1-Tap Emergency Replies -->
        <div class="px-5 py-3 bg-black/35 border-b border-white/10 space-y-2">
            <div class="text-[10px] font-black uppercase tracking-widest text-emerald-300">1-Tap Instant Reply (Reaches Agent Even on 2G)</div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" onclick="window.sendQuickSosReply('SOS RECEIVED — Help & backup team are on the way to your location now. Stay calm and keep your phone on.')"
                    class="px-2.5 py-1.5 rounded-xl bg-[#22E57A]/20 hover:bg-[#22E57A]/35 border border-[#22E57A]/45 text-[#22E57A] text-[11px] font-extrabold cursor-pointer">
                    ✅ Help Is On The Way
                </button>
                <button type="button" onclick="window.sendQuickSosReply('URGENT SAFETY ORDER: Move immediately to a safe secure spot away from danger. Your live GPS is being watched.')"
                    class="px-2.5 py-1.5 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-[11px] font-extrabold cursor-pointer">
                    🛡️ Move to Safe Area
                </button>
                <button type="button" onclick="window.sendQuickSosReply('Command Centre is calling your in-app voice line now — tap Answer & Share Live GPS so we can hear you live.')"
                    class="px-2.5 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-[11px] font-extrabold cursor-pointer">
                    🎙️ Answer In-App Call
                </button>
            </div>
        </div>

        <!-- Live Two-Way Thread (Text + Auto-Playable 2G Voice Clips) -->
        <div id="sos-hub-thread" class="flex-1 overflow-y-auto px-5 py-3 space-y-2.5 min-h-[190px] max-h-[320px] bg-black/20">
            <div class="text-center text-xs text-zinc-400 py-8">Loading dispatch messages...</div>
        </div>

        <!-- Compose Reply + 2G Voice Clip + In-App Call -->
        <div class="p-4 bg-[#06120D] border-t border-white/10 space-y-2.5">
            <div id="sos-hub-feedback" class="hidden text-xs font-bold px-3 py-1.5 rounded-xl"></div>
            <div class="flex gap-2">
                <input id="sos-hub-input" type="text" maxlength="550"
                    onkeydown="if (event.key === 'Enter') { event.preventDefault(); window.submitCustomSosReply(); }"
                    placeholder="Type urgent reply to agent on ground..."
                    class="flex-1 px-3.5 py-2.5 rounded-xl bg-black/55 border border-white/15 text-xs sm:text-sm text-white placeholder-zinc-400 outline-none focus:border-[#22E57A]">
                <button type="button" id="sos-hub-send-btn" onclick="window.submitCustomSosReply()"
                    class="px-4 py-2.5 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] font-black text-xs cursor-pointer shrink-0">
                    Send &rarr;
                </button>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" id="sos-hub-voice-btn" onclick="window.recordAdminWalkieClip()"
                    class="px-3 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold cursor-pointer">
                    📻 Record 2G Voice Reply
                </button>
                <button type="button" onclick="window.wrStartCallFromSosHub()"
                    class="px-3 py-2 rounded-xl bg-cyan-500/25 hover:bg-cyan-500/40 border border-cyan-400/50 text-cyan-100 text-xs font-extrabold cursor-pointer">
                    🎙️ Start In-App Voice Call + Live GPS
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let sosHubAgentId = null;
    let sosThreadTimer = null;
    let incomingCall = null;
    let lastRungCallId = null;
    let lastAutoLockedCallId = null;
    let lastPlayedAgentClipId = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function findAgent(id) {
        const list = typeof window.getDashboardAgentsList === 'function' ? (window.getDashboardAgentsList() || []) : [];
        return list.find((a) => Number(a.id) === Number(id)) || null;
    }

    const voiceEngine = window.createAgentVoiceEngine ? window.createAgentVoiceEngine({
        role: 'ADMIN',
        getCsrf: () => CSRF,
        onCallGps: (call, latestAgentClip) => {
            if (latestAgentClip && latestAgentClip.id && latestAgentClip.audio_url && lastPlayedAgentClipId !== latestAgentClip.id) {
                lastPlayedAgentClipId = latestAgentClip.id;
                const wrap = document.getElementById('wr-call-clip-wrap');
                const lbl = document.getElementById('wr-call-clip-label');
                const aud = document.getElementById('wr-call-clip-audio');
                if (wrap && aud && /^\/api\/call\/voice-clip\/\d+$/.test(latestAgentClip.audio_url)) {
                    wrap.classList.remove('hidden');
                    if (lbl) lbl.textContent = `📻 Agent 2G Voice Clip (${latestAgentClip.time_short || 'just now'})`;
                    aud.src = latestAgentClip.audio_url;
                    aud.play().catch(() => {});
                    voiceEngine?.playTone('ok');
                }
            }
            if (!call || call.lat == null || call.lng == null) return;
            // Automatically lock camera onto calling agent when call activates so Command Centre watches them live while talking!
            if (lastAutoLockedCallId !== call.id) {
                lastAutoLockedCallId = call.id;
                if (typeof window.focusAgentAndTrail === 'function') {
                    window.focusAgentAndTrail(call.field_agent_id, Number(call.lat), Number(call.lng));
                } else if (typeof window.focusLastTrail === 'function') {
                    window.focusLastTrail(call.field_agent_id, Number(call.lat), Number(call.lng));
                }
            }
            const sub = document.getElementById('wr-call-sub');
            if (sub && call.status === 'ACTIVE') {
                sub.textContent = `📍 Live GPS: ${Number(call.lat).toFixed(5)}, ${Number(call.lng).toFixed(5)} • ${call.agent_lga || 'Ebonyi'}${call.battery_pct != null ? ' • 🔋 ' + call.battery_pct + '%' : ''}`;
            }
        },
        onCallChanged: ({ call, webRtcState, relayEngineName, isMuted, durationText, isRecordingClip, micLevel, remoteLevel, framesSent, framesReceived, micErrorMsg }) => {
            const bar = document.getElementById('wr-active-call-bar');
            if (!bar) return;
            if (!call || ['ENDED', 'MISSED', 'DECLINED'].includes(call.status)) {
                bar.classList.add('hidden');
                return;
            }
            bar.classList.remove('hidden');
            document.getElementById('wr-call-title').textContent = `🎙️ ${call.agent_name || 'Field Agent'} (${call.agent_code || ''})`;
            document.getElementById('wr-call-timer').textContent = call.status === 'RINGING' ? 'RINGING...' : durationText;

            const micBar = document.getElementById('wr-mic-bar');
            const remBar = document.getElementById('wr-remote-bar');
            const sentEl = document.getElementById('wr-sent-cnt');
            const recvEl = document.getElementById('wr-recv-cnt');
            const warnEl = document.getElementById('wr-call-mic-warn');
            if (micBar) micBar.style.width = Math.min(100, micLevel || 0) + '%';
            if (remBar) remBar.style.width = Math.min(100, remoteLevel || 0) + '%';
            if (sentEl) sentEl.textContent = `↑ ${framesSent || 0}`;
            if (recvEl) recvEl.textContent = `↓ ${framesReceived || 0}`;
            if (warnEl) {
                if (micErrorMsg) { warnEl.textContent = '⚠️ ' + micErrorMsg; warnEl.classList.remove('hidden'); }
                else { warnEl.classList.add('hidden'); }
            }

            const netPill = document.getElementById('wr-call-net-pill');
            if (netPill) {
                if (call.status === 'ACTIVE' && (webRtcState === 'LIVE_PYTHON' || framesReceived > 0 || framesSent > 0)) {
                    netPill.textContent = relayEngineName === 'python' ? '🟢 Python Live Voice (8kHz)' : '🟢 Live Voice Relay';
                    netPill.className = 'px-2 py-0.5 rounded-full bg-[#22E57A]/20 border border-[#22E57A]/50 text-[10px] font-black text-[#22E57A] shrink-0';
                } else if (webRtcState === 'MIC_BLOCKED') {
                    netPill.textContent = '🔊 Listen Only (Mic Off)';
                    netPill.className = 'px-2 py-0.5 rounded-full bg-amber-400/20 border border-amber-400/50 text-[10px] font-black text-amber-200 shrink-0';
                } else {
                    netPill.textContent = call.status === 'RINGING' ? '📡 Ringing Agent...' : '🔄 Opening Voice...';
                    netPill.className = 'px-2 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/50 text-[10px] font-black text-cyan-200 shrink-0';
                }
            }

            const muteBtn = document.getElementById('wr-call-mute-btn');
            if (muteBtn) muteBtn.textContent = isMuted ? '🔊 Unmute' : '🔇 Mute';

            const walkieBtn = document.getElementById('wr-call-walkie-btn');
            if (walkieBtn) {
                walkieBtn.textContent = isRecordingClip ? '⏹ Stop & Send Clip' : '📻 2G Voice Clip';
                walkieBtn.className = isRecordingClip
                    ? 'px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-black cursor-pointer animate-pulse'
                    : 'px-3 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold cursor-pointer';
            }

            const sub = document.getElementById('wr-call-sub');
            if (sub && call.status === 'RINGING') {
                sub.textContent = `Ringing ${call.agent_name || 'agent'}'s app... Waiting for answer.`;
            } else if (sub && call.lat != null && call.lng != null) {
                sub.textContent = `📍 Live GPS: ${Number(call.lat).toFixed(5)}, ${Number(call.lng).toFixed(5)} • Tracking while talking`;
            }
        },
        onCallEnded: () => {
            lastAutoLockedCallId = null;
        }
    }) : null;

    // Poll for incoming calls from field agents every 3.5s
    async function pollIncomingAgentCalls() {
        try {
            const res = await fetch('/api/admin/calls/active?_t=' + Date.now(), { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const d = await res.json();
            if (!d.success) return;

            const active = voiceEngine?.getActiveCall();
            const ringingFromAgent = (d.calls || []).find((c) => c.status === 'RINGING' && c.initiated_by === 'AGENT' && (!active || Number(active.id) !== Number(c.id)));
            const banner = document.getElementById('wr-incoming-call-banner');

            if (ringingFromAgent) {
                incomingCall = ringingFromAgent;
                if (banner) banner.classList.remove('hidden');
                document.getElementById('wr-inc-name').textContent = `${ringingFromAgent.agent_name || 'Field Agent'} (${ringingFromAgent.agent_code || ''})`;
                const loc = [ringingFromAgent.agent_lga, ringingFromAgent.agent_ward, ringingFromAgent.agent_pu].filter(Boolean).join(' • ');
                document.getElementById('wr-inc-meta').textContent = `${loc || 'Ebonyi Field'} • 🔋 ${ringingFromAgent.battery_pct ?? '--'}%`;
                const sosTag = document.getElementById('wr-inc-sos-tag');
                if (sosTag) sosTag.classList.toggle('hidden', !ringingFromAgent.sos_active);

                if (lastRungCallId !== ringingFromAgent.id) {
                    lastRungCallId = ringingFromAgent.id;
                    voiceEngine?.startIncomingRingLoop('normal');
                }
            } else {
                incomingCall = null;
                if (banner) banner.classList.add('hidden');
                voiceEngine?.stopIncomingRingLoop();
            }
        } catch {}
    }

    window.wrStartInAppCall = async function (agentId) {
        if (!voiceEngine) return;
        try {
            await voiceEngine.startCall(agentId);
        } catch (err) {
            alert(err?.message || 'Could not start in-app call.');
        }
    };

    window.wrStartCallFromSosHub = function () {
        if (!sosHubAgentId) return;
        const id = sosHubAgentId;
        window.closeSosReplyHub();
        window.wrStartInAppCall(id);
    };

    window.wrAnswerIncomingCall = async function () {
        if (!incomingCall || !voiceEngine) return;
        const target = incomingCall;
        voiceEngine.stopIncomingRingLoop();
        document.getElementById('wr-incoming-call-banner')?.classList.add('hidden');
        try {
            await voiceEngine.answerIncomingCall(target);
            if (typeof window.refreshLiveAgentMap === 'function') window.refreshLiveAgentMap(false);
        } catch (err) {
            alert(err?.message || 'Could not answer call.');
        }
    };

    window.wrDeclineIncomingCall = async function () {
        if (!incomingCall || !voiceEngine) return;
        const id = incomingCall.id;
        incomingCall = null;
        voiceEngine.stopIncomingRingLoop();
        document.getElementById('wr-incoming-call-banner')?.classList.add('hidden');
        await voiceEngine.endCall('DECLINED', id);
    };

    window.wrToggleCallMute = function () {
        voiceEngine?.toggleMute();
    };

    window.wrTestSpeaker = function () {
        voiceEngine?.testSpeaker();
        const btn = document.getElementById('wr-call-speaker-btn');
        if (btn) {
            btn.textContent = '✓ Speaker Loud';
            setTimeout(() => { btn.textContent = '🔊 Test Speaker'; }, 2000);
        }
    };

    window.wrToggleCallWalkieClip = async function () {
        const call = voiceEngine?.getActiveCall();
        if (!call || !voiceEngine) return;
        try {
            await voiceEngine.toggleWalkieClip(call.field_agent_id, () => {
                voiceEngine.playTone('ok');
            });
        } catch (err) {
            alert(err?.message || 'Microphone unavailable.');
        }
    };

    window.wrTrackActiveCaller = function () {
        const call = voiceEngine?.getActiveCall();
        if (!call) return;
        if (typeof window.toggleFollowAgent === 'function') {
            window.toggleFollowAgent(call.field_agent_id);
        } else if (call.lat != null && call.lng != null && typeof window.focusLastTrail === 'function') {
            window.focusLastTrail(call.field_agent_id, Number(call.lat), Number(call.lng));
        }
    };

    window.wrNavigateActiveCaller = function () {
        const call = voiceEngine?.getActiveCall();
        if (!call) return;
        if (typeof window.navigateToAgent === 'function') {
            window.navigateToAgent(call.field_agent_id);
        }
    };

    window.wrEndActiveCall = async function () {
        await voiceEngine?.endCall('ENDED');
    };

    // === TWO-WAY SOS REPLY HUB ===
    async function loadSosThread() {
        if (!sosHubAgentId) return;
        const box = document.getElementById('sos-hub-thread');
        try {
            const res = await fetch(`/api/admin/agents/${sosHubAgentId}/sos-messages?_t=${Date.now()}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const d = await res.json();
            if (!d.success) return;

            const msgs = d.messages || [];
            if (!msgs.length) {
                box.innerHTML = '<div class="text-center text-xs text-zinc-400 py-8">No replies sent yet. Use a 1-tap emergency reply or record a 2G voice clip below.</div>';
                return;
            }
            box.innerHTML = msgs.map((m) => {
                const isAdmin = m.sender_role === 'ADMIN';
                const audioHtml = m.audio_url
                    ? `<audio controls preload="none" src="${esc(m.audio_url)}" class="w-full h-8 mt-1.5"></audio>`
                    : '';
                const ackHtml = isAdmin
                    ? (m.acknowledged
                        ? `<span class="text-[#22E57A] font-black">✓ Read by Agent (${esc(m.acknowledged_ago || 'now')})</span>`
                        : '<span class="text-amber-300">⏳ Delivered — awaiting agent tap</span>')
                    : '<span class="text-sky-300 font-bold">From Agent on Ground</span>';
                return `<div class="flex ${isAdmin ? 'justify-end' : 'justify-start'}">
                    <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs ${isAdmin ? 'bg-[#0B3322] border border-[#22E57A]/40 text-white' : 'bg-white/10 border border-white/15 text-zinc-100'}">
                        <div class="font-semibold leading-relaxed">${esc(m.body || '')}</div>
                        ${audioHtml}
                        <div class="mt-1 flex items-center justify-between gap-3 text-[10px] text-zinc-400">
                            <span>${ackHtml}</span>
                            <span>${esc(m.time_short || m.time_ago)}</span>
                        </div>
                    </div>
                </div>`;
            }).join('');
            box.scrollTop = box.scrollHeight;
        } catch {}
    }

    function showSosFb(msg, ok) {
        const el = document.getElementById('sos-hub-feedback');
        if (!el) return;
        el.classList.remove('hidden');
        el.className = ok
            ? 'text-xs font-bold px-3 py-1.5 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/50 text-[#22E57A]'
            : 'text-xs font-bold px-3 py-1.5 rounded-xl bg-rose-500/20 border border-rose-500/50 text-rose-200';
        el.textContent = msg;
        setTimeout(() => el.classList.add('hidden'), 3500);
    }

    window.openSosReplyHub = function (agentId) {
        sosHubAgentId = Number(agentId);
        const a = findAgent(agentId);
        document.getElementById('sos-hub-title').textContent = a ? `${a.name} (${a.agent_code})` : `Agent #${agentId}`;
        document.getElementById('sos-hub-status').textContent = a?.sos_active ? '🚨 ACTIVE PANIC SOS' : (a?.is_online ? '🟢 Online' : '📵 Offline / Queued for Reconnect');
        document.getElementById('sos-hub-note').textContent = a?.sos_note ? `SOS Note: "${a.sos_note}"` : (a ? `📍 ${a.assigned_lga || 'Ebonyi'}${a.assigned_ward ? ' • ' + a.assigned_ward : ''}` : '');

        const modal = document.getElementById('wr-sos-reply-modal');
        if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
        loadSosThread();
        clearInterval(sosThreadTimer);
        sosThreadTimer = setInterval(loadSosThread, 4000);
    };

    window.closeSosReplyHub = function () {
        const modal = document.getElementById('wr-sos-reply-modal');
        if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
        clearInterval(sosThreadTimer);
        sosThreadTimer = null;
        sosHubAgentId = null;
    };

    window.sendQuickSosReply = async function (text) {
        if (!sosHubAgentId || !text) return;
        try {
            const res = await fetch(`/api/admin/agents/${sosHubAgentId}/sos-reply`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                body: JSON.stringify({ body: text }),
            });
            const d = await res.json().catch(() => ({}));
            if (!res.ok || !d.success) { showSosFb(d.error || 'Could not send reply.', false); return; }
            showSosFb('✓ Emergency reply pushed to agent phone!', true);
            loadSosThread();
            if (typeof window.refreshLiveAgentMap === 'function') window.refreshLiveAgentMap(false);
            if (typeof window.refreshOfflineMap === 'function') window.refreshOfflineMap(false);
        } catch {
            showSosFb('Network error while sending reply.', false);
        }
    };

    window.submitCustomSosReply = async function () {
        const input = document.getElementById('sos-hub-input');
        const text = (input?.value || '').trim();
        if (!text) return;
        input.value = '';
        await window.sendQuickSosReply(text);
    };

    window.recordAdminWalkieClip = async function () {
        if (!sosHubAgentId || !voiceEngine) return;
        const btn = document.getElementById('sos-hub-voice-btn');
        try {
            const state = await voiceEngine.toggleWalkieClip(sosHubAgentId, () => {
                showSosFb('✓ 2G Voice Clip sent to agent phone!', true);
                loadSosThread();
            });
            if (btn) {
                btn.textContent = state === 'RECORDING' ? '⏹ Stop & Send Voice Clip' : '📻 Record 2G Voice Reply';
            }
        } catch (err) {
            showSosFb(err?.message || 'Microphone error.', false);
        }
    };

    pollIncomingAgentCalls();
    setInterval(pollIncomingAgentCalls, 3500);
})();
</script>
