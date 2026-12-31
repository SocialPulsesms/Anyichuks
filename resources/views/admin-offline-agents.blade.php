<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Unreachable Agents — Anyi Ga Emeya 2027</title>
    <link rel="icon" type="image/jpeg" href="/images/favicon.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/agent-navigator.js') }}?v=4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background: #090608;
            color: #F4F4F5;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; }
        .glass-panel {
            background: linear-gradient(180deg, rgba(32, 14, 18, 0.85) 0%, rgba(16, 8, 10, 0.94) 100%);
            border: 1px solid rgba(244, 63, 94, 0.22);
        }
        .filter-pill {
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 800;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(255,255,255,0.04);
            color: #D4D4D8;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .filter-pill:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .filter-pill.is-active {
            background: rgba(244, 63, 94, 0.24);
            border-color: rgba(244, 63, 94, 0.62);
            color: #FDA4AF;
        }
        .filter-pill.is-active-amber {
            background: rgba(251, 191, 36, 0.2);
            border-color: rgba(251, 191, 36, 0.55);
            color: #FCD34D;
        }
        .filter-pill.is-active-green {
            background: rgba(34, 229, 122, 0.2);
            border-color: rgba(34, 229, 122, 0.55);
            color: #22E57A;
        }
        #offline-agent-map {
            height: 620px;
            min-height: 440px;
            width: 100%;
            border-radius: 18px;
            z-index: 1;
            background: #140A0D;
        }
        #offline-agent-map.map-mode-dark .leaflet-tile-pane {
            filter: invert(100%) hue-rotate(155deg) brightness(90%) contrast(92%) saturate(80%);
        }
        @media (max-width: 1023px) {
            #offline-agent-map { height: 400px; }
        }
        .leaflet-popup-content-wrapper {
            border-radius: 14px;
            background: #1A0B0F;
            color: #F4F4F5;
            border: 1px solid rgba(244, 63, 94, 0.45);
        }
        .leaflet-popup-tip { background: #1A0B0F; }
    </style>
</head>
<body class="has-admin-sidebar antialiased min-h-screen flex flex-col">
    @include('partials.admin-sidebar')

    <main class="flex-1 w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">
        <!-- Executive Header (Dashboard 2 of 2: OFFLINE & DEAD PHONES RECOVERY) -->
        <header class="glass-panel rounded-3xl p-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-500/20 border border-rose-500/50 text-[10px] font-black uppercase tracking-widest text-rose-300">
                        <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                        UNREACHABLE AGENTS • PHONES OFF OR NO NETWORK
                    </span>
                    <span id="off-last-updated" class="text-[11px] font-semibold text-zinc-400">Updating...</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    📵 Unreachable Agents &amp; Switched-Off Phones
                </h1>
                <p class="text-xs sm:text-sm text-zinc-300/80">
                    Shows every agent who has been <strong class="text-rose-300">quiet for over 30 mins</strong>, lost village network, or whose <strong class="text-amber-300">battery died / phone switched off</strong> — displaying their Last Known Location plus quick links to Google Find Hub &amp; Apple Find My.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="/admin/agent-gps-map"
                   class="px-3.5 py-2 rounded-xl bg-[#22E57A]/20 hover:bg-[#22E57A]/30 border border-[#22E57A]/50 text-[#22E57A] text-xs font-extrabold transition flex items-center gap-1.5">
                    <span>🟢 Find Active Agents</span>
                    <span id="live-link-badge" class="px-1.5 py-0.5 rounded-full bg-[#22E57A] text-[#04120B] text-[10px] font-mono-num">0</span>
                </a>
                <button type="button" onclick="window.openPhoneRecoveryHub('GOOGLE_FIND_PHONE')"
                   class="px-3.5 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 border border-sky-400/45 text-sky-200 text-xs font-extrabold transition cursor-pointer">
                    🤖 Google Find Phone (Android)
                </button>
                <button type="button" onclick="window.openPhoneRecoveryHub('APPLE_FIND_MY')"
                   class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-extrabold transition cursor-pointer">
                    🍎 Apple Find My (iPhone)
                </button>
                <button type="button" id="btn-off-signal-sound" onclick="window.toggleOfflineSignalSound(this)"
                    class="px-3.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/50 text-cyan-200 text-xs font-extrabold cursor-pointer transition">
                    🔔 Phone Alert ON
                </button>
                <button type="button" id="btn-fit-offline" onclick="window.manualRefreshOfflineMap(this)"
                    class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 active:scale-95 border border-white/15 text-white text-xs font-extrabold cursor-pointer transition-all">
                    ↻ Refresh Map
                </button>
            </div>
        </header>

        <!-- Live Reconnect / Movement Signal Watchdog Banner (Flashes immediately when a dead/offline phone wakes up or starts moving!) -->
        <div id="reconnected-toast" class="hidden rounded-2xl px-4 py-3.5 bg-gradient-to-r from-[#072B1B] via-[#07242C] to-[#061811] border-2 border-cyan-400/65 shadow-xl flex flex-col md:flex-row md:items-center md:justify-between gap-3 text-xs text-emerald-100">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-cyan-400/20 border border-cyan-300/60 flex items-center justify-center text-base shrink-0 animate-pulse">📡</span>
                <span id="reconnected-toast-text" class="font-extrabold text-white"></span>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <button type="button" id="btn-nav-reconnected" class="hidden px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] font-black text-[11px] cursor-pointer">🧭 Get Directions Now</button>
                <a id="link-reconnected-live" href="/admin/agent-gps-map" class="shrink-0 px-3 py-1.5 rounded-xl bg-[#22E57A] text-[#04120B] font-black text-[11px]">🟢 View Active Map →</a>
            </div>
        </div>

        <!-- Dead-Phone / Offline Recovery Info Banner -->
        <section class="rounded-2xl px-4 py-3 bg-amber-500/10 border border-amber-400/30 flex flex-col md:flex-row md:items-center md:justify-between gap-2 text-xs text-amber-100">
            <div>
                <strong class="text-amber-300">⚡ How Dead / Switched-Off Phone Tracking Works:</strong>
                When an agent's battery dies or phone is switched off, this map locks onto their <strong>Last Known GPS Pin &amp; Battery % right before shutdown</strong>. For real-time Bluetooth relay pings after power-off, click <strong>Google Find Hub</strong> (Android) or <strong>Apple Find My</strong> (iPhone) above using the campaign-enrolled Google/Apple ID.
            </div>
            <button type="button" onclick="window.clearTrailOverlay()" class="shrink-0 px-3 py-1.5 rounded-xl bg-black/40 border border-white/15 text-zinc-200 text-[11px] font-bold cursor-pointer">
                ✕ Clear Trail
            </button>
        </section>

        <!-- Offline & Dead Phone KPI Strip -->
        <section class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-zinc-300">📵 Total Offline / Dark</div>
                <div id="kpi-off-total" class="text-2xl font-black font-mono-num text-white mt-1">0</div>
            </div>
            <div class="rounded-2xl p-3.5 bg-rose-950/70 border border-rose-500/60">
                <div class="text-[10px] font-black uppercase tracking-wider text-rose-200">🚨 Offline + Active SOS</div>
                <div id="kpi-off-sos" class="text-2xl font-black font-mono-num text-rose-400 mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-amber-300">🪫 Likely Dead Battery</div>
                <div id="kpi-dead-bat" class="text-2xl font-black font-mono-num text-amber-300 mt-1">0</div>
                <div class="text-[10px] text-zinc-400">≤15% before dark</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-rose-300">🔴 Silent &gt;30m (On Shift)</div>
                <div id="kpi-silent" class="text-2xl font-black font-mono-num text-rose-300 mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-zinc-400">📍 Never Pinged Yet</div>
                <div id="kpi-never" class="text-2xl font-black font-mono-num text-zinc-300 mt-1">0</div>
            </div>
        </section>

        <!-- Race, Recovery Filter & Map Layer Bar -->
        <section class="glass-panel rounded-2xl p-3.5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Race:</span>
                <button type="button" data-race="ALL" onclick="window.setMapRace('ALL')" class="filter-pill is-active">🌐 All</button>
                <button type="button" data-race="EBONYI_GOV" onclick="window.setMapRace('EBONYI_GOV')" class="filter-pill">🏛️ Ebonyi Gov</button>
                <button type="button" data-race="OHANIVO_REPS" onclick="window.setMapRace('OHANIVO_REPS')" class="filter-pill">⚡ Ohanivo Reps</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Filter:</span>
                <button type="button" data-filter="ALL_OFFLINE" onclick="window.setOfflineFilter('ALL_OFFLINE')" class="filter-pill is-active">📵 All Offline/Dark</button>
                <button type="button" data-filter="SOS" onclick="window.setOfflineFilter('SOS')" class="filter-pill">🚨 SOS Offline</button>
                <button type="button" data-filter="DEAD_BATTERY" onclick="window.setOfflineFilter('DEAD_BATTERY')" class="filter-pill">🪫 Dead Battery</button>
                <button type="button" data-filter="SILENT" onclick="window.setOfflineFilter('SILENT')" class="filter-pill">🔴 Silent &gt;30m</button>
                <button type="button" data-filter="NEVER" onclick="window.setOfflineFilter('NEVER')" class="filter-pill">📍 Never Pinged</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400">Map:</span>
                <button type="button" data-mapmode="street" onclick="window.setMapMode('street')" class="filter-pill is-active-green">🗺️ Street</button>
                <button type="button" data-mapmode="dark" onclick="window.setMapMode('dark')" class="filter-pill">🌙 Dark</button>
                <button type="button" data-mapmode="satellite" onclick="window.setMapMode('satellite')" class="filter-pill">🛰️ Satellite</button>
                <input id="offline-search-input" type="search" oninput="window.renderOfflineAgents(false)"
                    placeholder="Search agent, phone, LGA..."
                    class="w-48 px-3 py-1.5 rounded-xl bg-black/45 border border-white/15 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-rose-400">
            </div>
        </section>

        <!-- Last Known GPS Map + Recovery Roster -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <div class="xl:col-span-8 glass-panel rounded-3xl p-3 space-y-2.5">
                <div id="nav-guidance-panel" class="hidden rounded-2xl p-3.5 bg-gradient-to-r from-[#240B12] via-[#1C0F1F] to-[#091826] border border-sky-400/50 shadow-xl"></div>
                <div id="trail-banner" class="hidden px-3.5 py-2 rounded-xl bg-rose-500/20 border border-rose-500/45 flex items-center justify-between gap-2 text-xs">
                    <span id="trail-banner-text" class="font-bold text-rose-200">Showing last trail before phone went dark...</span>
                    <button type="button" onclick="window.clearTrailOverlay()" class="px-2 py-0.5 rounded-lg bg-black/40 text-white text-[11px] font-bold cursor-pointer">✕ Close Trail</button>
                </div>
                <div id="offline-agent-map"></div>
                <div class="flex items-center justify-between flex-wrap gap-2 px-1 text-[11px] text-zinc-400">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500 mr-1"></span>SOS / Silent &gt;30m</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-400 mr-1"></span>Likely Dead Battery (≤15%)</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-zinc-400 mr-1"></span>Off Shift / Last Known Pin</span>
                    </div>
                    <span>100% Free OpenStreetMap + Satellite • Auto-refresh 8s</span>
                </div>
            </div>

            <div class="xl:col-span-4 glass-panel rounded-3xl p-4 flex flex-col max-h-[685px]">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10 shrink-0">
                    <div>
                        <h2 class="text-sm font-black text-white">📵 Unreachable Agents List</h2>
                        <div id="off-roster-sub" class="text-[11px] text-zinc-400">Loading unreachable agents...</div>
                    </div>
                </div>
                <div id="offline-agent-roster" class="flex-1 overflow-y-auto pt-3 space-y-2.5 pr-1">
                    <div class="text-center py-10 text-xs text-zinc-400">Checking offline &amp; silent field phones...</div>
                </div>
            </div>
        </section>
    </main>

    <!-- In-Dashboard High-Res Last-Known Satellite & Street Pinpoint Inspector Modal (Zero External Redirects!) -->
    <div id="in-dash-pin-modal" onclick="if (event.target === this) window.closePinInspector();"
        class="fixed inset-0 z-[120] hidden items-center justify-center p-3 sm:p-6 bg-black/85 backdrop-blur-md">
        <div class="w-full max-w-4xl rounded-3xl bg-[#160A0E] border border-rose-500/50 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="px-5 py-4 border-b border-white/10 bg-[#220D13] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-full bg-rose-500/25 border border-rose-400/50 text-[10px] font-black uppercase tracking-widest text-rose-200">📵 LAST KNOWN LOCATION VIEW</span>
                        <span id="pin-modal-status" class="text-[11px] font-extrabold text-amber-300"></span>
                    </div>
                    <h3 id="pin-modal-title" class="text-base sm:text-lg font-black text-white truncate mt-0.5">Agent Last Location</h3>
                    <div id="pin-modal-address" class="text-xs text-amber-200 font-semibold truncate">Resolving street address...</div>
                </div>
                <button type="button" onclick="window.closePinInspector()"
                    class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer shrink-0">✕</button>
            </div>

            <div class="px-5 py-2.5 border-b border-white/10 bg-black/40 flex items-center justify-between flex-wrap gap-2 text-xs">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 mr-1">View:</span>
                    <button type="button" data-pinview="h" onclick="window.setPinInspectorLayer('h')" class="filter-pill is-active">🛰️ Satellite + Roads</button>
                    <button type="button" data-pinview="k" onclick="window.setPinInspectorLayer('k')" class="filter-pill">🌍 Pure Satellite</button>
                    <button type="button" data-pinview="m" onclick="window.setPinInspectorLayer('m')" class="filter-pill">🗺️ Street Map</button>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="pin-modal-coords" class="font-mono-num text-[11px] text-rose-300 font-bold"></span>
                    <button type="button" onclick="window.copyPinCoords(this)"
                        class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold cursor-pointer">📋 Copy Location</button>
                </div>
            </div>

            <div class="relative flex-1 min-h-[380px] sm:min-h-[470px] bg-black">
                <iframe id="pin-modal-iframe" title="In-Dashboard Last Known Satellite & Street View"
                    class="w-full h-full min-h-[380px] sm:min-h-[470px] border-0"
                    loading="lazy" referrerpolicy="no-referrer"></iframe>
            </div>

            <div id="pin-modal-footer" class="px-5 py-3 border-t border-white/10 bg-[#10070A] flex items-center justify-between flex-wrap gap-2 text-xs text-zinc-300"></div>
        </div>
    </div>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let currentRace = 'ALL';
            let currentFilter = 'ALL_OFFLINE';
            let currentMapMode = 'street';
            let allAgents = [];
            let prevOfflineIds = new Set();
            let map = null;
            let activeTileLayer = null;
            let markersLayer = null;
            let trailLayer = null;
            let hasFittedOnce = false;
            let navigatorEngine = null;
            let followAgentId = null;
            let signalWatchSoundEnabled = true;
            let prevOfflineCoords = new Map();
            let lastOfflineChimeAt = 0;

            window.toggleOfflineSignalSound = function (btn) {
                signalWatchSoundEnabled = !signalWatchSoundEnabled;
                if (btn) {
                    btn.textContent = signalWatchSoundEnabled ? '🔔 Phone Alert ON' : '🔕 Phone Alert OFF';
                    btn.className = signalWatchSoundEnabled
                        ? 'px-3.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/50 text-cyan-200 text-xs font-extrabold cursor-pointer transition'
                        : 'px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-zinc-300 text-xs font-bold cursor-pointer transition';
                }
                if (signalWatchSoundEnabled && window.playMovementSonarChime) {
                    window.playMovementSonarChime(false);
                }
            };

            window.toggleFollowAgent = function (agentId) {
                if (Number(followAgentId) === Number(agentId)) {
                    followAgentId = null;
                } else {
                    followAgentId = Number(agentId);
                    const a = allAgents.find((x) => Number(x.id) === Number(agentId));
                    if (a && a.lat != null && a.lng != null && map) {
                        map.setView([Number(a.lat), Number(a.lng)], Math.max(map.getZoom(), 15), { animate: true });
                    }
                }
                window.renderOfflineAgents(false);
            };

            function showOfflineSignalAlert(agent, reasonText) {
                const toast = document.getElementById('reconnected-toast');
                const toastTxt = document.getElementById('reconnected-toast-text');
                const navBtn = document.getElementById('btn-nav-reconnected');
                const liveLink = document.getElementById('link-reconnected-live');
                if (toast && toastTxt) {
                    toastTxt.textContent = reasonText;
                    toast.classList.remove('hidden');
                }
                if (navBtn && agent && agent.lat != null && agent.lng != null) {
                    navBtn.classList.remove('hidden');
                    navBtn.onclick = () => window.navigateToAgent(agent.id);
                }
                if (liveLink && agent) {
                    liveLink.href = `/admin/agent-gps-map?agent=${encodeURIComponent(agent.id)}`;
                }
                if (signalWatchSoundEnabled && window.playMovementSonarChime) {
                    const now = Date.now();
                    if (now - lastOfflineChimeAt > 5000) {
                        lastOfflineChimeAt = now;
                        window.playMovementSonarChime(true);
                    }
                }
            }

            window.navigateToAgent = function (agentId) {
                initMap();
                const a = allAgents.find((x) => Number(x.id) === Number(agentId));
                if (!a || a.lat == null || a.lng == null) return;
                if (!navigatorEngine && window.createAgentNavigator) {
                    navigatorEngine = window.createAgentNavigator({
                        getMap: () => map,
                        panelId: 'nav-guidance-panel',
                        accentHex: '#F43F5E',
                        onTargetMoved: (movedAgent, meters) => {
                            const msg = meters > 0
                                ? `📡 SIGNAL ALERT: ${movedAgent.name} (${movedAgent.agent_code}) JUST MOVED ${meters}m! Route & arrows auto-updating live!`
                                : `🟢 SIGNAL ACQUIRED: ${movedAgent.name} (${movedAgent.agent_code}) JUST CAME BACK ONLINE!`;
                            showOfflineSignalAlert(movedAgent, msg);
                        },
                    });
                }
                navigatorEngine?.navigateTo({
                    id: a.id,
                    name: a.name,
                    code: a.agent_code,
                    lat: a.lat,
                    lng: a.lng,
                    isOnline: Boolean(a.is_online),
                    isMoving: Boolean(a.is_moving),
                    speedKmh: a.speed_kmh || 0,
                    headingCardinal: a.heading_cardinal || '',
                });
            };
            let inspectorLat = null;
            let inspectorLng = null;

            window.openPinInspector = function (agentId) {
                const a = allAgents.find((x) => Number(x.id) === Number(agentId));
                if (!a || a.lat == null || a.lng == null) return;
                const lat = Number(a.lat);
                const lng = Number(a.lng);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

                inspectorLat = lat;
                inspectorLng = lng;

                document.getElementById('pin-modal-title').textContent = `${a.name} (${a.agent_code})`;
                document.getElementById('pin-modal-status').textContent = `Last seen ${a.last_seen_ago} • Last Battery: ${a.battery_pct ?? '--'}%`;
                document.getElementById('pin-modal-coords').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                document.getElementById('pin-modal-address').textContent = `📍 ${a.assigned_lga || 'Ebonyi'}${a.assigned_ward ? ' • ' + a.assigned_ward : ''} — Resolving exact street...`;

                const footer = document.getElementById('pin-modal-footer');
                if (footer) {
                    footer.innerHTML = `
                        <div class="text-[11px] text-zinc-300">
                            ${a.recovery_email ? `${a.device_platform === 'IOS' ? '🍎 Apple ID' : '🤖 Find Hub'}: <strong class="font-mono-num text-sky-300">${esc(a.recovery_email)}</strong>` : 'Last Known GPS Pin Before Shutdown'}
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" onclick="window.closePinInspector(); window.navigateToAgent(${a.id});"
                                class="px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[11px] font-black cursor-pointer">🧭 Navigate Arrow</button>
                            <button type="button" onclick="window.closePinInspector(); window.setMapMode('satellite'); window.focusLastTrail(${a.id}, ${lat}, ${lng});"
                                class="px-3 py-1.5 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-[11px] font-black cursor-pointer">🗺️ Show Last Trail on Map</button>
                            ${a.phone ? `<a href="tel:${esc(a.phone)}" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold">📞 Call Agent</a>` : ''}
                        </div>
                    `;
                }

                window.setPinInspectorLayer('h');
                const modal = document.getElementById('in-dash-pin-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }

                fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`, {
                    headers: { Accept: 'application/json' },
                })
                    .then((r) => (r.ok ? r.json() : null))
                    .then((geo) => {
                        const addrEl = document.getElementById('pin-modal-address');
                        if (addrEl && geo && geo.display_name) {
                            addrEl.textContent = '📍 ' + geo.display_name;
                        }
                    })
                    .catch(() => {});
            };

            window.setPinInspectorLayer = function (layerCode) {
                document.querySelectorAll('[data-pinview]').forEach((b) => {
                    b.classList.toggle('is-active', b.getAttribute('data-pinview') === layerCode);
                });
                const iframe = document.getElementById('pin-modal-iframe');
                if (iframe && Number.isFinite(inspectorLat) && Number.isFinite(inspectorLng)) {
                    iframe.src = `https://maps.google.com/maps?q=${inspectorLat},${inspectorLng}&t=${encodeURIComponent(layerCode)}&z=18&output=embed`;
                }
            };

            window.closePinInspector = function () {
                const modal = document.getElementById('in-dash-pin-modal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            };

            window.copyPinCoords = function (btn) {
                if (!Number.isFinite(inspectorLat) || !Number.isFinite(inspectorLng)) return;
                const txt = `${inspectorLat.toFixed(6)}, ${inspectorLng.toFixed(6)}`;
                navigator.clipboard?.writeText(txt).then(() => {
                    if (btn) {
                        const orig = btn.textContent;
                        btn.textContent = '✓ Copied!';
                        setTimeout(() => { btn.textContent = orig; }, 1500);
                    }
                }).catch(() => {});
            };

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') window.closePinInspector();
            });

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function applyTileLayer(mode) {
                if (!map) return;
                if (activeTileLayer) map.removeLayer(activeTileLayer);
                const mapEl = document.getElementById('offline-agent-map');
                mapEl?.classList.remove('map-mode-dark');

                if (mode === 'satellite') {
                    activeTileLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                        attribution: 'Tiles &copy; Esri World Imagery',
                        maxZoom: 18,
                    }).addTo(map);
                } else {
                    if (mode === 'dark') mapEl?.classList.add('map-mode-dark');
                    activeTileLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(map);
                }
            }

            function initMap() {
                if (map || typeof L === 'undefined') return;
                map = L.map('offline-agent-map', { zoomControl: true }).setView([6.2649, 8.0137], 10);
                applyTileLayer(currentMapMode);
                markersLayer = L.layerGroup().addTo(map);
                trailLayer = L.layerGroup().addTo(map);
            }

            window.setMapMode = function (mode) {
                currentMapMode = mode;
                document.querySelectorAll('[data-mapmode]').forEach((btn) => {
                    btn.classList.toggle('is-active-green', btn.getAttribute('data-mapmode') === mode);
                });
                applyTileLayer(mode);
            };

            window.setMapRace = function (race) {
                currentRace = race;
                document.querySelectorAll('[data-race]').forEach((btn) => {
                    btn.classList.remove('is-active', 'is-active-amber');
                    if (btn.getAttribute('data-race') === race) {
                        btn.classList.add(race === 'OHANIVO_REPS' ? 'is-active-amber' : 'is-active');
                    }
                });
                hasFittedOnce = false;
                window.refreshOfflineMap(true);
            };

            window.setOfflineFilter = function (f) {
                currentFilter = f;
                document.querySelectorAll('[data-filter]').forEach((btn) => {
                    btn.classList.remove('is-active', 'is-active-amber');
                    if (btn.getAttribute('data-filter') === f) {
                        btn.classList.add(f === 'DEAD_BATTERY' ? 'is-active-amber' : 'is-active');
                    }
                });
                window.renderOfflineAgents(true);
            };

            window.clearTrailOverlay = function () {
                if (trailLayer) trailLayer.clearLayers();
                document.getElementById('trail-banner')?.classList.add('hidden');
            };

            window.focusLastTrail = async function (agentId, lat, lng) {
                initMap();
                if (map && lat != null && lng != null) {
                    map.setView([lat, lng], 15, { animate: true });
                }
                if (!trailLayer) return;
                trailLayer.clearLayers();
                try {
                    const res = await fetch(`/api/admin/agents/${agentId}/trail`, { headers: { Accept: 'application/json' } });
                    if (!res.ok) return;
                    const d = await res.json();
                    const pings = d.pings || [];
                    const banner = document.getElementById('trail-banner');
                    const bannerTxt = document.getElementById('trail-banner-text');
                    if (banner && bannerTxt) {
                        banner.classList.remove('hidden');
                        bannerTxt.textContent = `📵 Last Known Trail Before Going Dark: ${d.agent?.name || 'Agent'} (${pings.length} GPS point(s))`;
                    }
                    if (!pings.length) return;
                    const coords = pings.map((p) => [p.lat, p.lng]);
                    L.polyline(coords, { color: '#FB7185', weight: 3.5, opacity: 0.95, dashArray: '6 6' }).addTo(trailLayer);
                    pings.forEach((p, idx) => {
                        L.circleMarker([p.lat, p.lng], {
                            radius: idx === pings.length - 1 ? 8 : 4,
                            color: '#FFFFFF',
                            weight: 1.5,
                            fillColor: idx === pings.length - 1 ? '#F43F5E' : '#FBBF24',
                            fillOpacity: 0.95,
                        }).bindPopup(
                            `<div style="font-size:12px;"><strong>${esc(d.agent?.name)}</strong><br>${idx === pings.length - 1 ? '⚠️ LAST RECORDED POSITION<br>' : ''}${esc(p.time)} • 🔋 ${p.battery_pct ?? '--'}% • ${esc(p.source)}</div>`
                        ).addTo(trailLayer);
                    });
                    if (coords.length > 1) {
                        map.fitBounds(L.latLngBounds(coords).pad(0.2), { maxZoom: 16 });
                    }
                } catch {}
            };

            window.clearAgentSosAlert = async function (agentId) {
                if (!confirm('Mark this Emergency SOS alert as resolved/cleared?')) return;
                try {
                    const res = await fetch(`/api/admin/agents/${agentId}/clear-sos`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    });
                    if (res.ok) window.refreshOfflineMap(false);
                } catch {}
            };

            window.copyRecoveryEmail = function (email, btn) {
                if (!email) return;
                navigator.clipboard?.writeText(email).then(() => {
                    if (btn) {
                        const orig = btn.textContent;
                        btn.textContent = '✓ Copied!';
                        setTimeout(() => { btn.textContent = orig; }, 1600);
                    }
                }).catch(() => { prompt('Copy recovery email:', email); });
            };

            function isOfflineOrDark(a) {
                return !a.is_online;
            }

            window.renderOfflineAgents = function (fitToPins = false) {
                initMap();
                const q = (document.getElementById('offline-search-input')?.value || '').trim().toLowerCase();
                const offlineList = allAgents.filter(isOfflineOrDark);

                const filtered = offlineList.filter((a) => {
                    if (currentFilter === 'SOS' && !a.sos_active) return false;
                    if (currentFilter === 'DEAD_BATTERY' && !a.likely_dead_battery) return false;
                    if (currentFilter === 'SILENT' && a.status !== 'SILENT') return false;
                    if (currentFilter === 'NEVER' && a.minutes_since_seen !== null) return false;
                    if (q) {
                        const hay = `${a.name} ${a.agent_code} ${a.phone} ${a.assigned_lga || ''} ${a.assigned_ward || ''} ${a.assigned_polling_unit || ''}`.toLowerCase();
                        if (!hay.includes(q)) return false;
                    }
                    return true;
                });

                const sub = document.getElementById('off-roster-sub');
                if (sub) {
                    const withPin = filtered.filter((a) => a.lat != null && a.lng != null).length;
                    sub.textContent = `${filtered.length} offline/dark agent(s) (${withPin} have last-known GPS pin)`;
                }

                if (markersLayer) markersLayer.clearLayers();
                const boundsPts = [];

                filtered.forEach((a) => {
                    if (a.lat == null || a.lng == null || !markersLayer) return;
                    boundsPts.push([a.lat, a.lng]);
                    const color = (a.sos_active || a.status === 'SILENT')
                        ? '#F43F5E'
                        : (a.likely_dead_battery ? '#FBBF24' : '#94A3B8');

                    const isFollowing = Number(followAgentId) === Number(a.id);
                    const marker = (isFollowing && window.createMovingAgentIcon)
                        ? L.marker([a.lat, a.lng], {
                            icon: window.createMovingAgentIcon({
                                headingDeg: a.heading_deg || 0,
                                isMoving: false,
                                isFocused: true,
                                isSos: Boolean(a.sos_active),
                            }),
                        }).addTo(markersLayer)
                        : L.circleMarker([a.lat, a.lng], {
                            radius: a.sos_active ? 12 : 9,
                            color: '#FFFFFF',
                            weight: 2.5,
                            fillColor: color,
                            fillOpacity: 0.92,
                        }).addTo(markersLayer);

                    const reasonLabel = a.sos_active
                        ? '🚨 OFFLINE WITH ACTIVE SOS'
                        : (a.likely_dead_battery
                            ? `🪫 LIKELY DEAD BATTERY (${a.battery_pct}% before dark)`
                            : (a.status === 'SILENT' ? '🔴 SILENT >30M ON SHIFT' : '📵 OFFLINE / OFF SHIFT'));

                    marker.bindPopup(`
                        <div style="min-width:225px;font-family:Inter,sans-serif;">
                            <div style="font-weight:900;font-size:13px;color:#fff;">${esc(a.name)}</div>
                            <div style="font-size:11px;color:#FDA4AF;font-weight:800;margin-top:2px;">${esc(reasonLabel)}</div>
                            <div style="font-size:11px;color:#D4D4D8;margin-top:4px;">📍 Last Post: ${esc(a.assigned_lga || 'Ebonyi')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</div>
                            <div style="font-size:11px;color:#E4E4E7;margin-top:4px;">Last seen: <strong>${esc(a.last_seen_ago)}</strong> • Last Bat: <strong>${a.battery_pct ?? '--'}%</strong></div>
                            <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" onclick="window.navigateToAgent(${a.id})" style="padding:5px 9px;border-radius:8px;background:#38BDF8;color:#04120B;font-weight:900;font-size:11px;border:none;cursor:pointer;">🧭 Navigate Arrow</button>
                                <button type="button" onclick="window.toggleFollowAgent(${a.id})" style="padding:5px 9px;border-radius:8px;background:#22D3EE;color:#04120B;font-weight:900;font-size:11px;border:none;cursor:pointer;">${isFollowing ? '🎯 Watching' : '🎯 Watch Signal'}</button>
                                <button type="button" onclick="window.openPinInspector(${a.id})" style="padding:5px 9px;border-radius:8px;background:#F43F5E;color:#fff;font-weight:900;font-size:11px;border:none;cursor:pointer;">🛰️ Roof View</button>
                                <button type="button" onclick="window.focusLastTrail(${a.id}, ${a.lat}, ${a.lng})" style="padding:5px 9px;border-radius:8px;background:rgba(255,255,255,0.14);color:#fff;font-weight:800;font-size:11px;border:none;cursor:pointer;">🗺️ Trail</button>
                            </div>
                        </div>
                    `);
                });

                if (fitToPins && map && boundsPts.length > 0) {
                    map.fitBounds(L.latLngBounds(boundsPts).pad(0.25), { maxZoom: 14 });
                }

                const rosterEl = document.getElementById('offline-agent-roster');
                if (!rosterEl) return;
                if (!filtered.length) {
                    rosterEl.innerHTML = `<div class="text-center py-10 px-3 space-y-2 text-xs text-zinc-400">
                        <div class="text-lg">✅</div>
                        <div class="font-bold text-white">No offline or dead phones match this filter!</div>
                        <div>All active agents are reporting normally on the <a href="/admin/agent-gps-map" class="text-[#22E57A] underline font-bold">Live Active Agents Dashboard</a>.</div>
                    </div>`;
                    return;
                }

                rosterEl.innerHTML = filtered.map((a) => {
                    const badge = a.sos_active
                        ? '<span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-rose-600 text-white animate-pulse">🚨 SOS DARK</span>'
                        : (a.likely_dead_battery
                            ? '<span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-amber-500/25 text-amber-200 border border-amber-400/50">🪫 DEAD BATTERY</span>'
                            : (a.status === 'SILENT'
                                ? '<span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-rose-500/25 text-rose-200 border border-rose-500/45">🔴 SILENT &gt;30M</span>'
                                : (a.minutes_since_seen === null
                                    ? '<span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-white/10 text-zinc-300">📍 NEVER PINGED</span>'
                                    : '<span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-white/10 text-zinc-400">📵 OFFLINE</span>')));

                    const hasCoords = a.lat != null && a.lng != null;
                    const smsBody = encodeURIComponent(`WAR ROOM CHECK-IN (${a.agent_code}): Your phone went offline. Please reply OK with your Polling Unit status or plug in a power bank.`);

                    return `<div class="p-3 rounded-2xl border ${a.sos_active ? 'border-rose-500 bg-rose-950/55' : (a.likely_dead_battery ? 'border-amber-400/40 bg-amber-950/20' : 'border-white/10 bg-white/[0.03]')} space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-white truncate">${esc(a.name)}</span>
                            ${badge}
                        </div>
                        <div class="text-[10px] text-zinc-300 flex items-center justify-between gap-2">
                            <span class="truncate">📍 ${esc(a.assigned_lga || 'Unassigned')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</span>
                            <span class="font-mono-num shrink-0 ${a.battery_pct !== null && a.battery_pct <= 15 ? 'text-amber-300 font-black' : 'text-zinc-300'}">🔋 Last: ${a.battery_pct ?? '--'}%</span>
                        </div>
                        ${a.assigned_polling_unit ? `<div class="text-[10px] text-zinc-400 truncate">🗳️ ${esc(a.assigned_polling_unit)}</div>` : ''}
                        <div class="text-[10px] text-rose-200/85 font-semibold">Last seen: ${esc(a.last_seen_ago)}</div>
                        ${a.recovery_email ? `<div class="p-2 rounded-xl bg-sky-500/15 border border-sky-400/35 flex items-center justify-between gap-2 text-[10px]">
                            <span class="text-sky-200 truncate">${a.device_platform === 'IOS' ? '🍎 Apple ID' : '🤖 Find Hub'}: <strong class="font-mono-num text-white">${esc(a.recovery_email)}</strong></span>
                            <button type="button" data-email="${esc(a.recovery_email)}" onclick="window.copyRecoveryEmail(this.dataset.email, this)" class="px-2 py-0.5 rounded-lg bg-sky-500/30 hover:bg-sky-500/45 text-white font-black shrink-0 cursor-pointer">📋 Copy</button>
                        </div>` : ''}
                        ${a.sos_active ? `<div class="p-2 rounded-lg bg-rose-600/30 border border-rose-500/50 text-[10px] font-bold text-rose-100 space-y-1">
                            <div>🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')} (${esc(a.sos_ago || 'now')})</div>
                            ${a.latest_sos_reply ? `<div class="text-[10px] text-emerald-200 font-semibold">↳ Reply: ${esc(a.latest_sos_reply)} ${a.sos_reply_acked ? '✓ Read' : '⏳ Queued'}</div>` : ''}
                        </div>` : ''}
                        <div class="flex items-center gap-1.5 flex-wrap pt-1">
                            <button type="button" onclick="window.openSosReplyHub(${a.id})" class="px-2.5 py-1 rounded-lg ${a.sos_active ? 'bg-rose-600 hover:bg-rose-500 text-white font-black animate-pulse' : 'bg-white/10 hover:bg-white/20 text-zinc-100 font-bold'} text-[10px] cursor-pointer">${a.sos_active ? '⚡ Reply SOS' : '💬 Dispatch'}</button>
                            <button type="button" onclick="window.wrStartInAppCall(${a.id})" class="px-2 py-1 rounded-lg bg-cyan-500/20 hover:bg-cyan-500/35 border border-cyan-400/40 text-cyan-100 text-[10px] font-black cursor-pointer">🎙️ In-App Call</button>
                            ${hasCoords ? `<button type="button" onclick="window.navigateToAgent(${a.id})" class="px-2.5 py-1 rounded-lg bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[10px] font-black cursor-pointer">🧭 Navigate</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.toggleFollowAgent(${a.id})" class="px-2.5 py-1 rounded-lg ${Number(followAgentId) === Number(a.id) ? 'bg-[#22E57A] text-[#04120B]' : 'bg-cyan-500/25 hover:bg-cyan-500/40 text-cyan-200'} text-[10px] font-black cursor-pointer">${Number(followAgentId) === Number(a.id) ? '🎯 Watching' : '🎯 Watch'}</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.focusLastTrail(${a.id}, ${a.lat}, ${a.lng})" class="px-2 py-1 rounded-lg bg-rose-500/25 hover:bg-rose-500/40 text-rose-100 text-[10px] font-extrabold cursor-pointer">🗺️ Trail</button>` : '<span class="text-[10px] text-zinc-500">No GPS recorded yet</span>'}
                            ${hasCoords ? `<button type="button" onclick="window.openPinInspector(${a.id})" class="px-2 py-1 rounded-lg bg-sky-500/20 hover:bg-sky-500/35 text-sky-200 text-[10px] font-extrabold cursor-pointer">🛰️ Roof View</button>` : ''}
                            <button type="button" onclick="window.openPhoneRecoveryHub('${a.device_platform === 'IOS' ? 'APPLE_FIND_MY' : 'GOOGLE_FIND_PHONE'}', ${a.id})" class="px-2 py-1 rounded-lg bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/35 text-sky-100 text-[10px] font-extrabold cursor-pointer">${a.device_platform === 'IOS' ? '🍎 Find iPhone' : '🤖 Find Android'}</button>
                            ${a.phone ? `<a href="tel:${esc(a.phone)}" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold">📞 Call</a>` : ''}
                            ${a.phone ? `<a href="sms:${esc(a.phone)}?&body=${smsBody}" class="px-2 py-1 rounded-lg bg-amber-400/20 hover:bg-amber-400/35 text-amber-200 text-[10px] font-bold">📩 2G SMS</a>` : ''}
                            ${a.sos_active ? `<button type="button" onclick="window.clearAgentSosAlert(${a.id})" class="ml-auto px-2 py-1 rounded-lg bg-rose-500 text-white text-[10px] font-extrabold cursor-pointer">✓ Clear SOS</button>` : ''}
                        </div>
                    </div>`;
                }).join('');
            };

            window.refreshOfflineMap = async function (fitToPins = false) {
                try {
                    if (map && fitToPins) { try { map.invalidateSize(); } catch {} }
                    const res = await fetch(`/api/admin/agents/live-map?race=${encodeURIComponent(currentRace)}&_t=${Date.now()}`, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403 || res.status === 401) {
                        window.location.href = '/war-room-login?next=' + encodeURIComponent('/admin/offline-agents');
                        return false;
                    }
                    const d = await res.json();
                    if (!d.success) return false;

                    allAgents = d.agents || [];
                    const offline = allAgents.filter(isOfflineOrDark);
                    const liveCount = allAgents.length - offline.length;

                    // Detect offline/dead phones that JUST came back online OR whose GPS coordinate just shifted/moved!
                    const justReconnected = allAgents.filter((a) => a.is_online && prevOfflineIds.has(Number(a.id)));
                    let movedOfflinePhone = null;
                    allAgents.forEach((a) => {
                        if (a.lat == null || a.lng == null) return;
                        const lat = Number(a.lat), lng = Number(a.lng);
                        const prev = prevOfflineCoords.get(Number(a.id));
                        if (prev && prevOfflineIds.has(Number(a.id)) && window.agentNavMath) {
                            const delta = window.agentNavMath.haversineMeters(prev.lat, prev.lng, lat, lng);
                            if (delta >= 15 && delta <= 25000) {
                                movedOfflinePhone = { agent: a, meters: Math.round(delta) };
                            }
                        }
                        prevOfflineCoords.set(Number(a.id), { lat, lng });
                    });

                    if (justReconnected.length > 0) {
                        const first = justReconnected[0];
                        const names = justReconnected.map((a) => a.name).join(', ');
                        const movingNote = first.is_moving
                            ? ` AND IS ON THE MOVE (${first.speed_kmh || 0} km/h ${first.heading_cardinal || ''})!`
                            : ' and moved to Live Active Agents!';
                        showOfflineSignalAlert(first, `📡 SIGNAL RE-ACQUIRED: ${names} just came BACK ONLINE${movingNote}`);
                    } else if (movedOfflinePhone) {
                        const ma = movedOfflinePhone.agent;
                        showOfflineSignalAlert(ma, `📡 MOVEMENT SIGNAL: ${ma.name} (${ma.agent_code}) shifted ${movedOfflinePhone.meters}m — phone location updated!`);
                    }
                    prevOfflineIds = new Set(offline.map((a) => Number(a.id)));

                    document.getElementById('kpi-off-total').textContent = offline.length;
                    document.getElementById('kpi-off-sos').textContent = offline.filter((a) => a.sos_active).length;
                    document.getElementById('kpi-dead-bat').textContent = offline.filter((a) => a.likely_dead_battery).length;
                    document.getElementById('kpi-silent').textContent = offline.filter((a) => a.status === 'SILENT').length;
                    document.getElementById('kpi-never').textContent = offline.filter((a) => a.minutes_since_seen === null).length;

                    const liveBadge = document.getElementById('live-link-badge');
                    if (liveBadge) liveBadge.textContent = liveCount;

                    const shouldFit = fitToPins || !hasFittedOnce;
                    if (offline.some((a) => a.lat != null && a.lng != null)) {
                        hasFittedOnce = true;
                    }
                    window.renderOfflineAgents(shouldFit);
                    if (followAgentId && map) {
                        const fa = allAgents.find((x) => Number(x.id) === Number(followAgentId));
                        if (fa && fa.lat != null && fa.lng != null) {
                            try { map.panTo([Number(fa.lat), Number(fa.lng)], { animate: true, duration: 0.7 }); } catch {}
                        }
                    }
                    navigatorEngine?.updateTargetIfActive(allAgents);

                    const tsEl = document.getElementById('off-last-updated');
                    if (tsEl) tsEl.textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    return true;
                } catch {
                    return false;
                }
            };

            window.manualRefreshOfflineMap = async function (btn) {
                const el = btn || document.getElementById('btn-fit-offline');
                if (el) { el.disabled = true; el.textContent = '⟳ Syncing...'; }
                const ok = await window.refreshOfflineMap(true);
                if (el) {
                    el.textContent = ok ? '✓ Updated' : '⚠ Retry';
                    setTimeout(() => { el.textContent = '↻ Refresh Map'; el.disabled = false; }, 1500);
                }
            };

            window.getDashboardAgentsList = function () { return allAgents; };

            initMap();
            window.refreshOfflineMap(true);
            setInterval(() => window.refreshOfflineMap(false), 5000);
        })();
    </script>
    @include('partials.phone-recovery-hub-modal')
    @include('partials.war-room-voice-dispatch')
</body>
</html>
