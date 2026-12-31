<!-- In-App Phone Finder Hub Modal (Google Find Phone & Apple Find My inside the dashboard) -->
<div id="device-recovery-hub-modal" onclick="if (event.target === this) window.closePhoneRecoveryHub();"
    class="fixed inset-0 z-[130] hidden items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-md">
    <div class="w-full max-w-2xl max-h-[92vh] overflow-y-auto rounded-3xl bg-[#06160F] border border-sky-400/45 shadow-2xl p-4 sm:p-6 space-y-4">
        <!-- Header -->
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-500/20 border border-sky-400/45 text-[10px] font-black uppercase tracking-widest text-sky-300">
                        📡 IN-APP PHONE FINDER HUB
                    </span>
                    <span id="prh-mode-pill" class="px-2.5 py-0.5 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[10px] font-black text-[#22E57A]">
                        Android • Google Find Phone
                    </span>
                </div>
                <h2 id="prh-title" class="text-lg sm:text-xl font-black text-white mt-1.5">🤖 Google Find Phone (Android)</h2>
                <p class="text-[11px] sm:text-xs text-zinc-300 mt-0.5">
                    Locate a switched-off or dead phone side-by-side without leaving this dashboard, then pin its exact coordinates straight onto your map with turn-by-turn road directions.
                </p>
            </div>
            <button type="button" onclick="window.closePhoneRecoveryHub()" aria-label="Close Phone Finder"
                class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer shrink-0">✕</button>
        </div>

        <!-- Provider Switcher Tabs -->
        <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-black/45 border border-white/10">
            <button type="button" id="prh-tab-android" onclick="window.switchPhoneRecoveryProvider('GOOGLE_FIND_PHONE')"
                class="py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-sky-500 text-[#04120B]">
                <span>🤖</span>
                <span>Google Find Phone (Android)</span>
            </button>
            <button type="button" id="prh-tab-ios" onclick="window.switchPhoneRecoveryProvider('APPLE_FIND_MY')"
                class="py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-transparent text-zinc-200 hover:bg-white/10">
                <span>🍎</span>
                <span>Apple Find My (iPhone)</span>
            </button>
        </div>

        <!-- Step 1: Select Agent + Saved Campaign Recovery ID -->
        <div class="rounded-2xl bg-white/[0.04] border border-white/10 p-3.5 sm:p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <label for="prh-agent-select" class="text-[11px] font-black uppercase tracking-wider text-emerald-300">
                    1. Select Agent Phone to Locate
                </label>
                <span id="prh-agent-status-pill" class="text-[10px] font-bold text-zinc-400">Choose an agent below</span>
            </div>
            <select id="prh-agent-select" onchange="window.onPhoneRecoveryAgentChange()"
                class="w-full px-3.5 py-2.5 rounded-xl bg-black/55 border border-white/15 text-xs sm:text-sm font-bold text-white outline-none focus:border-sky-400">
                <option value="">-- Select an Agent --</option>
            </select>

            <div id="prh-agent-card" class="hidden rounded-xl bg-[#04120B]/90 border border-sky-400/30 p-3 space-y-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div id="prh-agent-name" class="font-black text-white text-sm"></div>
                        <div id="prh-agent-meta" class="text-[11px] text-zinc-300 mt-0.5"></div>
                    </div>
                    <div id="prh-agent-quick-nav"></div>
                </div>

                <!-- Saved Recovery Email Box -->
                <div id="prh-email-row" class="rounded-xl bg-sky-500/15 border border-sky-400/35 px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div id="prh-email-label" class="text-[10px] font-black uppercase tracking-wider text-sky-300">Saved Campaign Recovery Email</div>
                        <div id="prh-email-val" class="font-mono-num text-xs sm:text-sm font-extrabold text-white break-all mt-0.5"></div>
                    </div>
                    <button type="button" id="prh-copy-email-btn" onclick="window.copyPhoneRecoveryEmail(this)"
                        class="px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[11px] font-black cursor-pointer shrink-0">
                        📋 Copy Email
                    </button>
                </div>
            </div>
        </div>

        <!-- Step 2: Launch Official Google / Apple Finder Side-by-Side (Keeps Dashboard Open) -->
        <div class="rounded-2xl bg-sky-500/10 border border-sky-400/35 p-3.5 sm:p-4 space-y-2.5">
            <div class="flex items-start justify-between gap-2 flex-wrap">
                <div>
                    <div class="text-[11px] font-black uppercase tracking-wider text-sky-300">
                        2. Open Official Phone Finder Window (Side-by-Side)
                    </div>
                    <p id="prh-provider-desc" class="text-[11px] text-zinc-200 mt-0.5 leading-relaxed">
                        Opens Google's official Find Hub in a compact side window right beside this dashboard and auto-copies the agent's Gmail so you can sign in and see offline Bluetooth relay pings.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="prh-launch-btn" onclick="window.launchPhoneRecoveryPopup()"
                    class="flex-1 min-w-[220px] py-3 px-4 rounded-xl bg-sky-500 hover:bg-sky-400 active:scale-[0.99] text-[#04120B] font-black text-xs sm:text-sm shadow-lg transition cursor-pointer">
                    🤖 Open Google Find Phone Side-by-Side
                </button>
                <a id="prh-direct-tab-link" href="https://www.google.com/android/find" target="_blank" rel="noopener"
                    class="px-3.5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition">
                    ↗ Full Tab
                </a>
            </div>
            <div class="text-[10px] text-zinc-400 leading-relaxed">
                🔒 <strong>Security Note:</strong> Google and Apple block embedding their sign-in screens inside third-party iframes to protect your password. Launching side-by-side keeps this dashboard open on your screen while letting you sign in safely.
            </div>
        </div>

        <!-- Step 3: Paste Coordinates / Map Link Found in Google or Apple -> Pin & Navigate Inside App -->
        <div class="rounded-2xl bg-[#07261A]/85 border border-[#22E57A]/40 p-3.5 sm:p-4 space-y-3">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-[#22E57A]">
                    3. Pin Found Phone &amp; Start Road Directions Inside This App
                </div>
                <p id="prh-copy-guide" class="text-[11px] text-zinc-300 mt-0.5 leading-relaxed">
                    <strong class="text-white">How to copy from Google Find Hub:</strong> Click the round phone icon (<span class="text-sky-300 font-bold">📱</span>) on the map → it opens Google Maps → copy the website link from the top address bar (or right-click the pin and click the numbers like <code class="text-amber-300">6.4628, 7.5412</code>) → paste below.
                </p>
            </div>

            <div class="space-y-2">
                <input id="prh-coord-input" type="text" oninput="window.previewRecoveryCoords()"
                    placeholder="Paste coordinates (e.g. 6.32485, 8.11368) or Google / Apple Maps link..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-black/55 border border-white/15 text-xs sm:text-sm text-white placeholder-zinc-400 outline-none focus:border-[#22E57A]">
                <div id="prh-coord-preview" class="hidden text-[11px] font-bold px-3 py-1.5 rounded-lg bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]"></div>
                <input id="prh-note-input" type="text" maxlength="200"
                    placeholder="Optional note (e.g. Seen on Apple Find My near Abakaliki Motor Park)"
                    class="w-full px-3.5 py-2 rounded-xl bg-black/45 border border-white/10 text-xs text-white placeholder-zinc-500 outline-none focus:border-[#22E57A]">
            </div>

            <div id="prh-feedback" class="hidden text-xs font-bold px-3 py-2 rounded-xl"></div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="prh-pin-btn" onclick="window.submitPhoneRecoveryPin()"
                    class="flex-1 min-w-[220px] py-3 px-4 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] active:scale-[0.99] text-[#04120B] font-black text-xs sm:text-sm shadow-lg transition cursor-pointer">
                    📍 Pin Inside Dashboard &amp; Start Directions
                </button>
                <button type="button" onclick="window.closePhoneRecoveryHub()"
                    class="px-4 py-3 rounded-xl bg-white/10 hover:bg-white/15 text-zinc-200 text-xs font-bold cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const PROVIDERS = {
        GOOGLE_FIND_PHONE: {
            url: 'https://www.google.com/android/find',
            title: '🤖 Google Find Phone (Android)',
            pill: 'Android • Google Find Phone',
            launchText: '🤖 Open Google Find Phone Side-by-Side',
            desc: "Opens Google's official Find Hub in a compact side window right beside this dashboard and auto-copies the agent's campaign Gmail so you can view offline Bluetooth relay locations.",
            emailLabel: 'Saved Google Find Phone Email (Android)'
        },
        APPLE_FIND_MY: {
            url: 'https://www.icloud.com/find',
            title: '🍎 Apple Find My (iPhone)',
            pill: 'iPhone • Apple Find My',
            launchText: '🍎 Open Apple Find My Side-by-Side',
            desc: "Opens Apple's official iCloud Find My in a compact side window right beside this dashboard and auto-copies the agent's campaign Apple ID so you can view powered-off Find My Network locations.",
            emailLabel: 'Saved Apple Find My ID (iPhone)'
        }
    };

    let currentProvider = 'GOOGLE_FIND_PHONE';
    let parsedCoords = null;

    function getAgentsList() {
        return typeof window.getDashboardAgentsList === 'function' ? (window.getDashboardAgentsList() || []) : [];
    }

    function escapeHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function parseCoordinatesFromInput(raw) {
        const s = String(raw || '').trim();
        if (!s) return null;

        // 1. Google Maps !3dLAT!4dLNG
        let m = s.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/i);
        if (m) return validateLatLng(parseFloat(m[1]), parseFloat(m[2]));

        // 2. Google Maps @LAT,LNG
        m = s.match(/@(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/);
        if (m) return validateLatLng(parseFloat(m[1]), parseFloat(m[2]));

        // 3. Query params query=, q=, ll=, sll=, center=, destination= (supports comma, %2C, space, or +)
        m = s.match(/(?:[?&](?:query|q|ll|sll|center|destination)=)(-?\d+(?:\.\d+)?)(?:\s*(?:,|%2C|\+|%20)\s*)(-?\d+(?:\.\d+)?)/i);
        if (m) return validateLatLng(parseFloat(m[1]), parseFloat(m[2]));

        // 4. Path coords /place/LAT,LNG or /dir//LAT,LNG
        m = s.match(/\/(?:place|dir\/[^/]*)\/(-?\d+(?:\.\d+)?)\s*(?:,|%2C)\s*(-?\d+(?:\.\d+)?)/i);
        if (m) return validateLatLng(parseFloat(m[1]), parseFloat(m[2]));

        // 5. DMS coordinates e.g. 6°27'46.1"N 7°32'28.3"E
        m = s.match(/(\d{1,2})\s*°\s*(\d{1,2})\s*['′]\s*(\d{1,2}(?:\.\d+)?)\s*["″]?\s*([NS])[\s,+]+(\d{1,3})\s*°\s*(\d{1,2})\s*['′]\s*(\d{1,2}(?:\.\d+)?)\s*["″]?\s*([EW])/i);
        if (m) {
            let lat = parseFloat(m[1]) + parseFloat(m[2]) / 60 + parseFloat(m[3]) / 3600;
            let lng = parseFloat(m[5]) + parseFloat(m[6]) / 60 + parseFloat(m[7]) / 3600;
            if (m[4].toUpperCase() === 'S') lat = -lat;
            if (m[8].toUpperCase() === 'W') lng = -lng;
            return validateLatLng(lat, lng);
        }

        // 6. Plain decimal coordinates: "6.32485, 8.11368" or "6.32485 8.11368"
        m = s.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]+\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
        if (m) return validateLatLng(parseFloat(m[1]), parseFloat(m[2]));

        return null;
    }

    function validateLatLng(lat, lng) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
        if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
        if (Math.abs(lat) < 0.0001 && Math.abs(lng) < 0.0001) return null;
        return { lat: Number(lat.toFixed(6)), lng: Number(lng.toFixed(6)) };
    }

    function renderProviderUI() {
        const cfg = PROVIDERS[currentProvider] || PROVIDERS.GOOGLE_FIND_PHONE;
        const isAndroid = currentProvider === 'GOOGLE_FIND_PHONE';

        document.getElementById('prh-title').textContent = cfg.title;
        document.getElementById('prh-mode-pill').textContent = cfg.pill;
        document.getElementById('prh-provider-desc').textContent = cfg.desc;
        document.getElementById('prh-launch-btn').textContent = cfg.launchText;
        document.getElementById('prh-direct-tab-link').href = cfg.url;
        document.getElementById('prh-email-label').textContent = cfg.emailLabel;
        const guideEl = document.getElementById('prh-copy-guide');
        if (guideEl) {
            guideEl.innerHTML = isAndroid
                ? '<strong class="text-white">How to copy from Google Find Hub:</strong> Click the round phone icon (<span class="text-sky-300 font-bold">📱</span>) on the map → it opens Google Maps → copy the link from the top address bar (or right-click the red pin and click the numbers like <code class="text-amber-300">6.4628, 7.5412</code>) → paste below.'
                : '<strong class="text-white">How to copy from Apple Find My:</strong> Click the iPhone on the map → click <strong class="text-white">Directions</strong> (opens Apple Maps) → copy the link from the address bar (or right-click the pin to copy coordinates) → paste below.';
        }

        const tabA = document.getElementById('prh-tab-android');
        const tabI = document.getElementById('prh-tab-ios');
        if (tabA && tabI) {
            tabA.className = isAndroid
                ? 'py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-sky-500 text-[#04120B]'
                : 'py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-transparent text-zinc-200 hover:bg-white/10';
            tabI.className = !isAndroid
                ? 'py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-white text-[#04120B]'
                : 'py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-1.5 bg-transparent text-zinc-200 hover:bg-white/10';
        }
    }

    function populateAgentSelect(preselectAgentId) {
        const select = document.getElementById('prh-agent-select');
        if (!select) return;
        const agents = getAgentsList();
        const sorted = [...agents].sort((a, b) => {
            const aOff = a.is_online ? 1 : 0;
            const bOff = b.is_online ? 1 : 0;
            if (aOff !== bOff) return aOff - bOff;
            return String(a.name || '').localeCompare(String(b.name || ''));
        });

        select.innerHTML = '<option value="">-- Select an Agent Phone --</option>' + sorted.map((a) => {
            const statusTxt = a.is_online ? '🟢 Online' : (a.likely_dead_battery ? '🪫 Dead Bat' : '📵 Offline');
            const platTxt = a.device_platform === 'IOS' ? 'iPhone' : 'Android';
            const recTxt = a.recovery_email ? ` • ${a.recovery_email}` : '';
            return `<option value="${a.id}">${escapeHtml(a.name)} (${escapeHtml(a.agent_code)}) — ${statusTxt} • ${platTxt}${escapeHtml(recTxt)}</option>`;
        }).join('');

        if (preselectAgentId) {
            select.value = String(preselectAgentId);
        } else if (sorted.length === 1) {
            select.value = String(sorted[0].id);
        }
        window.onPhoneRecoveryAgentChange();
    }

    window.openPhoneRecoveryHub = function (provider, agentId) {
        currentProvider = (provider === 'APPLE_FIND_MY' || provider === 'IOS') ? 'APPLE_FIND_MY' : 'GOOGLE_FIND_PHONE';
        parsedCoords = null;
        const coordInput = document.getElementById('prh-coord-input');
        const noteInput = document.getElementById('prh-note-input');
        const preview = document.getElementById('prh-coord-preview');
        const fb = document.getElementById('prh-feedback');
        if (coordInput) coordInput.value = '';
        if (noteInput) noteInput.value = '';
        if (preview) preview.classList.add('hidden');
        if (fb) fb.classList.add('hidden');

        renderProviderUI();
        populateAgentSelect(agentId || null);

        const modal = document.getElementById('device-recovery-hub-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    };

    window.closePhoneRecoveryHub = function () {
        const modal = document.getElementById('device-recovery-hub-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

    window.switchPhoneRecoveryProvider = function (provider) {
        currentProvider = provider === 'APPLE_FIND_MY' ? 'APPLE_FIND_MY' : 'GOOGLE_FIND_PHONE';
        renderProviderUI();
    };

    window.onPhoneRecoveryAgentChange = function () {
        const select = document.getElementById('prh-agent-select');
        const card = document.getElementById('prh-agent-card');
        const statusPill = document.getElementById('prh-agent-status-pill');
        const id = Number(select?.value || 0);
        const agent = getAgentsList().find((x) => Number(x.id) === id);

        if (!agent) {
            if (card) card.classList.add('hidden');
            if (statusPill) statusPill.textContent = 'Choose an agent below';
            return;
        }

        if (card) card.classList.remove('hidden');
        if (statusPill) {
            statusPill.textContent = agent.is_online ? '🟢 Currently Online' : `📵 Offline • Last seen ${agent.last_seen_ago || 'unknown'}`;
        }

        document.getElementById('prh-agent-name').textContent = `${agent.name} (${agent.agent_code})`;
        const locStr = [agent.assigned_lga, agent.assigned_ward, agent.assigned_polling_unit].filter(Boolean).join(' • ') || 'Ebonyi State';
        const batStr = agent.battery_pct != null ? `${agent.battery_pct}%` : '--';
        document.getElementById('prh-agent-meta').textContent = `📍 ${locStr}  |  🔋 Last battery: ${batStr}`;

        const quickNav = document.getElementById('prh-agent-quick-nav');
        if (quickNav) {
            if (agent.lat != null && agent.lng != null && typeof window.navigateToAgent === 'function') {
                quickNav.innerHTML = `<button type="button" onclick="window.closePhoneRecoveryHub(); window.navigateToAgent(${agent.id});" class="px-3 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-[11px] font-black cursor-pointer">🧭 Navigate Last Pin</button>`;
            } else {
                quickNav.innerHTML = '<span class="text-[10px] text-amber-300 font-bold">No GPS pin yet</span>';
            }
        }

        const emailVal = document.getElementById('prh-email-val');
        const copyBtn = document.getElementById('prh-copy-email-btn');
        if (agent.recovery_email) {
            emailVal.textContent = agent.recovery_email;
            emailVal.classList.remove('text-amber-300');
            emailVal.classList.add('text-white');
            if (copyBtn) {
                copyBtn.classList.remove('hidden');
                copyBtn.dataset.email = agent.recovery_email;
            }
        } else {
            emailVal.textContent = 'No recovery email saved yet — add it in Manage Agents';
            emailVal.classList.remove('text-white');
            emailVal.classList.add('text-amber-300');
            if (copyBtn) copyBtn.classList.add('hidden');
        }
    };

    window.copyPhoneRecoveryEmail = function (btn) {
        const email = btn?.dataset?.email || '';
        if (!email) return;
        navigator.clipboard?.writeText(email).then(() => {
            const orig = btn.textContent;
            btn.textContent = '✓ Copied!';
            setTimeout(() => { btn.textContent = orig; }, 1600);
        }).catch(() => {});
    };

    window.launchPhoneRecoveryPopup = function () {
        const cfg = PROVIDERS[currentProvider] || PROVIDERS.GOOGLE_FIND_PHONE;
        const select = document.getElementById('prh-agent-select');
        const agent = getAgentsList().find((x) => Number(x.id) === Number(select?.value || 0));
        if (agent && agent.recovery_email && navigator.clipboard) {
            navigator.clipboard.writeText(agent.recovery_email).catch(() => {});
        }
        const width = Math.min(500, Math.max(380, Math.floor(window.screen.availWidth * 0.38)));
        const height = Math.min(780, Math.max(580, window.screen.availHeight - 80));
        const left = Math.max(0, window.screen.availWidth - width - 16);
        const top = 40;
        const popup = window.open(
            cfg.url,
            'AnyichuksPhoneFinderWindow',
            `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
        );
        if (!popup) {
            window.open(cfg.url, '_blank', 'noopener');
        } else {
            try { popup.focus(); } catch {}
        }
    };

    window.previewRecoveryCoords = function () {
        const raw = document.getElementById('prh-coord-input')?.value || '';
        const preview = document.getElementById('prh-coord-preview');
        parsedCoords = parseCoordinatesFromInput(raw);
        if (!preview) return;
        if (parsedCoords) {
            preview.classList.remove('hidden');
            preview.textContent = `✓ Coordinates ready: ${parsedCoords.lat.toFixed(6)}, ${parsedCoords.lng.toFixed(6)}`;
        } else {
            preview.classList.add('hidden');
        }
    };

    window.submitPhoneRecoveryPin = async function () {
        const fb = document.getElementById('prh-feedback');
        const btn = document.getElementById('prh-pin-btn');
        const agentId = Number(document.getElementById('prh-agent-select')?.value || 0);
        const raw = document.getElementById('prh-coord-input')?.value || '';
        const note = (document.getElementById('prh-note-input')?.value || '').trim();
        parsedCoords = parseCoordinatesFromInput(raw);

        function showFb(msg, ok) {
            if (!fb) return;
            fb.classList.remove('hidden');
            fb.className = ok
                ? 'text-xs font-bold px-3 py-2 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/50 text-[#22E57A]'
                : 'text-xs font-bold px-3 py-2 rounded-xl bg-rose-500/20 border border-rose-500/50 text-rose-200';
            fb.textContent = msg;
        }

        if (!agentId) {
            showFb('Please select an agent phone in Step 1 first.', false);
            return;
        }
        if (!parsedCoords) {
            showFb('Please paste valid coordinates (e.g. 6.32485, 8.11368) or a Google / Apple Maps link.', false);
            return;
        }

        if (btn) { btn.disabled = true; btn.textContent = '⟳ Pinning on dashboard map...'; }
        try {
            const res = await fetch(`/api/admin/agents/${agentId}/pin-recovery-location`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    latitude: parsedCoords.lat,
                    longitude: parsedCoords.lng,
                    provider: currentProvider,
                    note: note
                })
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showFb(data.error || data.message || 'Could not save phone coordinates.', false);
                return;
            }
            showFb(`✓ ${data.message} Starting turn-by-turn road directions...`, true);
            if (typeof window.refreshOfflineMap === 'function') {
                await window.refreshOfflineMap(true);
            } else if (typeof window.refreshLiveAgentMap === 'function') {
                await window.refreshLiveAgentMap(true);
            }
            setTimeout(() => {
                window.closePhoneRecoveryHub();
                if (typeof window.navigateToAgent === 'function') {
                    window.navigateToAgent(agentId);
                }
            }, 650);
        } catch {
            showFb('Network error while pinning coordinates. Please try again.', false);
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = '📍 Pin Inside Dashboard & Start Directions'; }
        }
    };

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') window.closePhoneRecoveryHub();
    });
})();
</script>
