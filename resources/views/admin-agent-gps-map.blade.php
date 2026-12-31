<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Live Field Agent GPS Map — Anyi Ga Emeya 2027 Command</title>
    <link rel="icon" type="image/jpeg" href="/images/favicon.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
        <!-- Executive Header -->
        <header class="glass-panel rounded-3xl p-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[10px] font-black uppercase tracking-widest text-[#22E57A]">
                        <span class="w-2 h-2 rounded-full bg-[#22E57A] animate-pulse"></span>
                        LIVE SATELLITE TELEMETRY
                    </span>
                    <span id="gps-last-updated" class="text-[11px] font-semibold text-zinc-400">Syncing live...</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    🗺️ Live Field Agent GPS &amp; Safety Command Map
                </h1>
                <p class="text-xs sm:text-sm text-zinc-400">
                    Real-time polling unit coordinates, offline-synced breadcrumb trails, battery health, dead-man's-switch silence alerts (&gt;30m), and 1-tap Panic SOS response across Ebonyi State &amp; Ohanivo.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="/download/agent-apk"
                   class="px-3.5 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-extrabold transition shadow-lg">
                    📲 Download Android APK
                </a>
                <button type="button" onclick="window.refreshLiveAgentMap(true)"
                    class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-extrabold cursor-pointer">
                    🎯 Fit All Pins
                </button>
                <button type="button" onclick="window.clearTrailOverlay()"
                    class="px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-zinc-300 text-xs font-bold cursor-pointer">
                    ✕ Clear Trail
                </button>
                <a href="/admin/war-room"
                   class="px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-zinc-200 text-xs font-bold">
                    🏛️ Gov War Room
                </a>
                <a href="/admin/ohanivo-war-room"
                   class="px-3.5 py-2 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/35 text-amber-200 text-xs font-bold">
                    ⚡ Ohanivo War Room
                </a>
            </div>
        </header>

        <!-- Summary KPI Strip -->
        <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-zinc-400">Active Agents</div>
                <div id="kpi-total" class="text-2xl font-black font-mono-num text-white mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-emerald-300">On Shift</div>
                <div id="kpi-on-shift" class="text-2xl font-black font-mono-num text-[#22E57A] mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-emerald-400">Online Live</div>
                <div id="kpi-online" class="text-2xl font-black font-mono-num text-emerald-300 mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-amber-300">Low Battery ≤20%</div>
                <div id="kpi-low-bat" class="text-2xl font-black font-mono-num text-amber-300 mt-1">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase tracking-wider text-rose-300">Silent &gt;30m</div>
                <div id="kpi-silent" class="text-2xl font-black font-mono-num text-rose-300 mt-1">0</div>
            </div>
            <div class="rounded-2xl p-3.5 bg-rose-950/50 border border-rose-500/45">
                <div class="text-[10px] font-black uppercase tracking-wider text-rose-200">🚨 Active SOS</div>
                <div id="kpi-sos" class="text-2xl font-black font-mono-num text-rose-400 mt-1">0</div>
            </div>
        </section>

        <!-- Race & Status Filter Bar -->
        <section class="glass-panel rounded-2xl p-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Race:</span>
                <button type="button" data-race="ALL" onclick="window.setMapRace('ALL')" class="filter-pill is-active">🌐 All Ebonyi &amp; Ohanivo</button>
                <button type="button" data-race="EBONYI_GOV" onclick="window.setMapRace('EBONYI_GOV')" class="filter-pill">🏛️ Ebonyi Gov (Anyichuks)</button>
                <button type="button" data-race="OHANIVO_REPS" onclick="window.setMapRace('OHANIVO_REPS')" class="filter-pill">⚡ Ohanivo Reps (Igboke)</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mr-1">Status:</span>
                <button type="button" data-status="ALL" onclick="window.setMapStatus('ALL')" class="filter-pill is-active">All</button>
                <button type="button" data-status="SOS" onclick="window.setMapStatus('SOS')" class="filter-pill">🚨 SOS</button>
                <button type="button" data-status="SILENT" onclick="window.setMapStatus('SILENT')" class="filter-pill">🔴 Silent</button>
                <button type="button" data-status="ONLINE" onclick="window.setMapStatus('ONLINE')" class="filter-pill">🟢 Online</button>
                <button type="button" data-status="LOW_BATTERY" onclick="window.setMapStatus('LOW_BATTERY')" class="filter-pill">🔋 Low Bat</button>
                <button type="button" data-status="OFF_SHIFT" onclick="window.setMapStatus('OFF_SHIFT')" class="filter-pill">⚪ Off Shift</button>
            </div>

            <div class="w-full lg:w-64">
                <input id="agent-search-input" type="search" oninput="window.renderFilteredAgents(false)"
                    placeholder="Search name, phone, LGA, PU..."
                    class="w-full px-3.5 py-2 rounded-xl bg-black/45 border border-white/15 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
            </div>
        </section>

        <!-- Main Map + Live Agent Roster Split -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Interactive Leaflet Command Map -->
            <div class="xl:col-span-8 glass-panel rounded-3xl p-3 space-y-2.5">
                <div id="trail-banner" class="hidden px-3.5 py-2 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/35 flex items-center justify-between gap-2 text-xs">
                    <span id="trail-banner-text" class="font-bold text-[#22E57A]">Showing breadcrumb trail...</span>
                    <button type="button" onclick="window.clearTrailOverlay()" class="px-2 py-0.5 rounded-lg bg-black/40 text-white text-[11px] font-bold cursor-pointer">✕ Close Trail</button>
                </div>
                <div id="full-agent-map"></div>
                <div class="flex items-center justify-between flex-wrap gap-2 px-1 text-[11px] text-zinc-400">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500 mr-1"></span>SOS / Silent</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-[#22E57A] mr-1"></span>Online On-Shift</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-400 mr-1"></span>Low Battery / Offline</span>
                        <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-zinc-400 mr-1"></span>Off Shift</span>
                    </div>
                    <span>Auto-refreshing every 5 seconds</span>
                </div>
            </div>

            <!-- Live Field Agent Telemetry Roster -->
            <div class="xl:col-span-4 glass-panel rounded-3xl p-4 flex flex-col max-h-[705px]">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10 shrink-0">
                    <div>
                        <h2 class="text-sm font-black text-white">Live Field Agent Roster</h2>
                        <div id="roster-count-sub" class="text-[11px] text-zinc-400">Loading agents...</div>
                    </div>
                    <a href="/admin/war-room" class="px-2.5 py-1.5 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/35 text-[11px] font-extrabold text-[#22E57A]">
                        + Add Agents
                    </a>
                </div>
                <div id="full-agent-roster" class="flex-1 overflow-y-auto pt-3 space-y-2.5 pr-1">
                    <div class="text-center py-10 text-xs text-zinc-400">Loading live GPS telemetry...</div>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let currentRace = 'ALL';
            let currentStatus = 'ALL';
            let allAgents = [];
            let map = null;
            let markersLayer = null;
            let trailLayer = null;
            let hasFittedOnce = false;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function initMap() {
                if (map || typeof L === 'undefined') return;
                map = L.map('full-agent-map', { zoomControl: true }).setView([6.2649, 8.0137], 10);
                L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                    attribution: '&copy; OpenStreetMap &copy; CARTO',
                    maxZoom: 19,
                }).addTo(map);
                markersLayer = L.layerGroup().addTo(map);
                trailLayer = L.layerGroup().addTo(map);
            }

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
                        if (st === 'SOS' || st === 'SILENT') btn.classList.add('is-active-rose');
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
                        bannerTxt.textContent = `🛰️ Breadcrumb Trail: ${d.agent?.name || 'Agent'} (${d.agent?.agent_code || ''}) — ${pings.length} GPS point(s)`;
                    }
                    if (!pings.length) return;
                    const coords = pings.map((p) => [p.lat, p.lng]);
                    L.polyline(coords, { color: '#22E57A', weight: 3.5, opacity: 0.9, dashArray: '7 5' }).addTo(trailLayer);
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

            window.renderFilteredAgents = function (fitToPins = false) {
                initMap();
                const q = (document.getElementById('agent-search-input')?.value || '').trim().toLowerCase();
                const filtered = allAgents.filter((a) => {
                    if (currentStatus !== 'ALL') {
                        if (currentStatus === 'LOW_BATTERY') {
                            if (!(a.battery_pct != null && a.battery_pct <= 20)) return false;
                        } else if (a.status !== currentStatus) {
                            return false;
                        }
                    }
                    if (q) {
                        const hay = `${a.name} ${a.agent_code} ${a.phone} ${a.assigned_lga || ''} ${a.assigned_ward || ''} ${a.assigned_polling_unit || ''}`.toLowerCase();
                        if (!hay.includes(q)) return false;
                    }
                    return true;
                });

                const countSub = document.getElementById('roster-count-sub');
                if (countSub) {
                    const pinned = filtered.filter((a) => a.lat != null && a.lng != null).length;
                    countSub.textContent = `Showing ${filtered.length} of ${allAgents.length} agents (${pinned} with live GPS pin)`;
                }

                if (markersLayer) markersLayer.clearLayers();
                const boundsPts = [];

                filtered.forEach((a) => {
                    if (a.lat == null || a.lng == null || !markersLayer) return;
                    boundsPts.push([a.lat, a.lng]);
                    const color = a.status === 'SOS'
                        ? '#F43F5E'
                        : (a.status === 'SILENT'
                            ? '#FB7185'
                            : (a.status === 'ONLINE'
                                ? '#22E57A'
                                : (a.status === 'LOW_BATTERY' || a.status === 'OFFLINE' ? '#FBBF24' : '#94A3B8')));

                    const marker = L.circleMarker([a.lat, a.lng], {
                        radius: a.status === 'SOS' ? 12 : 8.5,
                        color: '#FFFFFF',
                        weight: 2,
                        fillColor: color,
                        fillOpacity: 0.95,
                    }).addTo(markersLayer);

                    marker.bindPopup(`
                        <div style="min-width:210px;font-family:Inter,sans-serif;">
                            <div style="font-weight:900;font-size:13px;color:#fff;">${esc(a.name)}</div>
                            <div style="font-size:11px;color:#22E57A;font-weight:700;">${esc(a.agent_code)} • ${esc(a.status)}</div>
                            <div style="font-size:11px;color:#D4D4D8;margin-top:4px;">📍 ${esc(a.assigned_lga || 'Ebonyi')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}${a.assigned_polling_unit ? '<br>' + esc(a.assigned_polling_unit) : ''}</div>
                            <div style="font-size:11px;color:#E4E4E7;margin-top:4px;">${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}% • Seen ${esc(a.last_seen_ago)}</div>
                            ${a.sos_active ? `<div style="margin-top:6px;padding:6px;border-radius:8px;background:rgba(244,63,94,0.25);border:1px solid rgba(244,63,94,0.6);color:#FECDD3;font-weight:800;font-size:11px;">🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')}</div>` : ''}
                        </div>
                    `);
                });

                if (fitToPins && map && boundsPts.length > 0) {
                    map.fitBounds(L.latLngBounds(boundsPts).pad(0.25), { maxZoom: 14 });
                }

                const rosterEl = document.getElementById('full-agent-roster');
                if (!rosterEl) return;
                if (!filtered.length) {
                    rosterEl.innerHTML = '<div class="text-center py-10 text-xs text-zinc-400">No field agents match this filter yet.</div>';
                    return;
                }

                rosterEl.innerHTML = filtered.map((a) => {
                    const pillCls = a.status === 'SOS'
                        ? 'bg-rose-600 text-white animate-pulse'
                        : (a.status === 'SILENT'
                            ? 'bg-rose-500/25 text-rose-200 border border-rose-500/45'
                            : (a.status === 'ONLINE'
                                ? 'bg-[#22E57A]/20 text-[#22E57A]'
                                : (a.status === 'LOW_BATTERY' || a.status === 'OFFLINE'
                                    ? 'bg-amber-400/20 text-amber-200'
                                    : 'bg-white/10 text-zinc-400')));
                    const hasCoords = a.lat != null && a.lng != null;
                    const cleanDigits = String(a.phone || '').replace(/\D+/g, '');
                    const intl = cleanDigits.startsWith('0') && cleanDigits.length === 11 ? '234' + cleanDigits.slice(1) : cleanDigits;

                    return `<div class="p-3 rounded-2xl border ${a.sos_active ? 'border-rose-500 bg-rose-950/40' : 'border-white/10 bg-white/[0.03]'} space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-white truncate">${esc(a.name)}</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black shrink-0 ${pillCls}">${esc(a.status)}</span>
                        </div>
                        <div class="text-[10px] text-zinc-300 flex items-center justify-between gap-2">
                            <span class="truncate">📍 ${esc(a.assigned_lga || 'Unassigned')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</span>
                            <span class="font-mono-num shrink-0 ${a.battery_pct !== null && a.battery_pct <= 20 ? 'text-rose-300 font-black' : 'text-emerald-300'}">${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}%</span>
                        </div>
                        ${a.assigned_polling_unit ? `<div class="text-[10px] text-zinc-400 truncate">🗳️ ${esc(a.assigned_polling_unit)}</div>` : ''}
                        <div class="text-[10px] text-zinc-400">Seen: ${esc(a.last_seen_ago)} • Check-in: ${esc(a.last_checkin_ago)}</div>
                        ${a.sos_active ? `<div class="p-2 rounded-lg bg-rose-600/25 border border-rose-500/45 text-[10px] font-bold text-rose-100">🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')} (${esc(a.sos_ago || 'now')})</div>` : ''}
                        <div class="flex items-center gap-1.5 flex-wrap pt-1">
                            ${hasCoords ? `<button type="button" onclick="window.focusAgentAndTrail(${a.id}, ${a.lat}, ${a.lng})" class="px-2.5 py-1 rounded-lg bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[#22E57A] text-[10px] font-extrabold cursor-pointer">🗺️ Trail &amp; Pin</button>` : '<span class="text-[10px] text-zinc-500">No GPS pin yet</span>'}
                            ${a.phone ? `<a href="tel:${esc(a.phone)}" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold">📞 Call</a>` : ''}
                            ${intl.length >= 10 ? `<a href="https://wa.me/${intl}" target="_blank" rel="noopener" class="px-2 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/35 text-emerald-200 text-[10px] font-bold">💬 WA</a>` : ''}
                            ${a.sos_active ? `<button type="button" onclick="window.clearAgentSosAlert(${a.id})" class="ml-auto px-2 py-1 rounded-lg bg-rose-500 text-white text-[10px] font-extrabold cursor-pointer">✓ Clear SOS</button>` : ''}
                        </div>
                    </div>`;
                }).join('');
            };

            window.refreshLiveAgentMap = async function (fitToPins = false) {
                try {
                    const res = await fetch(`/api/admin/agents/live-map?race=${encodeURIComponent(currentRace)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.status === 403 || res.status === 401) {
                        window.location.href = '/war-room-login?next=' + encodeURIComponent('/admin/agent-gps-map');
                        return;
                    }
                    const d = await res.json();
                    if (!d.success) return;
                    const s = d.summary || {};
                    document.getElementById('kpi-total').textContent = s.total ?? 0;
                    document.getElementById('kpi-on-shift').textContent = s.on_shift ?? 0;
                    document.getElementById('kpi-online').textContent = s.online ?? 0;
                    document.getElementById('kpi-low-bat').textContent = s.low_battery ?? 0;
                    document.getElementById('kpi-silent').textContent = s.silent ?? 0;
                    document.getElementById('kpi-sos').textContent = s.sos ?? 0;

                    allAgents = d.agents || [];
                    const shouldFit = fitToPins || !hasFittedOnce;
                    if (allAgents.some((a) => a.lat != null && a.lng != null)) {
                        hasFittedOnce = true;
                    }
                    window.renderFilteredAgents(shouldFit);

                    const tsEl = document.getElementById('gps-last-updated');
                    if (tsEl) tsEl.textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                } catch {}
            };

            initMap();
            window.refreshLiveAgentMap(true);
            setInterval(() => window.refreshLiveAgentMap(false), 5000);
        })();
    </script>
</body>
</html>
