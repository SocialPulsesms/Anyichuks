<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Ebonyi Live Community Feed — ANYI GA EMEYA 2027</title>
    <meta name="description" content="Post live photos, videos, eyewitness reports, and go live from your polling unit across all 13 LGAs of Ebonyi State.">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            background-color: #060B09;
            color: #F3F7F6;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: clip;
            -webkit-tap-highlight-color: transparent;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }
        @media (max-width: 767px) {
            input:not([type='checkbox']):not([type='radio']),
            textarea,
            select {
                font-size: 16px !important;
            }
        }
        .kp-card {
            background: linear-gradient(160deg, rgba(12, 22, 18, 0.96) 0%, rgba(8, 14, 11, 0.99) 100%);
            border: 1px solid rgba(255, 255, 255, 0.09);
            box-shadow: 0 18px 44px -24px rgba(0, 0, 0, 0.85);
        }
        .kp-card-live {
            background: linear-gradient(160deg, rgba(35, 11, 16, 0.92) 0%, rgba(12, 14, 16, 0.98) 100%);
            border: 1px solid rgba(244, 63, 94, 0.35);
        }
        /* Smooth, Easy-to-Read Live News Strip */
        @keyframes ticker-landscape {
            0% { transform: translate3d(-50%, 0, 0); }
            100% { transform: translate3d(0, 0, 0); }
        }
        .breaking-news-track {
            display: inline-flex;
            width: max-content;
            animation: ticker-landscape 220s linear infinite;
            will-change: transform;
        }
        .breaking-news-track:hover, .breaking-news-track:active {
            animation-play-state: paused;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col bg-[#060B09] pb-20 md:pb-0">

    <!-- STICKY TOP NAVIGATION + KREATORPAY ELECTRIC LIGHTNING LIVE NEWS RAIL -->
    <header class="sticky top-0 z-40 w-full bg-[#060B09]/95 backdrop-blur-xl border-b border-white/[0.08]">
        <div class="max-w-5xl mx-auto px-3.5 sm:px-6 h-15 py-2.5 flex items-center justify-between gap-2">
            <a href="/" class="flex items-center gap-2.5 shrink-0 min-w-0">
                <div class="w-9 h-9 rounded-full bg-black border-2 border-[#22E57A] flex items-center justify-center shrink-0">
                    <span class="text-white font-extrabold text-sm">A</span>
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="text-xs sm:text-sm font-extrabold tracking-tight text-white truncate">
                        EBONYI <span class="text-[#22E57A]">LIVE FEED</span>
                    </div>
                    <div class="text-[10px] text-zinc-400 font-semibold hidden sm:block">ANYI GA EMEYA 2027 • Community Updates &amp; Live Video</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-xs font-bold text-zinc-300">
                <a href="/" class="hover:text-[#22E57A] transition-colors">Home</a>
                <a href="/campaign-2027" class="hover:text-amber-300 transition-colors">2027 Campaign</a>
                <a href="/press" class="hover:text-[#22E57A] transition-colors">Press</a>
                <a href="/contact" class="hover:text-[#22E57A] transition-colors">Contact &amp; AI</a>
                @if($isAdmin)
                    <a href="/contacts-dashboard" class="text-amber-300 hover:underline">Admin</a>
                @endif
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button" onclick="window.openSosModal()"
                    class="px-2.5 sm:px-3 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 border border-amber-400/40 text-amber-300 text-xs font-extrabold cursor-pointer transition-all"
                    title="Report Election Incident / SOS">
                    🚨 <span class="hidden sm:inline">SOS</span>
                </button>
                <button type="button" onclick="window.openGoLiveModal()"
                    class="px-3 sm:px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-lg shadow-rose-600/30 cursor-pointer transition-all">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-90"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                    </span>
                    <span>Go Live</span>
                </button>
            </div>
        </div>

        <!-- Live News Strip -->
        <div class="w-full bg-[#08130F]/95 border-t border-[#22E57A]/20 overflow-hidden relative flex items-center h-8 sm:h-9">
            <div class="shrink-0 bg-[#060E0B] border-r border-[#22E57A]/25 px-2.5 sm:px-3.5 h-full flex items-center gap-1.5 z-20">
                <span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] animate-pulse"></span>
                <span class="text-[9px] sm:text-[10px] font-black tracking-widest uppercase text-[#22E57A]">LIVE NEWS</span>
            </div>
            <div class="flex-1 overflow-hidden whitespace-nowrap relative">
                <div class="breaking-news-track items-center">
                    @for($loopIdx = 0; $loopIdx < 2; $loopIdx++)
                        @foreach($breakingHeadlines ?? [] as $hl)
                            @php
                                $hlUrl = trim((string) ($hl['url'] ?? '/campaign-2027'));
                                $isExt = str_starts_with($hlUrl, 'http');
                            @endphp
                            <a href="{{ $hlUrl }}" @if($isExt) target="_blank" rel="noopener noreferrer" @endif
                               class="inline-flex items-center gap-2 text-zinc-200 hover:text-[#22E57A] text-[11px] sm:text-xs font-semibold px-4 sm:px-6 transition-colors">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] shrink-0"></span>
                                <span>{{ $hl['title'] ?? '' }}</span>
                                @if(!empty($hl['date_label']))
                                    <span class="px-1.5 py-0.5 rounded-full bg-white/[0.06] text-[9px] text-zinc-400 font-bold">{{ $hl['date_label'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    @endfor
                </div>
            </div>
        </div>
    </header>

    <!-- MAIN FEED CONTAINER -->
    <main class="flex-1 w-full max-w-5xl mx-auto px-3.5 sm:px-6 py-4 sm:py-6 space-y-5">

        <!-- ELECTION DAY COUNTDOWN + COMMAND CENTER HERO -->
        <section class="kp-card rounded-3xl p-4 sm:p-6 space-y-4 border border-[#22E57A]/25 relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#22E57A]/12 border border-[#22E57A]/30 text-[10px] font-extrabold uppercase tracking-wider text-[#22E57A]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] animate-pulse"></span>
                        ANYI GA EMEYA 2027 • Live Updates Across All 13 LGAs
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                        Ebonyi Live Feed, Go-Live &amp; Result Uploads
                    </h1>
                    <p class="text-xs sm:text-sm text-zinc-400 max-w-2xl">
                        Watch live videos from polling units, upload Form EC8A result sheets, report any election problem right away, and download your 2027 Supporter Card.
                    </p>
                </div>

                <!-- Live Countdown to Ebonyi 2027 Governorship Election -->
                <div class="px-3.5 py-2.5 rounded-2xl bg-black/50 border border-amber-400/30 shrink-0">
                    <div class="text-[9px] font-black uppercase tracking-widest text-amber-300 text-center mb-1.5">⏳ Countdown to Feb 6, 2027 Election</div>
                    <div class="grid grid-cols-4 gap-2 text-center">
                        <div class="px-2 py-1 rounded-xl bg-white/[0.04]">
                            <div id="cd-days" class="font-mono-num text-sm sm:text-base font-extrabold text-white">--</div>
                            <div class="text-[8px] uppercase text-zinc-400 font-bold">Days</div>
                        </div>
                        <div class="px-2 py-1 rounded-xl bg-white/[0.04]">
                            <div id="cd-hrs" class="font-mono-num text-sm sm:text-base font-extrabold text-[#22E57A]">--</div>
                            <div class="text-[8px] uppercase text-zinc-400 font-bold">Hrs</div>
                        </div>
                        <div class="px-2 py-1 rounded-xl bg-white/[0.04]">
                            <div id="cd-mins" class="font-mono-num text-sm sm:text-base font-extrabold text-white">--</div>
                            <div class="text-[8px] uppercase text-zinc-400 font-bold">Mins</div>
                        </div>
                        <div class="px-2 py-1 rounded-xl bg-white/[0.04]">
                            <div id="cd-secs" class="font-mono-num text-sm sm:text-base font-extrabold text-amber-300">--</div>
                            <div class="text-[8px] uppercase text-zinc-400 font-bold">Secs</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Command Action Bar + Live Stats -->
            <div class="pt-3 border-t border-white/[0.07] flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                    <button type="button" onclick="window.openGoLiveModal()"
                        class="px-3.5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        🔴 Go Live
                    </button>
                    <button type="button" onclick="window.openEc8aModal()"
                        class="px-3.5 py-2.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        📄 Upload Form EC8A
                    </button>
                    <button type="button" onclick="window.openCardMakerModal()"
                        class="px-3.5 py-2.5 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/40 text-amber-300 text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        🪪 Supporter Card
                    </button>
                    <button type="button" onclick="window.openSosModal()"
                        class="px-3.5 py-2.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/40 text-rose-300 text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        🚨 Report SOS
                    </button>
                </div>

                <div class="grid grid-cols-4 sm:flex sm:items-center gap-2 shrink-0">
                    <div class="px-2.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-center">
                        <div id="stat-live-streams" class="font-mono-num text-sm font-extrabold text-rose-400">0</div>
                        <div class="text-[9px] text-zinc-400 font-bold">Live</div>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-center">
                        <div id="stat-total-posts" class="font-mono-num text-sm font-extrabold text-[#22E57A]">0</div>
                        <div class="text-[9px] text-zinc-400 font-bold">Posts</div>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-center">
                        <div id="stat-election-reports" class="font-mono-num text-sm font-extrabold text-amber-300">0</div>
                        <div class="text-[9px] text-zinc-400 font-bold">Reports</div>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-center">
                        <div id="stat-ec8a-verified" class="font-mono-num text-sm font-extrabold text-cyan-300">0</div>
                        <div class="text-[9px] text-zinc-400 font-bold">EC8A</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- INTERACTIVE 13-LGA EBONYI LIVE PULSE BOARD -->
        <section id="lga-pulse-section" class="kp-card rounded-3xl p-4 space-y-3 border border-[#22E57A]/18">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#22E57A] animate-pulse"></span>
                    <h2 class="text-xs sm:text-sm font-extrabold text-white uppercase tracking-wider">13-LGA Ebonyi Live Pulse Board</h2>
                </div>
                <button type="button" onclick="window.selectPulseLga('ALL')" id="pulse-reset-btn"
                    class="px-2.5 py-1 rounded-lg bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A] text-[10px] font-extrabold cursor-pointer">
                    All 13 LGAs + Diaspora
                </button>
            </div>
            <div id="lga-pulse-grid" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                @foreach($lgas as $lga)
                    <button type="button" onclick="window.selectPulseLga('{{ addslashes($lga) }}')" data-pulse-lga="{{ $lga }}"
                        class="lga-pulse-pill text-left p-2.5 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] border border-white/10 transition-all cursor-pointer">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[11px] font-extrabold text-white truncate">{{ $lga === 'Diaspora / Outside Ebonyi' ? 'Diaspora' : $lga }}</span>
                            <span class="pulse-live-dot hidden w-2 h-2 rounded-full bg-rose-500 animate-ping shrink-0"></span>
                        </div>
                        <div class="mt-1 flex items-center gap-2 text-[9px] font-bold text-zinc-400 font-mono-num">
                            <span class="pulse-posts">0 posts</span>
                            <span class="pulse-ec8a text-cyan-300 hidden"></span>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- LIVE NOW BROADCASTS SECTION (PAGINATED FOR 100+ CONCURRENT STREAMS) -->
        <section id="live-streams-section" class="hidden space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span> LIVE NOW (<span id="live-streams-count-badge">0</span>)
                    </span>
                    <h2 class="text-sm sm:text-base font-extrabold text-white">Active Broadcasts from Polling Units &amp; Rallies</h2>
                </div>
                <button type="button" onclick="window.openGoLiveModal()" class="text-xs font-extrabold text-rose-400 hover:underline cursor-pointer">
                    + Start Broadcast
                </button>
            </div>
            <div id="live-streams-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
            <div id="live-streams-more-wrap" class="hidden text-center">
                <button type="button" onclick="window.loadMoreStreams()" class="px-5 py-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/15 text-xs font-extrabold text-white cursor-pointer">
                    Load More Live Broadcasts &darr;
                </button>
            </div>
        </section>

        <!-- VERIFIED FORM EC8A CITIZEN COLLATION TRACKER -->
        <section id="ec8a-section" class="kp-card rounded-3xl p-4 sm:p-5 space-y-3.5 border border-cyan-400/25">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-cyan-300">
                        <span>📄</span> Form EC8A Verified Citizen Collation
                    </div>
                    <p class="text-[11px] text-zinc-400 mt-0.5">
                        Admin-verified polling unit sheets only • <em>Unofficial citizen-reported tally; official results are declared solely by INEC.</em>
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="window.toggleEc8aSheets()" id="ec8a-toggle-btn"
                        class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-[11px] font-extrabold text-white cursor-pointer">
                        View Uploaded Sheets
                    </button>
                    <button type="button" onclick="window.openEc8aModal()"
                        class="px-3 py-1.5 rounded-xl bg-[#22E57A] text-[#04120B] text-[11px] font-extrabold cursor-pointer">
                        + Upload EC8A
                    </button>
                </div>
            </div>

            <!-- Live Party Progress Bars -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <div class="p-3 rounded-2xl bg-[#22E57A]/10 border border-[#22E57A]/30">
                    <div class="flex items-center justify-between text-[10px] font-black text-[#22E57A]">
                        <span>PDP (ANYICHUKS)</span>
                        <span id="tally-pdp-pct" class="font-mono-num">0%</span>
                    </div>
                    <div id="tally-pdp" class="font-mono-num text-lg font-extrabold text-white mt-0.5">0</div>
                    <div class="w-full h-1.5 rounded-full bg-black/50 mt-1.5 overflow-hidden"><div id="bar-pdp" class="h-full bg-[#22E57A]" style="width:0%"></div></div>
                </div>
                <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/10">
                    <div class="flex items-center justify-between text-[10px] font-black text-sky-300">
                        <span>APC</span>
                        <span id="tally-apc-pct" class="font-mono-num">0%</span>
                    </div>
                    <div id="tally-apc" class="font-mono-num text-lg font-extrabold text-white mt-0.5">0</div>
                    <div class="w-full h-1.5 rounded-full bg-black/50 mt-1.5 overflow-hidden"><div id="bar-apc" class="h-full bg-sky-400" style="width:0%"></div></div>
                </div>
                <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/10">
                    <div class="flex items-center justify-between text-[10px] font-black text-amber-300">
                        <span>LP</span>
                        <span id="tally-lp-pct" class="font-mono-num">0%</span>
                    </div>
                    <div id="tally-lp" class="font-mono-num text-lg font-extrabold text-white mt-0.5">0</div>
                    <div class="w-full h-1.5 rounded-full bg-black/50 mt-1.5 overflow-hidden"><div id="bar-lp" class="h-full bg-amber-400" style="width:0%"></div></div>
                </div>
                <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/10">
                    <div class="flex items-center justify-between text-[10px] font-black text-zinc-300">
                        <span>OTHERS / SHEETS</span>
                        <span id="tally-sheets-meta" class="font-mono-num text-cyan-300">0 verified</span>
                    </div>
                    <div id="tally-other" class="font-mono-num text-lg font-extrabold text-white mt-0.5">0</div>
                    <div class="w-full h-1.5 rounded-full bg-black/50 mt-1.5 overflow-hidden"><div id="bar-other" class="h-full bg-zinc-400" style="width:0%"></div></div>
                </div>
            </div>

            <!-- Collapsible Uploaded EC8A Gallery -->
            <div id="ec8a-sheets-gallery" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2 border-t border-white/10"></div>
        </section>

        <!-- 2-COLUMN DESKTOP / SINGLE-COLUMN MOBILE FEED LAYOUT -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT / MAIN FEED COLUMN (8 cols) -->
            <div class="lg:col-span-8 space-y-5">

                <!-- SOCIAL POST COMPOSER CARD -->
                <form id="post-composer-form" class="kp-card rounded-3xl p-4 sm:p-6 space-y-4 border border-[#22E57A]/20">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[#22E57A] font-extrabold text-xs flex items-center justify-center shrink-0">
                                YOU
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-white">Post a Live Update</div>
                                <div class="text-[10px] text-zinc-400">No login required • Photos, videos &amp; eyewitness reports welcome</div>
                            </div>
                        </div>
                        <button type="button" onclick="window.openGoLiveModal()"
                            class="px-3 py-1.5 rounded-xl bg-rose-600/20 hover:bg-rose-600 border border-rose-500/40 text-rose-300 hover:text-white text-[11px] font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition-colors shrink-0">
                            <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span> Go Live
                        </button>
                    </div>

                    <div id="composer-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>

                    <!-- Author, LGA, Polling Unit -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <input type="text" id="post-author-name" required maxlength="80" placeholder="Your Name *"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/12 focus:border-[#22E57A] text-xs sm:text-sm text-white placeholder:text-zinc-500 focus:outline-none">
                        <select id="post-lga" required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/12 focus:border-[#22E57A] text-xs sm:text-sm text-white focus:outline-none">
                            @foreach($lgas as $lga)
                                <option value="{{ $lga }}">{{ $lga }}</option>
                            @endforeach
                        </select>
                        <input type="text" id="post-polling-unit" maxlength="120" placeholder="Ward / Polling Unit (optional)"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/12 focus:border-[#22E57A] text-xs sm:text-sm text-white placeholder:text-zinc-500 focus:outline-none">
                    </div>

                    <!-- Main Message Textarea -->
                    <textarea id="post-body" required rows="3" maxlength="2000"
                        placeholder="Write what's happening right now at your polling unit, rally, or community..."
                        class="w-full px-4 py-3 rounded-2xl bg-white/[0.04] border border-white/12 focus:border-[#22E57A] text-sm text-white placeholder:text-zinc-500 focus:outline-none resize-y"></textarea>

                    <!-- Category Selector Pills -->
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        @foreach([
                            'ELECTION_UPDATE' => '🔴 Election Day Update',
                            'EYEWITNESS_REPORT' => '📸 Eyewitness Report',
                            'RALLY_MOMENT' => '🎉 Rally & Crowd',
                            'GENERAL' => '💬 Community Voice',
                        ] as $catKey => $catLabel)
                            <label class="cursor-pointer">
                                <input type="radio" name="post_category" value="{{ $catKey }}" {{ $catKey === 'ELECTION_UPDATE' ? 'checked' : '' }} class="sr-only peer">
                                <span class="inline-block px-3 py-1.5 rounded-full border border-white/10 bg-white/[0.04] text-zinc-300 font-bold peer-checked:bg-[#22E57A]/18 peer-checked:border-[#22E57A] peer-checked:text-[#22E57A] transition-all">
                                    {{ $catLabel }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <!-- Optional Media Preview Box -->
                    <div id="media-preview-box" class="hidden rounded-2xl bg-black/60 border border-white/15 p-3 relative space-y-2">
                        <button type="button" onclick="window.clearSelectedMedia()"
                            class="absolute top-2.5 right-2.5 z-10 w-8 h-8 rounded-full bg-black/80 hover:bg-rose-600 text-white text-xs font-bold flex items-center justify-center cursor-pointer"
                            title="Remove media">✕</button>
                        <img id="media-preview-img" src="" alt="Preview" class="hidden w-full max-h-72 object-contain rounded-xl">
                        <video id="media-preview-vid" controls playsinline class="hidden w-full max-h-72 rounded-xl bg-black"></video>
                        <div id="media-upload-status" class="text-[11px] font-bold text-[#22E57A]"></div>
                        <div id="media-progress-wrap" class="hidden w-full h-2 rounded-full bg-white/10 overflow-hidden">
                            <div id="media-progress-bar" class="h-full bg-[#22E57A] transition-all duration-200" style="width: 0%;"></div>
                        </div>
                    </div>

                    <!-- Optional Live / Video Link Input (toggled) -->
                    <div id="live-link-box" class="hidden">
                        <input type="url" id="post-live-url" placeholder="Paste YouTube Live, Facebook Live, or TikTok video URL (https://...)"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 focus:border-[#22E57A] text-xs text-white placeholder:text-zinc-500 focus:outline-none">
                    </div>

                    <!-- Hidden File Inputs (iOS Safari + Android Chrome compatible) -->
                    <input type="file" id="photo-file-input" accept="image/*" class="hidden">
                    <input type="file" id="video-file-input" accept="video/*" class="hidden">

                    <!-- Composer Bottom Action Toolbar -->
                    <div class="pt-3 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="document.getElementById('photo-file-input').click()"
                                class="px-3 py-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-zinc-200 inline-flex items-center gap-1.5 cursor-pointer">
                                <span>📷</span> Photo
                            </button>
                            <button type="button" onclick="document.getElementById('video-file-input').click()"
                                class="px-3 py-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-zinc-200 inline-flex items-center gap-1.5 cursor-pointer">
                                <span>🎬</span> Video
                            </button>
                            <button type="button" onclick="window.toggleLiveLinkInput()"
                                class="px-3 py-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-zinc-200 inline-flex items-center gap-1.5 cursor-pointer">
                                <span>🔗</span> Live Link
                            </button>
                        </div>
                        <button type="submit" id="publish-post-btn"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] disabled:opacity-50 text-[#04120B] text-xs sm:text-sm font-extrabold cursor-pointer transition-colors">
                            Publish Post &rarr;
                        </button>
                    </div>
                </form>

                <!-- FILTER BAR -->
                <div class="kp-card rounded-2xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="window.setFeedFilter('ALL')" id="flt-ALL" class="feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer">All</button>
                        <button type="button" onclick="window.setFeedFilter('ELECTION_UPDATE')" id="flt-ELECTION_UPDATE" class="feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.05] text-zinc-300 cursor-pointer">Election Day</button>
                        <button type="button" onclick="window.setFeedFilter('video')" id="flt-video" class="feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.05] text-zinc-300 cursor-pointer">Videos</button>
                        <button type="button" onclick="window.setFeedFilter('image')" id="flt-image" class="feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.05] text-zinc-300 cursor-pointer">Photos</button>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select id="filter-lga" onchange="window.loadFeed(true)"
                            class="flex-1 sm:w-44 px-3 py-1.5 rounded-xl bg-[#0A130F] border border-white/12 text-xs font-bold text-white focus:outline-none">
                            <option value="ALL">All 13 LGAs + Diaspora</option>
                            @foreach($lgas as $lga)
                                <option value="{{ $lga }}">{{ $lga }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="window.loadFeed(true)" class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-[#22E57A] cursor-pointer shrink-0">
                            ↻ Refresh
                        </button>
                    </div>
                </div>

                <!-- LIVE FEED STREAM CONTAINER -->
                <div id="feed-posts-container" class="space-y-4">
                    <div class="kp-card rounded-3xl p-10 text-center text-xs text-zinc-400">
                        Loading live community updates...
                    </div>
                </div>
            </div>

            <!-- RIGHT SIDEBAR (4 cols) -->
            <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-20">
                <div class="kp-card-live rounded-3xl p-5 space-y-3.5">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                        <h3 class="text-sm font-extrabold text-white">Broadcast Live From Your Polling Unit</h3>
                    </div>
                    <p class="text-xs text-zinc-300 leading-relaxed">
                        Witnessing accreditation, voting, counting, or results collation? Tap <strong>Go Live</strong> to stream directly from your phone camera — no extra app needed — and save the replay to the public feed when done.
                    </p>
                    <button type="button" onclick="window.openGoLiveModal()"
                        class="w-full py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                        🔴 Start Live Broadcast Now
                    </button>
                </div>

                <div class="kp-card rounded-3xl p-5 space-y-3">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#22E57A]">Election Day Reporting Guide</h3>
                    <ul class="space-y-2 text-xs text-zinc-300 leading-relaxed">
                        <li>• Always include your <strong>LGA</strong> and <strong>Ward / Polling Unit</strong> so observers can track accurately.</li>
                        <li>• Hold your phone steady when filming result sheets (Form EC8A) or crowd updates.</li>
                        <li>• Use the <strong>Share</strong> button to push verified updates straight to WhatsApp groups.</li>
                        <li>• Keep reports truthful and peaceful — administrators moderate spam in real time.</li>
                    </ul>
                </div>

                <div class="kp-card rounded-3xl p-5 space-y-3">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Quick Links</h3>
                    <div class="flex flex-col gap-2 text-xs font-bold">
                        <a href="/campaign-2027" class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-white flex justify-between"><span>2027 Campaign Page</span><span>&rarr;</span></a>
                        <a href="/contact" class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-white flex justify-between"><span>Ask Anyichuks AI</span><span>&rarr;</span></a>
                        <a href="/press" class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-white flex justify-between"><span>Official Press Centre</span><span>&rarr;</span></a>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <!-- =================================================================== -->
    <!-- GO LIVE STUDIO MODAL (PHONE CAMERA BROADCAST + EXTERNAL LIVE LINK)  -->
    <!-- =================================================================== -->
    <div id="go-live-modal" class="fixed inset-0 z-[120] hidden items-start sm:items-center justify-center p-3 sm:p-6 bg-black/88 backdrop-blur-xl overflow-y-auto" onclick="if(event.target===this && !window.__isBroadcasting) window.closeGoLiveModal()">
        <div class="kp-card rounded-3xl max-w-xl w-full my-auto overflow-hidden border border-rose-500/40">
            <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between gap-2 bg-rose-950/35">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                    <h3 class="text-sm sm:text-base font-extrabold text-white">ANYI GA EMEYA Live Broadcast Studio</h3>
                </div>
                <button type="button" onclick="window.closeGoLiveModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-5 space-y-4 max-h-[82dvh] overflow-y-auto">
                <!-- OPTION A: REGISTERED MEMBER GATE (ONLY REGISTERED 2027 MOVEMENT MEMBERS CAN GO LIVE) -->
                <div id="broadcaster-auth-gate" class="hidden space-y-3.5">
                    <div class="p-3.5 rounded-2xl bg-[#22E57A]/10 border border-[#22E57A]/30 space-y-1">
                        <div class="text-xs font-extrabold text-[#22E57A]">🔐 Registered Members Only</div>
                        <p class="text-[11px] text-zinc-300 leading-relaxed">
                            To protect Ebonyi's live feed from fake broadcasts, only registered <strong>ANYI GA EMEYA 2027</strong> members can Go Live. Verify your phone/email below — or register in 15 seconds.
                        </p>
                    </div>
                    <div id="member-gate-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>
                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-white/[0.04] border border-white/10">
                        <button type="button" onclick="window.setGateTab('verify')" id="gate-tab-verify"
                            class="py-2 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer">
                            Already Registered
                        </button>
                        <button type="button" onclick="window.setGateTab('register')" id="gate-tab-register"
                            class="py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer">
                            Register (15s)
                        </button>
                    </div>

                    <!-- Verify Existing Registered Member -->
                    <form id="member-verify-form" class="space-y-3">
                        <input type="text" id="verify-identifier" required placeholder="Registered Phone, Email, or Reg ID (ANYI27-...)"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                        <button type="submit" id="member-verify-btn"
                            class="w-full py-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer">
                            Verify &amp; Unlock Go Live &rarr;
                        </button>
                    </form>

                    <!-- Quick 15-Second Member Signup (Mirrors to Admin CRM) -->
                    <form id="member-register-form" class="hidden space-y-2.5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="text" id="reg-name" required maxlength="120" placeholder="Full Name *"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                            <input type="tel" id="reg-phone" required maxlength="40" placeholder="Phone / WhatsApp *"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="email" id="reg-email" maxlength="160" placeholder="Email (optional)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                            <select id="reg-lga" required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                                @foreach($lgas as $lga)
                                    <option value="{{ $lga }}">{{ $lga }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-2">
                            <select id="reg-ward"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                                <option value="">Select Ward / Community (optional)</option>
                            </select>
                            <input type="text" id="reg-ward-other" maxlength="100" placeholder="Enter your community / ward name"
                                class="hidden w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-[#22E57A]">
                        </div>
                        <button type="submit" id="member-register-btn"
                            class="w-full py-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer">
                            Register &amp; Unlock Go Live &rarr;
                        </button>
                    </form>
                </div>

                <!-- UNLOCKED STUDIO PANEL -->
                <div id="broadcaster-studio-panel" class="space-y-4">
                <!-- Verified Member Badge Bar -->
                <div id="verified-member-bar" class="hidden px-3 py-2 rounded-xl bg-[#22E57A]/10 border border-[#22E57A]/30 flex items-center justify-between gap-2 text-[11px]">
                    <div class="min-w-0 truncate text-[#22E57A] font-bold">
                        ✓ Registered: <span id="verified-member-label" class="text-white"></span>
                    </div>
                    <button type="button" onclick="window.logoutBroadcaster()" class="text-[10px] text-zinc-400 hover:text-white underline shrink-0 cursor-pointer">Switch</button>
                </div>

                <!-- Mode Tabs -->
                <div id="live-mode-tabs" class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-white/[0.04] border border-white/10">
                    <button type="button" onclick="window.setLiveMode('CAMERA_LIVE')" id="live-tab-camera"
                        class="py-2 rounded-xl text-xs font-extrabold bg-rose-600 text-white cursor-pointer">
                        📷 Phone / Webcam Live
                    </button>
                    <button type="button" onclick="window.setLiveMode('EXTERNAL_LIVE')" id="live-tab-external"
                        class="py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer">
                        🔗 YouTube / FB Live Link
                    </button>
                </div>

                <div id="live-modal-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>

                <!-- Live Camera Preview Stage -->
                <div id="camera-preview-stage" class="relative w-full aspect-video rounded-2xl bg-black border border-white/15 overflow-hidden flex items-center justify-center">
                    <video id="local-camera-video" autoplay muted playsinline webkit-playsinline class="w-full h-full object-cover hidden"></video>
                    <div id="camera-placeholder" class="text-center p-4 space-y-2">
                        <div class="text-3xl">📹</div>
                        <div class="text-xs font-bold text-zinc-300">Camera preview will appear when you tap Start Live Broadcast</div>
                        <div class="text-[11px] text-zinc-500">Streams live frames in real time + saves full video replay to feed when stopped</div>
                    </div>
                    <div id="live-on-air-badge" class="hidden absolute top-3 left-3 px-3 py-1 rounded-full bg-rose-600 text-white text-[11px] font-black uppercase tracking-wider flex items-center gap-1.5 shadow-lg">
                        <span class="w-2 h-2 rounded-full bg-white animate-ping"></span> ON AIR • <span id="live-timer" class="font-mono-num">00:00</span>
                    </div>
                    <button type="button" id="flip-camera-btn" onclick="window.flipCamera()" class="hidden absolute top-3 right-3 px-3 py-1.5 rounded-xl bg-black/70 border border-white/20 text-white text-xs font-bold cursor-pointer">
                        🔄 Flip
                    </button>
                </div>

                <!-- Broadcaster Details Form -->
                <form id="go-live-form" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" id="live-name" required maxlength="80" placeholder="Your Name *"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-400">
                        <select id="live-lga" required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-400">
                            @foreach($lgas as $lga)
                                <option value="{{ $lga }}">{{ $lga }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="text" id="live-pu" maxlength="120" placeholder="Ward / Polling Unit (e.g. PU 004, Central School)"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-400">
                    <input type="text" id="live-title" required maxlength="150" placeholder="Broadcast Title * (e.g. Live Voting & Counting at Abakaliki Ward 3)"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-400">

                    <div id="external-url-group" class="hidden">
                        <input type="url" id="live-embed-url" placeholder="Paste YouTube Live, Facebook Live, or TikTok Live URL *"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-400">
                    </div>

                    <button type="submit" id="start-live-btn"
                        class="w-full py-3.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                        🔴 Start Live Broadcast
                    </button>
                </form>

                <!-- Active Broadcast Controls -->
                <div id="active-broadcast-controls" class="hidden space-y-2.5">
                    <div id="live-status-banner" class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-300 font-bold text-center">
                        You are LIVE! Visitors on Ebonyi Live Feed are watching your broadcast right now.
                    </div>
                    <div id="live-replay-progress-wrap" class="hidden space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] font-bold">
                            <span id="live-replay-status" class="text-[#22E57A]">Saving video replay to feed...</span>
                            <span id="live-replay-pct" class="font-mono-num text-white">0%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                            <div id="live-replay-progress-bar" class="h-full bg-[#22E57A] transition-all duration-200" style="width: 0%;"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button type="button" id="stop-live-btn" onclick="window.stopCameraBroadcast(true)"
                            class="w-full py-3 px-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] disabled:opacity-50 text-[#04120B] text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                            💾 Stop &amp; Save Video
                        </button>
                        <button type="button" id="cancel-live-btn" onclick="window.cancelCameraBroadcast()"
                            class="w-full py-3 px-3 rounded-xl bg-white/10 hover:bg-rose-600/80 border border-white/15 text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                            ✕ Cancel Live
                        </button>
                    </div>
                    <button type="button" id="retry-save-replay-btn" onclick="window.retrySaveReplay()"
                        class="hidden w-full py-3 px-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-xs font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                        ↻ Retry Saving Video Replay to Feed
                    </button>
                </div>
                </div><!-- /broadcaster-studio-panel -->
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- FORM EC8A RESULT SHEET UPLOAD MODAL                                 -->
    <!-- =================================================================== -->
    <div id="ec8a-modal" class="fixed inset-0 z-[125] hidden items-start sm:items-center justify-center p-3 sm:p-6 bg-black/88 backdrop-blur-xl overflow-y-auto" onclick="if(event.target===this) window.closeEc8aModal()">
        <div class="kp-card rounded-3xl max-w-lg w-full my-auto overflow-hidden border border-cyan-400/40">
            <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between bg-cyan-950/30">
                <h3 class="text-sm sm:text-base font-extrabold text-white">📄 Upload Form EC8A Result Sheet</h3>
                <button type="button" onclick="window.closeEc8aModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer">✕</button>
            </div>
            <form id="ec8a-form" class="p-5 space-y-3 max-h-[82dvh] overflow-y-auto">
                <div id="ec8a-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <input type="text" id="ec8a-name" required maxlength="120" placeholder="Your Full Name *"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-cyan-400">
                    <input type="tel" id="ec8a-phone" maxlength="40" placeholder="Phone / WhatsApp (optional)"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select id="ec8a-lga" required class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white focus:outline-none focus:border-cyan-400">
                        @foreach($lgas as $lga)
                            <option value="{{ $lga }}">{{ $lga }}</option>
                        @endforeach
                    </select>
                    <div class="space-y-1.5">
                        <select id="ec8a-ward" required class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white focus:outline-none focus:border-cyan-400 cursor-pointer">
                            <option value="">Select Ward *</option>
                        </select>
                        <input type="text" id="ec8a-ward-other" maxlength="100" placeholder="Enter Ward name *"
                            class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white focus:outline-none focus:border-cyan-400">
                    </div>
                </div>
                <div class="space-y-1.5">
                    <select id="ec8a-pu" required class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white focus:outline-none focus:border-cyan-400 cursor-pointer">
                        <option value="">Select Official Polling Unit *</option>
                    </select>
                    <input type="text" id="ec8a-pu-other" maxlength="140" placeholder="Enter Polling Unit name / INEC code *"
                        class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white focus:outline-none focus:border-cyan-400">
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                        <label class="text-[10px] font-black text-[#22E57A] block mb-1">PDP Votes *</label>
                        <input type="number" id="ec8a-pdp" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-[#22E57A]/40 text-xs font-mono-num text-white">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-sky-300 block mb-1">APC Votes *</label>
                        <input type="number" id="ec8a-apc" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-amber-300 block mb-1">LP Votes</label>
                        <input type="number" id="ec8a-lp" min="0" max="50000" value="0"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-zinc-300 block mb-1">Others</label>
                        <input type="number" id="ec8a-other" min="0" max="50000" value="0"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-xs font-mono-num text-white">
                    </div>
                </div>
                <div class="p-3 rounded-2xl bg-white/[0.03] border border-dashed border-cyan-400/40 space-y-2">
                    <label class="block text-xs font-extrabold text-cyan-300">Clear Photo of Form EC8A Sheet *</label>
                    <input type="file" id="ec8a-photo" accept="image/*" required class="w-full text-xs text-zinc-300">
                    <div id="ec8a-upload-status" class="text-[11px] text-zinc-400">Snap directly in good light so INEC stamps &amp; figures are legible.</div>
                </div>
                <textarea id="ec8a-notes" rows="2" maxlength="600" placeholder="Optional remarks (e.g. Peaceful collation, agents signed)"
                    class="w-full px-3.5 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white focus:outline-none"></textarea>
                <button type="submit" id="ec8a-submit-btn"
                    class="w-full py-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer">
                    Submit Form EC8A for Verification &rarr;
                </button>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ONE-TAP ELECTION INCIDENT / SOS RAPID-RESPONSE MODAL                -->
    <!-- =================================================================== -->
    <div id="sos-modal" class="fixed inset-0 z-[125] hidden items-start sm:items-center justify-center p-3 sm:p-6 bg-black/88 backdrop-blur-xl overflow-y-auto" onclick="if(event.target===this) window.closeSosModal()">
        <div class="kp-card rounded-3xl max-w-lg w-full my-auto overflow-hidden border border-rose-500/50">
            <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between bg-rose-950/50">
                <h3 class="text-sm sm:text-base font-extrabold text-rose-200">🚨 Report Election Incident (SOS Desk)</h3>
                <button type="button" onclick="window.closeSosModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer">✕</button>
            </div>
            <form id="sos-form" class="p-5 space-y-3 max-h-[82dvh] overflow-y-auto">
                <div id="sos-alert" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-bold"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <input type="text" id="sos-name" required maxlength="120" placeholder="Your Name *"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white">
                    <input type="tel" id="sos-phone" maxlength="40" placeholder="Callback Phone / WhatsApp"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <select id="sos-type" required class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-rose-500/40 text-xs text-white">
                        @foreach($incidentTypes ?? [] as $k => $label)
                            <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select id="sos-lga" required class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white">
                        @foreach($lgas as $lga)
                            <option value="{{ $lga }}">{{ $lga }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div class="space-y-1.5">
                        <select id="sos-ward" class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white cursor-pointer">
                            <option value="">Select Ward (optional)</option>
                        </select>
                        <input type="text" id="sos-ward-other" maxlength="100" placeholder="Enter Ward name"
                            class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                    </div>
                    <div class="space-y-1.5">
                        <select id="sos-pu" class="w-full px-3 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs text-white cursor-pointer">
                            <option value="">Select Polling Unit (optional)</option>
                        </select>
                        <input type="text" id="sos-pu-other" maxlength="140" placeholder="Enter Polling Unit name / code"
                            class="hidden w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white">
                    </div>
                </div>
                <textarea id="sos-desc" required rows="3" maxlength="1500" placeholder="Describe urgently what is happening at the polling unit..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white"></textarea>
                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
                    <button type="button" onclick="window.captureSosGps()" id="sos-gps-btn"
                        class="px-3 py-1.5 rounded-lg bg-amber-400/15 border border-amber-400/40 text-amber-300 text-[11px] font-extrabold cursor-pointer">
                        📍 Attach My GPS Location
                    </button>
                    <span id="sos-gps-status" class="text-[10px] text-zinc-400">Optional</span>
                </div>
                <input type="file" id="sos-evidence" accept="image/*,video/*" class="w-full text-xs text-zinc-300">
                <button type="submit" id="sos-submit-btn"
                    class="w-full py-3.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider cursor-pointer">
                    🚨 Dispatch Urgent SOS Alert &rarr;
                </button>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- VIRAL "I STAND WITH ANYICHUKS 2027" DIGITAL SUPPORTER CARD MAKER    -->
    <!-- =================================================================== -->
    <div id="card-maker-modal" class="fixed inset-0 z-[125] hidden items-start sm:items-center justify-center p-3 sm:p-6 bg-black/90 backdrop-blur-xl overflow-y-auto" onclick="if(event.target===this) window.closeCardMakerModal()">
        <div class="kp-card rounded-3xl max-w-2xl w-full my-auto overflow-hidden border border-amber-400/40">
            <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between bg-amber-500/10">
                <h3 class="text-sm sm:text-base font-extrabold text-amber-300">🪪 Create Your ANYI GA EMEYA 2027 Supporter Card</h3>
                <button type="button" onclick="window.closeCardMakerModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer">✕</button>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5 items-start max-h-[82dvh] overflow-y-auto">
                <div class="space-y-3">
                    <input type="text" id="card-name-input" maxlength="40" placeholder="Your Full Name *" oninput="window.renderSupporterCard()"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs sm:text-sm text-white">
                    <select id="card-lga-input" onchange="window.renderSupporterCard()"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs sm:text-sm text-white">
                        @foreach($lgas as $lga)
                            <option value="{{ $lga }}">{{ $lga }}</option>
                        @endforeach
                    </select>
                    <select id="card-role-input" onchange="window.renderSupporterCard()"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#0A130F] border border-white/15 text-xs sm:text-sm text-white">
                        <option value="PROUD 2027 SUPPORTER">Proud 2027 Supporter</option>
                        <option value="ACCREDITED POLLING AGENT">Accredited Polling Agent</option>
                        <option value="WARD MOBILIZER">Ward Mobilizer</option>
                        <option value="DIASPORA AMBASSADOR">Diaspora Ambassador</option>
                        <option value="YOUTH &amp; WOMEN LEADER">Youth &amp; Women Leader</option>
                    </select>
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-dashed border-amber-400/40 space-y-1.5">
                        <label class="block text-[11px] font-bold text-amber-300">Add Your Photo / Selfie (Optional)</label>
                        <input type="file" id="card-photo-input" accept="image/*" onchange="window.handleCardSelfie(event)" class="w-full text-xs text-zinc-300">
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <button type="button" onclick="window.downloadSupporterCard()"
                            class="py-3 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] text-xs font-extrabold cursor-pointer">
                            ⬇ Download PNG
                        </button>
                        <button type="button" onclick="window.shareSupporterCard()"
                            class="py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-xs font-extrabold cursor-pointer">
                            ↗ Share Card
                        </button>
                    </div>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <canvas id="supporter-card-canvas" width="1080" height="1350" class="w-full max-w-[280px] rounded-2xl border border-amber-400/40 shadow-2xl bg-[#060B09]"></canvas>
                    <img id="supporter-card-img-fallback" src="" alt="ANYI GA EMEYA 2027 Supporter Card" class="hidden w-full max-w-[280px] rounded-2xl border border-amber-400/40 shadow-2xl">
                    <p id="supporter-card-hint" class="text-[10px] text-zinc-400 text-center">Tap Download or Share • On iPhone, tap Share → Save Image.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- STICKY MOBILE BOTTOM COMMAND BAR (SAFE-AREA AWARE FOR IPHONE) -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-[#060B09]/95 backdrop-blur-xl border-t border-[#22E57A]/25 px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))] grid grid-cols-5 gap-1 text-[10px] font-extrabold text-zinc-300">
        <button type="button" onclick="window.scrollTo({top:0,behavior:'smooth'})" class="flex flex-col items-center py-1 rounded-xl hover:bg-white/5 cursor-pointer">
            <span class="text-sm">📡</span><span>Feed</span>
        </button>
        <button type="button" onclick="document.getElementById('lga-pulse-section')?.scrollIntoView({behavior:'smooth'})" class="flex flex-col items-center py-1 rounded-xl hover:bg-white/5 cursor-pointer">
            <span class="text-sm">🗺</span><span>13 LGAs</span>
        </button>
        <button type="button" onclick="window.openGoLiveModal()" class="flex flex-col items-center py-1 rounded-xl bg-rose-600/20 border border-rose-500/40 text-rose-300 cursor-pointer">
            <span class="text-sm">🔴</span><span>Go Live</span>
        </button>
        <button type="button" onclick="window.openEc8aModal()" class="flex flex-col items-center py-1 rounded-xl hover:bg-white/5 text-[#22E57A] cursor-pointer">
            <span class="text-sm">📄</span><span>EC8A</span>
        </button>
        <button type="button" onclick="window.openCardMakerModal()" class="flex flex-col items-center py-1 rounded-xl hover:bg-white/5 text-amber-300 cursor-pointer">
            <span class="text-sm">🪪</span><span>Card</span>
        </button>
    </nav>

    <!-- IMAGE LIGHTBOX MODAL -->
    <div id="img-lightbox" class="fixed inset-0 z-[130] hidden items-center justify-center p-4 bg-black/92 backdrop-blur-md" onclick="this.classList.add('hidden'); this.classList.remove('flex');">
        <img id="img-lightbox-src" src="" alt="Full view" class="max-w-full max-h-[88dvh] rounded-2xl border border-white/15 shadow-2xl">
    </div>

    <!-- SHARE MODAL -->
    <div id="share-modal" class="fixed inset-0 z-[130] hidden items-center justify-center p-4 bg-black/80 backdrop-blur-sm" onclick="if(event.target===this) window.closeShareModal()">
        <div class="kp-card rounded-3xl max-w-sm w-full p-5 space-y-4 border border-[#22E57A]/30">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-white">Share This Update</h3>
                <button type="button" onclick="window.closeShareModal()" class="w-8 h-8 rounded-full bg-white/10 text-white text-xs font-bold cursor-pointer">✕</button>
            </div>
            <div id="share-links-grid" class="grid grid-cols-2 gap-2.5 text-xs font-extrabold"></div>
        </div>
    </div>

    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            const IS_ADMIN = {{ $isAdmin ? 'true' : 'false' }};
            const escapeHtml = (s) => String(s ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            // Stable Visitor Token for persistent Like toggles
            function getVisitorToken() {
                try {
                    let t = localStorage.getItem('anyi_visitor_token');
                    if (!t || t.length < 16) {
                        t = 'vt_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
                        localStorage.setItem('anyi_visitor_token', t);
                    }
                    return t;
                } catch {
                    return 'vt_session_fallback_token';
                }
            }
            const VISITOR_TOKEN = getVisitorToken();

            // Remember visitor name across posts & comments
            const savedName = (() => { try { return localStorage.getItem('anyi_author_name') || ''; } catch { return ''; } })();
            if (savedName) {
                const a1 = document.getElementById('post-author-name');
                const a2 = document.getElementById('live-name');
                if (a1) a1.value = savedName;
                if (a2) a2.value = savedName;
            }
            function rememberName(n) {
                try { if (n && n.trim().length >= 2) localStorage.setItem('anyi_author_name', n.trim()); } catch {}
            }

            // Per-post cryptographic owner tokens (allows the original poster to delete their own video/post)
            function loadMyPostTokens() {
                try {
                    const parsed = JSON.parse(localStorage.getItem('anyi_my_post_tokens') || '{}');
                    return (parsed && typeof parsed === 'object') ? parsed : {};
                } catch {
                    return {};
                }
            }
            let myPostTokens = loadMyPostTokens();
            function saveMyPostToken(postId, token) {
                if (!postId || !token) return;
                myPostTokens[String(postId)] = String(token);
                try { localStorage.setItem('anyi_my_post_tokens', JSON.stringify(myPostTokens)); } catch {}
            }
            function removeMyPostToken(postId) {
                delete myPostTokens[String(postId)];
                try { localStorage.setItem('anyi_my_post_tokens', JSON.stringify(myPostTokens)); } catch {}
            }
            function getMyPostToken(postId) {
                return myPostTokens[String(postId)] || '';
            }

            // State
            let activeFilter = 'ALL';
            let selectedFile = null;
            let selectedMediaKind = null; // 'image' | 'video'
            let postsById = {};
            let openCommentsSet = new Set();

            // --- MEDIA SELECTION + CLIENT IMAGE COMPRESSION + CHUNKED VIDEO UPLOAD ---
            const photoInput = document.getElementById('photo-file-input');
            const videoInput = document.getElementById('video-file-input');

            function showMediaPreview(file, kind) {
                selectedFile = file;
                selectedMediaKind = kind;
                const box = document.getElementById('media-preview-box');
                const img = document.getElementById('media-preview-img');
                const vid = document.getElementById('media-preview-vid');
                const st = document.getElementById('media-upload-status');
                const objUrl = URL.createObjectURL(file);

                box.classList.remove('hidden');
                if (kind === 'image') {
                    img.src = objUrl;
                    img.classList.remove('hidden');
                    vid.classList.add('hidden');
                } else {
                    vid.src = objUrl;
                    vid.classList.remove('hidden');
                    img.classList.add('hidden');
                }
                const mb = (file.size / (1024 * 1024)).toFixed(2);
                st.textContent = `${kind === 'image' ? '📷 Photo' : '🎬 Video'} ready (${mb} MB)`;
            }

            photoInput?.addEventListener('change', () => {
                const f = photoInput.files?.[0];
                if (!f) return;
                if (f.size > 15 * 1024 * 1024) {
                    showComposerAlert('err', 'Photo is too large (max 15MB).');
                    return;
                }
                showMediaPreview(f, 'image');
            });

            videoInput?.addEventListener('change', () => {
                const f = videoInput.files?.[0];
                if (!f) return;
                if (f.size > 35 * 1024 * 1024) {
                    showComposerAlert('err', 'Video exceeds 35MB limit. Trim clip slightly and retry.');
                    return;
                }
                showMediaPreview(f, 'video');
            });

            window.clearSelectedMedia = function () {
                selectedFile = null;
                selectedMediaKind = null;
                if (photoInput) photoInput.value = '';
                if (videoInput) videoInput.value = '';
                document.getElementById('media-preview-box')?.classList.add('hidden');
                document.getElementById('media-progress-wrap')?.classList.add('hidden');
            };

            window.toggleLiveLinkInput = function () {
                document.getElementById('live-link-box')?.classList.toggle('hidden');
            };

            async function compressImageIfNeeded(file) {
                const safeDirectMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                const isHeicOrNonStandard = file.type && !safeDirectMimes.includes(file.type.toLowerCase());
                if (!file.type.startsWith('image/') && !/\.(heic|heif|jpg|jpeg|png|webp)$/i.test(file.name || '')) {
                    return file;
                }
                if (file.type === 'image/gif' || (!isHeicOrNonStandard && file.size < 900 * 1024)) {
                    return file;
                }
                return new Promise((resolve) => {
                    const img = new Image();
                    const url = URL.createObjectURL(file);
                    img.onload = () => {
                        const maxDim = 1600;
                        let w = img.width, h = img.height;
                        if (w > maxDim || h > maxDim) {
                            const scale = Math.min(maxDim / w, maxDim / h);
                            w = Math.round(w * scale);
                            h = Math.round(h * scale);
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                        URL.revokeObjectURL(url);
                        canvas.toBlob((blob) => {
                            if (blob) {
                                resolve(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                            } else {
                                resolve(file);
                            }
                        }, 'image/jpeg', 0.84);
                    };
                    img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
                    img.src = url;
                });
            }

            async function uploadFileInChunks(file, onProgress, signal) {
                const chunkSize = 750 * 1024; // 750KB chunks (fast & reliable on mobile + 2MB PHP upload limits)
                const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                const uploadId = 'up_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);

                let finalResult = null;
                for (let idx = 0; idx < totalChunks; idx++) {
                    if (signal && signal.aborted) {
                        throw new DOMException('Upload cancelled.', 'AbortError');
                    }
                    const start = idx * chunkSize;
                    const end = Math.min(file.size, start + chunkSize);
                    const slice = file.slice(start, end);

                    let res = null;
                    let data = {};
                    let lastErr = null;
                    for (let attempt = 0; attempt < 2; attempt++) {
                        try {
                            const fd = new FormData();
                            fd.append('upload_id', uploadId);
                            fd.append('chunk_index', String(idx));
                            fd.append('total_chunks', String(totalChunks));
                            fd.append('chunk', slice, `chunk_${idx}`);

                            res = await fetch('/api/live-feed/upload-chunk', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                                body: fd,
                                signal,
                            });
                            data = await res.json().catch(() => ({}));
                            if (res.ok) {
                                lastErr = null;
                                break;
                            }
                            lastErr = new Error(data.error || data.message || `Upload failed (HTTP ${res.status}).`);
                            if (res.status >= 400 && res.status < 500) break; // validation error, don't retry
                        } catch (err) {
                            if (err && err.name === 'AbortError') throw err;
                            lastErr = err;
                        }
                    }
                    if (lastErr) throw lastErr;

                    if (onProgress) onProgress(Math.round(((idx + 1) / totalChunks) * 100));
                    if (data.complete) finalResult = data;
                }
                if (!finalResult?.media_path) {
                    throw new Error('Could not finalize media upload.');
                }
                return finalResult;
            }

            function showComposerAlert(kind, msg) {
                const el = document.getElementById('composer-alert');
                if (!el) return;
                el.textContent = msg;
                el.className = kind === 'ok'
                    ? 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]'
                    : 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-300';
                el.classList.remove('hidden');
            }

            // --- PUBLISH POST ---
            document.getElementById('post-composer-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('publish-post-btn');
                const authorName = document.getElementById('post-author-name').value.trim();
                const lga = document.getElementById('post-lga').value;
                const pollingUnit = document.getElementById('post-polling-unit').value.trim();
                const body = document.getElementById('post-body').value.trim();
                const category = document.querySelector('input[name="post_category"]:checked')?.value || 'ELECTION_UPDATE';
                const liveUrl = document.getElementById('post-live-url')?.value.trim() || '';

                if (authorName.length < 2 || body.length < 2) {
                    showComposerAlert('err', 'Please enter your name and your update message.');
                    return;
                }

                rememberName(authorName);
                btn.disabled = true;
                btn.textContent = 'Publishing...';
                document.getElementById('composer-alert')?.classList.add('hidden');

                try {
                    let uploadedPath = '';
                    let uploadedType = 'none';

                    if (selectedFile) {
                        const pWrap = document.getElementById('media-progress-wrap');
                        const pBar = document.getElementById('media-progress-bar');
                        const st = document.getElementById('media-upload-status');
                        pWrap?.classList.remove('hidden');
                        st.textContent = 'Uploading media...';
                        const fileToSend = selectedMediaKind === 'image'
                            ? await compressImageIfNeeded(selectedFile)
                            : selectedFile;
                        const uploaded = await uploadFileInChunks(fileToSend, (pct) => {
                            if (pBar) pBar.style.width = pct + '%';
                            st.textContent = `Uploading media... ${pct}%`;
                        });
                        uploadedPath = uploaded.media_path;
                        uploadedType = uploaded.media_type;
                    }

                    const res = await fetch('/api/live-feed/posts', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'X-Visitor-Token': VISITOR_TOKEN,
                        },
                        body: JSON.stringify({
                            author_name: authorName,
                            lga,
                            polling_unit: pollingUnit || undefined,
                            category,
                            body,
                            uploaded_media_type: uploadedType,
                            uploaded_media_path: uploadedPath || undefined,
                            live_embed_url: !uploadedPath && liveUrl ? liveUrl : undefined,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.error || data.message || 'Could not publish post.');
                    }

                    if (data.post?.id && data.owner_token) {
                        saveMyPostToken(data.post.id, data.owner_token);
                    }

                    document.getElementById('post-body').value = '';
                    document.getElementById('post-live-url').value = '';
                    window.clearSelectedMedia();
                    showComposerAlert('ok', 'Your live update is now published on the Ebonyi Live Feed!');
                    await window.loadFeed(true);
                } catch (err) {
                    showComposerAlert('err', err.message || 'Could not publish post.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Publish Post →';
                }
            });

            // --- FEED RENDERING ---
            const CATEGORY_LABELS = {
                ELECTION_UPDATE: { label: 'Election Day', cls: 'bg-rose-500/18 text-rose-300 border-rose-500/35' },
                EYEWITNESS_REPORT: { label: 'Eyewitness', cls: 'bg-amber-500/18 text-amber-300 border-amber-500/35' },
                RALLY_MOMENT: { label: 'Rally Moment', cls: 'bg-[#22E57A]/15 text-[#22E57A] border-[#22E57A]/30' },
                GENERAL: { label: 'Community', cls: 'bg-white/10 text-zinc-200 border-white/15' },
            };

            function buildEmbeddedVideoHtml(rawUrl, isLiveCard = false) {
                const urlStr = String(rawUrl || '').trim();
                let parsed = null;
                try {
                    parsed = new URL(urlStr);
                } catch {
                    return '';
                }
                if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') return '';
                const host = parsed.hostname.toLowerCase();

                // 1. YouTube Live / Watch / Shorts / youtu.be -> Inline YouTube Player
                if (['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'].includes(host)) {
                    let vid = '';
                    if (host === 'youtu.be') {
                        vid = (parsed.pathname || '').replace(/^\/+/, '').split('/')[0] || '';
                    } else if (parsed.searchParams.get('v')) {
                        vid = parsed.searchParams.get('v') || '';
                    } else {
                        const m = (parsed.pathname || '').match(/^\/(?:live|shorts|embed)\/([A-Za-z0-9_-]{11})/);
                        if (m) vid = m[1];
                    }
                    if (/^[A-Za-z0-9_-]{11}$/.test(vid)) {
                        const embedSrc = `https://www.youtube-nocookie.com/embed/${vid}?rel=0&modestbranding=1`;
                        if (isLiveCard) {
                            return `<iframe src="${embedSrc}" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>`;
                        }
                        return `
                            <div class="rounded-2xl overflow-hidden border border-white/10 bg-black">
                                <div class="aspect-video w-full bg-black">
                                    <iframe src="${embedSrc}" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>
                                </div>
                                <div class="px-3 py-1.5 bg-white/[0.03] border-t border-white/[0.06] flex items-center justify-between text-[11px] text-zinc-400">
                                    <span>▶ YouTube Video / Live Replay</span>
                                    <a href="${escapeHtml(urlStr)}" target="_blank" rel="noopener noreferrer" class="text-[#22E57A] hover:underline font-bold">Open on YouTube ↗</a>
                                </div>
                            </div>
                        `;
                    }
                }

                // 2. Facebook Live / Watch / Videos / Reels / fb.watch -> Inline Facebook Video Plugin
                if (['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'fb.watch'].includes(host)) {
                    const fbSrc = `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(urlStr)}&show_text=false&width=560`;
                    if (isLiveCard) {
                        return `<iframe src="${fbSrc}" class="w-full h-full border-0" style="overflow:hidden" scrolling="no" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen="true" loading="lazy"></iframe>`;
                    }
                    return `
                        <div class="rounded-2xl overflow-hidden border border-white/10 bg-black">
                            <div class="aspect-video w-full bg-black">
                                <iframe src="${fbSrc}" class="w-full h-full border-0" style="overflow:hidden" scrolling="no" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen="true" loading="lazy"></iframe>
                            </div>
                            <div class="px-3 py-1.5 bg-white/[0.03] border-t border-white/[0.06] flex items-center justify-between text-[11px] text-zinc-400">
                                <span>▶ Facebook Video / Live Replay</span>
                                <a href="${escapeHtml(urlStr)}" target="_blank" rel="noopener noreferrer" class="text-[#22E57A] hover:underline font-bold">Open on Facebook ↗</a>
                            </div>
                        </div>
                    `;
                }

                // 3. TikTok Video Replay (inline) or TikTok Live (direct watch card)
                if (['tiktok.com', 'www.tiktok.com', 'vm.tiktok.com'].includes(host)) {
                    const tm = (parsed.pathname || '').match(/\/video\/(\d{8,25})/);
                    if (tm && !isLiveCard) {
                        const ttSrc = `https://www.tiktok.com/embed/v2/${tm[1]}`;
                        return `
                            <div class="rounded-2xl overflow-hidden border border-white/10 bg-black">
                                <div class="w-full h-[460px] bg-black">
                                    <iframe src="${ttSrc}" class="w-full h-full border-0" allow="encrypted-media;" allowfullscreen loading="lazy"></iframe>
                                </div>
                                <div class="px-3 py-1.5 bg-white/[0.03] border-t border-white/[0.06] flex items-center justify-between text-[11px] text-zinc-400">
                                    <span>▶ TikTok Video</span>
                                    <a href="${escapeHtml(urlStr)}" target="_blank" rel="noopener noreferrer" class="text-[#22E57A] hover:underline font-bold">Open on TikTok ↗</a>
                                </div>
                            </div>
                        `;
                    }
                }

                if (isLiveCard) {
                    return `<div class="flex flex-col items-center justify-center h-full p-4 text-center gap-3 bg-gradient-to-br from-rose-950/70 to-black">
                         <div class="text-xs font-extrabold text-rose-300 uppercase tracking-wider">Live Broadcast</div>
                         <a href="${escapeHtml(urlStr)}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold">Watch Live Stream &rarr;</a>
                       </div>`;
                }
                return `
                    <a href="${escapeHtml(urlStr)}" target="_blank" rel="noopener noreferrer"
                       class="block p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 hover:border-rose-400 transition-colors">
                        <div class="text-[10px] font-black uppercase tracking-wider text-rose-300">🔴 Live / Video Link</div>
                        <div class="text-xs font-bold text-white break-all mt-0.5">${escapeHtml(urlStr)} &rarr;</div>
                    </a>
                `;
            }

            function buildLiveStreamCardElement(s) {
                const loc = [s.lga, s.polling_unit].filter(Boolean).join(' • ');
                const isCam = s.stream_mode === 'CAMERA_LIVE';
                const mediaHtml = isCam
                    ? (s.frame_url
                        ? `<img src="${escapeHtml(s.frame_url)}" alt="${escapeHtml(s.title)}" class="w-full h-full object-cover" data-live-stream-id="${s.id}">`
                        : `<div class="flex flex-col items-center justify-center h-full text-zinc-400 text-xs gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-500 animate-ping"></span><span>Connecting live camera feed...</span></div>`)
                    : buildEmbeddedVideoHtml(s.embed_url, true);

                const adminEndBtn = IS_ADMIN
                    ? `<button type="button" onclick="window.adminEndStream(${s.id})" class="px-2.5 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-[10px] font-extrabold cursor-pointer">End</button>`
                    : '';

                const openExtLink = (!isCam && s.embed_url)
                    ? `<a href="${escapeHtml(s.embed_url)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-zinc-200 text-[10px] font-bold shrink-0">Open ↗</a>`
                    : '';

                const accreditedBadge = s.is_accredited
                    ? `<span class="px-1.5 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] border border-[#22E57A]/40 text-[9px] font-black uppercase">✓ Accredited Agent</span>`
                    : '';

                const wrap = document.createElement('div');
                wrap.className = 'kp-card-live rounded-2xl overflow-hidden';
                wrap.dataset.streamCardId = String(s.id);
                wrap.dataset.streamMode = String(s.stream_mode || '');
                wrap.innerHTML = `
                    <div class="relative aspect-video bg-black" data-stream-stage="${s.id}">
                        ${mediaHtml}
                        ${isCam ? `<span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-lg pointer-events-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span> LIVE
                        </span>
                        <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-black/75 text-white text-[10px] font-bold pointer-events-none">
                            📍 ${escapeHtml(loc)}
                        </span>` : ''}
                    </div>
                    <div class="p-3.5 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-black uppercase">LIVE</span>
                                <span class="text-xs font-extrabold text-white truncate">${escapeHtml(s.title)}</span>
                                ${accreditedBadge}
                            </div>
                            <div class="text-[11px] text-zinc-400 truncate mt-0.5" data-stream-meta="${s.id}">📍 ${escapeHtml(loc)} • By ${escapeHtml(s.broadcaster_name)} • ${escapeHtml(s.started_ago)}</div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            ${openExtLink}
                            ${adminEndBtn}
                        </div>
                    </div>
                `;
                return wrap;
            }

            function renderLiveStreams(streams) {
                const sec = document.getElementById('live-streams-section');
                const grid = document.getElementById('live-streams-grid');
                if (!sec || !grid) return;

                if (!Array.isArray(streams) || streams.length === 0) {
                    sec.classList.add('hidden');
                    grid.innerHTML = '';
                    return;
                }
                sec.classList.remove('hidden');

                // Reconcile cards in-place so active YouTube/Facebook iframes NEVER reload during 5s polling!
                const activeIds = new Set(streams.map(s => String(s.id)));
                Array.from(grid.children).forEach(node => {
                    if (!activeIds.has(node.dataset.streamCardId)) {
                        node.remove();
                    }
                });

                streams.forEach(s => {
                    const existing = grid.querySelector(`[data-stream-card-id="${s.id}"]`);
                    if (!existing) {
                        grid.appendChild(buildLiveStreamCardElement(s));
                    } else if (s.stream_mode === 'CAMERA_LIVE') {
                        const stage = existing.querySelector(`[data-stream-stage="${s.id}"]`);
                        const img = existing.querySelector(`img[data-live-stream-id="${s.id}"]`);
                        if (s.frame_url && img) {
                            img.src = s.frame_url;
                        } else if (s.frame_url && stage) {
                            const fresh = buildLiveStreamCardElement(s);
                            existing.replaceWith(fresh);
                        }
                    }
                });
            }

            function renderPosts(posts) {
                const container = document.getElementById('feed-posts-container');
                if (!container) return;
                postsById = {};

                if (!Array.isArray(posts) || posts.length === 0) {
                    container.innerHTML = `
                        <div class="kp-card rounded-3xl p-10 text-center space-y-2">
                            <div class="text-2xl">📡</div>
                            <div class="text-sm font-extrabold text-white">No posts yet for this filter</div>
                            <p class="text-xs text-zinc-400 max-w-sm mx-auto">Be the first to share a photo, video, or live update from your LGA or polling unit above!</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = posts.map(p => {
                    postsById[p.id] = p;
                    const cat = CATEGORY_LABELS[p.category] || CATEGORY_LABELS.GENERAL;
                    const initials = String(p.author_name || 'A').split(' ').map(w => w[0] || '').join('').slice(0, 2).toUpperCase();
                    const locationStr = [p.lga, p.ward, p.polling_unit].filter(Boolean).join(' • ');
                    const commentsOpen = openCommentsSet.has(p.id);

                    let mediaBlock = '';
                    if (p.media_type === 'image' && p.media_path) {
                        mediaBlock = `
                            <div class="rounded-2xl overflow-hidden border border-white/10 bg-black cursor-pointer" onclick="window.openLightbox('${escapeHtml(p.media_path)}')">
                                <img src="${escapeHtml(p.media_path)}" alt="Community update photo" loading="lazy" class="w-full max-h-[460px] object-cover">
                            </div>
                        `;
                    } else if (p.media_type === 'video' && p.media_path) {
                        const lowerPath = String(p.media_path).toLowerCase();
                        const videoMime = lowerPath.endsWith('.mp4') ? 'video/mp4' : (lowerPath.endsWith('.mov') ? 'video/quicktime' : 'video/webm');
                        mediaBlock = `
                            <div class="rounded-2xl overflow-hidden border border-white/10 bg-black">
                                <video controls playsinline webkit-playsinline preload="metadata" class="w-full max-h-[460px] bg-black">
                                    <source src="${escapeHtml(p.media_path)}" type="${videoMime}">
                                    <source src="${escapeHtml(p.media_path)}">
                                </video>
                                <div class="px-3 py-1.5 bg-white/[0.03] border-t border-white/[0.06] flex items-center justify-between text-[11px] text-zinc-400">
                                    <span>Tap play to watch replay</span>
                                    <a href="${escapeHtml(p.media_path)}" target="_blank" rel="noopener noreferrer" download class="text-[#22E57A] hover:underline font-bold">Open / Download &darr;</a>
                                </div>
                            </div>
                        `;
                    } else if (p.media_type === 'live_link' && p.live_embed_url) {
                        mediaBlock = buildEmbeddedVideoHtml(p.live_embed_url, false);
                    }

                    const commentsHtml = (p.comments || []).map(c => `
                        <div class="p-3 rounded-xl bg-white/[0.03] border border-white/[0.06] flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 text-[11px]">
                                    <span class="font-extrabold text-white">${escapeHtml(c.author_name)}</span>
                                    <span class="text-zinc-500">${escapeHtml(c.time_ago)}</span>
                                </div>
                                <p class="text-xs text-zinc-300 mt-0.5 whitespace-pre-wrap break-words">${escapeHtml(c.body)}</p>
                            </div>
                            ${IS_ADMIN ? `<button type="button" onclick="window.adminDeleteComment(${c.id})" class="text-[10px] text-rose-400 font-bold shrink-0 cursor-pointer">Del</button>` : ''}
                        </div>
                    `).join('');

                    const adminBar = IS_ADMIN ? `
                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-white/10 text-[10px]">
                            <span class="text-amber-300 font-extrabold uppercase mr-1">Admin:</span>
                            <button type="button" onclick="window.adminPostAction(${p.id}, 'toggle-pin')" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-amber-400 hover:text-black font-bold cursor-pointer">${p.is_pinned ? 'Unpin' : 'Pin'}</button>
                            <button type="button" onclick="window.adminPostAction(${p.id}, 'toggle-verify')" class="px-2 py-1 rounded-lg bg-white/10 hover:bg-[#22E57A] hover:text-black font-bold cursor-pointer">${p.is_verified ? 'Unverify' : 'Verify'}</button>
                            <button type="button" onclick="window.adminDeletePost(${p.id})" class="px-2 py-1 rounded-lg bg-rose-500/20 text-rose-300 hover:bg-rose-600 hover:text-white font-bold cursor-pointer">Delete</button>
                        </div>
                    ` : '';

                    const isMyPost = Boolean(getMyPostToken(p.id));
                    const ownerDeleteBtn = isMyPost ? `
                        <button type="button" onclick="window.deleteOwnPost(${p.id})"
                            class="px-2.5 py-1 rounded-full bg-rose-500/15 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/35 text-[10px] font-extrabold cursor-pointer transition-colors"
                            title="Delete your post">
                            🗑 Delete
                        </button>
                    ` : '';

                    return `
                        <article id="post-${p.id}" class="kp-card rounded-3xl p-4 sm:p-5 space-y-3.5 ${p.is_pinned ? 'border-amber-400/45' : ''}">
                            <!-- Header -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A] font-extrabold text-xs flex items-center justify-center shrink-0">
                                        ${escapeHtml(initials)}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-extrabold text-white truncate">${escapeHtml(p.author_name)}</span>
                                            ${isMyPost ? '<span class="px-1.5 py-0.5 rounded-full bg-white/10 text-zinc-200 text-[9px] font-black uppercase">You</span>' : ''}
                                            ${p.is_verified ? '<span class="px-1.5 py-0.5 rounded-full bg-[#22E57A]/15 text-[#22E57A] text-[9px] font-black uppercase">✓ Verified</span>' : ''}
                                            ${p.is_pinned ? '<span class="px-1.5 py-0.5 rounded-full bg-amber-400/20 text-amber-300 text-[9px] font-black uppercase">📌 Pinned</span>' : ''}
                                        </div>
                                        <div class="text-[11px] text-zinc-400 truncate">
                                            📍 ${escapeHtml(locationStr)} • ${escapeHtml(p.time_ago)}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    ${ownerDeleteBtn}
                                    <span class="px-2.5 py-1 rounded-full border text-[10px] font-extrabold ${cat.cls}">
                                        ${escapeHtml(cat.label)}
                                    </span>
                                </div>
                            </div>

                            <!-- Body -->
                            <p class="text-sm text-zinc-100 leading-relaxed whitespace-pre-wrap break-words">${escapeHtml(p.body)}</p>

                            ${mediaBlock}

                            <!-- Action Buttons: Like, Comment, Share -->
                            <div class="pt-2.5 border-t border-white/[0.08] grid grid-cols-3 gap-2">
                                <button type="button" onclick="window.toggleLike(${p.id})" id="like-btn-${p.id}"
                                    class="py-2 px-2 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-colors ${p.liked_by_me ? 'bg-rose-500/20 text-rose-400 border border-rose-500/40' : 'bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300'}">
                                    <span>${p.liked_by_me ? '❤️' : '🤍'}</span>
                                    <span id="like-cnt-${p.id}" class="font-mono-num">${p.likes_count}</span>
                                    <span class="hidden sm:inline">Like</span>
                                </button>
                                <button type="button" onclick="window.toggleComments(${p.id})"
                                    class="py-2 px-2 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300 text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                                    <span>💬</span>
                                    <span id="cmt-cnt-${p.id}" class="font-mono-num">${p.comments_count}</span>
                                    <span class="hidden sm:inline">Comment</span>
                                </button>
                                <button type="button" onclick="window.sharePost(${p.id})"
                                    class="py-2 px-2 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300 text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                                    <span>↗</span>
                                    <span id="shr-cnt-${p.id}" class="font-mono-num">${p.shares_count}</span>
                                    <span class="hidden sm:inline">Share</span>
                                </button>
                            </div>

                            <!-- Comments Section -->
                            <div id="comments-box-${p.id}" class="${commentsOpen ? '' : 'hidden'} pt-3 border-t border-white/[0.07] space-y-2.5">
                                <div id="comments-list-${p.id}" class="space-y-2">
                                    ${commentsHtml || '<div class="text-[11px] text-zinc-500">No comments yet. Start the conversation!</div>'}
                                </div>
                                <form onsubmit="return window.submitComment(event, ${p.id})" class="flex flex-col sm:flex-row gap-2 pt-1">
                                    <input type="text" id="cmt-name-${p.id}" value="${escapeHtml(savedName)}" required maxlength="80" placeholder="Your name"
                                        class="w-full sm:w-36 px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white focus:outline-none focus:border-[#22E57A]">
                                    <input type="text" id="cmt-body-${p.id}" required maxlength="800" placeholder="Write a comment..."
                                        class="w-full sm:flex-1 px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white focus:outline-none focus:border-[#22E57A]">
                                    <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#22E57A] text-[#04120B] text-xs font-extrabold cursor-pointer shrink-0">
                                        Post
                                    </button>
                                </form>
                            </div>

                            ${adminBar}
                        </article>
                    `;
                }).join('');
            }

            let lastPostsFingerprint = '';
            let streamPerPage = 12;

            window.loadMoreStreams = function () {
                streamPerPage = Math.min(24, streamPerPage + 12);
                window.loadFeed(true);
            };

            window.loadFeed = async function (forceRender = false) {
                const qs = new URLSearchParams();
                const lgaVal = document.getElementById('filter-lga')?.value || 'ALL';
                if (lgaVal !== 'ALL') qs.set('lga', lgaVal);
                if (activeFilter === 'ELECTION_UPDATE') qs.set('category', 'ELECTION_UPDATE');
                else if (activeFilter === 'video' || activeFilter === 'image') qs.set('media_type', activeFilter);
                qs.set('stream_per_page', String(streamPerPage));

                try {
                    const res = await fetch('/api/live-feed/posts?' + qs.toString(), {
                        headers: { 'X-Visitor-Token': VISITOR_TOKEN, 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    const data = await res.json();
                    if (data.stats) {
                        document.getElementById('stat-live-streams').textContent = data.stats.active_streams ?? 0;
                        document.getElementById('stat-total-posts').textContent = data.stats.total_posts ?? 0;
                        document.getElementById('stat-election-reports').textContent = data.stats.election_reports ?? 0;
                        const cntBadge = document.getElementById('live-streams-count-badge');
                        if (cntBadge) cntBadge.textContent = data.streams_meta?.matching_total ?? (data.live_streams || []).length;
                    }
                    renderLiveStreams(data.live_streams || []);
                    document.getElementById('live-streams-more-wrap')?.classList.toggle('hidden', !data.streams_meta?.has_more);

                    // Do not disrupt active video/iframe playback or comment typing during background auto-refresh
                    const container = document.getElementById('feed-posts-container');
                    const isWatchingVideo = container && (
                        Array.from(container.querySelectorAll('video')).some(v => !v.paused && !v.ended)
                        || (document.activeElement?.tagName === 'IFRAME' && container.contains(document.activeElement))
                    );
                    const isTypingComment = container && container.contains(document.activeElement) && document.activeElement?.tagName === 'INPUT';
                    const nextFingerprint = JSON.stringify((data.posts || []).map(p => [p.id, p.likes_count, p.comments_count, p.shares_count, p.is_pinned, p.is_verified, p.media_path, p.live_embed_url]));

                    if (forceRender || (!isWatchingVideo && !isTypingComment && nextFingerprint !== lastPostsFingerprint)) {
                        lastPostsFingerprint = nextFingerprint;
                        renderPosts(data.posts || []);
                    }
                } catch {
                    // keep current DOM on transient blip
                }
            };

            window.setFeedFilter = function (flt) {
                activeFilter = flt;
                document.querySelectorAll('.feed-flt-btn').forEach(b => {
                    const active = b.id === 'flt-' + flt;
                    b.className = active
                        ? 'feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer'
                        : 'feed-flt-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white/[0.05] text-zinc-300 cursor-pointer';
                });
                window.loadFeed(true);
            };

            // --- INTERACTIONS: LIKE, COMMENT, SHARE, LIGHTBOX ---
            window.toggleLike = async function (postId) {
                try {
                    const res = await fetch(`/api/live-feed/posts/${postId}/like`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, 'X-Visitor-Token': VISITOR_TOKEN, 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) return;
                    const btn = document.getElementById(`like-btn-${postId}`);
                    const cnt = document.getElementById(`like-cnt-${postId}`);
                    if (cnt) cnt.textContent = data.likes_count;
                    if (btn) {
                        btn.className = data.liked
                            ? 'py-2 px-2 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-colors bg-rose-500/20 text-rose-400 border border-rose-500/40'
                            : 'py-2 px-2 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-colors bg-white/[0.04] hover:bg-white/[0.09] text-zinc-300';
                        btn.querySelector('span').textContent = data.liked ? '❤️' : '🤍';
                    }
                } catch {}
            };

            window.toggleComments = function (postId) {
                const box = document.getElementById(`comments-box-${postId}`);
                if (!box) return;
                const willOpen = box.classList.contains('hidden');
                box.classList.toggle('hidden', !willOpen);
                if (willOpen) openCommentsSet.add(postId);
                else openCommentsSet.delete(postId);
            };

            window.submitComment = async function (e, postId) {
                e.preventDefault();
                const nameInput = document.getElementById(`cmt-name-${postId}`);
                const bodyInput = document.getElementById(`cmt-body-${postId}`);
                const author_name = nameInput.value.trim();
                const body = bodyInput.value.trim();
                if (!author_name || !body) return false;
                rememberName(author_name);

                try {
                    const res = await fetch(`/api/live-feed/posts/${postId}/comments`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({ author_name, body }),
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        bodyInput.value = '';
                        openCommentsSet.add(postId);
                        await window.loadFeed(true);
                    }
                } catch {}
                return false;
            };

            window.sharePost = async function (postId) {
                const post = postsById[postId];
                if (!post) return;
                const postUrl = `${window.location.origin}/live-feed#post-${postId}`;
                const shareText = `Live Update from ${post.lga}${post.polling_unit ? ' (' + post.polling_unit + ')' : ''} on ANYI GA EMEYA 2027: "${post.body.slice(0, 140)}"`;

                fetch(`/api/live-feed/posts/${postId}/share`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                }).then(r => r.json()).then(d => {
                    const cnt = document.getElementById(`shr-cnt-${postId}`);
                    if (cnt && d.shares_count !== undefined) cnt.textContent = d.shares_count;
                }).catch(() => {});

                if (navigator.share) {
                    try {
                        await navigator.share({ title: 'Ebonyi Live Feed — ANYI GA EMEYA 2027', text: shareText, url: postUrl });
                        return;
                    } catch {}
                }

                const grid = document.getElementById('share-links-grid');
                grid.innerHTML = `
                    <a href="https://wa.me/?text=${encodeURIComponent(shareText + ' ' + postUrl)}" target="_blank" rel="noopener noreferrer" class="py-2.5 px-3 rounded-xl bg-emerald-600 text-white text-center">WhatsApp</a>
                    <a href="https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(postUrl)}" target="_blank" rel="noopener noreferrer" class="py-2.5 px-3 rounded-xl bg-zinc-800 text-white text-center">X (Twitter)</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(postUrl)}" target="_blank" rel="noopener noreferrer" class="py-2.5 px-3 rounded-xl bg-[#1877F2] text-white text-center">Facebook</a>
                    <button type="button" onclick="navigator.clipboard?.writeText('${escapeHtml(postUrl)}'); this.textContent='Copied!';" class="py-2.5 px-3 rounded-xl bg-[#22E57A] text-[#04120B] cursor-pointer">Copy Link</button>
                `;
                const modal = document.getElementById('share-modal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            window.closeShareModal = function () {
                const modal = document.getElementById('share-modal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            window.openLightbox = function (src) {
                const lb = document.getElementById('img-lightbox');
                document.getElementById('img-lightbox-src').src = src;
                lb.classList.remove('hidden');
                lb.classList.add('flex');
            };

            // --- AUTHOR SELF-DELETE (VERIFIED VIA PER-POST CRYPTOGRAPHIC OWNER TOKEN) ---
            window.deleteOwnPost = async function (postId) {
                const token = getMyPostToken(postId);
                if (!token) {
                    alert('Only the original poster can delete this post.');
                    return;
                }
                if (!confirm('Delete your video/post permanently from the Live Feed?')) return;

                try {
                    const res = await fetch(`/api/live-feed/posts/${postId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF,
                            'X-Post-Owner-Token': token,
                            'Accept': 'application/json',
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        alert(data.error || data.message || 'Could not delete post.');
                        return;
                    }
                    removeMyPostToken(postId);
                    await window.loadFeed(true);
                } catch {
                    alert('Network error while deleting post. Please try again.');
                }
            };

            // --- ADMIN INLINE ACTIONS ---
            window.adminPostAction = async function (postId, action) {
                await fetch(`/api/admin/live-feed/posts/${postId}/${action}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                await window.loadFeed(true);
            };
            window.adminDeletePost = async function (postId) {
                if (!confirm('Delete this post permanently?')) return;
                await fetch(`/api/admin/live-feed/posts/${postId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                await window.loadFeed(true);
            };
            window.adminDeleteComment = async function (commentId) {
                await fetch(`/api/admin/live-feed/comments/${commentId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                await window.loadFeed(true);
            };
            window.adminEndStream = async function (streamId) {
                await fetch(`/api/live-streams/${streamId}/end`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                await window.loadFeed(true);
            };

            // --- GO LIVE STUDIO (CAMERA LIVE STREAM + REPLAY RECORDER + EXTERNAL LINK) ---
            let liveMode = 'CAMERA_LIVE';
            let localStream = null;
            let mediaRecorder = null;
            let recordedChunks = [];
            let recordedMimeType = 'video/mp4';
            let pendingReplayFile = null;
            let activeStreamId = null;
            let activeStreamKey = null;
            let frameInterval = null;
            let timerInterval = null;
            let liveSeconds = 0;
            let facingMode = 'environment'; // Rear camera default for polling unit filming!
            let isFinalizingLive = false;
            let activeUploadController = null;
            window.__isBroadcasting = false;

            function cleanupCameraAndTimers() {
                clearInterval(frameInterval);
                clearInterval(timerInterval);
                frameInterval = null;
                timerInterval = null;
                if (localStream) {
                    localStream.getTracks().forEach(t => { try { t.stop(); } catch {} });
                    localStream = null;
                }
                const vid = document.getElementById('local-camera-video');
                if (vid) {
                    vid.srcObject = null;
                    vid.classList.add('hidden');
                }
            }

            function resetGoLiveModalUI() {
                activeStreamId = null;
                activeStreamKey = null;
                pendingReplayFile = null;
                recordedChunks = [];
                mediaRecorder = null;
                isFinalizingLive = false;
                activeUploadController = null;
                window.__isBroadcasting = false;

                document.getElementById('camera-placeholder')?.classList.remove('hidden');
                document.getElementById('flip-camera-btn')?.classList.add('hidden');
                document.getElementById('live-on-air-badge')?.classList.add('hidden');
                document.getElementById('active-broadcast-controls')?.classList.add('hidden');
                document.getElementById('live-replay-progress-wrap')?.classList.add('hidden');
                document.getElementById('retry-save-replay-btn')?.classList.add('hidden');
                document.getElementById('go-live-form')?.classList.remove('hidden');
                document.getElementById('live-mode-tabs')?.classList.remove('hidden');
                const stopBtn = document.getElementById('stop-live-btn');
                if (stopBtn) { stopBtn.disabled = false; stopBtn.textContent = '💾 Stop & Save Video'; }
                const cancelBtn = document.getElementById('cancel-live-btn');
                if (cancelBtn) { cancelBtn.disabled = false; cancelBtn.textContent = '✕ Cancel Live'; }
            }

            // --- OPTION A: REGISTERED BROADCASTER AUTH STATE ---
            function loadBroadcasterAuth() {
                try {
                    const tok = localStorage.getItem('anyi_broadcaster_token') || '';
                    const mem = JSON.parse(localStorage.getItem('anyi_broadcaster_member') || 'null');
                    return { token: tok, member: mem };
                } catch {
                    return { token: '', member: null };
                }
            }
            let broadcasterAuth = loadBroadcasterAuth();

            function saveBroadcasterAuth(token, member) {
                broadcasterAuth = { token: token || '', member: member || null };
                try {
                    if (token) localStorage.setItem('anyi_broadcaster_token', token);
                    else localStorage.removeItem('anyi_broadcaster_token');
                    if (member) localStorage.setItem('anyi_broadcaster_member', JSON.stringify(member));
                    else localStorage.removeItem('anyi_broadcaster_member');
                } catch {}
            }

            window.logoutBroadcaster = function () {
                saveBroadcasterAuth('', null);
                syncGoLiveGateView();
            };

            window.setGateTab = function (tab) {
                const vTab = document.getElementById('gate-tab-verify');
                const rTab = document.getElementById('gate-tab-register');
                const vForm = document.getElementById('member-verify-form');
                const rForm = document.getElementById('member-register-form');
                if (tab === 'verify') {
                    vTab.className = 'py-2 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer';
                    rTab.className = 'py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer';
                    vForm.classList.remove('hidden');
                    rForm.classList.add('hidden');
                } else {
                    rTab.className = 'py-2 rounded-xl text-xs font-extrabold bg-[#22E57A] text-[#04120B] cursor-pointer';
                    vTab.className = 'py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer';
                    rForm.classList.remove('hidden');
                    vForm.classList.add('hidden');
                }
            };

            function showMemberGateAlert(kind, msg) {
                const el = document.getElementById('member-gate-alert');
                if (!el) return;
                el.textContent = msg;
                el.className = kind === 'ok'
                    ? 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]'
                    : 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-300';
                el.classList.remove('hidden');
            }

            function syncGoLiveGateView() {
                const gate = document.getElementById('broadcaster-auth-gate');
                const studio = document.getElementById('broadcaster-studio-panel');
                const bar = document.getElementById('verified-member-bar');
                const lbl = document.getElementById('verified-member-label');

                const unlocked = IS_ADMIN || Boolean(broadcasterAuth.token);
                if (unlocked) {
                    gate?.classList.add('hidden');
                    studio?.classList.remove('hidden');
                    if (broadcasterAuth.member && bar && lbl) {
                        const acc = broadcasterAuth.member.is_accredited ? ' • ✓ Accredited Agent' : '';
                        lbl.textContent = `${broadcasterAuth.member.name} (${broadcasterAuth.member.registration_id})${acc}`;
                        bar.classList.remove('hidden');
                        const ln = document.getElementById('live-name');
                        const ll = document.getElementById('live-lga');
                        if (ln && !ln.value) ln.value = broadcasterAuth.member.name;
                        if (ll && broadcasterAuth.member.lga) ll.value = broadcasterAuth.member.lga;
                    } else if (IS_ADMIN && bar && lbl) {
                        lbl.textContent = 'Campaign Admin';
                        bar.classList.remove('hidden');
                    }
                } else {
                    gate?.classList.remove('hidden');
                    studio?.classList.add('hidden');
                }
            }

            document.getElementById('member-verify-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('member-verify-btn');
                const identifier = document.getElementById('verify-identifier').value.trim();
                btn.disabled = true; btn.textContent = 'Verifying...';
                try {
                    const res = await fetch('/api/live-feed/member-verify', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({ identifier }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        showMemberGateAlert('err', data.error || 'Could not verify registration.');
                        if (res.status === 404) window.setGateTab('register');
                        return;
                    }
                    saveBroadcasterAuth(data.broadcaster_token, data.member);
                    rememberName(data.member.name);
                    syncGoLiveGateView();
                } catch {
                    showMemberGateAlert('err', 'Network error while verifying member.');
                } finally {
                    btn.disabled = false; btn.textContent = 'Verify & Unlock Go Live →';
                }
            });

            document.getElementById('member-register-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('member-register-btn');
                btn.disabled = true; btn.textContent = 'Registering...';
                try {
                    const res = await fetch('/api/live-feed/member-register', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            name: document.getElementById('reg-name').value.trim(),
                            phone: document.getElementById('reg-phone').value.trim(),
                            email: document.getElementById('reg-email').value.trim() || undefined,
                            lga: document.getElementById('reg-lga').value,
                            ward: (window.getSelectedWardValue ? window.getSelectedWardValue('reg-ward', 'reg-ward-other') : document.getElementById('reg-ward').value.trim()) || undefined,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        showMemberGateAlert('err', data.error || data.message || 'Could not complete registration.');
                        return;
                    }
                    saveBroadcasterAuth(data.broadcaster_token, data.member);
                    rememberName(data.member.name);
                    syncGoLiveGateView();
                    showLiveAlert('ok', data.message || 'Registered & unlocked for Go Live!');
                } catch {
                    showMemberGateAlert('err', 'Network error while registering.');
                } finally {
                    btn.disabled = false; btn.textContent = 'Register & Unlock Go Live →';
                }
            });

            window.openGoLiveModal = function () {
                document.getElementById('live-modal-alert')?.classList.add('hidden');
                document.getElementById('member-gate-alert')?.classList.add('hidden');
                syncGoLiveGateView();
                const m = document.getElementById('go-live-modal');
                m.classList.remove('hidden');
                m.classList.add('flex');
            };

            window.closeGoLiveModal = function () {
                if (isFinalizingLive) {
                    if (confirm('Cancel saving video replay and close?')) {
                        window.cancelCameraBroadcast();
                    }
                    return;
                }
                if (window.__isBroadcasting) {
                    if (confirm('Cancel and end your live broadcast without saving the video replay?')) {
                        window.cancelCameraBroadcast();
                    }
                    return;
                }
                cleanupCameraAndTimers();
                resetGoLiveModalUI();
                const m = document.getElementById('go-live-modal');
                m.classList.add('hidden');
                m.classList.remove('flex');
            };

            window.setLiveMode = function (mode) {
                liveMode = mode;
                const camTab = document.getElementById('live-tab-camera');
                const extTab = document.getElementById('live-tab-external');
                const stage = document.getElementById('camera-preview-stage');
                const extGrp = document.getElementById('external-url-group');

                if (mode === 'CAMERA_LIVE') {
                    camTab.className = 'py-2 rounded-xl text-xs font-extrabold bg-rose-600 text-white cursor-pointer';
                    extTab.className = 'py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer';
                    stage.classList.remove('hidden');
                    extGrp.classList.add('hidden');
                } else {
                    extTab.className = 'py-2 rounded-xl text-xs font-extrabold bg-rose-600 text-white cursor-pointer';
                    camTab.className = 'py-2 rounded-xl text-xs font-bold text-zinc-300 cursor-pointer';
                    stage.classList.add('hidden');
                    extGrp.classList.remove('hidden');
                }
            };

            function showLiveAlert(kind, msg) {
                const el = document.getElementById('live-modal-alert');
                el.textContent = msg;
                el.className = kind === 'ok'
                    ? 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]'
                    : 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-300';
                el.classList.remove('hidden');
            }

            async function attachCamera(mode) {
                if (localStream) {
                    localStream.getTracks().forEach(t => { try { t.stop(); } catch {} });
                }
                try {
                    localStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: mode }, width: { ideal: 1280 }, height: { ideal: 720 } },
                        audio: true,
                    });
                } catch (err) {
                    // Fallback to video-only if mic permission denied or busy on iPhone/Android
                    if (err && (err.name === 'NotAllowedError' || err.name === 'NotReadableError' || err.name === 'OverconstrainedError')) {
                        localStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: { ideal: mode } },
                            audio: false,
                        });
                        showLiveAlert('ok', 'Camera connected (microphone muted/unavailable on device).');
                    } else {
                        throw err;
                    }
                }
                const vid = document.getElementById('local-camera-video');
                vid.muted = true;
                vid.playsInline = true;
                vid.srcObject = localStream;
                vid.classList.remove('hidden');
                try { await vid.play(); } catch {}
                document.getElementById('camera-placeholder')?.classList.add('hidden');
                if (!window.__isBroadcasting) {
                    document.getElementById('flip-camera-btn')?.classList.remove('hidden');
                }
            }

            window.flipCamera = async function () {
                if (window.__isBroadcasting) {
                    showLiveAlert('ok', 'Stop & restart to switch camera so your saved video replay stays intact.');
                    return;
                }
                facingMode = facingMode === 'environment' ? 'user' : 'environment';
                try {
                    await attachCamera(facingMode);
                } catch {}
            };

            function captureAndPushFrame() {
                const vid = document.getElementById('local-camera-video');
                if (!vid || !vid.videoWidth || !activeStreamId || !activeStreamKey) return;
                const canvas = document.createElement('canvas');
                const w = Math.min(960, vid.videoWidth);
                const h = Math.round((vid.videoHeight / vid.videoWidth) * w);
                canvas.width = w;
                canvas.height = h;
                canvas.getContext('2d').drawImage(vid, 0, 0, w, h);
                canvas.toBlob(async (blob) => {
                    if (!blob || !activeStreamId) return;
                    const fd = new FormData();
                    fd.append('stream_key', activeStreamKey);
                    fd.append('frame', blob, 'live.jpg');
                    try {
                        await fetch(`/api/live-streams/${activeStreamId}/frame`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                            body: fd,
                        });
                    } catch {}
                }, 'image/jpeg', 0.72);
            }

            document.getElementById('go-live-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('start-live-btn');
                const broadcaster_name = document.getElementById('live-name').value.trim();
                const lga = document.getElementById('live-lga').value;
                const polling_unit = document.getElementById('live-pu').value.trim();
                const title = document.getElementById('live-title').value.trim();
                const embed_url = document.getElementById('live-embed-url')?.value.trim() || '';

                rememberName(broadcaster_name);
                btn.disabled = true;
                btn.textContent = 'Starting Broadcast...';
                document.getElementById('live-modal-alert')?.classList.add('hidden');

                try {
                    if (liveMode === 'CAMERA_LIVE') {
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            throw new Error('Camera access requires HTTPS or a modern mobile browser. You can switch to the YouTube/FB Live Link tab instead.');
                        }
                        await attachCamera(facingMode);
                    }

                    const startHeaders = { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' };
                    if (broadcasterAuth.token) {
                        startHeaders['X-Broadcaster-Token'] = broadcasterAuth.token;
                    }
                    const res = await fetch('/api/live-streams/start', {
                        method: 'POST',
                        headers: startHeaders,
                        body: JSON.stringify({
                            broadcaster_name,
                            lga,
                            polling_unit: polling_unit || undefined,
                            title,
                            stream_mode: liveMode,
                            embed_url: liveMode === 'EXTERNAL_LIVE' ? embed_url : undefined,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        if (data.requires_registration || data.banned) {
                            saveBroadcasterAuth('', null);
                            syncGoLiveGateView();
                            showMemberGateAlert('err', data.error || 'Registration required to Go Live.');
                        }
                        throw new Error(data.error || data.message || 'Could not start broadcast.');
                    }

                    if (liveMode === 'EXTERNAL_LIVE') {
                        if (data.post_id && data.owner_token) {
                            saveMyPostToken(data.post_id, data.owner_token);
                        }
                        showLiveAlert('ok', 'Your Live Broadcast is now playing on the Ebonyi Live Feed and saved permanently in the feed for replay!');
                        document.getElementById('go-live-form').reset();
                        await window.loadFeed(true);
                        setTimeout(() => window.closeGoLiveModal(), 1200);
                        return;
                    }

                    // Active CAMERA_LIVE broadcast
                    activeStreamId = data.stream.id;
                    activeStreamKey = data.stream_key;
                    window.__isBroadcasting = true;

                    document.getElementById('go-live-form').classList.add('hidden');
                    document.getElementById('live-mode-tabs').classList.add('hidden');
                    document.getElementById('flip-camera-btn')?.classList.add('hidden');
                    document.getElementById('active-broadcast-controls').classList.remove('hidden');
                    document.getElementById('live-on-air-badge').classList.remove('hidden');

                    // Record video locally to auto-publish as permanent feed replay when ended
                    // Prefer universal MP4 first (works on iPhone/Safari + Android + Chrome), capped at ~750kbps for fast uploads!
                    recordedChunks = [];
                    pendingReplayFile = null;
                    if (typeof MediaRecorder !== 'undefined' && localStream) {
                        try {
                            const candidates = [
                                'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
                                'video/mp4',
                                'video/webm;codecs=vp8,opus',
                                'video/webm',
                            ];
                            const picked = candidates.find(t => {
                                try { return MediaRecorder.isTypeSupported(t); } catch { return false; }
                            });
                            const recOpts = {
                                videoBitsPerSecond: 750000,
                                audioBitsPerSecond: 64000,
                            };
                            if (picked) recOpts.mimeType = picked;
                            mediaRecorder = new MediaRecorder(localStream, recOpts);
                            recordedMimeType = (mediaRecorder.mimeType || picked || 'video/webm').split(';')[0];
                            mediaRecorder.ondataavailable = (ev) => {
                                if (ev.data && ev.data.size > 0) recordedChunks.push(ev.data);
                            };
                            mediaRecorder.start(1500);
                        } catch {}
                    }

                    // Push live frames every 4s (High-Traffic Shield: supports 100+ simultaneous cameras smoothly)
                    setTimeout(captureAndPushFrame, 500);
                    frameInterval = setInterval(captureAndPushFrame, 4000);

                    liveSeconds = 0;
                    timerInterval = setInterval(() => {
                        liveSeconds++;
                        const m = String(Math.floor(liveSeconds / 60)).padStart(2, '0');
                        const s = String(liveSeconds % 60).padStart(2, '0');
                        document.getElementById('live-timer').textContent = `${m}:${s}`;
                    }, 1000);

                    await window.loadFeed(true);
                } catch (err) {
                    if (localStream) {
                        localStream.getTracks().forEach(t => t.stop());
                        localStream = null;
                    }
                    showLiveAlert('err', err.message || 'Could not start live broadcast.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = '🔴 Start Live Broadcast';
                }
            });

            // Instant Cancel / End Live Without Saving Replay (<300ms, aborts any upload & shuts down camera immediately)
            window.cancelCameraBroadcast = async function () {
                if (activeUploadController) {
                    try { activeUploadController.abort(); } catch {}
                    activeUploadController = null;
                }
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    try { mediaRecorder.ondataavailable = null; mediaRecorder.onstop = null; mediaRecorder.stop(); } catch {}
                }
                cleanupCameraAndTimers();

                const sid = activeStreamId;
                const skey = activeStreamKey;
                resetGoLiveModalUI();

                const m = document.getElementById('go-live-modal');
                m.classList.add('hidden');
                m.classList.remove('flex');

                if (sid && skey) {
                    fetch(`/api/live-streams/${sid}/end`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({ stream_key: skey }),
                        keepalive: true,
                    }).catch(() => {}).finally(() => window.loadFeed(true));
                } else {
                    window.loadFeed(true);
                }
            };

            async function finalizeAndUploadReplay(fileToUpload, sid, skey) {
                const pWrap = document.getElementById('live-replay-progress-wrap');
                const pBar = document.getElementById('live-replay-progress-bar');
                const pPct = document.getElementById('live-replay-pct');
                const pStatus = document.getElementById('live-replay-status');
                const retryBtn = document.getElementById('retry-save-replay-btn');
                const stopBtn = document.getElementById('stop-live-btn');

                retryBtn?.classList.add('hidden');
                pWrap?.classList.remove('hidden');
                if (pBar) pBar.style.width = '5%';
                if (pPct) pPct.textContent = '5%';
                if (pStatus) pStatus.textContent = `Uploading video replay (${(fileToUpload.size / (1024 * 1024)).toFixed(1)} MB)...`;

                activeUploadController = new AbortController();
                const up = await uploadFileInChunks(fileToUpload, (pct) => {
                    if (pBar) pBar.style.width = pct + '%';
                    if (pPct) pPct.textContent = pct + '%';
                    if (pStatus) pStatus.textContent = pct < 100 ? `Uploading video replay...` : 'Publishing replay to Live Feed...';
                }, activeUploadController.signal);

                const replayPath = up.media_path || '';
                if (!replayPath) {
                    throw new Error('Replay file uploaded, but server did not return a valid media path.');
                }

                const endRes = await fetch(`/api/live-streams/${sid}/end`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        stream_key: skey,
                        replay_media_path: replayPath,
                    }),
                    signal: activeUploadController.signal,
                });
                const endData = await endRes.json().catch(() => ({}));
                if (!endRes.ok || !endData.success) {
                    throw new Error(endData.error || endData.message || 'Could not publish video replay to feed.');
                }

                if (endData.saved_post?.id && endData.owner_token) {
                    saveMyPostToken(endData.saved_post.id, endData.owner_token);
                }

                if (stopBtn) stopBtn.textContent = '✓ Saved to Live Feed!';
                showLiveAlert('ok', 'Broadcast ended & video replay published to the Ebonyi Live Feed!');
                setTimeout(async () => {
                    resetGoLiveModalUI();
                    const m = document.getElementById('go-live-modal');
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                    await window.loadFeed(true);
                }, 700);
            }

            window.retrySaveReplay = async function () {
                if (!pendingReplayFile || !activeStreamId || !activeStreamKey || isFinalizingLive) return;
                isFinalizingLive = true;
                document.getElementById('live-modal-alert')?.classList.add('hidden');
                try {
                    await finalizeAndUploadReplay(pendingReplayFile, activeStreamId, activeStreamKey);
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    isFinalizingLive = false;
                    showLiveAlert('err', (err && err.message) ? err.message : 'Replay upload failed. Tap Retry or Cancel.');
                    document.getElementById('retry-save-replay-btn')?.classList.remove('hidden');
                }
            };

            window.stopCameraBroadcast = async function (saveReplay = true) {
                if (isFinalizingLive) return;
                isFinalizingLive = true;

                const stopBtn = document.getElementById('stop-live-btn');
                if (stopBtn) { stopBtn.disabled = true; stopBtn.textContent = 'Stopping Camera...'; }

                // Stop live frame pushes immediately
                clearInterval(frameInterval);
                clearInterval(timerInterval);
                frameInterval = null;
                timerInterval = null;

                // Stop MediaRecorder with a 2.5s safety timeout so it can NEVER hang forever
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    await new Promise((resolve) => {
                        let settled = false;
                        const done = () => { if (!settled) { settled = true; resolve(); } };
                        const t = setTimeout(done, 2500);
                        mediaRecorder.onstop = () => { clearTimeout(t); done(); };
                        try { mediaRecorder.requestData(); } catch {}
                        try { mediaRecorder.stop(); } catch { clearTimeout(t); done(); }
                    });
                }

                cleanupCameraAndTimers();

                const sid = activeStreamId;
                const skey = activeStreamKey;

                // Mark live stream ENDED immediately on server so visitors don't see a frozen live card while replay uploads
                if (sid && skey) {
                    fetch(`/api/live-streams/${sid}/end`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({ stream_key: skey }),
                    }).catch(() => {});
                }

                if (saveReplay && recordedChunks.length > 0 && sid && skey) {
                    const mime = recordedMimeType || (recordedChunks[0].type || 'video/webm').split(';')[0];
                    const ext = mime.includes('mp4') ? 'mp4' : 'webm';
                    const blob = new Blob(recordedChunks, { type: mime });

                    if (blob.size > 35 * 1024 * 1024) {
                        isFinalizingLive = false;
                        showLiveAlert('err', `Video replay is ${(blob.size / (1024 * 1024)).toFixed(1)} MB (max 35 MB). Live stream has ended.`);
                        if (stopBtn) { stopBtn.disabled = false; stopBtn.textContent = '💾 Stop & Save Video'; }
                        return;
                    }

                    if (blob.size > 2000) {
                        pendingReplayFile = new File([blob], `live-replay.${ext}`, { type: mime });
                        if (stopBtn) stopBtn.textContent = 'Saving Replay...';
                        try {
                            await finalizeAndUploadReplay(pendingReplayFile, sid, skey);
                            return;
                        } catch (err) {
                            if (err && err.name === 'AbortError') return;
                            isFinalizingLive = false;
                            showLiveAlert('err', (err && err.message) ? err.message : 'Could not save replay video to feed. Tap Retry or Cancel.');
                            document.getElementById('retry-save-replay-btn')?.classList.remove('hidden');
                            if (stopBtn) { stopBtn.disabled = false; stopBtn.textContent = '💾 Stop & Save Video'; }
                            return;
                        }
                    }
                }

                // No replay captured (e.g., <2s broadcast or unsupported browser recorder)
                resetGoLiveModalUI();
                const m = document.getElementById('go-live-modal');
                m.classList.add('hidden');
                m.classList.remove('flex');
                await window.loadFeed(true);
            };

            // --- LIVE COUNTDOWN TO EBONYI GOVERNORSHIP ELECTION (FEB 6, 2027 • 8:00 AM WAT) ---
            (function initElectionCountdown() {
                const target = new Date('2027-02-06T08:00:00+01:00').getTime();
                function tick() {
                    const diff = Math.max(0, target - Date.now());
                    const d = Math.floor(diff / 86400000);
                    const h = Math.floor((diff % 86400000) / 3600000);
                    const m = Math.floor((diff % 3600000) / 60000);
                    const s = Math.floor((diff % 60000) / 1000);
                    const elD = document.getElementById('cd-days');
                    if (elD) elD.textContent = String(d);
                    const elH = document.getElementById('cd-hrs');
                    if (elH) elH.textContent = String(h).padStart(2, '0');
                    const elM = document.getElementById('cd-mins');
                    if (elM) elM.textContent = String(m).padStart(2, '0');
                    const elS = document.getElementById('cd-secs');
                    if (elS) elS.textContent = String(s).padStart(2, '0');
                }
                tick();
                setInterval(tick, 1000);
            })();

            // --- 13-LGA EBONYI LIVE PULSE BOARD ---
            window.loadLgaPulse = async function () {
                try {
                    const res = await fetch('/api/election/lga-pulse', { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!data || !Array.isArray(data.lgas)) return;
                    const byLga = {};
                    data.lgas.forEach(item => { byLga[item.lga] = item; });
                    if (data.totals) {
                        const ecEl = document.getElementById('stat-ec8a-verified');
                        if (ecEl) ecEl.textContent = data.totals.ec8a_verified ?? 0;
                    }
                    document.querySelectorAll('.lga-pulse-pill').forEach(btn => {
                        const lga = btn.getAttribute('data-pulse-lga');
                        const st = byLga[lga] || { live_streams: 0, posts: 0, ec8a_verified: 0, open_incidents: 0 };
                        const dot = btn.querySelector('.pulse-live-dot');
                        const postsEl = btn.querySelector('.pulse-posts');
                        const ecEl = btn.querySelector('.pulse-ec8a');
                        if (dot) dot.classList.toggle('hidden', st.live_streams === 0);
                        if (postsEl) {
                            postsEl.textContent = st.live_streams > 0
                                ? `🔴 ${st.live_streams} live • ${st.posts} posts`
                                : `${st.posts} post${st.posts === 1 ? '' : 's'}`;
                        }
                        if (ecEl) {
                            ecEl.textContent = st.ec8a_verified > 0 ? `📄 ${st.ec8a_verified}` : '';
                            ecEl.classList.toggle('hidden', st.ec8a_verified === 0);
                        }
                    });
                } catch {}
            };

            window.selectPulseLga = function (lga) {
                const sel = document.getElementById('filter-lga');
                if (sel) sel.value = lga;
                document.querySelectorAll('.lga-pulse-pill').forEach(btn => {
                    const active = btn.getAttribute('data-pulse-lga') === lga;
                    btn.classList.toggle('border-[#22E57A]', active);
                    btn.classList.toggle('bg-[#22E57A]/15', active);
                });
                window.loadFeed(true);
                window.loadEc8a();
            };

            // --- FORM EC8A CITIZEN COLLATION PORTAL ---
            window.loadEc8a = async function () {
                const lgaVal = document.getElementById('filter-lga')?.value || 'ALL';
                try {
                    const res = await fetch('/api/election/ec8a?lga=' + encodeURIComponent(lgaVal), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    const t = data.tally || { pdp: 0, apc: 0, lp: 0, other: 0, total_votes: 0, verified_sheets: 0, pending_sheets: 0 };
                    const total = Math.max(1, t.total_votes || 0);
                    const pct = (v) => t.total_votes > 0 ? Math.round((v / total) * 100) : 0;

                    document.getElementById('tally-pdp').textContent = (t.pdp || 0).toLocaleString();
                    document.getElementById('tally-apc').textContent = (t.apc || 0).toLocaleString();
                    document.getElementById('tally-lp').textContent = (t.lp || 0).toLocaleString();
                    document.getElementById('tally-other').textContent = (t.other || 0).toLocaleString();
                    document.getElementById('tally-pdp-pct').textContent = pct(t.pdp) + '%';
                    document.getElementById('tally-apc-pct').textContent = pct(t.apc) + '%';
                    document.getElementById('tally-lp-pct').textContent = pct(t.lp) + '%';
                    document.getElementById('bar-pdp').style.width = pct(t.pdp) + '%';
                    document.getElementById('bar-apc').style.width = pct(t.apc) + '%';
                    document.getElementById('bar-lp').style.width = pct(t.lp) + '%';
                    document.getElementById('bar-other').style.width = pct(t.other) + '%';
                    const totalPus = Number(t.total_official_pus || 2946).toLocaleString();
                    document.getElementById('tally-sheets-meta').textContent = `${t.verified_sheets} / ${totalPus} PUs verified${t.pending_sheets ? ' • ' + t.pending_sheets + ' pending' : ''}`;

                    const gal = document.getElementById('ec8a-sheets-gallery');
                    if (gal) {
                        const rows = data.results || [];
                        gal.innerHTML = rows.length === 0
                            ? '<div class="col-span-full text-center text-xs text-zinc-400 py-4">No Form EC8A sheets uploaded for this LGA yet.</div>'
                            : rows.map(r => `
                                <div class="rounded-2xl bg-black/50 border ${r.is_verified ? 'border-[#22E57A]/40' : 'border-white/10'} overflow-hidden">
                                    <img src="${escapeHtml(r.sheet_image_path)}" loading="lazy" onclick="window.openLightbox('${escapeHtml(r.sheet_image_path)}')"
                                         class="w-full h-32 object-cover cursor-pointer">
                                    <div class="p-3 space-y-1 text-[11px]">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-extrabold text-white truncate">${escapeHtml(r.lga)} • ${escapeHtml(r.ward)}</span>
                                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black ${r.is_verified ? 'bg-[#22E57A]/20 text-[#22E57A]' : 'bg-amber-400/20 text-amber-300'}">${r.is_verified ? '✓ VERIFIED' : 'PENDING'}</span>
                                        </div>
                                        <div class="text-[10px] text-zinc-400 truncate">${escapeHtml(r.polling_unit)}</div>
                                        <div class="flex items-center gap-2 font-mono-num text-[10px] pt-1">
                                            <span class="text-[#22E57A] font-extrabold">PDP: ${r.pdp_votes}</span>
                                            <span class="text-sky-300">APC: ${r.apc_votes}</span>
                                            <span class="text-amber-300">LP: ${r.lp_votes}</span>
                                        </div>
                                    </div>
                                </div>
                            `).join('');
                    }
                } catch {}
            };

            window.toggleEc8aSheets = function () {
                const gal = document.getElementById('ec8a-sheets-gallery');
                const btn = document.getElementById('ec8a-toggle-btn');
                if (!gal) return;
                const willShow = gal.classList.contains('hidden');
                gal.classList.toggle('hidden', !willShow);
                if (btn) btn.textContent = willShow ? 'Hide Uploaded Sheets' : 'View Uploaded Sheets';
            };

            window.openEc8aModal = function () {
                const n = document.getElementById('ec8a-name');
                if (n && !n.value && savedName) n.value = savedName;
                document.getElementById('ec8a-alert')?.classList.add('hidden');
                const m = document.getElementById('ec8a-modal');
                m.classList.remove('hidden'); m.classList.add('flex');
            };
            window.closeEc8aModal = function () {
                const m = document.getElementById('ec8a-modal');
                m.classList.add('hidden'); m.classList.remove('flex');
            };

            document.getElementById('ec8a-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('ec8a-submit-btn');
                const alertEl = document.getElementById('ec8a-alert');
                const fileInput = document.getElementById('ec8a-photo');
                const file = fileInput?.files?.[0];
                if (!file) return;

                btn.disabled = true; btn.textContent = 'Uploading Form EC8A...';
                alertEl.classList.add('hidden');
                try {
                    const compressed = await compressImageIfNeeded(file);
                    const up = await uploadFileInChunks(compressed, (pct) => {
                        document.getElementById('ec8a-upload-status').textContent = `Uploading sheet photo... ${pct}%`;
                    });
                    const headers = { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' };
                    if (broadcasterAuth.token) headers['X-Broadcaster-Token'] = broadcasterAuth.token;
                    const res = await fetch('/api/election/ec8a', {
                        method: 'POST',
                        headers,
                        body: JSON.stringify({
                            submitter_name: document.getElementById('ec8a-name').value.trim(),
                            submitter_phone: document.getElementById('ec8a-phone').value.trim() || undefined,
                            lga: document.getElementById('ec8a-lga').value,
                            ward: window.getSelectedWardValue ? window.getSelectedWardValue('ec8a-ward', 'ec8a-ward-other') : document.getElementById('ec8a-ward').value.trim(),
                            polling_unit: window.getSelectedPollingUnitValue ? window.getSelectedPollingUnitValue('ec8a-pu', 'ec8a-pu-other') : document.getElementById('ec8a-pu').value.trim(),
                            sheet_image_path: up.media_path,
                            pdp_votes: Number(document.getElementById('ec8a-pdp').value || 0),
                            apc_votes: Number(document.getElementById('ec8a-apc').value || 0),
                            lp_votes: Number(document.getElementById('ec8a-lp').value || 0),
                            other_votes: Number(document.getElementById('ec8a-other').value || 0),
                            notes: document.getElementById('ec8a-notes').value.trim() || undefined,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) throw new Error(data.error || data.message || 'Could not submit Form EC8A.');

                    alertEl.textContent = data.message;
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]';
                    alertEl.classList.remove('hidden');
                    document.getElementById('ec8a-form').reset();
                    await window.loadEc8a();
                    await window.loadLgaPulse();
                    setTimeout(() => window.closeEc8aModal(), 1200);
                } catch (err) {
                    alertEl.textContent = err.message || 'Could not upload Form EC8A.';
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-300';
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false; btn.textContent = 'Submit Form EC8A for Verification →';
                }
            });

            // --- ONE-TAP ELECTION INCIDENT / SOS DESK ---
            let sosLat = null, sosLng = null;
            window.openSosModal = function () {
                const n = document.getElementById('sos-name');
                if (n && !n.value && savedName) n.value = savedName;
                document.getElementById('sos-alert')?.classList.add('hidden');
                const m = document.getElementById('sos-modal');
                m.classList.remove('hidden'); m.classList.add('flex');
            };
            window.closeSosModal = function () {
                const m = document.getElementById('sos-modal');
                m.classList.add('hidden'); m.classList.remove('flex');
            };
            window.captureSosGps = function () {
                const st = document.getElementById('sos-gps-status');
                if (!navigator.geolocation) { st.textContent = 'GPS unavailable on this device'; return; }
                st.textContent = 'Locating via GPS...';

                const onSuccess = (pos) => {
                    sosLat = Number(pos.coords.latitude.toFixed(6));
                    sosLng = Number(pos.coords.longitude.toFixed(6));
                    st.textContent = `✓ GPS attached (${sosLat}, ${sosLng})`;
                };

                const onFinalError = (err) => {
                    if (err && err.code === 1) st.textContent = 'Location blocked — enable Location for Safari/Chrome in Settings';
                    else if (err && err.code === 2) st.textContent = 'Weak GPS signal indoors — step outside & retry';
                    else st.textContent = 'GPS timed out — you can still submit without GPS';
                };

                navigator.geolocation.getCurrentPosition(
                    onSuccess,
                    (err) => {
                        // If high-accuracy GPS times out indoors, automatically fall back to fast cell/Wi-Fi location
                        if (err && err.code !== 1) {
                            st.textContent = 'Trying network location...';
                            navigator.geolocation.getCurrentPosition(onSuccess, onFinalError, {
                                enableHighAccuracy: false,
                                timeout: 10000,
                                maximumAge: 60000,
                            });
                        } else {
                            onFinalError(err);
                        }
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
                );
            };
            document.getElementById('sos-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('sos-submit-btn');
                const alertEl = document.getElementById('sos-alert');
                btn.disabled = true; btn.textContent = 'Dispatching SOS Alert...';
                alertEl.classList.add('hidden');
                try {
                    let evPath = undefined;
                    const evFile = document.getElementById('sos-evidence')?.files?.[0];
                    if (evFile) {
                        const toSend = evFile.type.startsWith('image/') ? await compressImageIfNeeded(evFile) : evFile;
                        const up = await uploadFileInChunks(toSend);
                        evPath = up.media_path;
                    }
                    const res = await fetch('/api/election/incidents', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            reporter_name: document.getElementById('sos-name').value.trim(),
                            reporter_phone: document.getElementById('sos-phone').value.trim() || undefined,
                            incident_type: document.getElementById('sos-type').value,
                            lga: document.getElementById('sos-lga').value,
                            ward: (window.getSelectedWardValue ? window.getSelectedWardValue('sos-ward', 'sos-ward-other') : document.getElementById('sos-ward').value.trim()) || undefined,
                            polling_unit: (window.getSelectedPollingUnitValue ? window.getSelectedPollingUnitValue('sos-pu', 'sos-pu-other') : document.getElementById('sos-pu').value.trim()) || undefined,
                            description: document.getElementById('sos-desc').value.trim(),
                            evidence_path: evPath,
                            latitude: sosLat ?? undefined,
                            longitude: sosLng ?? undefined,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) throw new Error(data.error || data.message || 'Failed to send SOS alert.');

                    alertEl.textContent = data.message;
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/35 text-[#22E57A]';
                    alertEl.classList.remove('hidden');
                    document.getElementById('sos-form').reset();
                    sosLat = null; sosLng = null;
                    await window.loadLgaPulse();
                    setTimeout(() => window.closeSosModal(), 1400);
                } catch (err) {
                    alertEl.textContent = err.message || 'Could not dispatch SOS alert.';
                    alertEl.className = 'px-3.5 py-2.5 rounded-xl text-xs font-bold bg-rose-500/15 border border-rose-500/35 text-rose-300';
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false; btn.textContent = '🚨 Dispatch Urgent SOS Alert →';
                }
            });

            // --- VIRAL "I STAND WITH ANYICHUKS 2027" DIGITAL SUPPORTER CARD GENERATOR ---
            let supporterSelfieImg = null;
            window.openCardMakerModal = function () {
                const n = document.getElementById('card-name-input');
                if (n && !n.value && savedName) n.value = savedName;
                const m = document.getElementById('card-maker-modal');
                m.classList.remove('hidden'); m.classList.add('flex');
                window.renderSupporterCard();
            };
            window.closeCardMakerModal = function () {
                const m = document.getElementById('card-maker-modal');
                m.classList.add('hidden'); m.classList.remove('flex');
            };
            window.handleCardSelfie = function (ev) {
                const f = ev.target?.files?.[0];
                if (!f) return;
                const reader = new FileReader();
                reader.onload = () => {
                    const img = new Image();
                    img.onload = () => { supporterSelfieImg = img; window.renderSupporterCard(); };
                    img.src = reader.result;
                };
                reader.readAsDataURL(f);
            };
            window.renderSupporterCard = function () {
                const canvas = document.getElementById('supporter-card-canvas');
                if (!canvas) return;
                canvas.classList.remove('hidden');
                document.getElementById('supporter-card-img-fallback')?.classList.add('hidden');
                const ctx = canvas.getContext('2d');
                const W = canvas.width, H = canvas.height;
                const name = (document.getElementById('card-name-input')?.value || '').trim() || 'YOUR NAME HERE';
                const lga = document.getElementById('card-lga-input')?.value || 'EBONYI STATE';
                const role = document.getElementById('card-role-input')?.value || 'PROUD 2027 SUPPORTER';

                // Deep Obsidian-Emerald Background
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#05110C');
                bg.addColorStop(0.55, '#092218');
                bg.addColorStop(1, '#040807');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);

                // Radial emerald/gold glow
                const glow = ctx.createRadialGradient(W / 2, 420, 60, W / 2, 420, 520);
                glow.addColorStop(0, 'rgba(34,229,122,0.28)');
                glow.addColorStop(1, 'rgba(34,229,122,0)');
                ctx.fillStyle = glow;
                ctx.fillRect(0, 0, W, H);

                // Outer Gold/Emerald Frame
                ctx.strokeStyle = '#22E57A';
                ctx.lineWidth = 8;
                ctx.strokeRect(36, 36, W - 72, H - 72);
                ctx.strokeStyle = 'rgba(251,191,36,0.65)';
                ctx.lineWidth = 3;
                ctx.strokeRect(52, 52, W - 104, H - 104);

                // Top Header Pill
                ctx.fillStyle = '#22E57A';
                ctx.font = '800 32px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('★  EBONYI STATE 2027 • PDP  ★', W / 2, 130);

                ctx.fillStyle = '#FDE68A';
                ctx.font = '900 58px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('I STAND WITH', W / 2, 215);
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '900 72px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('ANYICHUKS 2027', W / 2, 295);

                // Circular Selfie / Monogram Frame
                const cx = W / 2, cy = 545, rad = 185;
                ctx.save();
                ctx.beginPath();
                ctx.arc(cx, cy, rad + 12, 0, Math.PI * 2);
                ctx.fillStyle = '#22E57A';
                ctx.fill();
                ctx.beginPath();
                ctx.arc(cx, cy, rad, 0, Math.PI * 2);
                ctx.clip();
                if (supporterSelfieImg) {
                    const ratio = Math.max((rad * 2) / supporterSelfieImg.width, (rad * 2) / supporterSelfieImg.height);
                    const dw = supporterSelfieImg.width * ratio;
                    const dh = supporterSelfieImg.height * ratio;
                    ctx.drawImage(supporterSelfieImg, cx - dw / 2, cy - dh / 2, dw, dh);
                } else {
                    ctx.fillStyle = '#0D1F17';
                    ctx.fillRect(cx - rad, cy - rad, rad * 2, rad * 2);
                    const initials = name.split(' ').map(w => w[0] || '').join('').slice(0, 2).toUpperCase();
                    ctx.fillStyle = '#22E57A';
                    ctx.font = '900 130px "Plus Jakarta Sans", sans-serif';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(initials || 'A', cx, cy + 8);
                    ctx.textBaseline = 'alphabetic';
                }
                ctx.restore();

                // Role Badge
                ctx.fillStyle = 'rgba(34,229,122,0.18)';
                ctx.fillRect(W / 2 - 280, 770, 560, 58);
                ctx.strokeStyle = '#22E57A';
                ctx.lineWidth = 2;
                ctx.strokeRect(W / 2 - 280, 770, 560, 58);
                ctx.fillStyle = '#22E57A';
                ctx.font = '800 28px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(role.toUpperCase(), W / 2, 809);

                // Supporter Name & LGA
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '900 54px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(name.toUpperCase().slice(0, 26), W / 2, 910);

                ctx.fillStyle = '#FDE68A';
                ctx.font = '700 34px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(`📍 ${lga.toUpperCase()}`, W / 2, 972);

                // Bottom Movement Manifesto Stamp
                ctx.fillStyle = 'rgba(255,255,255,0.08)';
                ctx.fillRect(88, 1045, W - 176, 175);
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 36px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('DR. IFEANYI CHUKWUMA ODII', W / 2, 1110);
                ctx.fillStyle = '#22E57A';
                ctx.font = '700 28px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('ANYI GA EMEYA — FOR GOVERNOR EBONYI 2027', W / 2, 1160);
                ctx.fillStyle = '#A1A1AA';
                ctx.font = '600 24px "JetBrains Mono", monospace';
                ctx.fillText('anyigaemeya.org/live-feed', W / 2, 1272);

                // Pre-cache PNG blob/file so iPhone Safari share gesture NEVER expires behind an await!
                canvas.toBlob((blob) => {
                    if (!blob) return;
                    window.__cachedCardBlob = blob;
                    try {
                        window.__cachedCardFile = new File([blob], 'ANYI-GA-EMEYA-2027-Card.png', { type: 'image/png' });
                    } catch {
                        window.__cachedCardFile = null;
                    }
                }, 'image/png');
            };
            window.downloadSupporterCard = function () {
                const canvas = document.getElementById('supporter-card-canvas');
                if (!canvas) return;
                const triggerBlobDownload = (blob) => {
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'ANYI-GA-EMEYA-2027-Card.png';
                    a.rel = 'noopener';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    // Also populate long-pressable fallback image for iOS WhatsApp/Facebook in-app browsers
                    const fb = document.getElementById('supporter-card-img-fallback');
                    const hint = document.getElementById('supporter-card-hint');
                    if (fb) {
                        fb.src = url;
                        fb.classList.remove('hidden');
                        canvas.classList.add('hidden');
                    }
                    if (hint) hint.textContent = 'Card ready! If download did not start on iPhone/WhatsApp, long-press the card above to Save to Photos.';
                    setTimeout(() => URL.revokeObjectURL(url), 60000);
                };
                if (window.__cachedCardBlob) {
                    triggerBlobDownload(window.__cachedCardBlob);
                } else {
                    canvas.toBlob((blob) => { if (blob) triggerBlobDownload(blob); }, 'image/png');
                }
            };
            window.shareSupporterCard = async function () {
                const shareMsg = 'I stand with Dr. Ifeanyi Chukwuma Odii (ANYICHUKS) for Governor of Ebonyi State 2027! Create your Supporter Card & follow live updates at https://anyigaemeya.org/live-feed';
                const file = window.__cachedCardFile;
                if (file && navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                    try {
                        await navigator.share({ title: 'ANYI GA EMEYA 2027', text: shareMsg, files: [file] });
                        return;
                    } catch (err) {
                        if (err && err.name === 'AbortError') return;
                    }
                }
                if (navigator.share) {
                    try {
                        await navigator.share({ title: 'ANYI GA EMEYA 2027', text: shareMsg, url: 'https://anyigaemeya.org/live-feed' });
                        return;
                    } catch (err) {
                        if (err && err.name === 'AbortError') return;
                    }
                }
                window.downloadSupporterCard();
                const waUrl = 'https://wa.me/?text=' + encodeURIComponent(shareMsg);
                const w = window.open(waUrl, '_blank', 'noopener');
                if (!w) window.location.href = waUrl;
            };

            // Initial load + High-Traffic Friendly Auto-Refresh (live frames every 4s, feed/pulse every 15s)
            window.loadFeed(true);
            window.loadLgaPulse();
            window.loadEc8a();
            setInterval(() => {
                document.querySelectorAll('img[data-live-stream-id]').forEach(img => {
                    const base = img.src.split('?')[0];
                    img.src = `${base}?t=${Date.now()}`;
                });
            }, 4000);
            setInterval(() => {
                if (!window.__isBroadcasting) {
                    window.loadFeed(false);
                    window.loadLgaPulse();
                }
            }, 15000);
        })();
    </script>
    <script src="{{ asset('js/ebonyi-wards.js') }}?v=3"></script>
    <script>
        if (window.bindEbonyiLocationCascade) {
            window.bindEbonyiLocationCascade({ lgaId: 'reg-lga', wardId: 'reg-ward', wardOtherId: 'reg-ward-other' });
            window.bindEbonyiLocationCascade({
                lgaId: 'ec8a-lga',
                wardId: 'ec8a-ward',
                wardOtherId: 'ec8a-ward-other',
                puId: 'ec8a-pu',
                puOtherId: 'ec8a-pu-other',
                puPlaceholder: 'Select Ward first (2,946 Official PUs)'
            });
            window.bindEbonyiLocationCascade({
                lgaId: 'sos-lga',
                wardId: 'sos-ward',
                wardOtherId: 'sos-ward-other',
                puId: 'sos-pu',
                puOtherId: 'sos-pu-other',
                puPlaceholder: 'Select Polling Unit (optional)'
            });
        }
        // Auto-open Form EC8A Agent Upload modal when arriving via /agent-upload or /live-feed?upload=ec8a
        try {
            const params = new URLSearchParams(window.location.search);
            if (params.get('upload') === 'ec8a' && typeof window.openEc8aModal === 'function') {
                setTimeout(() => window.openEc8aModal(), 250);
            }
        } catch {}
    </script>
</body>
</html>
