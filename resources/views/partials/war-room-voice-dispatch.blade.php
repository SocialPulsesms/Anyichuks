<script src="/js/agent-voice-dispatch.js?v=5"></script>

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
                <button type="button" onclick="window.sendQuickSosReply('Command Centre is monitoring your exact GPS right now. Reply with your status or send a quick 2G voice note.')"
                    class="px-2.5 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-[11px] font-extrabold cursor-pointer">
                    📍 Watching Your GPS
                </button>
            </div>
        </div>

        <!-- Live Two-Way Thread (Text + Playable 2G Voice Clips) -->
        <div id="sos-hub-thread" class="flex-1 overflow-y-auto px-5 py-3 space-y-2.5 min-h-[190px] max-h-[320px] bg-black/20">
            <div class="text-center text-xs text-zinc-400 py-8">Loading dispatch messages...</div>
        </div>

        <!-- Compose Reply + 2G Voice Clip -->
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
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let sosHubAgentId = null;
    let sosThreadTimer = null;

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
        onRecordingChanged: (recording) => {
            const btn = document.getElementById('sos-hub-voice-btn');
            if (btn) btn.textContent = recording ? '⏹ Stop & Send Voice Clip' : '📻 Record 2G Voice Reply';
        },
    }) : null;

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
        try {
            await voiceEngine.toggleWalkieClip(sosHubAgentId, () => {
                showSosFb('✓ 2G Voice Clip sent to agent phone!', true);
                loadSosThread();
            });
        } catch (err) {
            showSosFb(err?.message || 'Microphone error.', false);
        }
    };
})();
</script>
