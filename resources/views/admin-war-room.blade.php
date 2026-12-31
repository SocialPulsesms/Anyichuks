@php
    $race = $race ?? 'EBONYI_GOV';
    $isOhanivo = ($race === 'OHANIVO_REPS');
    $thirdPartyCode = $thirdPartyCode ?? ($isOhanivo ? 'NDC' : 'LP');
    $totalOfficialPus = $totalOfficialPus ?? ($isOhanivo ? 511 : 2946);
    $totalOfficialWards = $totalOfficialWards ?? ($isOhanivo ? 34 : 171);
    $totalLgas = count($lgas ?? []);
    $raceTitle = $raceTitle ?? ($isOhanivo ? 'OHANIVO ELECTION WAR ROOM' : 'EBONYI 2027 EXECUTIVE WAR ROOM');
    $raceSubtitle = $raceSubtitle ?? ($isOhanivo ? 'OHANIVO Federal Constituency (Jan 16, 2027) • Chief Engr. Felix Ogbonnaya Igboke' : 'Ebonyi Governorship (Feb 6, 2027) • Dr. Ifeanyi Chukwuma Odii');
    $pdpCandidate = $pdpCandidate ?? ($isOhanivo ? 'PDP • Engr. Felix Igboke' : 'PDP • Dr. Ifeanyi Odii');
    $electionDateIso = $electionDateIso ?? ($isOhanivo ? '2027-01-16T08:00:00+01:00' : '2027-02-06T08:00:00+01:00');
    $electionDateLabel = $electionDateLabel ?? ($isOhanivo ? 'Jan 16, 2027' : 'Feb 6, 2027');
    $agentUploadUrl = $agentUploadUrl ?? ($isOhanivo ? '/agent-login?race=OHANIVO_REPS' : '/agent-login?race=EBONYI_GOV');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $raceTitle }} — ANYI GA EMEYA 2027</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #040907;
            color: #F3F7F6;
            overflow-x: clip;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }
        .panel-card {
            background: rgba(9, 18, 14, 0.94);
            border: 1px solid rgba(255, 255, 255, 0.10);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55);
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.02); }
        ::-webkit-scrollbar-thumb { background: rgba(34, 229, 122, 0.35); border-radius: 99px; }

        /* Executive Boardroom TV Display Mode (55"-75" Fullscreen Presentation) */
        body.tv-display-mode {
            padding-left: 0 !important;
            background: #020805 !important;
        }
        body.tv-display-mode #exec-admin-sidebar,
        body.tv-display-mode #exec-sb-mobile-btn,
        body.tv-display-mode #exec-sb-backdrop,
        body.tv-display-mode > header,
        body.tv-display-mode .tv-hide {
            display: none !important;
        }
        body.tv-display-mode #tv-broadcast-bar {
            display: flex !important;
        }
        body.tv-display-mode main {
            max-width: 100% !important;
            padding: 16px 24px 32px !important;
        }
        body.tv-display-mode #decision-banner .font-mono-num {
            font-size: 1.55em;
            line-height: 1.1;
        }
        body.tv-display-mode .panel-card {
            border-color: rgba(34, 229, 122, 0.35);
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.72);
        }
    </style>
</head>
<body class="has-admin-sidebar antialiased min-h-screen flex flex-col">
    @include('partials.admin-sidebar')

    <!-- Subtle Executive Ambient Glow -->
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(60% 40% at 50% 0%, rgba(34,229,122,0.12) 0%, rgba(4,9,7,0) 70%), #040907;"></div>

    <!-- TOP EXECUTIVE COMMAND BAR -->
    <header class="sticky top-0 z-40 w-full bg-[#050C09]/95 backdrop-blur-xl border-b border-[#22E57A]/20 px-4 sm:px-6 lg:px-8 py-3">
        <div class="max-w-[1680px] mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if(session('admin_logged_in') === true)
                    <a href="/contacts-dashboard" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-zinc-200 transition-colors shrink-0">
                        &larr; CRM
                    </a>
                @else
                    <a href="/" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-zinc-200 transition-colors shrink-0">
                        &larr; Home
                    </a>
                @endif
                <!-- 1-Click Race Switcher -->
                <div class="inline-flex items-center p-1 rounded-xl bg-black/60 border border-white/10 shrink-0">
                    <a href="/admin/ohanivo-war-room"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition-colors {{ $isOhanivo ? 'bg-amber-400 text-[#04120B]' : 'text-zinc-300 hover:text-white' }}">
                        ⚡ OHANIVO (Jan 16)
                    </a>
                    <a href="/admin/war-room"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition-colors {{ !$isOhanivo ? 'bg-[#22E57A] text-[#04120B]' : 'text-zinc-300 hover:text-white' }}">
                        🏛️ Ebonyi Gov (Feb 6)
                    </a>
                </div>
                <div class="min-w-0 hidden lg:block">
                    <div class="flex items-center gap-2">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#22E57A] opacity-85"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#22E57A]"></span>
                        </span>
                        <h1 class="text-sm font-extrabold tracking-tight text-white truncate">{{ $raceTitle }}</h1>
                        <span id="hdr-countdown" class="px-2 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/35 text-[10px] font-mono-num font-black text-amber-300">{{ $electionDateLabel }}</span>
                    </div>
                    <p class="text-[11px] text-zinc-400 truncate">{{ $totalLgas }} LGAs • {{ $totalOfficialWards }} Wards • {{ number_format($totalOfficialPus) }} Official PUs • Sync: <span id="hdr-sync-time" class="text-[#22E57A] font-mono-num">--:--</span></p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="window.openAgentManagerModal()"
                    class="px-3 py-1.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/45 text-xs font-extrabold text-emerald-200 cursor-pointer flex items-center gap-1.5"
                    title="Create unlimited accredited field agents, issue 6-digit PINs, suspend or reset access">
                    <span>👥 Manage Agents</span>
                    <span id="hdr-agents-count" class="px-1.5 py-0.5 rounded-md bg-emerald-400/25 text-[10px] font-mono-num text-emerald-100">0</span>
                </button>
                <button type="button" onclick="window.copyAgentUploadLink(this)"
                    class="px-3 py-1.5 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/40 text-xs font-extrabold text-amber-300 cursor-pointer"
                    title="Copy direct phone login link for accredited field agents">
                    🔗 Copy Agent Link
                </button>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.05] border border-white/10 text-xs font-bold text-zinc-300 cursor-pointer select-none">
                    <input type="checkbox" id="auto-refresh-toggle" checked class="accent-[#22E57A] cursor-pointer">
                    <span>Live 5s</span>
                </label>
                <button type="button" id="btn-wr-sync" onclick="window.manualSyncWarRoom(this)"
                    class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.14] active:scale-95 border border-white/10 text-xs font-bold text-white cursor-pointer transition-all">
                    ↻ Sync
                </button>
                <button type="button" onclick="window.exportWarRoomCsv()"
                    class="px-3 py-1.5 rounded-xl bg-[#22E57A]/15 hover:bg-[#22E57A]/25 border border-[#22E57A]/35 text-xs font-extrabold text-[#22E57A] cursor-pointer">
                    ⬇ CSV
                </button>
                <button type="button" id="btn-tv-mode" onclick="window.toggleExecutiveTvMode()"
                    class="px-3 py-1.5 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/50 text-xs font-extrabold text-amber-200 cursor-pointer flex items-center gap-1"
                    title="Switch to fullscreen CNN-style Boardroom TV Display Mode for presentations">
                    <span>📺 TV Mode</span>
                </button>
                <a href="/contacts-dashboard" id="hdr-sos-pill" class="hidden px-3 py-1.5 rounded-xl bg-rose-600/20 border border-rose-500/45 text-rose-300 text-xs font-extrabold">
                    🚨 <span id="hdr-sos-count">0</span> SOS
                </a>
                <form action="/war-room-logout" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="next" value="{{ $isOhanivo ? '/admin/ohanivo-war-room' : '/admin/war-room' }}">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-white/[0.05] hover:bg-rose-600/25 border border-white/10 text-xs font-bold text-zinc-300 hover:text-rose-200 cursor-pointer">
                        🔒 Lock Room
                    </button>
                </form>
            </div>
        </div>
        <!-- Mobile / Tablet Race Status Strip (visible below lg) -->
        <div class="lg:hidden max-w-[1680px] mx-auto mt-2 pt-2 border-t border-white/[0.08] flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="w-2 h-2 rounded-full bg-[#22E57A] shrink-0"></span>
                <span class="font-extrabold text-white truncate">{{ $raceTitle }}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span id="hdr-countdown-mob" class="px-2 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/35 text-[10px] font-mono-num font-black text-amber-300">{{ $electionDateLabel }}</span>
                <span class="text-zinc-400">Sync: <span id="hdr-sync-time-mob" class="text-[#22E57A] font-mono-num">--:--</span></span>
            </div>
        </div>
    </header>

    <!-- EXECUTIVE BOARDROOM TV BROADCAST BAR (Shown only in TV Display Mode) -->
    <div id="tv-broadcast-bar"
        class="hidden sticky top-0 z-50 w-full bg-gradient-to-r from-[#041B11] via-[#06291A] to-[#1A1304] border-b-2 border-[#22E57A] px-6 py-3 items-center justify-between gap-4 shadow-2xl">
        <div class="flex items-center gap-4 min-w-0">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-600 text-white text-xs font-black uppercase tracking-widest shrink-0">
                <span class="w-2.5 h-2.5 rounded-full bg-white animate-ping"></span>
                <span>Live Executive Broadcast</span>
            </span>
            <div class="min-w-0">
                <div class="text-lg font-black tracking-tight text-white truncate">{{ $raceTitle }}</div>
                <div class="text-xs font-bold text-[#22E57A] truncate">{{ $raceSubtitle }}</div>
            </div>
        </div>
        <div class="flex items-center gap-4 shrink-0">
            <div class="px-3.5 py-1.5 rounded-xl bg-black/55 border border-[#22E57A]/40 text-center">
                <div class="text-[9px] font-black uppercase tracking-widest text-zinc-400">Agents Online</div>
                <div id="tv-stat-agents" class="text-lg font-black font-mono-num text-[#22E57A] leading-tight">0</div>
            </div>
            <div class="px-3.5 py-1.5 rounded-xl bg-black/55 border border-amber-400/40 text-center">
                <div class="text-[9px] font-black uppercase tracking-widest text-zinc-400">Supporters</div>
                <div id="tv-stat-supporters" class="text-lg font-black font-mono-num text-amber-300 leading-tight">--</div>
            </div>
            <div class="px-3.5 py-1.5 rounded-xl bg-black/55 border border-white/15 text-center">
                <div class="text-[9px] font-black uppercase tracking-widest text-zinc-400">WAT Time</div>
                <div id="tv-stat-clock" class="text-lg font-black font-mono-num text-white leading-tight">--:--:--</div>
            </div>
            <button type="button" onclick="window.toggleExecutiveTvMode(false)"
                class="px-4 py-2 rounded-xl bg-rose-600/85 hover:bg-rose-500 text-white text-xs font-black cursor-pointer shrink-0">
                ✕ Exit TV Mode
            </button>
        </div>
    </div>

    <main class="relative z-10 flex-grow w-full max-w-[1680px] mx-auto px-3.5 sm:px-6 lg:px-8 py-5 space-y-5">

        <!-- =================================================================== -->
        <!-- DECISION-DESK SCOREBOARD, SPREAD / LGAS WON & PROJECTION ENGINE     -->
        <!-- =================================================================== -->
        <section id="decision-banner" class="panel-card rounded-3xl p-5 sm:p-6 border border-[#22E57A]/25 space-y-5">
            <!-- Status Callout Ribbon -->
            <div id="projection-ribbon" class="rounded-2xl px-4 py-3 bg-white/[0.04] border border-white/10 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                <div class="space-y-0.5">
                    <div id="projection-label" class="text-sm sm:text-base font-extrabold text-white tracking-tight">Loading live collation data...</div>
                    <div id="projection-note" class="text-xs text-zinc-300">{{ $raceSubtitle }}</div>
                </div>
                <div class="text-[10px] text-zinc-400 font-semibold shrink-0 lg:text-right max-w-sm">
                    Internal Parallel Collation Projection • Only INEC Returning Officer legally declares the winner (Electoral Act 2022).
                </div>
            </div>

            <!-- 4 Executive Scoreboard KPIs -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- PDP Score -->
                <div class="p-4 rounded-2xl bg-[#052417]/90 border-2 border-[#22E57A]/45 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#22E57A]">{{ $pdpCandidate }}</span>
                        <span id="kpi-pdp-share" class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] font-mono-num text-xs font-extrabold">0%</span>
                    </div>
                    <div id="kpi-pdp-votes" class="text-3xl sm:text-4xl font-black font-mono-num text-white">0</div>
                    <div id="kpi-lead-delta" class="text-xs font-bold text-emerald-200/90">Margin vs APC: 0 votes</div>
                </div>

                <!-- APC & 3rd Party (NDC / LP) -->
                <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/12 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-sky-300">APC &amp; {{ $thirdPartyCode }}</span>
                        <span id="kpi-apc-share" class="px-2 py-0.5 rounded-full bg-sky-400/15 text-sky-300 font-mono-num text-xs font-extrabold">0%</span>
                    </div>
                    <div class="flex items-baseline gap-3">
                        <span id="kpi-apc-votes" class="text-3xl sm:text-4xl font-black font-mono-num text-white">0</span>
                        <span class="text-xs text-zinc-400 font-semibold">APC</span>
                    </div>
                    <div class="text-xs text-zinc-300 font-mono-num">
                        {{ $thirdPartyCode }}: <span id="kpi-lp-votes" class="text-amber-300 font-bold">0</span> (<span id="kpi-lp-share">0%</span>) • Others: <span id="kpi-other-votes" class="text-zinc-200 font-bold">0</span>
                    </div>
                </div>

                <!-- Spread / LGAs Leading Tracker -->
                <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/12 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">
                            {{ $isOhanivo ? 'OHANIVO LGAs Leading' : '25% Constitutional Spread' }}
                        </span>
                        <span class="text-[10px] font-bold text-zinc-400">
                            {{ $isOhanivo ? 'Plurality across 3 LGAs' : 'Need ≥ 9 / 13' }}
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span id="kpi-spread-count" class="text-3xl sm:text-4xl font-black font-mono-num text-white">0</span>
                        <span class="text-sm font-bold text-zinc-400">/ {{ $isOhanivo ? '3 LGAs' : '9 LGAs' }}</span>
                    </div>
                    <div id="kpi-spread-pills" class="flex flex-wrap gap-1 pt-0.5"></div>
                </div>

                <!-- Coverage & Trajectory Projection -->
                <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/12 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-cyan-300">Coverage &amp; Projection</span>
                        <span id="kpi-cov-pct" class="font-mono-num text-xs font-extrabold text-cyan-300">0%</span>
                    </div>
                    <div class="text-xl sm:text-2xl font-black font-mono-num text-white">
                        <span id="kpi-verified-pus">0</span> <span class="text-sm font-semibold text-zinc-400">/ {{ number_format($totalOfficialPus) }} PUs</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                        <div id="kpi-cov-bar" class="h-full rounded-full bg-gradient-to-r from-[#22E57A] to-cyan-400 transition-all duration-500" style="width: 0%"></div>
                    </div>
                    <div class="text-[11px] text-zinc-300 flex items-center justify-between">
                        <span>Wards: <strong id="kpi-wards-rep" class="text-white font-mono-num">0/{{ $totalOfficialWards }}</strong></span>
                        <span>Proj. PDP: <strong id="kpi-proj-pdp" class="text-[#22E57A] font-mono-num">0</strong></span>
                    </div>
                </div>
            </div>

            <!-- 3-Card Momentum Strip (Senatorial Zones on Gov / Ohaozara, Onicha, Ivo on OHANIVO) -->
            <div id="zone-momentum-row" class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1"></div>
        </section>

        <!-- =================================================================== -->
        <!-- SIDE-BY-SIDE DUAL DASHBOARDS (LEFT: AGENT WAR ROOM | RIGHT: INEC)   -->
        <!-- =================================================================== -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

            <!-- =============================================================== -->
            <!-- DASHBOARD 1 (LEFT 6 COLS): LIVE AGENT PARALLEL COLLATION        -->
            <!-- =============================================================== -->
            <section class="xl:col-span-6 panel-card rounded-3xl overflow-hidden border border-[#22E57A]/25 flex flex-col">
                <div class="px-5 py-4 bg-gradient-to-r from-[#072318] to-[#08130E] border-b border-white/10 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-[#22E57A]">DASHBOARD 1 • FIELD AGENTS</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-white">Live Agent Results (LGA → Ward → PU)</h2>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="window.switchLeftTab('drill')" id="ltab-drill"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer">
                            📊 Live Drilldown
                        </button>
                        <button type="button" onclick="window.switchLeftTab('queue')" id="ltab-queue"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer">
                            ⏳ Queue (<span id="pending-badge-count">0</span>)
                        </button>
                        <button type="button" onclick="window.switchLeftTab('entry')" id="ltab-entry"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer">
                            ➕ Add / Scan
                        </button>
                    </div>
                </div>

                <!-- LEFT TAB 1: Interactive 3-Level Drilldown -->
                <div id="left-pane-drill" class="p-4 sm:p-5 space-y-3">
                    <div id="drill-breadcrumb" class="flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-1.5 flex-wrap text-zinc-300 font-bold" id="drill-crumb-links">
                            <span class="text-[#22E57A]">{{ $isOhanivo ? 'OHANIVO (3 LGAs)' : 'Ebonyi State (13 LGAs)' }}</span>
                        </div>
                        <span class="text-[11px] text-zinc-400">Click any LGA &rarr; Ward &rarr; PU</span>
                    </div>

                    <div id="drill-table-wrap" class="overflow-x-auto max-h-[620px] overflow-y-auto rounded-2xl border border-white/10">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="sticky top-0 bg-[#0A1812] text-[10px] uppercase tracking-wider text-zinc-400 border-b border-white/10">
                                <tr id="drill-thead-row">
                                    <th class="px-3 py-2.5">LGA</th>
                                    <th class="px-2.5 py-2.5 text-right text-[#22E57A]">PDP</th>
                                    <th class="px-2.5 py-2.5 text-right text-sky-300">APC</th>
                                    <th class="px-2.5 py-2.5 text-right text-amber-300">{{ $thirdPartyCode }}</th>
                                    <th class="px-2.5 py-2.5 text-right">PUs</th>
                                    <th class="px-2.5 py-2.5 text-center">{{ $isOhanivo ? 'Lead' : '25%' }}</th>
                                </tr>
                            </thead>
                            <tbody id="drill-tbody" class="divide-y divide-white/[0.06]">
                                <tr><td colspan="6" class="p-6 text-center text-zinc-400">Loading LGAs...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- LEFT TAB 2: Incoming Agent EC8A Verification Queue with Gemini Vision Check & Delete -->
                <div id="left-pane-queue" class="hidden p-4 sm:p-5 space-y-3 max-h-[680px] overflow-y-auto">
                    <div class="text-xs text-zinc-400">
                        Review incoming field Form EC8A sheets. Click <strong class="text-amber-300">✨ AI Read Sheet</strong> to verify handwritten numbers with Gemini Vision, click <strong class="text-[#22E57A]">✓ Verify &amp; Count</strong>, or <strong class="text-rose-300">🗑 Delete</strong> erroneous uploads.
                    </div>
                    <div id="pending-queue-list" class="space-y-3"></div>
                </div>

                <!-- LEFT TAB 3: Direct Desk Agent EC8A Entry + Gemini Vision Scanner -->
                <div id="left-pane-entry" class="hidden p-4 sm:p-5 space-y-4">
                    <div class="p-3.5 rounded-2xl bg-[#22E57A]/10 border border-[#22E57A]/30 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div>
                            <div class="text-xs font-extrabold text-[#22E57A]">✨ Gemini Vision Form EC8A Auto-Reader</div>
                            <div class="text-[11px] text-zinc-300">Upload a Form EC8A photo to auto-fill PDP, APC &amp; {{ $thirdPartyCode }} votes.</div>
                        </div>
                        <label class="px-3.5 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold cursor-pointer shrink-0 text-center">
                            📷 Scan EC8A Photo
                            <input type="file" id="agent-vision-file" accept="image/*" class="hidden" onchange="window.scanSheetIntoForm('agent', this)">
                        </label>
                    </div>
                    <div id="agent-entry-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>
                    <div id="agent-preview-wrap" class="hidden p-2.5 rounded-2xl bg-black/55 border border-[#22E57A]/35 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img id="agent-preview-img" src="" alt="Scanned Agent Sheet" onclick="window.openSheetLightbox(this.src)" class="w-24 h-24 rounded-xl object-cover border border-white/15 cursor-pointer shrink-0">
                            <div class="text-xs space-y-1 min-w-0">
                                <div class="font-extrabold text-[#22E57A]">Attached Agent Form EC8A Preview</div>
                                <div class="text-[11px] text-zinc-300">Tap thumbnail to zoom fullscreen while confirming numbers below.</div>
                            </div>
                        </div>
                        <button type="button" onclick="window.clearScannedPreview('agent')" class="px-2.5 py-1.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 text-[11px] font-bold cursor-pointer shrink-0">
                            ✕ Remove
                        </button>
                    </div>

                    <form id="admin-agent-form" class="space-y-3 tv-hide">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <select id="wr-agent-lga" required class="w-full px-3 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-xs text-white">
                                <option value="" disabled selected>Select LGA *</option>
                                @foreach($lgas as $lga)
                                    <option value="{{ $lga }}">{{ $lga }}</option>
                                @endforeach
                            </select>
                            <div class="space-y-1.5">
                                <select id="wr-agent-ward" required class="w-full px-3 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-xs text-white cursor-pointer">
                                    <option value="">Select Ward *</option>
                                </select>
                                <input type="text" id="wr-agent-ward-other" placeholder="Enter Ward name" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <select id="wr-agent-pu" required class="w-full px-3 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-xs text-white cursor-pointer">
                                <option value="">Select Official Polling Unit *</option>
                            </select>
                            <input type="text" id="wr-agent-pu-other" placeholder="Enter Polling Unit name / code" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <div>
                                <label class="text-[10px] font-black text-[#22E57A] block mb-1">PDP Votes *</label>
                                <input type="number" id="wr-agent-pdp" required min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-[#22E57A]/40 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-sky-300 block mb-1">APC Votes *</label>
                                <input type="number" id="wr-agent-apc" required min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-amber-300 block mb-1">{{ $thirdPartyCode }} Votes</label>
                                <input type="number" id="wr-agent-lp" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-zinc-300 block mb-1">Others</label>
                                <input type="number" id="wr-agent-other" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input type="text" id="wr-agent-submitter" placeholder="Agent Name (optional)" class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                            <input type="text" id="wr-agent-notes" placeholder="Remarks / AI confidence note" class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                        </div>
                        <button type="submit" id="wr-agent-submit" class="w-full py-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold uppercase tracking-wider cursor-pointer">
                            ✓ Save &amp; Verify Agent PU Result Live
                        </button>
                    </form>
                </div>
            </section>

            <!-- =============================================================== -->
            <!-- DASHBOARD 2 (RIGHT 6 COLS): OFFICIAL INEC IReV & DISCREPANCY    -->
            <!-- =============================================================== -->
            <section class="xl:col-span-6 panel-card rounded-3xl overflow-hidden border border-cyan-400/30 flex flex-col">
                <div class="px-5 py-4 bg-gradient-to-r from-[#071D26] to-[#081317] border-b border-white/10 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-cyan-300">DASHBOARD 2 • OFFICIAL INEC IReV DESK</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-white">INEC Official Monitor &amp; Variance Guard</h2>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <a href="https://www.inecelectionresults.ng/" target="_blank" rel="noopener noreferrer"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/40 text-amber-300">
                            ↗ Open IReV
                        </a>
                        <button type="button" onclick="window.switchRightTab('compare')" id="rtab-compare"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-cyan-400 text-[#04120B] cursor-pointer">
                            ⚖️ Compare
                        </button>
                        <button type="button" onclick="window.switchRightTab('inec-entry')" id="rtab-inec-entry"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer">
                            📥 Log / Scan INEC
                        </button>
                        <button type="button" onclick="window.switchRightTab('inec-express')" id="rtab-inec-express"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-amber-300 hover:bg-white/[0.12] cursor-pointer">
                            ⚡ Multi-Sheet AI + CSV
                        </button>
                        <button type="button" onclick="window.switchRightTab('ledger')" id="rtab-ledger"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer">
                            📋 Ledger
                        </button>
                    </div>
                </div>

                <!-- Compact INEC Official Scoreboard Strip -->
                <div class="px-5 py-3.5 bg-black/40 border-b border-white/[0.08] grid grid-cols-4 gap-2.5 text-center">
                    <div class="p-2 rounded-xl bg-white/[0.03] border border-[#22E57A]/25">
                        <div class="text-[10px] font-bold uppercase text-zinc-400">INEC PDP</div>
                        <div id="inec-kpi-pdp" class="text-base sm:text-lg font-black font-mono-num text-[#22E57A]">0</div>
                    </div>
                    <div class="p-2 rounded-xl bg-white/[0.03] border border-sky-400/25">
                        <div class="text-[10px] font-bold uppercase text-zinc-400">INEC APC</div>
                        <div id="inec-kpi-apc" class="text-base sm:text-lg font-black font-mono-num text-sky-300">0</div>
                    </div>
                    <div class="p-2 rounded-xl bg-white/[0.03] border border-amber-400/25">
                        <div class="text-[10px] font-bold uppercase text-zinc-400">INEC {{ $thirdPartyCode }}</div>
                        <div id="inec-kpi-third" class="text-base sm:text-lg font-black font-mono-num text-amber-300">0</div>
                    </div>
                    <div class="p-2 rounded-xl bg-white/[0.03] border border-cyan-400/25">
                        <div class="text-[10px] font-bold uppercase text-zinc-400">LGAs</div>
                        <div class="text-base sm:text-lg font-black font-mono-num text-white"><span id="inec-kpi-lgas">0</span><span class="text-xs text-zinc-400">/{{ $totalLgas }}</span></div>
                    </div>
                </div>

                <!-- Red-Alert Discrepancy Box -->
                <div id="discrepancy-alert-box" class="hidden mx-4 sm:mx-5 mt-4 p-3.5 rounded-2xl bg-rose-950/70 border-2 border-rose-500/60 space-y-1.5">
                    <div class="text-xs font-black text-rose-200 uppercase tracking-wider">🚨 Vote Discrepancy Alert (Agent Signed EC8A vs INEC Official)</div>
                    <div id="discrepancy-alert-items" class="space-y-1 text-xs text-rose-100"></div>
                </div>

                <!-- RIGHT TAB 1: Side-by-Side Comparison -->
                <div id="right-pane-compare" class="p-4 sm:p-5 space-y-3">
                    <div class="text-xs text-zinc-400">
                        Automatically compares your agents' verified Form EC8A totals against Official INEC IReV / Collation figures across all {{ $totalLgas }} LGAs.
                    </div>
                    <div class="overflow-x-auto max-h-[550px] overflow-y-auto rounded-2xl border border-white/10">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="sticky top-0 bg-[#08171E] text-[10px] uppercase tracking-wider text-zinc-400 border-b border-white/10">
                                <tr>
                                    <th class="px-3 py-2.5">LGA</th>
                                    <th class="px-2.5 py-2.5 text-right text-[#22E57A]">Agent PDP</th>
                                    <th class="px-2.5 py-2.5 text-right text-cyan-300">INEC PDP</th>
                                    <th class="px-2.5 py-2.5 text-right text-sky-300">INEC APC</th>
                                    <th class="px-2.5 py-2.5 text-right text-amber-300">INEC {{ $thirdPartyCode }}</th>
                                    <th class="px-2.5 py-2.5 text-center">Audit</th>
                                </tr>
                            </thead>
                            <tbody id="inec-compare-tbody" class="divide-y divide-white/[0.06]">
                                <tr><td colspan="6" class="p-6 text-center text-zinc-400">Loading comparison matrix...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- RIGHT TAB 2: Log Official INEC IReV / Collation Figure + Gemini Vision Scanner -->
                <div id="right-pane-inec-entry" class="hidden p-4 sm:p-5 space-y-4">
                    <div class="p-3.5 rounded-2xl bg-cyan-400/10 border border-cyan-400/30 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div>
                            <div class="text-xs font-extrabold text-cyan-300">✨ Gemini Vision IReV / EC8C Sheet Scanner</div>
                            <div class="text-[11px] text-zinc-300">Drop an INEC IReV sheet image to auto-fill official PDP, APC &amp; {{ $thirdPartyCode }} figures.</div>
                        </div>
                        <label class="px-3.5 py-2 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-[#04120B] text-xs font-extrabold cursor-pointer shrink-0 text-center">
                            📷 Scan INEC Sheet / PDF
                            <input type="file" id="inec-vision-file" accept="image/*,.pdf,application/pdf" class="hidden" onchange="window.scanSheetIntoForm('inec', this)">
                        </label>
                    </div>
                    <div id="inec-entry-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>
                    <div id="inec-preview-wrap" class="hidden p-2.5 rounded-2xl bg-black/55 border border-cyan-400/35 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img id="inec-preview-img" src="" alt="Scanned INEC Sheet" onclick="window.openSheetLightbox(this.src)" class="w-24 h-24 rounded-xl object-cover border border-white/15 cursor-pointer shrink-0">
                            <div class="text-xs space-y-1 min-w-0">
                                <div class="font-extrabold text-cyan-300">Attached Official INEC Sheet Preview</div>
                                <div class="text-[11px] text-zinc-300">This photo will be saved in the INEC Ledger. Tap thumbnail to zoom.</div>
                            </div>
                        </div>
                        <button type="button" onclick="window.clearScannedPreview('inec')" class="px-2.5 py-1.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 text-[11px] font-bold cursor-pointer shrink-0">
                            ✕ Remove
                        </button>
                    </div>

                    <form id="admin-inec-form" class="space-y-3 tv-hide">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <select id="inec-level" onchange="window.syncInecLevelFields()" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-cyan-400/40 text-xs font-bold text-cyan-200">
                                <option value="LGA">LGA Official Collation (Form EC8C)</option>
                                <option value="WARD">Ward Official Collation (Form EC8B)</option>
                                <option value="PU">Polling Unit IReV Sheet (Form EC8A)</option>
                            </select>
                            <select id="inec-lga" required class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white">
                                <option value="" disabled selected>Select LGA *</option>
                                @foreach($lgas as $lga)
                                    <option value="{{ $lga }}">{{ $lga }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="inec-ward-wrap" class="hidden space-y-1.5">
                            <select id="inec-ward" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                                <option value="">Select Ward</option>
                            </select>
                            <input type="text" id="inec-ward-other" placeholder="Enter Ward name" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                        </div>

                        <div id="inec-pu-wrap" class="hidden space-y-1.5">
                            <select id="inec-pu" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                                <option value="">Select Official Polling Unit</option>
                            </select>
                            <input type="text" id="inec-pu-other" placeholder="Enter Polling Unit name / code" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <div>
                                <label class="text-[10px] font-black text-[#22E57A] block mb-1">INEC PDP *</label>
                                <input type="number" id="inec-pdp" required min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-[#22E57A]/40 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-sky-300 block mb-1">INEC APC *</label>
                                <input type="number" id="inec-apc" required min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-amber-300 block mb-1">INEC {{ $thirdPartyCode }}</label>
                                <input type="number" id="inec-lp" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-zinc-300 block mb-1">Others</label>
                                <input type="number" id="inec-other" min="0" value="0" class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input type="url" id="inec-url" placeholder="IReV URL (optional)" class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                            <input type="text" id="inec-notes" placeholder="Collation note / AI read note" class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                        </div>

                        <button type="submit" id="inec-submit" class="w-full py-3 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-[#04120B] text-xs font-extrabold uppercase tracking-wider cursor-pointer">
                            ✓ Save Official INEC Tally &amp; Run Variance Audit
                        </button>
                    </form>
                </div>

                <!-- RIGHT TAB 3: INEC Express Multi-Sheet AI Dropzone + Official CSV/JSON Bulk Importer -->
                <div id="right-pane-inec-express" class="hidden p-4 sm:p-5 space-y-4">
                    <div id="inec-express-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>

                    <!-- Box 1: Multi-Sheet AI Dropzone -->
                    <div class="p-4 rounded-2xl bg-amber-400/[0.08] border border-amber-400/35 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-amber-300">⚡ INEC Express Multi-Sheet AI Dropzone (Up to 20 Sheets at Once)</div>
                                <div class="text-[11px] text-zinc-300">Download Form EC8A/EC8B/EC8C photos or PDFs from <strong class="text-white">inecelectionresults.ng</strong> and drop up to 20 files at once — Gemini Vision AI extracts all figures automatically.</div>
                            </div>
                            <label class="px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-[#04120B] text-xs font-extrabold cursor-pointer shrink-0 text-center">
                                📂 Select 1–20 IReV Sheets / PDFs
                                <input type="file" id="inec-express-files" multiple accept="image/*,.pdf,application/pdf" class="hidden" onchange="window.handleExpressBatchFiles(this.files)">
                            </label>
                        </div>

                        <div id="inec-express-dropzone"
                            ondragover="event.preventDefault(); this.classList.add('border-amber-300','bg-amber-400/15');"
                            ondragleave="this.classList.remove('border-amber-300','bg-amber-400/15');"
                            ondrop="event.preventDefault(); this.classList.remove('border-amber-300','bg-amber-400/15'); window.handleExpressBatchFiles(event.dataTransfer.files);"
                            class="p-4 rounded-xl border-2 border-dashed border-amber-400/35 bg-black/35 text-center text-xs text-zinc-300">
                            Drag &amp; drop official INEC IReV Form EC8A/EC8B/EC8C <strong class="text-white">JPG, PNG, WebP, or PDF</strong> files here
                        </div>

                        <div id="inec-express-progress" class="hidden space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-bold text-amber-200">
                                <span id="inec-express-prog-label">Scanning sheets with Gemini Vision AI...</span>
                                <span id="inec-express-prog-pct" class="font-mono-num">0%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                                <div id="inec-express-prog-bar" class="h-full bg-amber-400 transition-all duration-150" style="width:0%"></div>
                            </div>
                        </div>

                        <div id="inec-express-review-wrap" class="hidden space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="text-[11px] font-extrabold text-white">Review AI-Extracted Sheets Before Saving:</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="window.clearExpressBatch()" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-zinc-200 cursor-pointer">Clear</button>
                                    <button type="button" id="inec-express-save-btn" onclick="window.saveExpressBatchToInec()"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold cursor-pointer">
                                        ✓ Save All Checked to INEC Monitor
                                    </button>
                                </div>
                            </div>
                            <div id="inec-express-rows" class="space-y-2 max-h-[340px] overflow-y-auto pr-1"></div>
                        </div>
                    </div>

                    <!-- Box 2: Official INEC CSV / JSON Bulk Importer -->
                    <div class="p-4 rounded-2xl bg-white/[0.03] border border-cyan-400/30 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-cyan-300">📊 Official INEC CSV / JSON Bulk Importer</div>
                                <div class="text-[11px] text-zinc-300">Import official INEC or accredited party collation CSV/JSON exports (up to 300 rows at once).</div>
                            </div>
                            <button type="button" onclick="window.downloadSampleInecCsv()"
                                class="px-3 py-1.5 rounded-xl bg-white/[0.07] hover:bg-white/[0.15] border border-white/15 text-[11px] font-extrabold text-cyan-200 cursor-pointer shrink-0">
                                ⬇ Sample CSV
                            </button>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <input type="file" id="inec-csv-file" accept=".csv,.json,text/csv,application/json"
                                class="flex-1 text-xs text-zinc-300 bg-black/35 border border-white/15 rounded-xl p-2">
                            <button type="button" id="inec-csv-import-btn" onclick="window.submitBulkInecCsv()"
                                class="px-4 py-2.5 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-[#04120B] text-xs font-extrabold cursor-pointer shrink-0">
                                📥 Import CSV / JSON
                            </button>
                        </div>
                        <textarea id="inec-csv-paste" rows="3" placeholder="Or paste CSV/JSON here (e.g. level,lga,ward,polling_unit,pdp,apc,{{ strtolower($thirdPartyCode) }},other)"
                            class="w-full px-3 py-2 rounded-xl bg-black/35 border border-white/15 text-[11px] font-mono text-zinc-200"></textarea>
                    </div>
                </div>

                <!-- RIGHT TAB 4: Recent Official INEC Entries Ledger -->
                <div id="right-pane-ledger" class="hidden p-4 sm:p-5 space-y-2.5 max-h-[560px] overflow-y-auto">
                    <div id="inec-ledger-list" class="space-y-2.5"></div>
                </div>
            </section>
        </div>

        <!-- =================================================================== -->
        <!-- LIVE FIELD AGENT GPS TRACKING & SAFETY MAP (ONLINE + OFFLINE SYNC)  -->
        <!-- =================================================================== -->
        <section id="live-agent-map-section" class="panel-card rounded-3xl overflow-hidden border border-[#22E57A]/30">
            <div class="px-5 py-4 border-b border-white/10 bg-[#051F15]/90 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-[#22E57A]/20 border border-[#22E57A]/40 text-[10px] font-black uppercase tracking-wider text-[#22E57A]">Live Telemetry</span>
                        <h2 class="text-sm sm:text-base font-extrabold text-white">🗺️ Live Field Agent GPS Tracker &amp; Safety Map</h2>
                    </div>
                    <p class="text-[11px] text-zinc-300 mt-0.5">
                        Tracks on-shift agents online &amp; offline (via Auto-Sync breadcrumbs), battery levels, Dead-Man's-Switch silence alerts (&gt;30m), and instant 🚨 Panic SOS locations.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-1 rounded-xl bg-white/[0.05] border border-white/10 text-[11px] font-bold text-zinc-200 font-mono-num">
                        🟢 On Shift: <span id="map-cnt-shift" class="text-[#22E57A]">0</span> •
                        📡 Online: <span id="map-cnt-online" class="text-cyan-300">0</span> •
                        🔋 Low Bat: <span id="map-cnt-lowbat" class="text-amber-300">0</span> •
                        🚨 SOS: <span id="map-cnt-sos" class="text-rose-400">0</span>
                    </span>
                    <button type="button" id="btn-map-refresh" onclick="window.manualRefreshAgentMap(this)"
                        class="px-3 py-1.5 rounded-xl bg-white/[0.08] hover:bg-white/[0.16] active:scale-95 border border-white/15 text-xs font-bold text-white cursor-pointer transition-all">
                        ↻ Refresh Map
                    </button>
                    <a href="/admin/agent-gps-map"
                        class="px-3 py-1.5 rounded-xl bg-[#22E57A]/15 hover:bg-[#22E57A]/25 border border-[#22E57A]/40 text-[#22E57A] text-xs font-extrabold">
                        🟢 Full Live Map
                    </a>
                    <a href="/admin/offline-agents"
                        class="px-3 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/40 text-rose-200 text-xs font-extrabold">
                        📵 Offline / Dead
                    </a>
                    <a href="/download/agent-apk"
                        class="px-3 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold">
                        📲 Android APK
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12">
                <!-- Interactive Leaflet Map -->
                <div class="lg:col-span-8 relative min-h-[380px] sm:min-h-[440px] bg-[#06110D] border-b lg:border-b-0 lg:border-r border-white/10">
                    <div id="war-room-agent-map" class="w-full h-[380px] sm:h-[440px] z-10"></div>
                    <div class="absolute bottom-3 left-3 z-[400] px-3 py-1.5 rounded-xl bg-black/80 border border-white/15 text-[10px] font-bold text-zinc-200 flex items-center gap-3 backdrop-blur-md">
                        <span>🟢 Online</span>
                        <span>🟡 Offline / Low Bat</span>
                        <span>🔴 SOS / Silent</span>
                    </div>
                </div>

                <!-- Right: Live Agent Telemetry Roster & Breadcrumb Controls -->
                <div class="lg:col-span-4 p-4 space-y-3 bg-[#06100C]/90">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-white">Field Roster Telemetry</span>
                        <button type="button" onclick="window.clearMapTrail()" id="btn-clear-trail" class="hidden px-2 py-1 rounded-lg bg-white/10 text-[10px] font-bold text-amber-300 cursor-pointer">
                            ✕ Clear Trail
                        </button>
                    </div>
                    <div id="live-map-roster" class="space-y-2 max-h-[370px] overflow-y-auto pr-1">
                        <div class="text-center py-8 text-xs text-zinc-400">Loading agent GPS telemetry...</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =================================================================== -->
        <!-- PRIVATE ACCREDITED AGENT VIDEOS, PHOTOS & FIELD REPORTS DESK        -->
        <!-- =================================================================== -->
        <section id="agent-media-desk" class="panel-card rounded-3xl overflow-hidden border border-emerald-400/25">
            <div class="px-5 py-4 border-b border-white/10 bg-[#051F15]/85 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-emerald-400/15 border border-emerald-400/35 text-[10px] font-black uppercase tracking-wider text-[#22E57A]">Private Situation Desk</span>
                        <h2 class="text-sm sm:text-base font-extrabold text-white">🎥 Accredited Agent Videos, Photos &amp; Field Reports</h2>
                    </div>
                    <p class="text-[11px] text-zinc-300 mt-0.5">
                        Private uploads from accredited {{ $isOhanivo ? 'Ohanivo (Engr. Felix Igboke)' : 'Ebonyi Governorship (Dr. Ifeanyi Odii)' }} field agents. Not visible to the public unless you click <span class="text-[#22E57A] font-bold">Publish to Live Feed</span>.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-1 rounded-xl bg-white/[0.05] border border-white/10 text-[11px] font-bold text-zinc-200 font-mono-num">
                        Total: <span id="fr-cnt-total" class="text-white">0</span> • 🎥 <span id="fr-cnt-videos" class="text-emerald-300">0</span> • 📸 <span id="fr-cnt-images" class="text-cyan-300">0</span> • 📁 <span id="fr-cnt-files" class="text-amber-300">0</span> • 🚨 <span id="fr-cnt-sos" class="text-rose-300">0</span>
                    </span>
                    <select id="fr-filter-lga" onchange="window.loadFieldReports()" class="px-2.5 py-1.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                        <option value="ALL">All LGAs</option>
                        @foreach($lgas as $lga)
                            <option value="{{ $lga }}">{{ $lga }}</option>
                        @endforeach
                    </select>
                    <select id="fr-filter-type" onchange="window.loadFieldReports()" class="px-2.5 py-1.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                        <option value="ALL">All Uploads</option>
                        <option value="MEDIA">🎥 Videos, Photos &amp; Files</option>
                        <option value="FILE">📁 Files &amp; Docs</option>
                        <option value="REPORT">📝 Field Reports</option>
                        <option value="SOS">🚨 SOS Alerts</option>
                    </select>
                    <button type="button" onclick="window.openAgentManagerModal()"
                        class="px-3 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold cursor-pointer">
                        + Add Agent
                    </button>
                </div>
            </div>
            <div id="agent-field-reports-grid" class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <div class="col-span-full text-center py-8 text-xs text-zinc-400">Loading private field reports...</div>
            </div>
        </section>
    </main>

    <!-- =================================================================== -->
    <!-- MANAGE ACCREDITED FIELD AGENTS MODAL (UNLIMITED AGENTS + 6-DIGIT PIN) -->
    <!-- =================================================================== -->
    <div id="agent-manager-modal" class="fixed inset-0 z-[140] hidden items-start sm:items-center justify-center p-3 sm:p-5 bg-black/88 backdrop-blur-xl overflow-y-auto" onclick="if(event.target===this) window.closeAgentManagerModal()">
        <div class="panel-card rounded-3xl max-w-5xl w-full my-auto overflow-hidden border border-emerald-400/35 shadow-2xl">
            <div class="px-5 py-4 border-b border-white/10 bg-[#052417]/95 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-white">👥 Accredited Field Agents Directory</h3>
                    <p class="text-[11px] text-emerald-200/80">Create unlimited Polling Unit, Ward &amp; LGA agents with individual Phone + 6-Digit PIN access. Suspend or reset any agent in 1 click.</p>
                </div>
                <button type="button" onclick="window.closeAgentManagerModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer shrink-0">✕</button>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 max-h-[82dvh] overflow-y-auto">
                <!-- Left: Create New Accredited Agent Form -->
                <div class="lg:col-span-5 space-y-3">
                    <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#22E57A]">+ Accredit New Field Agent</div>
                        <div id="am-alert" class="hidden px-3 py-2 rounded-xl text-xs font-bold"></div>
                        <form id="am-create-form" class="space-y-2.5">
                            <!-- Step 1: Choose Candidate / Election Scope -->
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-black uppercase tracking-wider text-zinc-400">1. Choose Election / Candidate</label>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button type="button" id="am-race-btn-OHANIVO_REPS" onclick="window.setAgentModalRace('OHANIVO_REPS')"
                                        class="px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-200 cursor-pointer transition-all text-center leading-tight">
                                        ⚡ Igboke<br><span class="text-[9px] opacity-80">Ohanivo (3 LGAs)</span>
                                    </button>
                                    <button type="button" id="am-race-btn-EBONYI_GOV" onclick="window.setAgentModalRace('EBONYI_GOV')"
                                        class="px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-200 cursor-pointer transition-all text-center leading-tight">
                                        🏛️ Anyichuks<br><span class="text-[9px] opacity-80">Gov (13 LGAs)</span>
                                    </button>
                                    <button type="button" id="am-race-btn-BOTH" onclick="window.setAgentModalRace('BOTH')"
                                        class="px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-200 cursor-pointer transition-all text-center leading-tight">
                                        🛡️ Both<br><span class="text-[9px] opacity-80">Igboke + Odii</span>
                                    </button>
                                </div>
                                <input type="hidden" id="am-races" value="{{ $isOhanivo ? 'OHANIVO_REPS' : 'EBONYI_GOV' }}">
                                <div id="am-race-info" class="px-3 py-2 rounded-xl text-[11px] font-semibold border border-emerald-400/30 bg-emerald-950/35 text-emerald-100"></div>
                            </div>

                            <!-- Step 2: Agent Identity & PIN -->
                            <input type="text" id="am-name" required maxlength="120" placeholder="Agent Full Name *"
                                class="w-full px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="tel" id="am-phone" required maxlength="40" placeholder="Phone / WhatsApp *"
                                    class="w-full px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                                <input type="text" id="am-pin" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="6-Digit PIN (auto if blank)"
                                    class="w-full px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs font-mono-num text-white">
                            </div>
                            <input type="text" id="am-role" maxlength="80" value="Polling Unit Agent" placeholder="Role (e.g. Polling Unit / Ward Agent)"
                                class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">

                            <!-- Campaign Device Recovery Email (Optional — Find Hub / Apple ID) -->
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                                <select id="am-device-platform" class="sm:col-span-2 px-2.5 py-2 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                                    <option value="ANDROID">🤖 Android (Find Hub)</option>
                                    <option value="IOS">🍎 iPhone (Find My)</option>
                                </select>
                                <input type="email" id="am-recovery-email" maxlength="160" placeholder="Recovery Email (Find Hub / Apple ID — optional)"
                                    class="sm:col-span-3 px-3 py-2 rounded-xl bg-white/[0.04] border border-sky-400/25 text-xs text-white">
                            </div>

                            <!-- Step 3: Cascading LGA -> Ward -> Official Polling Unit -->
                            <div class="space-y-2 pt-1 border-t border-white/[0.08]">
                                <label id="am-loc-label" class="block text-[10px] font-black uppercase tracking-wider text-zinc-400">2. Assign Location (LGA → Ward → Polling Unit)</label>
                                <select id="am-lga" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                                    <option value="">Select LGA (optional)</option>
                                </select>
                                <div class="space-y-1">
                                    <select id="am-ward" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                                        <option value="">Select Official Ward (optional)</option>
                                    </select>
                                    <input type="text" id="am-ward-other" placeholder="Enter Ward name" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                                </div>
                                <div class="space-y-1">
                                    <select id="am-pu" class="w-full px-3 py-2.5 rounded-xl bg-[#071115] border border-emerald-400/35 text-xs text-white cursor-pointer">
                                        <option value="">Select Official Polling Unit (optional)</option>
                                    </select>
                                    <input type="text" id="am-pu-other" placeholder="Enter Polling Unit name / code" class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                                </div>
                            </div>

                            <button type="submit" id="am-create-btn"
                                class="w-full py-2.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold uppercase tracking-wider cursor-pointer">
                                ✓ Create Accredited Agent &amp; Issue PIN
                            </button>
                        </form>
                    </div>

                    <!-- Issued PIN / WhatsApp Invite Card (Shown immediately on create or PIN reset) -->
                    <div id="am-pin-box" class="hidden p-4 rounded-2xl bg-amber-400/12 border border-amber-400/45 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-amber-300">🔑 Agent Access Issued (Shown Once)</span>
                            <span id="am-issued-pin" class="px-2.5 py-1 rounded-lg bg-black/50 border border-amber-400/50 text-base font-black font-mono-num tracking-widest text-white">------</span>
                        </div>
                        <textarea id="am-wa-text" rows="5" readonly class="w-full p-2.5 rounded-xl bg-black/40 border border-white/15 text-[11px] font-mono text-emerald-100"></textarea>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window.copyIssuedAgentInvite(this)"
                                class="flex-1 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-[#04120B] text-xs font-extrabold cursor-pointer">
                                📋 Copy WhatsApp Invite
                            </button>
                            <a id="am-wa-link" href="#" target="_blank" rel="noopener"
                                class="flex-1 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold text-center">
                                💬 Open WhatsApp
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right: Searchable Directory of All Accredited Agents -->
                <div class="lg:col-span-7 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="search" id="am-search" oninput="window.loadAgentsList()" placeholder="Search name, phone, code, LGA or ward..."
                            class="flex-1 min-w-[180px] px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-xs text-white">
                        <select id="am-filter-race" onchange="window.loadAgentsList()" class="px-3 py-2 rounded-xl bg-[#071115] border border-white/15 text-xs text-white cursor-pointer">
                            <option value="ALL">All Races</option>
                            <option value="OHANIVO_REPS">Ohanivo (Igboke)</option>
                            <option value="EBONYI_GOV">Ebonyi Gov (Anyichuks)</option>
                        </select>
                        <span id="am-counts" class="text-[11px] font-bold text-emerald-300 font-mono-num">0 active</span>
                    </div>
                    <div id="am-agents-list" class="space-y-2 max-h-[520px] overflow-y-auto pr-1">
                        <div class="text-center py-8 text-xs text-zinc-400">Loading accredited agents...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fullscreen Sheet Photo Lightbox -->
    <div id="sheet-lightbox" class="fixed inset-0 z-[150] hidden items-center justify-center bg-black/92 backdrop-blur-lg p-4" onclick="this.classList.add('hidden'); this.classList.remove('flex');">
        <img id="sheet-lightbox-img" src="" alt="Form EC8A Sheet" class="max-w-full max-h-[90dvh] rounded-2xl border border-white/20 shadow-2xl">
    </div>

    <script src="{{ asset('js/ebonyi-wards.js') }}?v=6"></script>
    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            const RACE = @json($race);
            const IS_OHANIVO = RACE === 'OHANIVO_REPS';
            const THIRD = @json($thirdPartyCode);
            const ALLOWED_LGAS = @json($lgas);
            const TOTAL_PUS = {{ (int) $totalOfficialPus }};
            const TOTAL_WARDS = {{ (int) $totalOfficialWards }};
            const ELECTION_ISO = @json($electionDateIso);
            const AGENT_UPLOAD_PATH = @json($agentUploadUrl);
            const WAR_ROOM_LOGIN_URL = '/war-room-login?next=' + encodeURIComponent(IS_OHANIVO ? '/admin/ohanivo-war-room' : '/admin/war-room');

            let lastState = null;
            let drillLevel = 'LGA';
            let drillLga = '';
            let drillWard = '';
            let lastAgentFile = null;
            let lastInecFile = null;

            const esc = (s) => String(s ?? '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            const fmt = (n) => Number(n || 0).toLocaleString();

            // Live Election Countdown Pill (desktop + mobile)
            (function updateCountdown() {
                const els = [document.getElementById('hdr-countdown'), document.getElementById('hdr-countdown-mob')].filter(Boolean);
                if (!els.length) return;
                const diff = new Date(ELECTION_ISO).getTime() - Date.now();
                const txt = diff <= 0
                    ? 'ELECTION DAY LIVE'
                    : `${Math.floor(diff / 86400000)}d ${Math.floor((diff % 86400000) / 3600000)}h to Polls`;
                els.forEach((el) => { el.textContent = txt; });
            })();

            window.copyAgentUploadLink = function (btn) {
                const url = window.location.origin + AGENT_UPLOAD_PATH;
                navigator.clipboard?.writeText(url).then(() => {
                    const orig = btn.textContent;
                    btn.textContent = '✓ Link Copied!';
                    setTimeout(() => { btn.textContent = orig; }, 2000);
                }).catch(() => {
                    window.prompt('Copy this Agent Upload Link:', url);
                });
            };

            window.openSheetLightbox = function (src) {
                const lb = document.getElementById('sheet-lightbox');
                document.getElementById('sheet-lightbox-img').src = src;
                lb.classList.remove('hidden');
                lb.classList.add('flex');
            };

            window.switchLeftTab = function (tab) {
                ['drill', 'queue', 'entry'].forEach((t) => {
                    document.getElementById('left-pane-' + t)?.classList.toggle('hidden', t !== tab);
                    const btn = document.getElementById('ltab-' + t);
                    if (btn) {
                        btn.className = t === tab
                            ? 'px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer'
                            : 'px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer';
                    }
                });
            };

            window.switchRightTab = function (tab) {
                ['compare', 'inec-entry', 'inec-express', 'ledger'].forEach((t) => {
                    document.getElementById('right-pane-' + t)?.classList.toggle('hidden', t !== tab);
                    const btn = document.getElementById('rtab-' + t);
                    if (btn) {
                        btn.className = t === tab
                            ? 'px-3 py-1.5 rounded-xl text-xs font-extrabold bg-cyan-400 text-[#04120B] cursor-pointer'
                            : 'px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.06] text-zinc-200 hover:bg-white/[0.12] cursor-pointer';
                    }
                });
            };

            window.syncInecLevelFields = function () {
                const lvl = document.getElementById('inec-level').value;
                document.getElementById('inec-ward-wrap').classList.toggle('hidden', lvl === 'LGA');
                document.getElementById('inec-pu-wrap').classList.toggle('hidden', lvl !== 'PU');
                document.getElementById('inec-ward').required = (lvl !== 'LGA');
                document.getElementById('inec-pu').required = (lvl === 'PU');
            };

            function renderDecisionBanner(data) {
                const at = data.agent_totals;
                const sp = data.spread;
                const pr = data.projection;

                const syncEl = document.getElementById('hdr-sync-time');
                if (syncEl) syncEl.textContent = data.synced_at || '--:--';
                const syncMob = document.getElementById('hdr-sync-time-mob');
                if (syncMob) syncMob.textContent = data.synced_at || '--:--';
                const sosPill = document.getElementById('hdr-sos-pill');
                if (data.open_sos_count > 0) {
                    document.getElementById('hdr-sos-count').textContent = data.open_sos_count;
                    sosPill.classList.remove('hidden');
                } else {
                    sosPill.classList.add('hidden');
                }

                const rib = document.getElementById('projection-ribbon');
                document.getElementById('projection-label').textContent = pr.label;
                document.getElementById('projection-note').textContent = pr.note;
                if (pr.code === 'PROJECTED_PDP_VICTORY') {
                    rib.className = 'rounded-2xl px-4 py-3.5 bg-gradient-to-r from-[#063822] via-[#0A4D2F] to-[#063822] border-2 border-[#22E57A] flex flex-col lg:flex-row lg:items-center justify-between gap-2 shadow-lg shadow-[#22E57A]/20';
                } else if (pr.code === 'PDP_LEADING') {
                    rib.className = 'rounded-2xl px-4 py-3 bg-[#06281A] border border-[#22E57A]/45 flex flex-col lg:flex-row lg:items-center justify-between gap-2';
                } else if (pr.code === 'OPPOSITION_LEADING') {
                    rib.className = 'rounded-2xl px-4 py-3 bg-rose-950/50 border border-rose-500/45 flex flex-col lg:flex-row lg:items-center justify-between gap-2';
                } else {
                    rib.className = 'rounded-2xl px-4 py-3 bg-white/[0.04] border border-white/12 flex flex-col lg:flex-row lg:items-center justify-between gap-2';
                }

                document.getElementById('kpi-pdp-votes').textContent = fmt(at.pdp);
                document.getElementById('kpi-pdp-share').textContent = at.pdp_share + '%';
                const leadSign = at.lead_votes >= 0 ? '+' : '';
                document.getElementById('kpi-lead-delta').textContent = `Margin vs ${at.top_opponent || 'APC'}: ${leadSign}${fmt(at.lead_votes)} votes`;

                document.getElementById('kpi-apc-votes').textContent = fmt(at.apc);
                document.getElementById('kpi-apc-share').textContent = at.apc_share + '%';
                document.getElementById('kpi-lp-votes').textContent = fmt(at.lp);
                document.getElementById('kpi-lp-share').textContent = (at.lp_share || 0) + '%';
                document.getElementById('kpi-other-votes').textContent = fmt(at.other);

                document.getElementById('kpi-spread-count').textContent = sp.pdp_count;
                const pills = document.getElementById('kpi-spread-pills');
                pills.innerHTML = (data.lgas || []).map((row) => {
                    const hit = row.agent.has_25pct;
                    const shortName = row.lga.replace(' (Edda)', '').replace('Afikpo ', 'Af.');
                    const tip = IS_OHANIVO
                        ? `${row.lga}: PDP ${row.agent.pdp_pct}% (${hit ? 'Leading' : 'Not leading'})`
                        : `${row.lga}: ${row.agent.pdp_pct}% PDP`;
                    return `<span title="${esc(tip)}" class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${hit ? 'bg-[#22E57A] text-[#04120B]' : 'bg-white/[0.07] text-zinc-400'}">${esc(shortName)}</span>`;
                }).join('');

                document.getElementById('kpi-verified-pus').textContent = fmt(at.verified_pus);
                document.getElementById('kpi-cov-pct').textContent = at.coverage_pct + '%';
                document.getElementById('kpi-cov-bar').style.width = Math.min(100, at.coverage_pct) + '%';
                document.getElementById('kpi-wards-rep').textContent = `${at.wards_reporting}/${TOTAL_WARDS}`;
                document.getElementById('kpi-proj-pdp').textContent = fmt(pr.projected_pdp);

                const zWrap = document.getElementById('zone-momentum-row');
                zWrap.innerHTML = Object.entries(data.zones || {}).map(([zName, z]) => {
                    const tot = z.pdp + z.apc + z.lp + z.other;
                    const pdpP = tot > 0 ? Math.round((z.pdp / tot) * 100) : 0;
                    const apcP = tot > 0 ? Math.round((z.apc / tot) * 100) : 0;
                    const thirdP = tot > 0 ? Math.round((z.lp / tot) * 100) : 0;
                    return `
                        <div class="p-3 rounded-2xl bg-black/35 border border-white/[0.08] space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-extrabold text-white">${esc(zName)}</span>
                                <span class="font-mono-num text-[11px] text-zinc-400">${z.verified_pus}/${z.official_pus} PUs</span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] font-mono-num">
                                <span class="text-[#22E57A] font-bold">PDP ${fmt(z.pdp)} (${pdpP}%)</span>
                                <span class="text-sky-300">APC ${fmt(z.apc)} (${apcP}%)</span>
                                <span class="text-amber-300">${esc(THIRD)} ${fmt(z.lp)} (${thirdP}%)</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-white/10 overflow-hidden flex">
                                <div class="bg-[#22E57A]" style="width:${pdpP}%"></div>
                                <div class="bg-sky-400" style="width:${apcP}%"></div>
                                <div class="bg-amber-400" style="width:${thirdP}%"></div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            function renderLgaDrillTable(lgas) {
                document.getElementById('drill-crumb-links').innerHTML = `<span class="text-[#22E57A]">${IS_OHANIVO ? 'OHANIVO (3 LGAs)' : 'Ebonyi State (13 LGAs)'}</span>`;
                document.getElementById('drill-thead-row').innerHTML = `
                    <th class="px-3 py-2.5">LGA (Click to open Wards)</th>
                    <th class="px-2.5 py-2.5 text-right text-[#22E57A]">PDP</th>
                    <th class="px-2.5 py-2.5 text-right text-sky-300">APC</th>
                    <th class="px-2.5 py-2.5 text-right text-amber-300">${esc(THIRD)}</th>
                    <th class="px-2.5 py-2.5 text-right">PUs</th>
                    <th class="px-2.5 py-2.5 text-center">${IS_OHANIVO ? 'Lead' : '25%'}</th>
                `;
                document.getElementById('drill-tbody').innerHTML = lgas.map((r) => {
                    const a = r.agent;
                    return `
                        <tr data-lga="${esc(r.lga)}" onclick="window.openWardDrill(this.dataset.lga)" class="hover:bg-[#22E57A]/10 cursor-pointer transition-colors">
                            <td class="px-3 py-2.5 font-bold text-white">
                                <div>${esc(r.lga)}</div>
                                <div class="text-[10px] text-zinc-400 font-normal">${a.wards_reporting}/${r.official_wards} wards • ${a.coverage_pct}% PUs</div>
                            </td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num font-extrabold text-[#22E57A]">${fmt(a.pdp)}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-sky-300">${fmt(a.apc)}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-amber-300">${fmt(a.lp)}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-zinc-200">
                                ${a.verified_pus}/${r.official_pus}
                                ${a.pending_pus > 0 ? `<span class="block text-[9px] text-amber-300">+${a.pending_pus} pending</span>` : ''}
                            </td>
                            <td class="px-2.5 py-2.5 text-center">
                                ${a.has_25pct ? '<span class="px-1.5 py-0.5 rounded bg-[#22E57A]/20 text-[#22E57A] font-black text-[10px]">✓</span>' : '<span class="text-zinc-500">—</span>'}
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            window.openLgaDrill = function () {
                drillLevel = 'LGA';
                drillLga = '';
                drillWard = '';
                if (lastState) renderLgaDrillTable(lastState.lgas || []);
            };

            window.openWardDrill = async function (lga) {
                drillLevel = 'WARD';
                drillLga = lga;
                drillWard = '';
                document.getElementById('drill-crumb-links').innerHTML = `
                    <button type="button" onclick="window.openLgaDrill()" class="text-zinc-300 hover:text-[#22E57A] underline cursor-pointer">${IS_OHANIVO ? '3 LGAs' : '13 LGAs'}</button>
                    <span>/</span>
                    <span class="text-[#22E57A]">${esc(lga)} Wards</span>
                `;
                document.getElementById('drill-tbody').innerHTML = '<tr><td colspan="6" class="p-6 text-center text-zinc-400">Loading wards...</td></tr>';
                const res = await fetch('/api/admin/war-room/drilldown?race=' + encodeURIComponent(RACE) + '&lga=' + encodeURIComponent(lga), { headers: { Accept: 'application/json' } });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                const d = await res.json().catch(() => ({}));
                if (!res.ok) {
                    document.getElementById('drill-tbody').innerHTML = `<tr><td colspan="6" class="p-6 text-center text-rose-300">${esc(d.error || 'Could not load wards.')}</td></tr>`;
                    return;
                }
                document.getElementById('drill-thead-row').innerHTML = `
                    <th class="px-3 py-2.5">Ward (Click to open PUs)</th>
                    <th class="px-2.5 py-2.5 text-right text-[#22E57A]">PDP</th>
                    <th class="px-2.5 py-2.5 text-right text-sky-300">APC</th>
                    <th class="px-2.5 py-2.5 text-right text-amber-300">${esc(THIRD)}</th>
                    <th class="px-2.5 py-2.5 text-right">PUs</th>
                    <th class="px-2.5 py-2.5 text-right text-cyan-300">INEC PDP</th>
                `;
                document.getElementById('drill-tbody').innerHTML = (d.items || []).map((w) => `
                    <tr data-lga="${esc(lga)}" data-ward="${esc(w.ward)}" onclick="window.openPuDrill(this.dataset.lga, this.dataset.ward)" class="hover:bg-[#22E57A]/10 cursor-pointer transition-colors">
                        <td class="px-3 py-2.5 font-bold text-white">${esc(w.ward)}</td>
                        <td class="px-2.5 py-2.5 text-right font-mono-num font-extrabold text-[#22E57A]">${fmt(w.agent_pdp)}</td>
                        <td class="px-2.5 py-2.5 text-right font-mono-num text-sky-300">${fmt(w.agent_apc)}</td>
                        <td class="px-2.5 py-2.5 text-right font-mono-num text-amber-300">${fmt(w.agent_lp)}</td>
                        <td class="px-2.5 py-2.5 text-right font-mono-num text-zinc-200">
                            ${w.verified_pus}/${w.official_pus}
                            ${w.pending_pus > 0 ? `<span class="block text-[9px] text-amber-300">+${w.pending_pus} pend</span>` : ''}
                        </td>
                        <td class="px-2.5 py-2.5 text-right font-mono-num text-cyan-300">${w.inec_entries > 0 ? fmt(w.inec_pdp) : '—'}</td>
                    </tr>
                `).join('');
            };

            window.openPuDrill = async function (lga, ward) {
                drillLevel = 'PU';
                drillLga = lga;
                drillWard = ward;
                document.getElementById('drill-crumb-links').innerHTML = `
                    <button type="button" onclick="window.openLgaDrill()" class="text-zinc-300 hover:text-[#22E57A] underline cursor-pointer">${IS_OHANIVO ? '3 LGAs' : '13 LGAs'}</button>
                    <span>/</span>
                    <button type="button" data-lga="${esc(lga)}" onclick="window.openWardDrill(this.dataset.lga)" class="text-zinc-300 hover:text-[#22E57A] underline cursor-pointer">${esc(lga)}</button>
                    <span>/</span>
                    <span class="text-[#22E57A]">${esc(ward)}</span>
                `;
                document.getElementById('drill-tbody').innerHTML = '<tr><td colspan="6" class="p-6 text-center text-zinc-400">Loading official Polling Units...</td></tr>';
                const res = await fetch('/api/admin/war-room/drilldown?race=' + encodeURIComponent(RACE) + '&lga=' + encodeURIComponent(lga) + '&ward=' + encodeURIComponent(ward), { headers: { Accept: 'application/json' } });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                const d = await res.json().catch(() => ({}));
                if (!res.ok) {
                    document.getElementById('drill-tbody').innerHTML = `<tr><td colspan="6" class="p-6 text-center text-rose-300">${esc(d.error || 'Could not load Polling Units.')}</td></tr>`;
                    return;
                }
                document.getElementById('drill-thead-row').innerHTML = `
                    <th class="px-3 py-2.5">Official Polling Unit</th>
                    <th class="px-2.5 py-2.5 text-center">Status</th>
                    <th class="px-2.5 py-2.5 text-right text-[#22E57A]">PDP</th>
                    <th class="px-2.5 py-2.5 text-right text-sky-300">APC</th>
                    <th class="px-2.5 py-2.5 text-right text-amber-300">${esc(THIRD)}</th>
                    <th class="px-2.5 py-2.5 text-center">Sheet</th>
                `;
                document.getElementById('drill-tbody').innerHTML = (d.items || []).map((pu) => {
                    const stBadge = pu.status === 'VERIFIED'
                        ? '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] text-[9px] font-black">VERIFIED</span>'
                        : (pu.status === 'PENDING'
                            ? '<span class="px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-300 text-[9px] font-black">PENDING</span>'
                            : '<span class="px-2 py-0.5 rounded-full bg-white/[0.06] text-zinc-400 text-[9px] font-bold">AWAITING</span>');
                    const rowCls = pu.has_discrepancy ? 'bg-rose-950/50' : '';
                    return `
                        <tr class="${rowCls}">
                            <td class="px-3 py-2.5">
                                <div class="font-bold text-white">PU ${esc(pu.pu_num)} • ${esc(pu.name)}</div>
                                <div class="text-[10px] font-mono-num text-zinc-400">${esc(pu.code)}</div>
                            </td>
                            <td class="px-2.5 py-2.5 text-center">${stBadge}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num font-extrabold text-[#22E57A]">${pu.agent ? fmt(pu.agent.pdp) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-sky-300">${pu.agent ? fmt(pu.agent.apc) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-amber-300">${pu.agent ? fmt(pu.agent.lp) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-center">
                                ${pu.agent ? `<div class="inline-flex items-center gap-1">${pu.agent.sheet_image_path ? `<button type="button" data-src="${esc(pu.agent.sheet_image_path)}" onclick="window.openSheetLightbox(this.dataset.src)" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-[10px] font-bold text-white cursor-pointer">View</button>` : ''}<button type="button" data-id="${pu.agent.id}" data-label="${esc(pu.full_label)}" onclick="window.deleteAgentSheet(Number(this.dataset.id), this.dataset.label)" title="Delete uploaded result &amp; photo" class="px-2 py-1 rounded bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 text-[10px] font-bold cursor-pointer">🗑</button></div>` : '—'}
                            </td>
                        </tr>
                    `;
                }).join('');
            };

            function renderPendingQueue(queue) {
                document.getElementById('pending-badge-count').textContent = queue.length;
                const el = document.getElementById('pending-queue-list');
                if (!queue.length) {
                    el.innerHTML = '<div class="p-6 text-center text-xs text-zinc-400 rounded-2xl bg-white/[0.02] border border-white/10">No pending agent Form EC8A sheets awaiting verification.</div>';
                    return;
                }
                el.innerHTML = queue.map((q) => `
                    <div class="p-3.5 rounded-2xl bg-black/45 border ${q.has_verified_duplicate ? 'border-amber-400/60' : 'border-white/12'} space-y-2.5" id="qcard-${q.id}">
                        <div class="flex items-start gap-3">
                            <img src="${esc(q.sheet_image_path)}" data-src="${esc(q.sheet_image_path)}" onclick="window.openSheetLightbox(this.dataset.src)" class="w-20 h-20 rounded-xl object-cover border border-white/15 cursor-pointer shrink-0">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold text-white truncate">${esc(q.lga)} • ${esc(q.ward)}</span>
                                    <span class="text-[10px] text-zinc-400 shrink-0">${esc(q.time_ago)}</span>
                                </div>
                                <div class="text-[11px] text-emerald-300 font-semibold truncate">${esc(q.polling_unit)}</div>
                                <div class="text-[10px] text-zinc-400">Agent: ${esc(q.submitter_name)} ${q.submitter_phone ? '• ' + esc(q.submitter_phone) : ''}</div>
                                ${q.has_verified_duplicate ? '<div class="text-[10px] font-bold text-amber-300">⚠️ This PU already has a verified sheet — verifying will replace it (no double-count).</div>' : ''}
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5">
                            <div><label class="text-[9px] text-[#22E57A] font-bold">PDP</label><input id="qpdp-${q.id}" type="number" min="0" value="${q.pdp_votes}" class="w-full px-2 py-1 rounded-lg bg-white/[0.06] border border-[#22E57A]/40 text-xs font-mono-num text-white"></div>
                            <div><label class="text-[9px] text-sky-300 font-bold">APC</label><input id="qapc-${q.id}" type="number" min="0" value="${q.apc_votes}" class="w-full px-2 py-1 rounded-lg bg-white/[0.06] border border-white/15 text-xs font-mono-num text-white"></div>
                            <div><label class="text-[9px] text-amber-300 font-bold">${esc(THIRD)}</label><input id="qlp-${q.id}" type="number" min="0" value="${q.lp_votes}" class="w-full px-2 py-1 rounded-lg bg-white/[0.06] border border-white/15 text-xs font-mono-num text-white"></div>
                            <div><label class="text-[9px] text-zinc-300 font-bold">Other</label><input id="qoth-${q.id}" type="number" min="0" value="${q.other_votes}" class="w-full px-2 py-1 rounded-lg bg-white/[0.06] border border-white/15 text-xs font-mono-num text-white"></div>
                        </div>
                        <div id="qai-${q.id}" class="hidden text-[11px] px-2.5 py-1.5 rounded-lg bg-amber-400/10 border border-amber-400/30 text-amber-200"></div>
                        <div class="flex items-center gap-2">
                            <button type="button" data-id="${q.id}" data-path="${esc(q.sheet_image_path)}" onclick="window.aiScanQueuedSheet(Number(this.dataset.id), this.dataset.path)" class="px-3 py-1.5 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/40 text-amber-300 text-[11px] font-extrabold cursor-pointer">
                                ✨ AI Read Sheet
                            </button>
                            <button type="button" onclick="window.verifyQueuedSheet(${q.id})" class="flex-1 py-1.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-[11px] font-extrabold cursor-pointer">
                                ✓ Verify &amp; Count Live
                            </button>
                            <button type="button" data-id="${q.id}" data-label="${esc(q.lga + ' • ' + q.ward + ' • ' + q.polling_unit)}" onclick="window.deleteAgentSheet(Number(this.dataset.id), this.dataset.label)" class="px-3 py-1.5 rounded-xl bg-rose-600/20 hover:bg-rose-600/40 border border-rose-500/45 text-rose-200 text-[11px] font-extrabold cursor-pointer" title="Delete erroneous upload">
                                🗑 Delete
                            </button>
                        </div>
                    </div>
                `).join('');
            }

            function renderInecPanel(data) {
                const it = data.inec_totals;
                document.getElementById('inec-kpi-pdp').textContent = fmt(it.pdp);
                document.getElementById('inec-kpi-apc').textContent = fmt(it.apc);
                document.getElementById('inec-kpi-third').textContent = fmt(it.lp);
                document.getElementById('inec-kpi-lgas').textContent = it.lgas_reporting;

                const alerts = data.discrepancies || [];
                const box = document.getElementById('discrepancy-alert-box');
                const fmtSigned = (n) => (n > 0 ? '+' : '') + fmt(n);
                if (alerts.length > 0) {
                    box.classList.remove('hidden');
                    document.getElementById('discrepancy-alert-items').innerHTML = alerts.map((d) => {
                        const covNote = d.is_partial_agent
                            ? `<span class="px-1.5 py-0.5 rounded bg-amber-400/20 text-amber-200 text-[9px] font-bold">Partial Agent ${d.agent_verified_pus}/${d.official_pus} PUs</span>`
                            : `<span class="px-1.5 py-0.5 rounded bg-rose-600/40 text-white text-[9px] font-black">100% PUs VERIFIED • EXACT MISMATCH</span>`;
                        const diffs = [];
                        if (d.pdp_diff !== 0) diffs.push(`PDP <span class="text-rose-300 font-black">${fmtSigned(d.pdp_diff)}</span> (Ag ${fmt(d.agent_pdp)} vs INEC ${fmt(d.inec_pdp)})`);
                        if (d.apc_diff !== 0) diffs.push(`APC <span class="text-rose-300 font-black">${fmtSigned(d.apc_diff)}</span> (Ag ${fmt(d.agent_apc)} vs INEC ${fmt(d.inec_apc)})`);
                        if ((d.third_diff || 0) !== 0) diffs.push(`${esc(THIRD)} <span class="text-rose-300 font-black">${fmtSigned(d.third_diff)}</span> (Ag ${fmt(d.agent_third)} vs INEC ${fmt(d.inec_third)})`);
                        if (!diffs.length) diffs.push(`Total <span class="text-rose-300 font-black">${fmtSigned(d.total_diff)}</span>`);
                        return `<div class="flex flex-wrap items-center justify-between gap-2 bg-black/40 px-2.5 py-1.5 rounded-lg">
                            <span class="font-extrabold text-white flex items-center gap-1.5">${esc(d.lga)} (${esc(d.inec_level)}) ${covNote}</span>
                            <span class="font-mono-num text-[11px]">${diffs.join(' • ')}</span>
                        </div>`;
                    }).join('');
                } else {
                    box.classList.add('hidden');
                }

                document.getElementById('inec-compare-tbody').innerHTML = (data.lgas || []).map((r) => {
                    const a = r.agent;
                    const i = r.inec;
                    const d = r.discrepancy;
                    let badge = '<span class="text-zinc-500 text-[10px]">Pending</span>';
                    if (d.has_alert) {
                        const badgeText = d.pdp_diff !== 0
                            ? `PDP ${fmtSigned(d.pdp_diff)}`
                            : (d.apc_diff !== 0
                                ? `APC ${fmtSigned(d.apc_diff)}`
                                : ((d.third_diff || 0) !== 0
                                    ? `${esc(THIRD)} ${fmtSigned(d.third_diff)}`
                                    : `TOT ${fmtSigned(d.total_diff)}`));
                        badge = `<span class="px-2 py-0.5 rounded-full bg-rose-600/30 border border-rose-500/60 text-rose-200 font-black text-[10px] whitespace-nowrap">🚨 ${badgeText}</span>`;
                    } else if (i.entries_count > 0 && a.verified_pus > 0) {
                        badge = '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] font-black text-[10px]">✓ MATCH</span>';
                    } else if (i.entries_count > 0) {
                        badge = `<span class="px-2 py-0.5 rounded-full bg-cyan-400/20 text-cyan-300 font-bold text-[10px]">${esc(i.level)}</span>`;
                    }
                    return `
                        <tr class="${d.has_alert ? 'bg-rose-950/40' : 'hover:bg-white/[0.03]'}">
                            <td class="px-3 py-2.5 font-bold text-white">${esc(r.lga)}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-[#22E57A] font-bold">${a.verified_pus > 0 ? fmt(a.pdp) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-cyan-300 font-bold">${i.entries_count > 0 ? fmt(i.pdp) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-sky-300">${i.entries_count > 0 ? fmt(i.apc) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-right font-mono-num text-amber-300">${i.entries_count > 0 ? fmt(i.lp) : '—'}</td>
                            <td class="px-2.5 py-2.5 text-center">${badge}</td>
                        </tr>
                    `;
                }).join('');

                const led = document.getElementById('inec-ledger-list');
                const rows = data.recent_inec_entries || [];
                led.innerHTML = rows.length === 0
                    ? '<div class="p-6 text-center text-xs text-zinc-400 rounded-2xl bg-white/[0.02] border border-white/10">No official INEC entries logged yet. Use "Log / Scan INEC" to enter Form EC8C / IReV results.</div>'
                    : rows.map((e) => `
                        <div class="p-3 rounded-2xl bg-black/45 border border-white/10 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                ${e.sheet_image_path ? `<img src="${esc(e.sheet_image_path)}" data-src="${esc(e.sheet_image_path)}" onclick="window.openSheetLightbox(this.dataset.src)" class="w-14 h-14 rounded-xl object-cover border border-cyan-400/35 cursor-pointer shrink-0" title="Click to view full INEC sheet">` : ''}
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded bg-cyan-400/20 text-cyan-300 text-[9px] font-black">${esc(e.level)}</span>
                                        <span class="text-xs font-extrabold text-white truncate">${esc(e.lga)}${e.ward ? ' • ' + esc(e.ward) : ''}</span>
                                    </div>
                                    ${e.polling_unit ? `<div class="text-[10px] text-zinc-400 truncate">${esc(e.polling_unit)}</div>` : ''}
                                    <div class="text-[11px] font-mono-num pt-1">
                                        <span class="text-[#22E57A] font-bold">PDP: ${fmt(e.pdp_votes)}</span> •
                                        <span class="text-sky-300">APC: ${fmt(e.apc_votes)}</span> •
                                        <span class="text-amber-300">${esc(THIRD)}: ${fmt(e.lp_votes)}</span>
                                        <span class="text-zinc-500 ml-1">(${esc(e.updated_at)})</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                ${e.sheet_image_path ? `<button type="button" data-src="${esc(e.sheet_image_path)}" onclick="window.openSheetLightbox(this.dataset.src)" class="px-2.5 py-1 rounded-lg bg-cyan-400/15 hover:bg-cyan-400/25 text-cyan-200 text-[10px] font-bold cursor-pointer">View Sheet</button>` : ''}
                                <button type="button" onclick="window.deleteInecEntry(${e.id})" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 text-rose-300 text-[10px] font-bold cursor-pointer">Delete</button>
                            </div>
                        </div>
                    `).join('');
            }

            window.refreshWarRoom = async function (forceDrillRefresh = false) {
                try {
                    const res = await fetch('/api/admin/war-room/state?race=' + encodeURIComponent(RACE) + '&_t=' + Date.now(), {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return false; }
                    const data = await res.json();
                    if (data.status !== 'ok') return false;
                    lastState = data;
                    renderDecisionBanner(data);
                    renderPendingQueue(data.pending_queue || []);
                    renderInecPanel(data);
                    if (drillLevel === 'LGA') {
                        renderLgaDrillTable(data.lgas || []);
                    } else if (forceDrillRefresh && drillLevel === 'WARD' && drillLga) {
                        window.openWardDrill(drillLga);
                    } else if (forceDrillRefresh && drillLevel === 'PU' && drillLga && drillWard) {
                        window.openPuDrill(drillLga, drillWard);
                    }
                    return true;
                } catch {
                    return false;
                }
            };

            window.manualSyncWarRoom = async function (btn) {
                const el = btn || document.getElementById('btn-wr-sync');
                if (el) {
                    el.disabled = true;
                    el.textContent = '⟳ Syncing...';
                }
                const ok = await window.refreshWarRoom(true);
                await Promise.allSettled([
                    window.loadFieldReports ? window.loadFieldReports() : Promise.resolve(),
                    window.loadLiveAgentMap ? window.loadLiveAgentMap(false) : Promise.resolve(),
                ]);
                if (el) {
                    el.textContent = ok ? '✓ Synced' : '⚠ Retry Sync';
                    el.classList.toggle('text-[#22E57A]', ok);
                    el.classList.toggle('border-[#22E57A]/50', ok);
                    setTimeout(() => {
                        el.textContent = '↻ Sync';
                        el.classList.remove('text-[#22E57A]', 'border-[#22E57A]/50');
                        el.disabled = false;
                    }, 1500);
                }
            };

            window.aiScanQueuedSheet = async function (id, path) {
                const box = document.getElementById('qai-' + id);
                box.classList.remove('hidden');
                box.textContent = '✨ Gemini Vision is reading handwritten votes from Form EC8A...';
                try {
                    const res = await fetch('/api/admin/war-room/scan-ec8a', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({ race: RACE, sheet_image_path: path }),
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) {
                        box.textContent = d.error || 'Could not read sheet automatically.';
                        return;
                    }
                    document.getElementById('qpdp-' + id).value = d.pdp_votes;
                    document.getElementById('qapc-' + id).value = d.apc_votes;
                    document.getElementById('qlp-' + id).value = d.lp_votes;
                    document.getElementById('qoth-' + id).value = d.other_votes;
                    box.textContent = `✓ AI Read (${d.confidence}): PDP ${d.pdp_votes}, APC ${d.apc_votes}, ${THIRD} ${d.lp_votes}, Other ${d.other_votes}. ${d.notes || ''}`;
                } catch {
                    box.textContent = 'Network error scanning sheet.';
                }
            };

            window.verifyQueuedSheet = async function (id) {
                const payload = {
                    pdp_votes: Number(document.getElementById('qpdp-' + id).value || 0),
                    apc_votes: Number(document.getElementById('qapc-' + id).value || 0),
                    lp_votes: Number(document.getElementById('qlp-' + id).value || 0),
                    other_votes: Number(document.getElementById('qoth-' + id).value || 0),
                };
                const res = await fetch(`/api/admin/war-room/verify/${id}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    body: JSON.stringify(payload),
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) {
                    await window.refreshWarRoom(true);
                } else {
                    const err = await res.json().catch(() => ({}));
                    alert(err.error || err.message || 'Could not verify this sheet. Please try again.');
                }
            };

            window.deleteAgentSheet = async function (id, label) {
                if (!confirm(`Permanently delete this uploaded Form EC8A sheet${label ? ' (' + label + ')' : ''} and its image file?`)) return;
                const res = await fetch(`/api/admin/war-room/agent-sheet/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) {
                    await window.refreshWarRoom(true);
                } else {
                    const err = await res.json().catch(() => ({}));
                    alert(err.error || 'Could not delete sheet. Please refresh and retry.');
                }
            };

            window.clearScannedPreview = function (target) {
                if (target === 'agent') {
                    lastAgentFile = null;
                    document.getElementById('agent-preview-wrap')?.classList.add('hidden');
                    const img = document.getElementById('agent-preview-img');
                    if (img) img.src = '';
                } else {
                    lastInecFile = null;
                    document.getElementById('inec-preview-wrap')?.classList.add('hidden');
                    const img = document.getElementById('inec-preview-img');
                    if (img) img.src = '';
                }
            };

            window.scanSheetIntoForm = async function (target, inputEl) {
                const file = inputEl.files && inputEl.files[0];
                if (!file) return;
                if (target === 'agent') lastAgentFile = file;
                else lastInecFile = file;

                const prevWrap = document.getElementById(target === 'agent' ? 'agent-preview-wrap' : 'inec-preview-wrap');
                const prevImg = document.getElementById(target === 'agent' ? 'agent-preview-img' : 'inec-preview-img');
                if (prevWrap && prevImg) {
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        prevImg.src = ev.target.result;
                        prevWrap.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
                const alertEl = document.getElementById(target === 'agent' ? 'agent-entry-alert' : 'inec-entry-alert');
                alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-amber-400/15 border border-amber-400/35 text-amber-200';
                alertEl.textContent = '✨ Gemini Vision is reading Form EC8A/EC8C sheet...';
                alertEl.classList.remove('hidden');

                const fd = new FormData();
                fd.append('race', RACE);
                fd.append('image', file);
                try {
                    const res = await fetch('/api/admin/war-room/scan-ec8a', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) {
                        alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-200';
                        alertEl.textContent = d.error || 'Could not scan sheet.';
                        return;
                    }
                    const prefix = target === 'agent' ? 'wr-agent-' : 'inec-';
                    document.getElementById(prefix + 'pdp').value = d.pdp_votes;
                    document.getElementById(prefix + 'apc').value = d.apc_votes;
                    document.getElementById(prefix + 'lp').value = d.lp_votes;
                    document.getElementById(prefix + 'other').value = d.other_votes;
                    const noteEl = document.getElementById(prefix + 'notes');
                    if (noteEl && d.notes) noteEl.value = `[AI ${d.confidence}] ${d.notes}`;
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]';
                    alertEl.textContent = `✓ Auto-filled (${d.confidence}): PDP ${d.pdp_votes}, APC ${d.apc_votes}, ${THIRD} ${d.lp_votes}, Other ${d.other_votes}${d.pu_code ? ' • PU ' + d.pu_code : ''}. Confirm & save below.`;
                } catch {
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-200';
                    alertEl.textContent = 'Network error scanning sheet.';
                } finally {
                    inputEl.value = '';
                }
            };

            document.getElementById('admin-agent-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('wr-agent-submit');
                const alertEl = document.getElementById('agent-entry-alert');
                btn.disabled = true; btn.textContent = 'Saving...';
                try {
                    const fd = new FormData();
                    fd.append('race', RACE);
                    fd.append('lga', document.getElementById('wr-agent-lga').value);
                    fd.append('ward', window.getSelectedWardValue('wr-agent-ward', 'wr-agent-ward-other'));
                    fd.append('polling_unit', window.getSelectedPollingUnitValue('wr-agent-pu', 'wr-agent-pu-other'));
                    fd.append('pdp_votes', document.getElementById('wr-agent-pdp').value || '0');
                    fd.append('apc_votes', document.getElementById('wr-agent-apc').value || '0');
                    fd.append('lp_votes', document.getElementById('wr-agent-lp').value || '0');
                    fd.append('other_votes', document.getElementById('wr-agent-other').value || '0');
                    fd.append('submitter_name', document.getElementById('wr-agent-submitter').value.trim() || 'Situation Room Desk');
                    fd.append('notes', document.getElementById('wr-agent-notes').value.trim());
                    if (lastAgentFile) fd.append('sheet_image', lastAgentFile);

                    const res = await fetch('/api/admin/war-room/agent-entry', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) throw new Error(d.error || d.message || 'Could not save result.');
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]';
                    alertEl.textContent = '✓ ' + d.message;
                    alertEl.classList.remove('hidden');
                    window.clearScannedPreview('agent');
                    document.getElementById('wr-agent-pdp').value = 0;
                    document.getElementById('wr-agent-apc').value = 0;
                    document.getElementById('wr-agent-lp').value = 0;
                    document.getElementById('wr-agent-other').value = 0;
                    document.getElementById('wr-agent-notes').value = '';
                    await window.refreshWarRoom(true);
                } catch (err) {
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-200';
                    alertEl.textContent = err.message;
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false; btn.textContent = '✓ Save & Verify Agent PU Result Live';
                }
            });

            document.getElementById('admin-inec-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('inec-submit');
                const alertEl = document.getElementById('inec-entry-alert');
                btn.disabled = true; btn.textContent = 'Saving Official INEC Tally...';
                try {
                    const lvl = document.getElementById('inec-level').value;
                    const fd = new FormData();
                    fd.append('race', RACE);
                    fd.append('level', lvl);
                    fd.append('lga', document.getElementById('inec-lga').value);
                    if (lvl !== 'LGA') fd.append('ward', window.getSelectedWardValue('inec-ward', 'inec-ward-other'));
                    if (lvl === 'PU') fd.append('polling_unit', window.getSelectedPollingUnitValue('inec-pu', 'inec-pu-other'));
                    fd.append('pdp_votes', document.getElementById('inec-pdp').value || '0');
                    fd.append('apc_votes', document.getElementById('inec-apc').value || '0');
                    fd.append('lp_votes', document.getElementById('inec-lp').value || '0');
                    fd.append('other_votes', document.getElementById('inec-other').value || '0');
                    const srcUrl = document.getElementById('inec-url').value.trim();
                    if (srcUrl) fd.append('source_url', srcUrl);
                    const notesVal = document.getElementById('inec-notes').value.trim();
                    if (notesVal) fd.append('notes', notesVal);
                    if (lastInecFile) fd.append('sheet_image', lastInecFile);

                    const res = await fetch('/api/admin/war-room/inec-entry', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) throw new Error(d.error || d.message || 'Could not save INEC tally.');
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-cyan-400/15 border border-cyan-400/35 text-cyan-200';
                    alertEl.textContent = '✓ ' + d.message;
                    alertEl.classList.remove('hidden');
                    window.clearScannedPreview('inec');
                    document.getElementById('inec-pdp').value = 0;
                    document.getElementById('inec-apc').value = 0;
                    document.getElementById('inec-lp').value = 0;
                    document.getElementById('inec-other').value = 0;
                    document.getElementById('inec-url').value = '';
                    document.getElementById('inec-notes').value = '';
                    await window.refreshWarRoom(true);
                } catch (err) {
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-200';
                    alertEl.textContent = err.message;
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false; btn.textContent = '✓ Save Official INEC Tally & Run Variance Audit';
                }
            });

            // =================================================================
            // INEC EXPRESS MULTI-SHEET AI DROPZONE & CSV/JSON BULK IMPORTER
            // =================================================================
            let expressBatch = [];

            function showExpressAlert(msg, ok = true) {
                const el = document.getElementById('inec-express-alert');
                if (!el) return;
                el.className = ok
                    ? 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/40 text-[#22E57A]'
                    : 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/40 text-rose-200';
                el.textContent = (ok ? '✓ ' : '⚠ ') + msg;
                el.classList.remove('hidden');
            }

            window.clearExpressBatch = function () {
                expressBatch = [];
                const wrap = document.getElementById('inec-express-review-wrap');
                const rows = document.getElementById('inec-express-rows');
                const inp = document.getElementById('inec-express-files');
                if (rows) rows.innerHTML = '';
                if (wrap) wrap.classList.add('hidden');
                if (inp) inp.value = '';
            };

            function renderExpressRows() {
                const wrap = document.getElementById('inec-express-review-wrap');
                const box = document.getElementById('inec-express-rows');
                if (!wrap || !box) return;
                if (!expressBatch.length) {
                    wrap.classList.add('hidden');
                    box.innerHTML = '';
                    return;
                }
                wrap.classList.remove('hidden');
                const lgaOpts = (sel) => `<option value="">Select LGA *</option>` + ALLOWED_LGAS.map((l) => `<option value="${esc(l)}" ${l === sel ? 'selected' : ''}>${esc(l)}</option>`).join('');
                box.innerHTML = expressBatch.map((row, idx) => {
                    const confCls = row.confidence === 'high'
                        ? 'bg-[#22E57A]/20 text-[#22E57A]'
                        : (row.confidence === 'medium' ? 'bg-amber-400/20 text-amber-200' : 'bg-rose-500/25 text-rose-200');
                    return `<div class="p-3 rounded-xl bg-black/45 border border-white/12 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 text-xs font-extrabold text-white cursor-pointer min-w-0">
                                <input type="checkbox" ${row.checked ? 'checked' : ''} onchange="window.updateExpressRow(${idx},'checked',this.checked)" class="accent-[#22E57A]">
                                <span class="truncate">${esc(row.filename)}</span>
                            </label>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase ${confCls}">AI ${esc(row.confidence || 'low')}</span>
                                <button type="button" onclick="window.removeExpressRow(${idx})" class="text-[11px] font-bold text-rose-300 hover:text-rose-200 cursor-pointer">✕</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                            <select onchange="window.updateExpressRow(${idx},'level',this.value)" class="px-2 py-1.5 rounded-lg bg-[#071115] border border-white/15 text-[11px] text-cyan-200 font-bold">
                                <option value="PU" ${row.level === 'PU' ? 'selected' : ''}>PU (EC8A)</option>
                                <option value="WARD" ${row.level === 'WARD' ? 'selected' : ''}>WARD (EC8B)</option>
                                <option value="LGA" ${row.level === 'LGA' ? 'selected' : ''}>LGA (EC8C)</option>
                            </select>
                            <select onchange="window.updateExpressRow(${idx},'lga',this.value)" class="px-2 py-1.5 rounded-lg bg-[#071115] border border-white/15 text-[11px] text-white">
                                ${lgaOpts(row.lga)}
                            </select>
                            <input type="text" value="${esc(row.ward)}" onchange="window.updateExpressRow(${idx},'ward',this.value)" placeholder="Ward" class="px-2 py-1.5 rounded-lg bg-white/[0.05] border border-white/15 text-[11px] text-white">
                            <input type="text" value="${esc(row.polling_unit)}" onchange="window.updateExpressRow(${idx},'polling_unit',this.value)" placeholder="Polling Unit" class="px-2 py-1.5 rounded-lg bg-white/[0.05] border border-white/15 text-[11px] text-white">
                        </div>
                        <div class="grid grid-cols-4 gap-1.5">
                            <div><span class="text-[9px] font-black text-[#22E57A] block">PDP</span><input type="number" min="0" value="${Number(row.pdp_votes || 0)}" onchange="window.updateExpressRow(${idx},'pdp_votes',Number(this.value||0))" class="w-full px-2 py-1 rounded-lg bg-white/[0.05] border border-[#22E57A]/40 text-xs font-mono-num text-white"></div>
                            <div><span class="text-[9px] font-black text-sky-300 block">APC</span><input type="number" min="0" value="${Number(row.apc_votes || 0)}" onchange="window.updateExpressRow(${idx},'apc_votes',Number(this.value||0))" class="w-full px-2 py-1 rounded-lg bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white"></div>
                            <div><span class="text-[9px] font-black text-amber-300 block">${esc(THIRD)}</span><input type="number" min="0" value="${Number(row.lp_votes || 0)}" onchange="window.updateExpressRow(${idx},'lp_votes',Number(this.value||0))" class="w-full px-2 py-1 rounded-lg bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white"></div>
                            <div><span class="text-[9px] font-black text-zinc-400 block">Others</span><input type="number" min="0" value="${Number(row.other_votes || 0)}" onchange="window.updateExpressRow(${idx},'other_votes',Number(this.value||0))" class="w-full px-2 py-1 rounded-lg bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white"></div>
                        </div>
                        ${row.notes ? `<div class="text-[10px] text-zinc-400">${esc(row.notes)}</div>` : ''}
                    </div>`;
                }).join('');
            }

            window.updateExpressRow = function (idx, field, val) {
                if (expressBatch[idx]) expressBatch[idx][field] = val;
            };
            window.removeExpressRow = function (idx) {
                expressBatch.splice(idx, 1);
                renderExpressRows();
            };

            window.handleExpressBatchFiles = async function (fileList) {
                const files = Array.from(fileList || []).slice(0, 20);
                if (!files.length) return;
                document.getElementById('inec-express-alert')?.classList.add('hidden');
                const prog = document.getElementById('inec-express-progress');
                const progLbl = document.getElementById('inec-express-prog-label');
                const progPct = document.getElementById('inec-express-prog-pct');
                const progBar = document.getElementById('inec-express-prog-bar');
                prog?.classList.remove('hidden');

                let completed = 0;
                const total = files.length;
                const updateProg = () => {
                    const pct = Math.round((completed / total) * 100);
                    if (progLbl) progLbl.textContent = `Scanning ${completed} / ${total} official INEC sheets with Gemini Vision AI...`;
                    if (progPct) progPct.textContent = pct + '%';
                    if (progBar) progBar.style.width = pct + '%';
                };
                updateProg();

                // Process with concurrency=3 so 20 sheets scan in ~10s without rate-limit spikes
                let cursor = 0;
                async function worker() {
                    while (cursor < files.length) {
                        const f = files[cursor++];
                        const fd = new FormData();
                        fd.append('race', RACE);
                        fd.append('image', f);
                        try {
                            const res = await fetch('/api/admin/war-room/scan-ec8a', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                                body: fd,
                            });
                            if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                            const d = await res.json().catch(() => ({}));
                            const detectedLga = (d.lga && ALLOWED_LGAS.includes(d.lga)) ? d.lga : (ALLOWED_LGAS.length === 1 ? ALLOWED_LGAS[0] : '');
                            expressBatch.push({
                                checked: Boolean(d.success),
                                filename: f.name,
                                level: d.level || 'PU',
                                lga: detectedLga,
                                ward: d.ward || '',
                                polling_unit: d.polling_unit || (d.pu_code ? `PU (${d.pu_code})` : ''),
                                pdp_votes: Number(d.pdp_votes || 0),
                                apc_votes: Number(d.apc_votes || 0),
                                lp_votes: Number(d.lp_votes ?? d.ndc_votes ?? 0),
                                other_votes: Number(d.other_votes || 0),
                                total_accredited: Number(d.total_accredited || 0),
                                confidence: d.confidence || 'low',
                                notes: d.notes || d.error || '',
                            });
                        } catch {
                            expressBatch.push({
                                checked: false, filename: f.name, level: 'PU', lga: '', ward: '', polling_unit: '',
                                pdp_votes: 0, apc_votes: 0, lp_votes: 0, other_votes: 0, confidence: 'low', notes: 'Scan failed — enter manually or retry.',
                            });
                        }
                        completed++;
                        updateProg();
                        renderExpressRows();
                    }
                }
                await Promise.all([worker(), worker(), worker()]);
                prog?.classList.add('hidden');
                showExpressAlert(`Scanned ${total} sheet(s)! Review LGA/Ward/PU and click "Save All Checked to INEC Monitor".`, true);
            };

            window.saveExpressBatchToInec = async function () {
                const selected = expressBatch.filter((r) => r.checked);
                if (!selected.length) {
                    showExpressAlert('Please check at least one scanned sheet to save.', false);
                    return;
                }
                const btn = document.getElementById('inec-express-save-btn');
                if (btn) { btn.disabled = true; btn.textContent = 'Saving Batch...'; }
                try {
                    const res = await fetch('/api/admin/war-room/inec-bulk-import', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({ race: RACE, entries: selected }),
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                    const d = await res.json().catch(() => ({}));
                    if (!res.ok || !d.success) throw new Error(d.error || 'Could not save scanned sheets.');
                    showExpressAlert(d.message, true);
                    if (d.skipped === 0) window.clearExpressBatch();
                    await window.refreshWarRoom(true);
                } catch (err) {
                    showExpressAlert(err.message, false);
                } finally {
                    if (btn) { btn.disabled = false; btn.textContent = '✓ Save All Checked to INEC Monitor'; }
                }
            };

            window.downloadSampleInecCsv = function () {
                const thirdCol = THIRD.toLowerCase();
                const sampleLga = ALLOWED_LGAS[0] || 'Ohaozara';
                const sampleWard = IS_OHANIVO ? 'Obiozara' : 'Abakpa';
                const csv = [
                    `level,lga,ward,polling_unit,pdp,apc,${thirdCol},other,notes`,
                    `PU,${sampleLga},${sampleWard},PU 001 Central School,420,130,45,8,Official IReV EC8A`,
                    `LGA,${sampleLga},,,18450,7210,1920,310,Official Form EC8C Collation`,
                ].join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = IS_OHANIVO ? 'ohanivo-inec-import-template.csv' : 'ebonyi-gov-inec-import-template.csv';
                document.body.appendChild(a); a.click(); a.remove();
                URL.revokeObjectURL(url);
            };

            window.submitBulkInecCsv = async function () {
                const file = document.getElementById('inec-csv-file')?.files?.[0];
                const pasted = (document.getElementById('inec-csv-paste')?.value || '').trim();
                if (!file && !pasted) {
                    showExpressAlert('Upload a CSV/JSON file or paste CSV/JSON rows first.', false);
                    return;
                }
                const btn = document.getElementById('inec-csv-import-btn');
                if (btn) { btn.disabled = true; btn.textContent = 'Importing...'; }
                try {
                    const fd = new FormData();
                    fd.append('race', RACE);
                    if (file) fd.append('import_file', file);
                    else fd.append('csv_text', pasted);

                    const res = await fetch('/api/admin/war-room/inec-bulk-import', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                    const d = await res.json().catch(() => ({}));
                    if (!res.ok || !d.success) throw new Error(d.error || 'Import failed.');
                    showExpressAlert(d.message, true);
                    document.getElementById('inec-csv-file').value = '';
                    document.getElementById('inec-csv-paste').value = '';
                    await window.refreshWarRoom(true);
                } catch (err) {
                    showExpressAlert(err.message, false);
                } finally {
                    if (btn) { btn.disabled = false; btn.textContent = '📥 Import CSV / JSON'; }
                }
            };

            window.deleteInecEntry = async function (id) {
                if (!confirm('Remove this official INEC ledger entry and its saved sheet photo?')) return;
                const res = await fetch(`/api/admin/war-room/inec-entry/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) {
                    await window.refreshWarRoom(true);
                } else {
                    const err = await res.json().catch(() => ({}));
                    alert(err.error || 'Could not remove INEC entry.');
                }
            };

            window.exportWarRoomCsv = function () {
                if (!lastState || !lastState.lgas) return;
                const headers = ['LGA', 'Official PUs', 'Verified PUs', 'Agent PDP', 'Agent APC', `Agent ${THIRD}`, 'Agent Other', 'Agent PDP %', 'INEC Level', 'INEC PDP', 'INEC APC', `INEC ${THIRD}`, 'PDP Variance'];
                const q = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                const rows = [headers.map(q).join(',')];
                lastState.lgas.forEach((r) => {
                    rows.push([
                        r.lga, r.official_pus, r.agent.verified_pus,
                        r.agent.pdp, r.agent.apc, r.agent.lp, r.agent.other, r.agent.pdp_pct + '%',
                        r.inec.level || '', r.inec.pdp, r.inec.apc, r.inec.lp, r.discrepancy.pdp_diff
                    ].map(q).join(','));
                });
                const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = IS_OHANIVO ? 'ohanivo-jan16-2027-collation.csv' : 'ebonyi-feb6-2027-war-room.csv';
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            };

            if (window.bindEbonyiLocationCascade) {
                window.bindEbonyiLocationCascade({
                    lgaId: 'wr-agent-lga', wardId: 'wr-agent-ward', wardOtherId: 'wr-agent-ward-other',
                    puId: 'wr-agent-pu', puOtherId: 'wr-agent-pu-other',
                    allowedLgas: ALLOWED_LGAS,
                    puPlaceholder: `Select Ward first (${fmt(TOTAL_PUS)} Official PUs)`
                });
                window.bindEbonyiLocationCascade({
                    lgaId: 'inec-lga', wardId: 'inec-ward', wardOtherId: 'inec-ward-other',
                    puId: 'inec-pu', puOtherId: 'inec-pu-other',
                    allowedLgas: ALLOWED_LGAS,
                    puPlaceholder: 'Select Official Polling Unit'
                });
            }

            const OHANIVO_LGAS_LIST = ['Ohaozara', 'Onicha', 'Ivo'];
            const ALL_EBONYI_LGAS_LIST = ['Abakaliki','Afikpo North','Afikpo South (Edda)','Ebonyi','Ezza North','Ezza South','Ikwo','Ishielu','Ivo','Izzi','Ohaozara','Ohaukwu','Onicha'];
            let activeAgentModalRace = IS_OHANIVO ? 'OHANIVO_REPS' : 'EBONYI_GOV';

            window.setAgentModalRace = function (race, syncDirectory = true) {
                activeAgentModalRace = race;
                const hiddenInput = document.getElementById('am-races');
                if (hiddenInput) hiddenInput.value = race;

                // Highlight selected candidate/race button
                ['OHANIVO_REPS', 'EBONYI_GOV', 'BOTH'].forEach((r) => {
                    const b = document.getElementById('am-race-btn-' + r);
                    if (!b) return;
                    const active = r === race;
                    if (r === 'OHANIVO_REPS') {
                        b.className = active
                            ? 'px-2 py-2 rounded-xl border-2 border-amber-400 bg-amber-400/20 text-[10px] font-extrabold text-amber-200 cursor-pointer transition-all text-center leading-tight'
                            : 'px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-300 hover:bg-white/[0.08] cursor-pointer transition-all text-center leading-tight';
                    } else if (r === 'EBONYI_GOV') {
                        b.className = active
                            ? 'px-2 py-2 rounded-xl border-2 border-[#22E57A] bg-[#22E57A]/20 text-[10px] font-extrabold text-[#22E57A] cursor-pointer transition-all text-center leading-tight'
                            : 'px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-300 hover:bg-white/[0.08] cursor-pointer transition-all text-center leading-tight';
                    } else {
                        b.className = active
                            ? 'px-2 py-2 rounded-xl border-2 border-cyan-400 bg-cyan-400/20 text-[10px] font-extrabold text-cyan-200 cursor-pointer transition-all text-center leading-tight'
                            : 'px-2 py-2 rounded-xl border border-white/15 bg-white/[0.04] text-[10px] font-extrabold text-zinc-300 hover:bg-white/[0.08] cursor-pointer transition-all text-center leading-tight';
                    }
                });

                // Update candidate info card & LGA list
                const infoEl = document.getElementById('am-race-info');
                const lgaEl = document.getElementById('am-lga');
                const locLbl = document.getElementById('am-loc-label');
                let lgas = ALL_EBONYI_LGAS_LIST;
                let puPlaceholder = 'Select LGA or Ward to list 2,946 Official PUs';

                if (race === 'OHANIVO_REPS') {
                    lgas = OHANIVO_LGAS_LIST;
                    puPlaceholder = 'Select Official Ohanivo Polling Unit (511 PUs)';
                    if (infoEl) {
                        infoEl.className = 'px-3 py-2 rounded-xl text-[11px] font-semibold border border-amber-400/40 bg-amber-950/35 text-amber-100';
                        infoEl.innerHTML = '<strong class="text-amber-300">⚡ Chief Engr. Felix Ogbonnaya Igboke</strong> • Ohanivo Federal Constituency (Jan 16, 2027)<br><span class="text-[10px] text-amber-200/85">3 LGAs: Ohaozara, Onicha &amp; Ivo • 34 Wards • 511 Polling Units • PDP / APC / NDC</span>';
                    }
                    if (locLbl) locLbl.textContent = '2. Assign Ohanivo Location (3 LGAs → 34 Wards → 511 PUs)';
                } else if (race === 'EBONYI_GOV') {
                    lgas = ALL_EBONYI_LGAS_LIST;
                    puPlaceholder = 'Select LGA or Ward to list 2,946 Official PUs';
                    if (infoEl) {
                        infoEl.className = 'px-3 py-2 rounded-xl text-[11px] font-semibold border border-[#22E57A]/40 bg-emerald-950/40 text-emerald-100';
                        infoEl.innerHTML = '<strong class="text-[#22E57A]">🏛️ Dr. Ifeanyi Chukwuma Odii (Anyichuks)</strong> • Ebonyi Governorship (Feb 6, 2027)<br><span class="text-[10px] text-emerald-200/85">All 13 Ebonyi LGAs • 171 Wards • 2,946 Polling Units • PDP / APC / LP</span>';
                    }
                    if (locLbl) locLbl.textContent = '2. Assign Ebonyi Location (13 LGAs → 171 Wards → 2,946 PUs)';
                } else {
                    lgas = ALL_EBONYI_LGAS_LIST;
                    puPlaceholder = 'Select LGA or Ward to list Official PUs';
                    if (infoEl) {
                        infoEl.className = 'px-3 py-2 rounded-xl text-[11px] font-semibold border border-cyan-400/40 bg-cyan-950/35 text-cyan-100';
                        infoEl.innerHTML = '<strong class="text-cyan-300">🛡️ Dual-Race Agent (Igboke + Anyichuks)</strong><br><span class="text-[10px] text-cyan-200/85">One PIN lets this agent report for BOTH Ohanivo (Jan 16) &amp; Ebonyi Gov (Feb 6).</span>';
                    }
                    if (locLbl) locLbl.textContent = '2. Assign Location (Ohanivo 3 LGAs highlighted first)';
                }

                if (lgaEl) {
                    if (race === 'BOTH') {
                        const others = ALL_EBONYI_LGAS_LIST.filter((l) => !OHANIVO_LGAS_LIST.includes(l));
                        lgaEl.innerHTML = '<option value="">Select LGA (optional)</option>'
                            + '<optgroup label="Ohanivo Constituency (Igboke + Anyichuks)">'
                            + OHANIVO_LGAS_LIST.map((l) => `<option value="${esc(l)}">${esc(l)}</option>`).join('')
                            + '</optgroup>'
                            + '<optgroup label="Other 10 Ebonyi LGAs (Anyichuks)">'
                            + others.map((l) => `<option value="${esc(l)}">${esc(l)}</option>`).join('')
                            + '</optgroup>';
                    } else {
                        lgaEl.innerHTML = `<option value="">Select ${race === 'OHANIVO_REPS' ? 'Ohanivo LGA (3 LGAs)' : 'Ebonyi LGA (13 LGAs)'}</option>`
                            + lgas.map((l) => `<option value="${esc(l)}">${esc(l)}</option>`).join('');
                    }
                }

                if (window.bindEbonyiLocationCascade) {
                    window.bindEbonyiLocationCascade({
                        lgaId: 'am-lga', wardId: 'am-ward', wardOtherId: 'am-ward-other',
                        puId: 'am-pu', puOtherId: 'am-pu-other',
                        allowedLgas: lgas,
                        puPlaceholder: puPlaceholder,
                    });
                }

                if (syncDirectory) {
                    const dirFilter = document.getElementById('am-filter-race');
                    if (dirFilter) {
                        dirFilter.value = race === 'BOTH' ? 'ALL' : race;
                    }
                    window.loadAgentsList();
                }
            };

            // =================================================================
            // PRIVATE ACCREDITED AGENT VIDEOS, PHOTOS & FIELD REPORTS DESK
            // =================================================================
            window.loadFieldReports = async function () {
                const grid = document.getElementById('agent-field-reports-grid');
                if (!grid) return;
                const lga = document.getElementById('fr-filter-lga')?.value || 'ALL';
                const type = document.getElementById('fr-filter-type')?.value || 'ALL';
                try {
                    const res = await fetch(`/api/admin/field-reports?race=${encodeURIComponent(RACE)}&lga=${encodeURIComponent(lga)}&type=${encodeURIComponent(type)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.status === 403) return;
                    const data = await res.json();
                    if (!data.success) return;

                    const c = data.counts || {};
                    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fmt(v || 0); };
                    setTxt('fr-cnt-total', c.total);
                    setTxt('fr-cnt-videos', c.videos);
                    setTxt('fr-cnt-images', c.images);
                    setTxt('fr-cnt-files', c.files);
                    setTxt('fr-cnt-sos', c.sos);

                    const list = data.reports || [];
                    if (!list.length) {
                        grid.innerHTML = `<div class="col-span-full text-center py-8 text-xs text-zinc-400">
                            No private field videos, photos or reports uploaded yet for this race. Click <strong class="text-white">+ Add Agent</strong> above to issue agent PINs.
                        </div>`;
                        return;
                    }

                    grid.innerHTML = list.map((r) => {
                        const isSos = r.report_type === 'SOS' || r.severity === 'CRITICAL';
                        const borderCls = isSos ? 'border-rose-500/45 bg-rose-950/20' : 'border-white/12 bg-white/[0.03]';
                        const badgeCls = isSos
                            ? 'bg-rose-500/20 text-rose-200 border-rose-500/40'
                            : (r.report_type === 'MEDIA'
                                ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/35'
                                : 'bg-amber-400/15 text-amber-200 border-amber-400/35');

                        const safeUrl = (typeof r.media_path === 'string' && (r.media_path.startsWith('/uploads/') || r.media_path.startsWith('/storage/'))) ? r.media_path : '';
                        let mediaHtml = '';
                        if (r.media_type === 'video' && safeUrl) {
                            mediaHtml = `<div class="rounded-xl overflow-hidden bg-black border border-white/15">
                                <video src="${esc(safeUrl)}" controls playsinline preload="metadata" class="w-full max-h-56 bg-black"></video>
                            </div>`;
                        } else if (r.media_type === 'image' && safeUrl) {
                            mediaHtml = `<button type="button" onclick="window.openSheetLightbox('${esc(safeUrl)}')" class="block w-full rounded-xl overflow-hidden border border-white/15 cursor-pointer group">
                                <img src="${esc(safeUrl)}" alt="${esc(r.title)}" loading="lazy" class="w-full h-44 object-cover group-hover:scale-[1.02] transition-transform">
                            </button>`;
                        } else if (r.media_type === 'file' && safeUrl) {
                            const isAudio = /\.(mp3|m4a|ogg|wav|webm)$/i.test(safeUrl);
                            mediaHtml = isAudio
                                ? `<div class="rounded-xl p-2.5 bg-amber-500/10 border border-amber-400/35 space-y-1.5">
                                    <div class="text-[10px] font-black text-amber-200">🎙️ Audio Evidence File</div>
                                    <audio controls preload="metadata" src="${esc(safeUrl)}" class="w-full h-8"></audio>
                                   </div>`
                                : `<div class="rounded-xl p-3 bg-amber-500/10 border border-amber-400/35 flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-extrabold text-amber-200">📁 Field Document / File</span>
                                    <a href="${esc(safeUrl)}" target="_blank" rel="noopener" download class="px-2.5 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-[#04120B] text-[10px] font-black shrink-0">⬇️ Open / Download</a>
                                   </div>`;
                        }

                        const statusBadge = r.status === 'DISPATCHED'
                            ? '<span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-200 text-[10px] font-extrabold">DISPATCHED</span>'
                            : (r.status === 'REVIEWED'
                                ? '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] text-[10px] font-extrabold">REVIEWED</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-200 text-[10px] font-extrabold">NEW</span>');

                        return `<article class="rounded-2xl p-3.5 border ${borderCls} flex flex-col justify-between gap-3">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md border text-[10px] font-black ${badgeCls}">${esc(r.report_type)} • ${esc(r.category)}</span>
                                        ${statusBadge}
                                    </div>
                                    <span class="text-[10px] text-zinc-400 shrink-0">${esc(r.time_ago)}</span>
                                </div>
                                <div>
                                    <h3 class="text-xs sm:text-sm font-extrabold text-white leading-snug">${esc(r.title)}</h3>
                                    <div class="text-[11px] text-emerald-300/90 font-semibold mt-0.5">
                                        📍 ${esc(r.lga)}${r.ward ? ' • ' + esc(r.ward) : ''}${r.polling_unit ? ' • ' + esc(r.polling_unit) : ''}
                                    </div>
                                </div>
                                ${mediaHtml}
                                ${r.notes ? `<p class="text-xs text-zinc-300 whitespace-pre-line leading-relaxed">${esc(r.notes)}</p>` : ''}
                            </div>
                            <div class="pt-2.5 border-t border-white/10 space-y-2">
                                <div class="flex items-center justify-between gap-2 text-[10px] text-zinc-400">
                                    <span class="truncate font-bold text-zinc-200">🛡️ ${esc(r.agent_name)} (${esc(r.agent_code)})</span>
                                    <span class="font-mono-num shrink-0">${esc(r.agent_phone)}</span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    ${r.status !== 'REVIEWED' ? `<button type="button" onclick="window.updateFieldReportStatus(${r.id}, 'REVIEWED')" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[10px] font-extrabold text-white cursor-pointer">✓ Mark Reviewed</button>` : ''}
                                    ${isSos && r.status !== 'DISPATCHED' ? `<button type="button" onclick="window.updateFieldReportStatus(${r.id}, 'DISPATCHED')" class="px-2.5 py-1 rounded-lg bg-rose-500/25 hover:bg-rose-500/40 text-[10px] font-extrabold text-rose-200 cursor-pointer">🚨 Dispatch Team</button>` : ''}
                                    ${r.is_published_to_feed
                                        ? '<span class="px-2.5 py-1 rounded-lg bg-[#22E57A]/15 text-[#22E57A] text-[10px] font-extrabold">📢 On Live Feed</span>'
                                        : `<button type="button" onclick="window.publishFieldReport(${r.id})" class="px-2.5 py-1 rounded-lg bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[10px] font-extrabold text-[#22E57A] cursor-pointer">📢 Publish to Live Feed</button>`}
                                    <button type="button" onclick="window.deleteFieldReport(${r.id})" class="ml-auto px-2.5 py-1 rounded-lg bg-rose-600/20 hover:bg-rose-600/35 text-[10px] font-extrabold text-rose-300 cursor-pointer">🗑 Delete</button>
                                </div>
                            </div>
                        </article>`;
                    }).join('');
                } catch {}
            };

            window.updateFieldReportStatus = async function (id, status) {
                const res = await fetch(`/api/admin/field-reports/${id}/status`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    body: JSON.stringify({ status }),
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) await window.loadFieldReports();
            };

            window.publishFieldReport = async function (id) {
                if (!confirm('Publish this private agent report/media onto the public /live-feed with an Official Agent badge?')) return;
                const res = await fetch(`/api/admin/field-reports/${id}/publish`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    await window.loadFieldReports();
                } else {
                    alert(data.error || 'Could not publish report.');
                }
            };

            window.deleteFieldReport = async function (id) {
                if (!confirm('Delete this agent upload permanently?')) return;
                const res = await fetch(`/api/admin/field-reports/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) await window.loadFieldReports();
            };

            // =================================================================
            // MANAGE ACCREDITED AGENTS MODAL (UNLIMITED AGENTS + 6-DIGIT PIN)
            // =================================================================
            function showIssuedPinBox(pin, waMessage, phone) {
                const box = document.getElementById('am-pin-box');
                const pinEl = document.getElementById('am-issued-pin');
                const ta = document.getElementById('am-wa-text');
                const waLink = document.getElementById('am-wa-link');
                if (!box || !pinEl || !ta) return;
                pinEl.textContent = pin || '------';
                ta.value = waMessage || '';
                const digits = String(phone || '').replace(/\D+/g, '');
                const intl = digits.startsWith('0') && digits.length === 11 ? '234' + digits.slice(1) : digits;
                if (waLink) {
                    waLink.href = intl.length >= 10
                        ? `https://wa.me/${intl}?text=${encodeURIComponent(waMessage || '')}`
                        : `https://wa.me/?text=${encodeURIComponent(waMessage || '')}`;
                }
                box.classList.remove('hidden');
            }

            window.copyIssuedAgentInvite = function (btn) {
                const txt = document.getElementById('am-wa-text')?.value || '';
                if (!txt) return;
                navigator.clipboard?.writeText(txt).then(() => {
                    const orig = btn.textContent;
                    btn.textContent = '✓ Invite Copied!';
                    setTimeout(() => { btn.textContent = orig; }, 2000);
                }).catch(() => {
                    document.getElementById('am-wa-text')?.select();
                    document.execCommand('copy');
                });
            };

            window.openAgentManagerModal = function () {
                const m = document.getElementById('agent-manager-modal');
                if (!m) return;
                m.classList.remove('hidden');
                m.classList.add('flex');
                window.setAgentModalRace(activeAgentModalRace, true);
            };

            window.closeAgentManagerModal = function () {
                const m = document.getElementById('agent-manager-modal');
                if (!m) return;
                m.classList.add('hidden');
                m.classList.remove('flex');
            };

            window.loadAgentsList = async function () {
                const listEl = document.getElementById('am-agents-list');
                const q = document.getElementById('am-search')?.value || '';
                const race = document.getElementById('am-filter-race')?.value || 'ALL';
                try {
                    const res = await fetch(`/api/admin/agents?q=${encodeURIComponent(q)}&race=${encodeURIComponent(race)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                    const data = await res.json();
                    if (!data.success) return;

                    const hdrCount = document.getElementById('hdr-agents-count');
                    if (hdrCount) hdrCount.textContent = fmt(data.active || 0);
                    const countsEl = document.getElementById('am-counts');
                    if (countsEl) countsEl.textContent = `${fmt(data.active || 0)} active / ${fmt(data.total || 0)} total`;

                    if (!listEl) return;
                    const agents = data.agents || [];
                    if (!agents.length) {
                        listEl.innerHTML = '<div class="text-center py-8 text-xs text-zinc-400">No accredited agents found yet. Create your first agent on the left — there is zero limit!</div>';
                        return;
                    }

                    listEl.innerHTML = agents.map((a) => {
                        const raceLabel = a.allowed_races === 'BOTH'
                            ? 'Both (Igboke + Anyichuks)'
                            : (a.allowed_races === 'OHANIVO_REPS' ? 'Ohanivo (Igboke)' : 'Ebonyi Gov (Anyichuks)');
                        const statusPill = a.is_active
                            ? '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] text-[10px] font-extrabold">ACTIVE</span>'
                            : '<span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 text-[10px] font-extrabold">SUSPENDED</span>';

                        return `<div class="p-3 rounded-2xl bg-white/[0.03] border ${a.is_active ? 'border-white/10' : 'border-rose-500/35 opacity-80'} space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-xs sm:text-sm font-extrabold text-white">${esc(a.name)}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white/10 text-[10px] font-mono-num text-emerald-200">${esc(a.agent_code)}</span>
                                        ${statusPill}
                                    </div>
                                    <div class="text-[11px] text-zinc-300 mt-0.5">
                                        📞 <span class="font-mono-num">${esc(a.phone)}</span> • <span class="text-amber-300 font-bold">${esc(raceLabel)}</span>
                                    </div>
                                    <div class="text-[10px] text-zinc-400 mt-0.5">
                                        ${a.assigned_lga ? '📍 ' + esc(a.assigned_lga) + (a.assigned_ward ? ' • ' + esc(a.assigned_ward) : '') + (a.assigned_polling_unit ? ' • ' + esc(a.assigned_polling_unit) : '') : '📍 Any Assigned LGA'}
                                        • 📄 ${fmt(a.results_count)} EC8A • 🎥 ${fmt(a.reports_count)} Media/Reports • Last login: ${esc(a.last_login_ago)}
                                    </div>
                                    ${a.recovery_email ? `<div class="text-[10px] text-sky-300 font-semibold mt-0.5">${a.device_platform === 'IOS' ? '🍎 Apple ID' : '🤖 Find Hub'}: <span class="font-mono-num">${esc(a.recovery_email)}</span></div>` : ''}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap pt-1.5 border-t border-white/[0.08]">
                                <a href="/admin/agent-gps-map?agent=${a.id}"
                                    class="px-2.5 py-1 rounded-lg bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-[10px] font-black transition">
                                    📍 Track Agent
                                </a>
                                <button type="button" data-email="${esc(a.recovery_email || '')}" data-plat="${esc(a.device_platform || 'ANDROID')}" onclick="window.editAgentRecovery(${a.id}, this.dataset.email, this.dataset.plat)"
                                    class="px-2.5 py-1 rounded-lg bg-sky-500/15 hover:bg-sky-500/30 text-sky-200 text-[10px] font-extrabold cursor-pointer">
                                    📧 ${a.recovery_email ? 'Edit Recovery' : 'Set Recovery Email'}
                                </button>
                                <button type="button" onclick="window.toggleAgentActive(${a.id})"
                                    class="px-2.5 py-1 rounded-lg ${a.is_active ? 'bg-amber-400/15 hover:bg-amber-400/25 text-amber-200' : 'bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[#22E57A]'} text-[10px] font-extrabold cursor-pointer">
                                    ${a.is_active ? '⏸ Suspend' : '▶ Reactivate'}
                                </button>
                                <button type="button" onclick="window.resetAgentPin(${a.id}, '${esc(a.phone)}')"
                                    class="px-2.5 py-1 rounded-lg bg-cyan-400/15 hover:bg-cyan-400/25 text-cyan-200 text-[10px] font-extrabold cursor-pointer">
                                    🔑 Reset PIN
                                </button>
                                <button type="button" onclick="window.deleteAccreditedAgent(${a.id})"
                                    class="ml-auto px-2.5 py-1 rounded-lg bg-rose-600/20 hover:bg-rose-600/35 text-rose-300 text-[10px] font-extrabold cursor-pointer">
                                    🗑 Delete
                                </button>
                            </div>
                        </div>`;
                    }).join('');
                } catch {}
            };

            document.getElementById('am-create-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('am-create-btn');
                const alertEl = document.getElementById('am-alert');
                btn.disabled = true;
                btn.textContent = 'Creating Agent...';
                alertEl.classList.add('hidden');
                try {
                    const pinVal = (document.getElementById('am-pin')?.value || '').trim();
                    const wardVal = window.getSelectedWardValue
                        ? window.getSelectedWardValue('am-ward', 'am-ward-other')
                        : (document.getElementById('am-ward')?.value || '').trim();
                    const puVal = window.getSelectedPollingUnitValue
                        ? window.getSelectedPollingUnitValue('am-pu', 'am-pu-other')
                        : (document.getElementById('am-pu')?.value || '').trim();

                    const phoneVal = (document.getElementById('am-phone')?.value || '').trim();
                    const res = await fetch('/api/admin/agents', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            name: (document.getElementById('am-name')?.value || '').trim(),
                            phone: phoneVal,
                            pin: pinVal !== '' ? pinVal : undefined,
                            allowed_races: document.getElementById('am-races')?.value || 'BOTH',
                            role_title: (document.getElementById('am-role')?.value || '').trim() || 'Polling Unit Agent',
                            device_platform: document.getElementById('am-device-platform')?.value || 'ANDROID',
                            recovery_email: (document.getElementById('am-recovery-email')?.value || '').trim() || undefined,
                            assigned_lga: (document.getElementById('am-lga')?.value || '').trim() || undefined,
                            assigned_ward: wardVal || undefined,
                            assigned_polling_unit: puVal || undefined,
                        }),
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(data.error || firstErr || 'Could not create agent.');
                    }

                    alertEl.className = 'px-3 py-2 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]';
                    alertEl.textContent = data.message;
                    alertEl.classList.remove('hidden');
                    showIssuedPinBox(data.issued_pin, data.whatsapp_message, phoneVal);
                    document.getElementById('am-create-form').reset();
                    window.setAgentModalRace(activeAgentModalRace, true);
                } catch (err) {
                    alertEl.className = 'px-3 py-2 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-200';
                    alertEl.textContent = err.message;
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                    btn.textContent = '✓ Create Accredited Agent & Issue PIN';
                }
            });

            window.toggleAgentActive = async function (id) {
                const res = await fetch(`/api/admin/agents/${id}/toggle-active`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) await window.loadAgentsList();
            };

            window.editAgentRecovery = async function (id, currentEmail, currentPlatform) {
                const email = prompt('Enter Campaign Recovery Email (Google Find Hub Gmail for Android, or Apple ID for iPhone).\nLeave blank to clear:', currentEmail || '');
                if (email === null) return;
                const trimmed = email.trim();
                let platform = currentPlatform || 'ANDROID';
                if (trimmed !== '') {
                    platform = confirm('Click OK if this agent uses an Android phone (Google Find Hub).\nClick Cancel if this agent uses an iPhone (Apple Find My).') ? 'ANDROID' : 'IOS';
                }
                const res = await fetch(`/api/admin/agents/${id}/recovery`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    body: JSON.stringify({ recovery_email: trimmed || null, device_platform: platform }),
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                const d = await res.json().catch(() => ({}));
                if (!res.ok || !d.success) {
                    const firstErr = d.errors ? Object.values(d.errors).flat()[0] : null;
                    alert(d.error || firstErr || 'Could not save recovery email.');
                    return;
                }
                await window.loadAgentsList();
            };

            window.resetAgentPin = async function (id, phone) {
                if (!confirm('Generate a brand-new 6-digit PIN for this agent? Their old PIN will stop working immediately.')) return;
                const res = await fetch(`/api/admin/agents/${id}/reset-pin`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    showIssuedPinBox(data.issued_pin, data.whatsapp_message, phone);
                    await window.loadAgentsList();
                }
            };

            window.deleteAccreditedAgent = async function (id) {
                if (!confirm('Delete this accredited agent? Their already-submitted EC8A sheets remain safely archived.')) return;
                const res = await fetch(`/api/admin/agents/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) await window.loadAgentsList();
            };

            // =================================================================
            // LIVE FIELD AGENT GPS TRACKER & LEAFLET MAP + BREADCRUMB TRAILS
            // =================================================================
            let agentLeafletMap = null;
            let agentMarkersLayer = null;
            let agentTrailLayer = null;

            function ensureAgentMap() {
                if (agentLeafletMap || typeof L === 'undefined') return agentLeafletMap;
                const el = document.getElementById('war-room-agent-map');
                if (!el) return null;
                const center = IS_OHANIVO ? [6.048, 7.775] : [6.2649, 8.1137];
                const zoom = IS_OHANIVO ? 11 : 10;
                agentLeafletMap = L.map(el, { zoomControl: true }).setView(center, zoom);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(agentLeafletMap);
                agentMarkersLayer = L.layerGroup().addTo(agentLeafletMap);
                agentTrailLayer = L.layerGroup().addTo(agentLeafletMap);
                return agentLeafletMap;
            }

            window.clearMapTrail = function () {
                if (agentTrailLayer) agentTrailLayer.clearLayers();
                document.getElementById('btn-clear-trail')?.classList.add('hidden');
            };

            window.focusAgentAndTrail = async function (agentId, lat, lng) {
                const map = ensureAgentMap();
                if (map && lat != null && lng != null) {
                    map.setView([lat, lng], 15, { animate: true });
                }
                try {
                    const res = await fetch(`/api/admin/agents/${agentId}/trail`, { headers: { Accept: 'application/json' } });
                    if (!res.ok) return;
                    const d = await res.json();
                    if (!d.success || !agentTrailLayer) return;
                    agentTrailLayer.clearLayers();
                    const pts = (d.pings || []).map((p) => [p.lat, p.lng]);
                    if (pts.length >= 2) {
                        L.polyline(pts, { color: '#22E57A', weight: 3, opacity: 0.85, dashArray: '6, 6' }).addTo(agentTrailLayer);
                        map?.fitBounds(L.latLngBounds(pts).pad(0.25));
                    }
                    (d.pings || []).forEach((p) => {
                        L.circleMarker([p.lat, p.lng], {
                            radius: p.is_sos ? 7 : 4,
                            color: p.is_sos ? '#F43F5E' : '#22E57A',
                            fillOpacity: 0.9,
                        }).bindPopup(`<strong>${esc(d.agent?.name)}</strong><br>${esc(p.time)} • Bat: ${p.battery_pct ?? '--'}% (${esc(p.source)})`).addTo(agentTrailLayer);
                    });
                    document.getElementById('btn-clear-trail')?.classList.remove('hidden');
                } catch {}
            };

            window.clearAgentSosAlert = async function (agentId) {
                if (!confirm('Mark this Panic SOS as acknowledged/resolved?')) return;
                const res = await fetch(`/api/admin/agents/${agentId}/clear-sos`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                });
                if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return; }
                if (res.ok) await window.loadLiveAgentMap(false);
            };

            window.loadLiveAgentMap = async function (fitToPins = false) {
                const map = ensureAgentMap();
                if (map && fitToPins) {
                    try { map.invalidateSize(); } catch {}
                }
                const rosterEl = document.getElementById('live-map-roster');
                try {
                    const res = await fetch(`/api/admin/agents/live-map?race=${encodeURIComponent(RACE)}&_t=${Date.now()}`, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403) { window.location.href = WAR_ROOM_LOGIN_URL; return null; }
                    const d = await res.json();
                    if (!d.success) return null;

                    const s = d.summary || {};
                    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fmt(v || 0); };
                    setTxt('map-cnt-shift', s.on_shift);
                    setTxt('map-cnt-online', s.online);
                    setTxt('map-cnt-lowbat', s.low_battery);
                    setTxt('map-cnt-sos', s.sos);
                    setTxt('tv-stat-agents', s.online);

                    const agents = d.agents || [];
                    if (agentMarkersLayer) agentMarkersLayer.clearLayers();
                    const boundsPts = [];

                    agents.forEach((a) => {
                        if (a.lat == null || a.lng == null || !agentMarkersLayer) return;
                        boundsPts.push([a.lat, a.lng]);
                        const color = a.status === 'SOS' || a.status === 'SILENT'
                            ? '#F43F5E'
                            : (a.status === 'ONLINE' ? '#22E57A' : (a.status === 'LOW_BATTERY' || a.status === 'OFFLINE' ? '#FBBF24' : '#71717A'));

                        const marker = L.circleMarker([a.lat, a.lng], {
                            radius: a.status === 'SOS' ? 11 : 8,
                            color: '#040907',
                            weight: 2,
                            fillColor: color,
                            fillOpacity: 0.95,
                        }).addTo(agentMarkersLayer);

                        marker.bindPopup(`
                            <div style="min-width:190px;font-family:sans-serif;">
                                <div style="font-weight:800;font-size:13px;">${esc(a.name)} (${esc(a.agent_code)})</div>
                                <div style="font-size:11px;margin-top:2px;">Status: <strong>${esc(a.status)}</strong> • 🔋 ${a.battery_pct ?? '--'}%${a.is_charging ? ' ⚡' : ''}</div>
                                <div style="font-size:11px;color:#555;">${esc(a.assigned_lga || 'Ebonyi')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</div>
                                <div style="font-size:11px;margin-top:2px;">Last seen: ${esc(a.last_seen_ago)}</div>
                                ${a.sos_active ? `<div style="margin-top:4px;padding:4px;background:#fee2e2;color:#991b1b;font-weight:700;font-size:11px;">🚨 ${esc(a.sos_note || 'PANIC SOS')}</div>` : ''}
                            </div>
                        `);
                    });

                    if (fitToPins && map) {
                        if (boundsPts.length > 0) {
                            map.fitBounds(L.latLngBounds(boundsPts).pad(0.25), { maxZoom: 14 });
                        } else {
                            map.setView(IS_OHANIVO ? [6.048, 7.775] : [6.2649, 8.1137], IS_OHANIVO ? 11 : 10);
                        }
                    }

                    if (!rosterEl) return s;
                    if (!agents.length) {
                        rosterEl.innerHTML = '<div class="text-center py-8 text-xs text-zinc-400">No accredited agents yet. Click <strong class="text-white">Manage Agents</strong> to add field agents.</div>';
                        return s;
                    }

                    rosterEl.innerHTML = agents.map((a) => {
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

                        return `<div class="p-3 rounded-2xl border ${a.sos_active ? 'border-rose-500 bg-rose-950/35' : 'border-white/10 bg-white/[0.03]'} space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-white truncate">${esc(a.name)}</span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black shrink-0 ${pillCls}">${esc(a.status)}</span>
                            </div>
                            <div class="text-[10px] text-zinc-300 flex items-center justify-between gap-2">
                                <span class="truncate">📍 ${esc(a.assigned_lga || 'Unassigned')}${a.assigned_ward ? ' • ' + esc(a.assigned_ward) : ''}</span>
                                <span class="font-mono-num shrink-0 ${a.battery_pct !== null && a.battery_pct <= 20 ? 'text-rose-300 font-black' : 'text-emerald-300'}">${a.is_charging ? '⚡' : '🔋'} ${a.battery_pct ?? '--'}%</span>
                            </div>
                            <div class="text-[10px] text-zinc-400">Seen: ${esc(a.last_seen_ago)} • Check-in: ${esc(a.last_checkin_ago)}</div>
                            ${a.sos_active ? `<div class="p-2 rounded-lg bg-rose-600/25 border border-rose-500/45 text-[10px] font-bold text-rose-100">🚨 ${esc(a.sos_note || 'PANIC SOS ACTIVE')} (${esc(a.sos_ago || 'now')})</div>` : ''}
                            <div class="flex items-center gap-1.5 flex-wrap pt-1">
                                <a href="/admin/agent-gps-map?agent=${a.id}" class="px-2 py-1 rounded-lg bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-[10px] font-black">📍 Track</a>
                                ${hasCoords ? `<button type="button" onclick="window.focusAgentAndTrail(${a.id}, ${a.lat}, ${a.lng})" class="px-2 py-1 rounded-lg bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[#22E57A] text-[10px] font-extrabold cursor-pointer">🗺️ Trail &amp; Pin</button>` : '<span class="text-[10px] text-zinc-500">No GPS yet</span>'}
                                ${a.phone ? `<a href="tel:${esc(a.phone)}" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold">📞 Call</a>` : ''}
                                ${intl.length >= 10 ? `<a href="https://wa.me/${intl}" target="_blank" rel="noopener" class="px-2 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/35 text-emerald-200 text-[10px] font-bold">💬 WA</a>` : ''}
                                ${a.sos_active ? `<button type="button" onclick="window.clearAgentSosAlert(${a.id})" class="ml-auto px-2 py-1 rounded-lg bg-rose-500 text-white text-[10px] font-extrabold cursor-pointer">✓ Clear SOS</button>` : ''}
                            </div>
                        </div>`;
                    }).join('');
                    return s;
                } catch {
                    return null;
                }
            };

            window.manualRefreshAgentMap = async function (btn) {
                const el = btn || document.getElementById('btn-map-refresh');
                if (el) {
                    el.disabled = true;
                    el.textContent = '⟳ Refreshing...';
                }
                const summary = await window.loadLiveAgentMap(true);
                if (el) {
                    el.textContent = summary ? `✓ Updated (${summary.online || 0} live)` : '⚠ Retry Map';
                    el.classList.toggle('text-[#22E57A]', Boolean(summary));
                    el.classList.toggle('border-[#22E57A]/50', Boolean(summary));
                    setTimeout(() => {
                        el.textContent = '↻ Refresh Map';
                        el.classList.remove('text-[#22E57A]', 'border-[#22E57A]/50');
                        el.disabled = false;
                    }, 1800);
                }
            };

            window.refreshWarRoom(false);
            window.loadFieldReports();
            window.loadAgentsList();
            window.loadLiveAgentMap(true);

            // === EXECUTIVE BOARDROOM TV DISPLAY MODE ===
            let tvClockTimer = null;
            let tvStatsTimer = null;

            async function refreshTvSupportersCount() {
                try {
                    const res = await fetch('/api/grassroots/stats', { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const d = await res.json();
                    const el = document.getElementById('tv-stat-supporters');
                    if (el && d.success && d.summary) {
                        el.textContent = Number(d.summary.total_members || 0).toLocaleString();
                    }
                } catch {}
            }

            function tickTvClock() {
                const el = document.getElementById('tv-stat-clock');
                if (!el) return;
                try {
                    el.textContent = new Intl.DateTimeFormat('en-NG', {
                        timeZone: 'Africa/Lagos',
                        hour12: false,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                    }).format(new Date());
                } catch {
                    el.textContent = new Date().toTimeString().slice(0, 8);
                }
            }

            window.toggleExecutiveTvMode = function (forceState) {
                const shouldEnable = typeof forceState === 'boolean'
                    ? forceState
                    : !document.body.classList.contains('tv-display-mode');

                document.body.classList.toggle('tv-display-mode', shouldEnable);

                if (shouldEnable) {
                    const autoChk = document.getElementById('auto-refresh-toggle');
                    if (autoChk) autoChk.checked = true;
                    const reqFs = document.documentElement.requestFullscreen;
                    if (reqFs && !document.fullscreenElement) {
                        try { reqFs.call(document.documentElement).catch(() => {}); } catch {}
                    }
                    tickTvClock();
                    refreshTvSupportersCount();
                    clearInterval(tvClockTimer);
                    clearInterval(tvStatsTimer);
                    tvClockTimer = setInterval(tickTvClock, 1000);
                    tvStatsTimer = setInterval(refreshTvSupportersCount, 15000);
                    window.refreshWarRoom(false);
                    window.loadLiveAgentMap(false);
                    setTimeout(() => { try { agentMap && agentMap.invalidateSize(); } catch {} }, 250);
                } else {
                    clearInterval(tvClockTimer);
                    clearInterval(tvStatsTimer);
                    tvClockTimer = null;
                    tvStatsTimer = null;
                    if (document.fullscreenElement && document.exitFullscreen) {
                        try { document.exitFullscreen().catch(() => {}); } catch {}
                    }
                    setTimeout(() => { try { agentMap && agentMap.invalidateSize(); } catch {} }, 250);
                }
            };

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && document.body.classList.contains('tv-display-mode')) {
                    window.toggleExecutiveTvMode(false);
                }
            });
            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement && document.body.classList.contains('tv-display-mode')) {
                    window.toggleExecutiveTvMode(false);
                }
            });
            try {
                const qp = new URLSearchParams(window.location.search);
                if (qp.get('open') === 'agents' && typeof window.openAgentManagerModal === 'function') {
                    window.openAgentManagerModal();
                    qp.delete('open');
                    const cleanUrl = window.location.pathname + (qp.toString() ? '?' + qp.toString() : '') + window.location.hash;
                    window.history.replaceState({}, '', cleanUrl);
                }
            } catch {}
            setInterval(() => {
                if (document.getElementById('auto-refresh-toggle')?.checked) {
                    window.refreshWarRoom(false);
                    window.loadFieldReports();
                    window.loadLiveAgentMap(false);
                }
            }, 5000);
        })();
    </script>
</body>
</html>
