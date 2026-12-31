<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Find Active Agents — Anyi Ga Emeya 2027</title>
    <link rel="icon" type="image/jpeg" href="/images/favicon.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/agent-navigator.js') }}?v=4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background: #040B08;
            color: #F4F4F5;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; }
        .glass-panel {
            background: linear-gradient(180deg, rgba(10, 30, 20, 0.85) 0%, rgba(5, 16, 11, 0.94) 100%);
            border: 1px solid rgba(34, 229, 122, 0.18);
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
            background: rgba(34, 229, 122, 0.2);
            border-color: rgba(34, 229, 122, 0.55);
            color: #22E57A;
        }
        .filter-pill.is-active-amber {
            background: rgba(251, 191, 36, 0.2);
            border-color: rgba(251, 191, 36, 0.55);
            color: #FCD34D;
        }
        .filter-pill.is-active-rose {
            background: rgba(244, 63, 94, 0.25);
            border-color: rgba(244, 63, 94, 0.65);
            color: #FDA4AF;
        }
        #full-agent-map {
            height: 640px;
            min-height: 460px;
            width: 100%;
            border-radius: 18px;
            z-index: 1;
            background: #071911;
        }
        /* Free OpenStreetMap dark tactical styling on tiles ONLY (markers & popups stay crisp!) */
        #full-agent-map.map-mode-dark .leaflet-tile-pane {
            filter: invert(100%) hue-rotate(155deg) brightness(92%) contrast(92%) saturate(85%);
        }
        @media (max-width: 1023px) {
            #full-agent-map { height: 420px; }
        }
        .leaflet-popup-content-wrapper {
            border-radius: 14px;
            background: #071911;
            color: #F4F4F5;
            border: 1px solid rgba(34, 229, 122, 0.35);
        }
        .leaflet-popup-tip { background: #071911; }
    </style>
</head>
<body class="has-admin-sidebar antialiased min-h-screen flex flex-col">
    @include('partials.admin-sidebar')

    <main class="flex-1 w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">
        <!-- Executive Header (Dashboard 1 of 2: LIVE ACTIVE DEVICES) -->
        <header class="glass-panel rounded-3xl p-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[10px] font-black uppercase tracking-widest text-[#22E57A]">
                        <span class="w-2 h-2 rounded-full bg-[#22E57A] animate-pulse"></span>
                        ACTIVE AGENTS • PHONES CURRENTLY ON
                    </span>
                    <span id="gps-last-updated" class="text-[11px] font-semibold text-zinc-400">Updating map...</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    🟢 Find Active Agents
                </h1>
                <p class="text-xs sm:text-sm text-zinc-400">
                    Shows all agents whose phones are currently <strong class="text-emerald-300">ON &amp; sharing their location</strong>, battery level, movement path, and urgent help alerts.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="/admin/offline-agents"
                   class="px-3.5 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 border border-rose-500/50 text-rose-200 text-xs font-extrabold transition flex items-center gap-1.5">
                    <span>📵 Unreachable Agents</span>
                    <span id="offline-link-badge" class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-mono-num">0</span>
                </a>
                <a href="/download/agent-apk"
                   class="px-3.5 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-extrabold transition shadow-lg">
                    📲 Android App
                </a>
                <button type="button" id="btn-signal-sound" onclick="window.toggleMovementSound(this)"
                    class="px-3.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/50 text-cyan-200 text-xs font-extrabold cursor-pointer transition">
                    🔔 Movement Sound ON
                </button>
                <button type="button" id="btn-fit-live" onclick="window.manualRefreshLiveMap(this)"
                    class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 active:scale-95 border border-white/15 text-white text-xs font-extrabold cursor-pointer transition-all">
                    ↻ Refresh Map
                </button>
                <button type="button" onclick="window.clearTrailOverlay()"
                    class="px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-zinc-300 text-xs font-bold cursor-pointer">
                    ✕ Clear Path
                </button>
            </div>
        </header>

        <!-- Live Device KPI Strip -->
        <section class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-[10px] font-black uppercase tracking-wider text-emerald-400">🟢 Active Right Now</div>
                <div id="kpi-online" class="text-3xl font-black font-mono-num text-[#22E57A] mt-1">0</div>
                <div class="text-[10px] text-zinc-400 mt-0.5">Updated in last 5 mins</div>
            </div>
            <div class="rounded-2xl p-4 bg-cyan-950/45 border border-cyan-400/45">
                <div class="text-[10px] font-black uppercase tracking-wider text-cyan-300">📡 Moving Right Now</div>
                <div id="kpi-moving" class="text-3xl font-black font-mono-num text-cyan-300 mt-1">0</div>
                <div class="text-[10px] text-cyan-200/80 mt-0.5">Currently travelling</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-[10px] font-black uppercase tracking-wider text-emerald-200">On Duty</div>
                <div id="kpi-on-shift" class="text-3xl font-black font-mono-num text-white mt-1">0</div>
                <div class="text-[10px] text-zinc-400 mt-0.5">Signed in across LGAs</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-[10px] font-black uppercase tracking-wider text-amber-300">🔋 Low Battery</div>
                <div id="kpi-low-bat" class="text-3xl font-black font-mono-num text-amber-300 mt-1">0</div>
                <div class="text-[10px] text-zinc-400 mt-0.5">Phone ON but ≤20% battery</div>
            </div>
            <div class="rounded-2xl p-4 bg-rose-950/50 border border-rose-500/45">
                <div class="text-[10px] font-black uppercase tracking-wider text-rose-200">🚨 Urgent Help</div>
                <div id="kpi-sos" class="text-3xl font-black font-mono-num text-rose-400 mt-1">0</div>
                <div class="text-[10px] text-rose-200/80 mt-0.5">Emergency help alerts</div>
            </div>
        </section>

        <!-- Live Movement Signal Radar Alert Banner (Flashes whenever any agent is on the move!) -->
        <section id="movement-signal-banner" class="hidden rounded-2xl p-3.5 bg-gradient-to-r from-cyan-950/90 via-[#07262A] to-[#061D17] border-2 border-cyan-400/65 shadow-xl flex flex-col md:flex-row md:items-center md:justify-between gap-3"></section>

        <!-- Race, Filter & Map Layer Bar -->
        <section class="glass-panel rounded-2xl p-3.5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Race:</span>
                <button type="button" data-race="ALL" onclick="window.setMapRace('ALL')" class="filter-pill is-active">🌐 All</button>
                <button type="button" data-race="EBONYI_GOV" onclick="window.setMapRace('EBONYI_GOV')" class="filter-pill">🏛️ Ebonyi Gov</button>
                <button type="button" data-race="OHANIVO_REPS" onclick="window.setMapRace('OHANIVO_REPS')" class="filter-pill">⚡ Ohanivo Reps</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Show:</span>
                <button type="button" data-status="LIVE_ALL" onclick="window.setMapStatus('LIVE_ALL')" class="filter-pill is-active">🟢 All Active Agents</button>
                <button type="button" data-status="MOVING" onclick="window.setMapStatus('MOVING')" class="filter-pill">📡 Moving Now</button>
                <button type="button" data-status="SOS" onclick="window.setMapStatus('SOS')" class="filter-pill">🚨 Urgent Help</button>
                <button type="button" data-status="LOW_BATTERY" onclick="window.setMapStatus('LOW_BATTERY')" class="filter-pill">🔋 Low Battery</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400">Map:</span>
                <button type="button" data-mapmode="street" onclick="window.setMapMode('street')" class="filter-pill is-active">🗺️ Street</button>
                <button type="button" data-mapmode="dark" onclick="window.setMapMode('dark')" class="filter-pill">🌙 Dark</button>
                <button type="button" data-mapmode="satellite" onclick="window.setMapMode('satellite')" class="filter-pill">🛰️ Satellite</button>
                <input id="agent-search-input" type="search" oninput="window.renderFilteredAgents(false)"
                    placeholder="Search live agent, LGA, PU..."
                    class="w-48 px-3 py-1.5 rounded-xl bg-black/45 border border-white/15 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
            </div>
        </section>

        <!-- Direct Single-Agent Pinpoint Spotlight (Shown when clicking "Track Agent" from dashboard) -->
        <section id="direct-agent-spotlight" class="hidden rounded-3xl p-4 sm:p-5 bg-gradient-to-r from-[#072617] via-[#061B12] to-[#0B1218] border-2 border-[#22E57A]/60 shadow-2xl space-y-3"></section>

        <!-- Main Live Map + Active Devices Roster -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <div class="xl:col-span-8 glass-panel rounded-3xl p-3 space-y-2.5">
                <div id="nav-guidance-panel" class="hidden rounded-2xl p-3.5 bg-gradient-to-r from-[#071D2A] via-[#07261A] to-[#081520] border border-sky-400/50 shadow-xl"></div>
                <div id="trail-banner" class="hidden px-3.5 py-2 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/35 flex items-center justify-between gap-2 text-xs">
                    <span id="trail-banner-text" class="font-bold text-[#22E57A]">Showing breadcrumb trail...</span>
                    <button type="button" onclick="window.clearTrailOverlay()" class="px-2 py-0.5 rounded-lg bg-black/40 text-white text-[11px] font-bold cursor-pointer">✕ Close Trail</button>
                </div>
                <div id="full-agent-map"></div>
                <div class="flex items-center justify-between flex-wrap gap-2 px-1 text-[11px] text-zinc-400">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500 mr-1"></span>Live Panic SOS</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-cyan-400 mr-1 animate-pulse"></span>📡 Moving Agent (Directional Signal)</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-[#22E57A] mr-1"></span>Online Stationary</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-400 mr-1"></span>Low Battery (≤20%)</span>
                    </div>
                    <span>Live Radar Signal + Auto-Follow • Refresh 5s</span>
                </div>
            </div>

            <div class="xl:col-span-4 glass-panel rounded-3xl p-4 flex flex-col max-h-[705px]">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10 shrink-0">
                    <div>
                        <h2 class="text-sm font-black text-white">🟢 Active Agents List</h2>
                        <div id="roster-count-sub" class="text-[11px] text-zinc-400">Loading active agents...</div>
                    </div>
                    <a href="/admin/war-room" class="px-2.5 py-1.5 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/35 text-[11px] font-extrabold text-[#22E57A]">
                        + Manage Agents
                    </a>
                </div>
                <div id="full-agent-roster" class="flex-1 overflow-y-auto pt-3 space-y-2.5 pr-1">
                    <div class="text-center py-10 text-xs text-zinc-400">Loading live active devices...</div>
                </div>
            </div>
        </section>
    </main>

    <!-- In-Dashboard High-Res Satellite & Street Pinpoint Inspector Modal (Zero External Redirects!) -->
    <div id="in-dash-pin-modal" onclick="if (event.target === this) window.closePinInspector();"
        class="fixed inset-0 z-[120] hidden items-center justify-center p-3 sm:p-6 bg-black/85 backdrop-blur-md">
        <div class="w-full max-w-4xl rounded-3xl bg-[#05140D] border border-[#22E57A]/45 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="px-5 py-4 border-b border-white/10 bg-[#072115] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 border border-[#22E57A]/45 text-[10px] font-black uppercase tracking-widest text-[#22E57A]">🛰️ CLOSE-UP STREET &amp; ROOF VIEW</span>
                        <span id="pin-modal-status" class="text-[11px] font-extrabold text-emerald-300"></span>
                    </div>
                    <h3 id="pin-modal-title" class="text-base sm:text-lg font-black text-white truncate mt-0.5">Agent Location</h3>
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
                    <span id="pin-modal-coords" class="font-mono-num text-[11px] text-[#22E57A] font-bold"></span>
                    <button type="button" id="pin-modal-copy-btn" onclick="window.copyPinCoords(this)"
                        class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold cursor-pointer">📋 Copy Location</button>
                </div>
            </div>

            <div class="relative flex-1 min-h-[380px] sm:min-h-[470px] bg-black">
                <iframe id="pin-modal-iframe" title="In-Dashboard Live Satellite & Street View"
                    class="w-full h-full min-h-[380px] sm:min-h-[470px] border-0"
                    loading="lazy" referrerpolicy="no-referrer"></iframe>
            </div>

            <div id="pin-modal-footer" class="px-5 py-3 border-t border-white/10 bg-[#040E09] flex items-center justify-between flex-wrap gap-2 text-xs text-zinc-300"></div>
        </div>
    </div>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const URL_PARAMS = new URLSearchParams(window.location.search);
            let focusedAgentId = URL_PARAMS.get('agent') ? Number(URL_PARAMS.get('agent')) : null;
            let focusedAgentBootstrapped = false;
            let currentRace = 'ALL';
            let currentStatus = 'LIVE_ALL';
            let currentMapMode = 'street';
            let allAgents = [];
            let map = null;
            let activeTileLayer = null;
            let markersLayer = null;
            let trailLayer = null;
            let hasFittedOnce = false;
            let navigatorEngine = null;
            let followAgentId = null;
            let movementSoundEnabled = true;
            let prevCoordsByAgent = new Map();
            let prevMovingIds = new Set();
            let lastChimeByAgent = new Map();
            let hasBootstrappedPolls = false;

            window.toggleMovementSound = function (btn) {
                movementSoundEnabled = !movementSoundEnabled;
                if (btn) {
                    btn.textContent = movementSoundEnabled ? '🔔 Movement Sound ON' : '🔕 Movement Sound OFF';
                    btn.className = movementSoundEnabled
                        ? 'px-3.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/50 text-cyan-200 text-xs font-extrabold cursor-pointer transition'
                        : 'px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-zinc-300 text-xs font-bold cursor-pointer transition';
                }
                if (movementSoundEnabled && window.playMovementSonarChime) {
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
                window.renderFilteredAgents(false);
            };

            function triggerMovementSignalBanner(movingList, newlyMovedAgent) {
                const banner = document.getElementById('movement-signal-banner');
                if (!banner) return;
                if (!movingList.length) {
                    banner.classList.add('hidden');
                    return;
                }
                const lead = newlyMovedAgent || movingList[0];
                const modeTxt = lead.movement_mode === 'MOVING_VEHICLE' ? '🚗 Vehicle/Bike' : '🚶 On Foot';
                const speedTxt = lead.speed_kmh > 0 ? `${lead.speed_kmh} km/h` : 'Moving';
                const dirTxt = lead.heading_cardinal ? `heading ${lead.heading_cardinal}` : '';
                const others = movingList.length > 1 ? ` (+${movingList.length - 1} more moving)` : '';

                banner.classList.remove('hidden');
                banner.innerHTML = `
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-2xl bg-cyan-400/20 border border-cyan-300/60 flex items-center justify-center text-lg shrink-0 animate-pulse">📡</span>
                        <div class="min-w-0">
                            <div class="text-[10px] font-black uppercase tracking-widest text-cyan-300">AGENT IS MOVING RIGHT NOW${esc(others)}</div>
                            <div class="text-sm font-black text-white truncate">
                                ${esc(lead.name)} <span class="font-mono-num text-xs text-cyan-200">(${esc(lead.agent_code)})</span> IS ON THE MOVE!
                            </div>
                            <div class="text-[11px] text-cyan-100/90 truncate">
                                ${modeTxt} • <strong>${esc(speedTxt)}</strong> ${esc(dirTxt)} • 📍 ${esc(lead.assigned_lga || 'Ebonyi')}${lead.assigned_ward ? ' • ' + esc(lead.assigned_ward) : ''}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 flex-wrap">
                        <button type="button" onclick="window.toggleFollowAgent(${lead.id})"
                            class="px-3 py-2 rounded-xl ${Number(followAgentId) === Number(lead.id) ? 'bg-[#22E57A] text-[#04120B]' : 'bg-cyan-400 hover:bg-cyan-300 text-[#04120B]'} text-xs font-black cursor-pointer">
                            ${Number(followAgentId) === Number(lead.id) ? '🎯 Following' : '🎯 Follow on Map'}
                        </button>
                        <button type="button" onclick="window.navigateToAgent(${lead.id})"
                            class="px-3 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-xs font-black cursor-pointer">
                            🧭 Get Directions
                        </button>
                    </div>
                `;

                if (movementSoundEnabled && newlyMovedAgent && window.playMovementSonarChime) {
                    const now = Date.now();
                    const prevT = lastChimeByAgent.get(Number(newlyMovedAgent.id)) || 0;
                    if (now - prevT > 20000) {
                        lastChimeByAgent.set(Number(newlyMovedAgent.id), now);
                        window.playMovementSonarChime(Boolean(newlyMovedAgent.sos_active));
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
                        accentHex: '#38BDF8',
                        onTargetMoved: (movedAgent) => {
                            const movingNow = allAgents.filter((x) => isLiveDevice(x) && x.is_moving);
                            triggerMovementSignalBanner(movingNow.length ? movingNow : [movedAgent], movedAgent);
                        },
                    });
                }
                navigatorEngine?.navigateTo({
                    id: a.id,
                    name: a.name,
                    code: a.agent_code,
                    lat: a.lat,
                    lng: a.lng,
                    isOnline: isLiveDevice(a),
                    isMoving: Boolean(a.is_moving),
                    speedKmh: a.speed_kmh || 0,
                    headingCardinal: a.heading_cardinal || '',
                });
            };
            let inspectorLat = null;
            let inspectorLng = null;
            let inspectorLayer = 'h';

            window.openPinInspector = function (agentId) {
                const a = allAgents.find((x) => Number(x.id) === Number(agentId));
                if (!a || a.lat == null || a.lng == null) return;
                const lat = Number(a.lat);
                const lng = Number(a.lng);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

                inspectorLat = lat;
                inspectorLng = lng;
                inspectorLayer = 'h';

                const online = isLiveDevice(a);
                document.getElementById('pin-modal-title').textContent = `${a.name} (${a.agent_code})`;
                document.getElementById('pin-modal-status').textContent = online
                    ? `🟢 LIVE ONLINE • ${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}% • Seen ${a.last_seen_ago}`
                    : `📵 OFFLINE / LAST PIN • 🔋 ${a.battery_pct ?? '--'}% • Seen ${a.last_seen_ago}`;
                document.getElementById('pin-modal-coords').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                document.getElementById('pin-modal-address').textContent = `📍 ${a.assigned_lga || 'Ebonyi'}${a.assigned_ward ? ' • ' + a.assigned_ward : ''}${a.assigned_polling_unit ? ' • ' + a.assigned_polling_unit : ''} — Resolving exact street...`;

                const footer = document.getElementById('pin-modal-footer');
                if (footer) {
                    footer.innerHTML = `
                        <div class="text-[11px] text-zinc-300">
                            Assigned Post: <strong class="text-white">${esc(a.assigned_lga || 'Ebonyi')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}${a.assigned_polling_unit ? ' • ' + esc(a.assigned_polling_unit) : ''}</strong>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" onclick="window.closePinInspector(); window.navigateToAgent(${a.id});"
                                class="px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[11px] font-black cursor-pointer">🧭 Navigate Arrow</button>
                            <button type="button" onclick="window.closePinInspector(); window.setMapMode('satellite'); window.focusAgentAndTrail(${a.id}, ${lat}, ${lng});"
                                class="px-3 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-[11px] font-black cursor-pointer">🗺️ Show Trail on Main Map</button>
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

                // Resolve exact street/town name inside dashboard (zero redirect!)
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
                inspectorLayer = layerCode;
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
                const mapEl = document.getElementById('full-agent-map');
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
                map = L.map('full-agent-map', { zoomControl: true }).setView([6.2649, 8.0137], 10);
                applyTileLayer(currentMapMode);
                markersLayer = L.layerGroup().addTo(map);
                trailLayer = L.layerGroup().addTo(map);
            }

            window.setMapMode = function (mode) {
                currentMapMode = mode;
                document.querySelectorAll('[data-mapmode]').forEach((btn) => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-mapmode') === mode);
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
                window.refreshLiveAgentMap(true);
            };

            window.setMapStatus = function (st) {
                currentStatus = st;
                document.querySelectorAll('[data-status]').forEach((btn) => {
                    btn.classList.remove('is-active', 'is-active-rose', 'is-active-amber');
                    if (btn.getAttribute('data-status') === st) {
                        if (st === 'SOS') btn.classList.add('is-active-rose');
                        else if (st === 'LOW_BATTERY') btn.classList.add('is-active-amber');
                        else btn.classList.add('is-active');
                    }
                });
                window.renderFilteredAgents(true);
            };

            window.clearTrailOverlay = function () {
                if (trailLayer) trailLayer.clearLayers();
                document.getElementById('trail-banner')?.classList.add('hidden');
            };

            window.focusAgentAndTrail = async function (agentId, lat, lng) {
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
                        bannerTxt.textContent = `🛰️ Live Trail: ${d.agent?.name || 'Agent'} (${d.agent?.agent_code || ''}) — ${pings.length} GPS point(s)`;
                    }
                    if (!pings.length) return;
                    const coords = pings.map((p) => [p.lat, p.lng]);
                    L.polyline(coords, { color: '#22E57A', weight: 3.5, opacity: 0.95, dashArray: '7 5' }).addTo(trailLayer);
                    pings.forEach((p, idx) => {
                        L.circleMarker([p.lat, p.lng], {
                            radius: idx === pings.length - 1 ? 7 : 4,
                            color: p.is_sos ? '#F43F5E' : '#22E57A',
                            fillColor: p.is_sos ? '#F43F5E' : '#22E57A',
                            fillOpacity: 0.9,
                        }).bindPopup(
                            `<div style="font-size:12px;"><strong>${esc(d.agent?.name)}</strong><br>${esc(p.time)} • 🔋 ${p.battery_pct ?? '--'}% • ${esc(p.source)}</div>`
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
                    if (res.ok) window.refreshLiveAgentMap(false);
                } catch {}
            };

            function isLiveDevice(a) {
                return Boolean(a.is_online) || (Boolean(a.sos_active) && a.minutes_since_seen !== null && a.minutes_since_seen <= 30);
            }

            window.clearFocusedAgent = function () {
                focusedAgentId = null;
                focusedAgentBootstrapped = false;
                document.getElementById('direct-agent-spotlight')?.classList.add('hidden');
                window.clearTrailOverlay();
                const u = new URL(window.location.href);
                u.searchParams.delete('agent');
                window.history.replaceState({}, '', u.toString());
                window.renderFilteredAgents(true);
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

            function renderDirectAgentSpotlight(agent) {
                const box = document.getElementById('direct-agent-spotlight');
                if (!box) return;
                if (!focusedAgentId) {
                    box.classList.add('hidden');
                    return;
                }
                if (!agent) {
                    box.classList.remove('hidden');
                    box.innerHTML = `<div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="text-xs text-rose-200 font-bold">⚠️ Registered agent #${focusedAgentId} was not found or is suspended.</div>
                        <button type="button" onclick="window.clearFocusedAgent()" class="px-3 py-1.5 rounded-xl bg-white/10 text-white text-xs font-bold cursor-pointer">Show All Agents</button>
                    </div>`;
                    return;
                }

                const online = isLiveDevice(agent);
                const hasCoords = agent.lat != null && agent.lng != null;
                const cleanDigits = String(agent.phone || '').replace(/\D+/g, '');
                const intl = cleanDigits.startsWith('0') && cleanDigits.length === 11 ? '234' + cleanDigits.slice(1) : cleanDigits;
                const waSetupMsg = encodeURIComponent(`Hi ${agent.name} (${agent.agent_code}), please install the Anyichuks Agent App at ${window.location.origin}/download/agent-apk, sign in with your Phone & 6-Digit PIN, tap "Clock In GPS" and allow location "All the time" so the War Room can track your safety.`);
                const smsCheckMsg = encodeURIComponent(`WAR ROOM CHECK-IN (${agent.agent_code}): Please confirm your Polling Unit status or plug in power bank.`);

                const stateBadge = agent.sos_active
                    ? '<span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black animate-pulse">🚨 ACTIVE PANIC SOS</span>'
                    : (online
                        ? '<span class="px-2.5 py-1 rounded-full bg-[#22E57A]/20 border border-[#22E57A]/50 text-[#22E57A] text-[10px] font-black">🟢 PHONE ON — LIVE TRACKING</span>'
                        : (agent.likely_dead_battery
                            ? '<span class="px-2.5 py-1 rounded-full bg-amber-500/25 border border-amber-400/50 text-amber-200 text-[10px] font-black">🪫 PHONE LIKELY DEAD — LAST KNOWN PIN</span>'
                            : '<span class="px-2.5 py-1 rounded-full bg-rose-500/25 border border-rose-500/50 text-rose-200 text-[10px] font-black">📵 PHONE OFFLINE / DARK — LAST KNOWN PIN</span>'));

                box.classList.remove('hidden');
                box.innerHTML = `
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[10px] font-black uppercase tracking-widest text-[#22E57A]">🎯 DIRECT AGENT PINPOINT</span>
                                ${stateBadge}
                            </div>
                            <div class="text-lg sm:text-xl font-black text-white">
                                ${esc(agent.name)} <span class="text-xs font-mono-num text-emerald-300 font-bold">(${esc(agent.agent_code)})</span>
                            </div>
                            <div class="text-xs text-zinc-300 flex items-center gap-3 flex-wrap">
                                <span>📍 ${esc(agent.assigned_lga || 'Ebonyi')}${agent.assigned_ward ? ' • ' + esc(agent.assigned_ward) : ''}${agent.assigned_polling_unit ? ' • ' + esc(agent.assigned_polling_unit) : ''}</span>
                                <span class="font-mono-num">${agent.is_charging ? '⚡' : '🔋'} ${agent.battery_pct ?? '--'}%</span>
                                <span>Last seen: <strong class="text-white">${esc(agent.last_seen_ago)}</strong></span>
                                ${hasCoords ? `<span class="font-mono-num text-[#22E57A]">GPS: ${Number(agent.lat).toFixed(5)}, ${Number(agent.lng).toFixed(5)}</span>` : '<span class="text-amber-300 font-bold">No GPS ping recorded yet</span>'}
                            </div>
                            ${agent.recovery_email ? `<div class="mt-1 inline-flex items-center gap-2 px-2.5 py-1 rounded-xl bg-sky-500/15 border border-sky-400/40 text-[11px] text-sky-200 font-bold">
                                <span>${agent.device_platform === 'IOS' ? '🍎 Apple Find My ID:' : '🤖 Google Find Hub Email:'}</span>
                                <span class="font-mono-num text-white">${esc(agent.recovery_email)}</span>
                                <button type="button" data-email="${esc(agent.recovery_email)}" onclick="window.copyRecoveryEmail(this.dataset.email, this)" class="px-2 py-0.5 rounded-lg bg-sky-500/30 hover:bg-sky-500/45 text-white text-[10px] font-black cursor-pointer">📋 Copy</button>
                            </div>` : ''}
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" onclick="window.openSosReplyHub(${agent.id})" class="px-3 py-2 rounded-xl ${agent.sos_active ? 'bg-rose-600 hover:bg-rose-500 text-white animate-pulse' : 'bg-white/10 hover:bg-white/20 text-white'} text-xs font-black cursor-pointer">${agent.sos_active ? '⚡ Reply SOS' : '💬 Dispatch'}</button>
                            <button type="button" onclick="window.wrStartInAppCall(${agent.id})" class="px-3 py-2 rounded-xl bg-cyan-500/25 hover:bg-cyan-500/40 border border-cyan-400/50 text-cyan-100 text-xs font-black cursor-pointer">🎙️ In-App Call</button>
                            ${hasCoords ? `<button type="button" onclick="window.focusAgentAndTrail(${agent.id}, ${agent.lat}, ${agent.lng})" class="px-3 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">🎯 Zoom Pin &amp; Trail</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.navigateToAgent(${agent.id})" class="px-3 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-xs font-black cursor-pointer">🧭 Navigate Arrow</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.openPinInspector(${agent.id})" class="px-3 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-xs font-extrabold cursor-pointer">🛰️ Satellite Roof View</button>` : ''}
                            ${!online ? `<button type="button" onclick="window.openPhoneRecoveryHub('GOOGLE_FIND_PHONE', ${agent.id})" class="px-3 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-100 text-xs font-bold cursor-pointer">🤖 Google Find Phone (Android)</button>` : ''}
                            ${!online ? `<button type="button" onclick="window.openPhoneRecoveryHub('APPLE_FIND_MY', ${agent.id})" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold cursor-pointer">🍎 Apple Find My (iPhone)</button>` : ''}
                            ${agent.phone ? `<a href="tel:${esc(agent.phone)}" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold">📞 Call</a>` : ''}
                            ${agent.phone ? `<a href="sms:${esc(agent.phone)}?&body=${smsCheckMsg}" class="px-3 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 text-amber-200 text-xs font-bold">📩 2G SMS</a>` : ''}
                            ${!hasCoords && intl.length >= 10 ? `<a href="https://wa.me/${intl}?text=${waSetupMsg}" target="_blank" rel="noopener" class="px-3 py-2 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/50 text-[#22E57A] text-xs font-extrabold">📲 Send App Setup via WA</a>` : ''}
                            <button type="button" onclick="window.clearFocusedAgent()" class="px-3 py-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/15 text-zinc-300 text-xs font-bold cursor-pointer">✕ All Agents</button>
                        </div>
                    </div>
                `;
            }

            window.renderFilteredAgents = function (fitToPins = false) {
                initMap();
                const focusedAgent = focusedAgentId ? allAgents.find((x) => Number(x.id) === focusedAgentId) : null;
                renderDirectAgentSpotlight(focusedAgent);

                const q = (document.getElementById('agent-search-input')?.value || '').trim().toLowerCase();
                const liveOnly = allAgents.filter(isLiveDevice);

                const filtered = liveOnly.filter((a) => {
                    if (currentStatus === 'MOVING' && !a.is_moving) return false;
                    if (currentStatus === 'SOS' && !a.sos_active) return false;
                    if (currentStatus === 'LOW_BATTERY' && !(a.battery_pct != null && a.battery_pct <= 20)) return false;
                    if (q) {
                        const hay = `${a.name} ${a.agent_code} ${a.phone} ${a.assigned_lga || ''} ${a.assigned_ward || ''} ${a.assigned_polling_unit || ''}`.toLowerCase();
                        if (!hay.includes(q)) return false;
                    }
                    return true;
                });

                // Always include directly tracked agent on the map even if their phone is currently offline/dead!
                const mapList = [...filtered];
                if (focusedAgent && !mapList.some((x) => Number(x.id) === Number(focusedAgent.id))) {
                    mapList.unshift(focusedAgent);
                }

                const countSub = document.getElementById('roster-count-sub');
                if (countSub) {
                    countSub.textContent = `${filtered.length} active online device(s) reporting live`;
                }

                if (markersLayer) markersLayer.clearLayers();
                const boundsPts = [];
                let focusedMarker = null;

                mapList.forEach((a) => {
                    if (a.lat == null || a.lng == null || !markersLayer) return;
                    const isFocused = (focusedAgentId && Number(a.id) === focusedAgentId) || (followAgentId && Number(a.id) === followAgentId);
                    boundsPts.push([a.lat, a.lng]);
                    const online = isLiveDevice(a);
                    const isMoving = Boolean(a.is_moving) && online;

                    // Draw glowing live motion tail behind moving agents automatically!
                    if (isMoving && Array.isArray(a.recent_path) && a.recent_path.length > 1) {
                        L.polyline(a.recent_path, {
                            color: '#38BDF8',
                            weight: 4,
                            opacity: 0.85,
                            dashArray: '6 8',
                        }).addTo(markersLayer);
                    }

                    let marker;
                    if (isMoving && window.createMovingAgentIcon) {
                        marker = L.marker([a.lat, a.lng], {
                            icon: window.createMovingAgentIcon({
                                headingDeg: a.heading_deg || 0,
                                isMoving: true,
                                isFocused,
                                isSos: Boolean(a.sos_active),
                            }),
                        }).addTo(markersLayer);
                    } else {
                        const color = a.sos_active
                            ? '#F43F5E'
                            : (!online
                                ? (a.likely_dead_battery ? '#FBBF24' : '#FB7185')
                                : (a.battery_pct != null && a.battery_pct <= 20 ? '#FBBF24' : '#22E57A'));

                        marker = L.circleMarker([a.lat, a.lng], {
                            radius: (a.sos_active || isFocused) ? 13 : 9,
                            color: '#FFFFFF',
                            weight: isFocused ? 3.5 : 2.5,
                            fillColor: color,
                            fillOpacity: 0.96,
                        }).addTo(markersLayer);
                    }

                    const moveLine = isMoving
                        ? `<div style="margin-top:4px;padding:4px 6px;border-radius:7px;background:rgba(56,189,248,0.2);border:1px solid rgba(56,189,248,0.5);color:#7DD3FC;font-weight:800;font-size:10px;">📡 ON THE MOVE • ${a.speed_kmh > 0 ? a.speed_kmh + ' km/h ' : ''}${esc(a.heading_cardinal || '')} (${a.movement_mode === 'MOVING_VEHICLE' ? 'Vehicle/Bike' : 'On Foot'})</div>`
                        : '';

                    marker.bindPopup(`
                        <div style="min-width:220px;font-family:Inter,sans-serif;">
                            <div style="font-weight:900;font-size:13px;color:#fff;">${esc(a.name)}</div>
                            <div style="font-size:11px;color:${online ? '#22E57A' : '#FDA4AF'};font-weight:800;">${esc(a.agent_code)} • ${online ? (isMoving ? '📡 LIVE MOVING' : '🟢 LIVE') : '📵 OFFLINE / LAST PIN'}</div>
                            ${moveLine}
                            <div style="font-size:11px;color:#D4D4D8;margin-top:4px;">📍 ${esc(a.assigned_lga || 'Ebonyi')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}${a.assigned_polling_unit ? '<br>' + esc(a.assigned_polling_unit) : ''}</div>
                            <div style="font-size:11px;color:#E4E4E7;margin-top:4px;">${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}% • Seen ${esc(a.last_seen_ago)}</div>
                            <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" onclick="window.navigateToAgent(${a.id})" style="padding:5px 9px;border-radius:8px;background:#38BDF8;color:#04120B;font-weight:900;font-size:11px;border:none;cursor:pointer;">🧭 Navigate Arrow</button>
                                <button type="button" onclick="window.toggleFollowAgent(${a.id})" style="padding:5px 9px;border-radius:8px;background:#22D3EE;color:#04120B;font-weight:900;font-size:11px;border:none;cursor:pointer;">${Number(followAgentId) === Number(a.id) ? '🎯 Following' : '🎯 Follow'}</button>
                                <button type="button" onclick="window.openPinInspector(${a.id})" style="padding:5px 9px;border-radius:8px;background:#22E57A;color:#04120B;font-weight:900;font-size:11px;border:none;cursor:pointer;">🛰️ Roof View</button>
                                <button type="button" onclick="window.focusAgentAndTrail(${a.id}, ${a.lat}, ${a.lng})" style="padding:5px 9px;border-radius:8px;background:rgba(255,255,255,0.14);color:#fff;font-weight:800;font-size:11px;border:none;cursor:pointer;">🗺️ Trail</button>
                            </div>
                            ${a.sos_active ? `<div style="margin-top:6px;padding:6px;border-radius:8px;background:rgba(244,63,94,0.25);border:1px solid rgba(244,63,94,0.6);color:#FECDD3;font-weight:800;font-size:11px;">🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')}</div>` : ''}
                        </div>
                    `);
                    if (isFocused) focusedMarker = marker;
                });

                if (focusedAgent && focusedAgent.lat != null && focusedAgent.lng != null && !focusedAgentBootstrapped) {
                    focusedAgentBootstrapped = true;
                    window.focusAgentAndTrail(focusedAgent.id, focusedAgent.lat, focusedAgent.lng);
                    if (focusedMarker) focusedMarker.openPopup();
                } else if (fitToPins && map && boundsPts.length > 0 && !focusedAgentId) {
                    map.fitBounds(L.latLngBounds(boundsPts).pad(0.25), { maxZoom: 14 });
                }

                const rosterEl = document.getElementById('full-agent-roster');
                if (!rosterEl) return;
                if (!filtered.length) {
                    const offlineCount = allAgents.length - liveOnly.length;
                    rosterEl.innerHTML = `<div class="text-center py-10 px-3 space-y-2 text-xs text-zinc-400">
                        <div class="text-lg">🟢</div>
                        <div class="font-bold text-white">No phones actively pinging live right now</div>
                        <div>Once field agents open the Android APK or /agent-portal and tap <strong class="text-[#22E57A]">Clock In GPS</strong>, their live moving pins appear here automatically.</div>
                        ${offlineCount > 0 ? `<div class="pt-2"><a href="/admin/offline-agents" class="inline-block px-3 py-1.5 rounded-xl bg-rose-500/20 border border-rose-500/45 text-rose-200 font-extrabold">View ${offlineCount} Offline / Unreachable Agent(s) →</a></div>` : ''}
                    </div>`;
                    return;
                }

                rosterEl.innerHTML = filtered.map((a) => {
                    const pillCls = a.sos_active
                        ? 'bg-rose-600 text-white animate-pulse'
                        : (a.is_moving
                            ? 'bg-cyan-400/25 border border-cyan-300/60 text-cyan-200 animate-pulse'
                            : (a.battery_pct != null && a.battery_pct <= 20
                                ? 'bg-amber-400/20 text-amber-200'
                                : 'bg-[#22E57A]/20 text-[#22E57A]'));
                    const badgeLabel = a.sos_active
                        ? '🚨 SOS'
                        : (a.is_moving
                            ? `📡 MOVING${a.speed_kmh > 0 ? ' ' + a.speed_kmh + 'km/h' : ''}`
                            : '🟢 LIVE');
                    const hasCoords = a.lat != null && a.lng != null;
                    const isFollowingThis = Number(followAgentId) === Number(a.id);
                    const cleanDigits = String(a.phone || '').replace(/\D+/g, '');
                    const intl = cleanDigits.startsWith('0') && cleanDigits.length === 11 ? '234' + cleanDigits.slice(1) : cleanDigits;
                    const gpsPromptWa = encodeURIComponent(`Hello ${a.name}, your Anyichuks phone is online (${a.battery_pct ?? '--'}%) but GPS location is not turned on yet. Please open https://anyigaemeya.org/agent-portal and tap "Clock In & Start GPS" (and Allow Location) so your live pin shows on the map.`);

                    return `<div class="p-3 rounded-2xl border ${a.sos_active ? 'border-rose-500 bg-rose-950/40' : (a.is_moving ? 'border-cyan-400/60 bg-cyan-950/25' : (!hasCoords ? 'border-amber-400/40 bg-amber-950/15' : 'border-white/10 bg-white/[0.03]'))} space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-white truncate">${esc(a.name)}</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black shrink-0 ${pillCls}">${badgeLabel}</span>
                        </div>
                        <div class="text-[10px] text-zinc-300 flex items-center justify-between gap-2">
                            <span class="truncate">📍 ${esc(a.assigned_lga || 'Unassigned')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</span>
                            <span class="font-mono-num shrink-0 ${a.battery_pct !== null && a.battery_pct <= 20 ? 'text-amber-300 font-black' : 'text-emerald-300'}">${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}%</span>
                        </div>
                        ${a.is_moving ? `<div class="text-[10px] text-cyan-200 font-bold">📡 Moving ${esc(a.heading_cardinal || '')} (${a.movement_mode === 'MOVING_VEHICLE' ? 'Vehicle/Bike' : 'On Foot'}) • ${a.moved_meters || 0}m shift</div>` : ''}
                        ${!hasCoords ? `<div class="p-1.5 rounded-lg bg-amber-500/15 border border-amber-400/35 text-[10px] font-bold text-amber-200">⚠️ Phone online, waiting for GPS permission (agent has not tapped "Clock In &amp; Start GPS" yet).</div>` : ''}
                        ${a.assigned_polling_unit ? `<div class="text-[10px] text-zinc-400 truncate">🗳️ ${esc(a.assigned_polling_unit)}</div>` : ''}
                        <div class="text-[10px] text-zinc-400">Live ping: ${esc(a.last_seen_ago)} • Check-in: ${esc(a.last_checkin_ago)}</div>
                        ${a.sos_active ? `<div class="p-2 rounded-lg bg-rose-600/25 border border-rose-500/45 text-[10px] font-bold text-rose-100 space-y-1">
                            <div>🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')} (${esc(a.sos_ago || 'now')})</div>
                            ${a.latest_sos_reply ? `<div class="text-[10px] text-emerald-200 font-semibold">↳ Reply: ${esc(a.latest_sos_reply)} ${a.sos_reply_acked ? '✓ Read' : '⏳ Sent'}</div>` : ''}
                        </div>` : ''}
                        <div class="flex items-center gap-1.5 flex-wrap pt-1">
                            ${a.sos_active ? `<button type="button" onclick="window.openSosReplyHub(${a.id})" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-[10px] font-black cursor-pointer animate-pulse">⚡ Reply SOS</button>` : `<button type="button" onclick="window.openSosReplyHub(${a.id})" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-zinc-100 text-[10px] font-bold cursor-pointer">💬 Dispatch</button>`}
                            <button type="button" onclick="window.wrStartInAppCall(${a.id})" class="px-2.5 py-1 rounded-lg bg-cyan-500/25 hover:bg-cyan-500/40 border border-cyan-400/45 text-cyan-100 text-[10px] font-black cursor-pointer">🎙️ In-App Call</button>
                            ${hasCoords ? `<button type="button" onclick="window.navigateToAgent(${a.id})" class="px-2.5 py-1 rounded-lg bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[10px] font-black cursor-pointer">🧭 Navigate</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.toggleFollowAgent(${a.id})" class="px-2.5 py-1 rounded-lg ${isFollowingThis ? 'bg-[#22E57A] text-[#04120B]' : 'bg-cyan-500/25 hover:bg-cyan-500/40 text-cyan-200'} text-[10px] font-black cursor-pointer">${isFollowingThis ? '🎯 Following' : '🎯 Follow'}</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.focusAgentAndTrail(${a.id}, ${a.lat}, ${a.lng})" class="px-2 py-1 rounded-lg bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[#22E57A] text-[10px] font-extrabold cursor-pointer">🗺️ Trail</button>` : ''}
                            ${hasCoords ? `<button type="button" onclick="window.openPinInspector(${a.id})" class="px-2 py-1 rounded-lg bg-sky-500/20 hover:bg-sky-500/35 text-sky-200 text-[10px] font-extrabold cursor-pointer">🛰️ Roof</button>` : ''}
                            ${!hasCoords ? `<button type="button" onclick="window.openPhoneRecoveryHub('${a.device_platform === 'IOS' ? 'APPLE_FIND_MY' : 'GOOGLE_FIND_PHONE'}', ${a.id})" class="px-2.5 py-1 rounded-lg bg-sky-500 hover:bg-sky-400 text-[#04120B] text-[10px] font-black cursor-pointer">📍 Find / Pin Phone</button>` : ''}
                            ${!hasCoords && intl.length >= 10 ? `<a href="https://wa.me/${intl}?text=${gpsPromptWa}" target="_blank" rel="noopener" class="px-2 py-1 rounded-lg bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/40 text-amber-200 text-[10px] font-extrabold">📲 Request GPS</a>` : ''}
                            ${a.phone ? `<a href="tel:${esc(a.phone)}" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold">📞 Call</a>` : ''}
                            ${intl.length >= 10 ? `<a href="https://wa.me/${intl}" target="_blank" rel="noopener" class="px-2 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/35 text-emerald-200 text-[10px] font-bold">💬 WA</a>` : ''}
                            ${a.sos_active ? `<button type="button" onclick="window.clearAgentSosAlert(${a.id})" class="ml-auto px-2 py-1 rounded-lg bg-rose-500 text-white text-[10px] font-extrabold cursor-pointer">✓ Clear SOS</button>` : ''}
                        </div>
                    </div>`;
                }).join('');
            };

            window.refreshLiveAgentMap = async function (fitToPins = false) {
                try {
                    if (map && fitToPins) { try { map.invalidateSize(); } catch {} }
                    const res = await fetch(`/api/admin/agents/live-map?race=${encodeURIComponent(currentRace)}&_t=${Date.now()}`, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403 || res.status === 401) {
                        window.location.href = '/war-room-login?next=' + encodeURIComponent('/admin/agent-gps-map');
                        return false;
                    }
                    const d = await res.json();
                    if (!d.success) return false;

                    allAgents = d.agents || [];
                    const liveDevices = allAgents.filter(isLiveDevice);
                    const offlineCount = allAgents.length - liveDevices.length;

                    // Detect live poll-to-poll movement deltas (>= 15m) in addition to backend movement telemetry!
                    let newlyMovedAgent = null;
                    liveDevices.forEach((a) => {
                        if (a.lat == null || a.lng == null) return;
                        const lat = Number(a.lat), lng = Number(a.lng);
                        const prev = prevCoordsByAgent.get(Number(a.id));
                        if (prev && window.agentNavMath) {
                            const delta = window.agentNavMath.haversineMeters(prev.lat, prev.lng, lat, lng);
                            if (delta >= 15 && delta <= 25000) {
                                a.is_moving = true;
                                a.moved_meters = Math.max(a.moved_meters || 0, Math.round(delta));
                                a.heading_deg = Math.round(window.agentNavMath.bearingDeg(prev.lat, prev.lng, lat, lng));
                                a.heading_cardinal = window.agentNavMath.cardinalFromDeg(a.heading_deg);
                                newlyMovedAgent = newlyMovedAgent || a;
                            }
                        }
                        prevCoordsByAgent.set(Number(a.id), { lat, lng });
                    });

                    const movingDevices = liveDevices.filter((a) => a.is_moving);
                    if (hasBootstrappedPolls && !newlyMovedAgent) {
                        newlyMovedAgent = movingDevices.find((a) => !prevMovingIds.has(Number(a.id))) || null;
                    }
                    prevMovingIds = new Set(movingDevices.map((a) => Number(a.id)));
                    hasBootstrappedPolls = true;

                    document.getElementById('kpi-online').textContent = liveDevices.length;
                    const kpiMov = document.getElementById('kpi-moving');
                    if (kpiMov) kpiMov.textContent = movingDevices.length;
                    document.getElementById('kpi-on-shift').textContent = liveDevices.filter((a) => a.is_on_shift).length;
                    document.getElementById('kpi-low-bat').textContent = liveDevices.filter((a) => a.battery_pct != null && a.battery_pct <= 20).length;
                    document.getElementById('kpi-sos').textContent = liveDevices.filter((a) => a.sos_active).length;
                    const offBadge = document.getElementById('offline-link-badge');
                    if (offBadge) offBadge.textContent = offlineCount;

                    triggerMovementSignalBanner(movingDevices, newlyMovedAgent);

                    const shouldFit = fitToPins || !hasFittedOnce;
                    if (liveDevices.some((a) => a.lat != null && a.lng != null)) {
                        hasFittedOnce = true;
                    }
                    window.renderFilteredAgents(shouldFit);

                    // Auto-Follow camera lock onto followed agent if set
                    if (followAgentId && map) {
                        const fa = allAgents.find((x) => Number(x.id) === Number(followAgentId));
                        if (fa && fa.lat != null && fa.lng != null) {
                            try { map.panTo([Number(fa.lat), Number(fa.lng)], { animate: true, duration: 0.7 }); } catch {}
                        }
                    }

                    navigatorEngine?.updateTargetIfActive(allAgents);

                    const tsEl = document.getElementById('gps-last-updated');
                    if (tsEl) tsEl.textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    return true;
                } catch {
                    return false;
                }
            };

            window.manualRefreshLiveMap = async function (btn) {
                const el = btn || document.getElementById('btn-fit-live');
                if (el) { el.disabled = true; el.textContent = '⟳ Syncing...'; }
                const ok = await window.refreshLiveAgentMap(true);
                if (el) {
                    el.textContent = ok ? '✓ Updated' : '⚠ Retry';
                    setTimeout(() => { el.textContent = '↻ Refresh Map'; el.disabled = false; }, 1500);
                }
            };

            window.getDashboardAgentsList = function () { return allAgents; };

            initMap();
            window.refreshLiveAgentMap(true);
            setInterval(() => window.refreshLiveAgentMap(false), 5000);
        })();
    </script>
    @include('partials.phone-recovery-hub-modal')
    @include('partials.war-room-voice-dispatch')
</body>
</html>
