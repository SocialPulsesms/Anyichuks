<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Live Community Feed &amp; Election Situation Room — ANYI GA EMEYA 2027</title>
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
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col bg-[#060B09]">

    <!-- STICKY TOP NAVIGATION -->
    <header class="sticky top-0 z-40 w-full bg-[#060B09]/92 backdrop-blur-xl border-b border-white/[0.08]">
        <div class="max-w-5xl mx-auto px-3.5 sm:px-6 h-16 flex items-center justify-between gap-2">
            <a href="/" class="flex items-center gap-2.5 shrink-0 min-w-0">
                <div class="w-9 h-9 rounded-full bg-black border-2 border-[#22E57A] flex items-center justify-center shrink-0">
                    <span class="text-white font-extrabold text-sm">A</span>
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="text-xs sm:text-sm font-extrabold tracking-tight text-white truncate">
                        EBONYI <span class="text-[#22E57A]">LIVE FEED</span>
                    </div>
                    <div class="text-[10px] text-zinc-400 font-semibold hidden sm:block">ANYI GA EMEYA 2027 Situation Room</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-xs font-bold text-zinc-300">
                <a href="/" class="hover:text-[#22E57A] transition-colors">Home</a>
                <a href="/campaign-2027" class="hover:text-amber-300 transition-colors">2027 War Room</a>
                <a href="/press" class="hover:text-[#22E57A] transition-colors">Press</a>
                <a href="/contact" class="hover:text-[#22E57A] transition-colors">Contact &amp; AI</a>
                @if($isAdmin)
                    <a href="/contacts-dashboard" class="text-amber-300 hover:underline">Admin CRM</a>
                @endif
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="window.openGoLiveModal()"
                    class="px-3 sm:px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-lg shadow-rose-600/30 cursor-pointer transition-all">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-90"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                    </span>
                    <span>Go Live</span>
                </button>
                <a href="/" class="md:hidden px-3 py-2 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-zinc-200">
                    Home
                </a>
            </div>
        </div>
    </header>

    <!-- MAIN FEED CONTAINER -->
    <main class="flex-1 w-full max-w-5xl mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-6">

        <!-- HERO BANNER & LIVE COUNTERS -->
        <section class="kp-card rounded-3xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border border-[#22E57A]/20">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#22E57A]/12 border border-[#22E57A]/30 text-[10px] font-extrabold uppercase tracking-wider text-[#22E57A]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] animate-pulse"></span>
                    Open Community &amp; Election Day Situation Room
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    Share Live Photos, Videos &amp; Polling Unit Updates
                </h1>
                <p class="text-xs sm:text-sm text-zinc-400 max-w-2xl">
                    Anyone across Ebonyi's 13 LGAs, 171 wards, or the diaspora can post real-time updates, upload photos &amp; videos, comment, share, or broadcast live right from their phone.
                </p>
            </div>
            <div class="grid grid-cols-3 sm:flex sm:items-center gap-2.5 shrink-0">
                <div class="px-3 py-2 rounded-2xl bg-white/[0.04] border border-white/10 text-center">
                    <div id="stat-live-streams" class="font-mono-num text-base font-extrabold text-rose-400">0</div>
                    <div class="text-[10px] text-zinc-400 font-bold">Live Now</div>
                </div>
                <div class="px-3 py-2 rounded-2xl bg-white/[0.04] border border-white/10 text-center">
                    <div id="stat-total-posts" class="font-mono-num text-base font-extrabold text-[#22E57A]">0</div>
                    <div class="text-[10px] text-zinc-400 font-bold">Posts</div>
                </div>
                <div class="px-3 py-2 rounded-2xl bg-white/[0.04] border border-white/10 text-center">
                    <div id="stat-election-reports" class="font-mono-num text-base font-extrabold text-amber-300">0</div>
                    <div class="text-[10px] text-zinc-400 font-bold">Reports</div>
                </div>
            </div>
        </section>

        <!-- LIVE NOW BROADCASTS SECTION (SHOWS AUTOMATICALLY WHEN STREAMS ARE ACTIVE) -->
        <section id="live-streams-section" class="hidden space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span> LIVE NOW
                    </span>
                    <h2 class="text-sm sm:text-base font-extrabold text-white">Active Broadcasts from Polling Units &amp; Rallies</h2>
                </div>
                <button type="button" onclick="window.openGoLiveModal()" class="text-xs font-extrabold text-rose-400 hover:underline cursor-pointer">
                    + Start Broadcast
                </button>
            </div>
            <div id="live-streams-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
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

                    <!-- Hidden File Inputs -->
                    <input type="file" id="photo-file-input" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden">
                    <input type="file" id="video-file-input" accept="video/mp4,video/webm,video/quicktime" class="hidden">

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
                        <a href="/campaign-2027" class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-white flex justify-between"><span>2027 Campaign War Room</span><span>&rarr;</span></a>
                        <a href="/contact" class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-white flex justify-between"><span>Ask Anyichuks AI Agent</span><span>&rarr;</span></a>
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
                    <video id="local-camera-video" autoplay muted playsinline class="w-full h-full object-cover hidden"></video>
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
            </div>
        </div>
    </div>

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
                if (!file.type.startsWith('image/') || file.type === 'image/gif' || file.size < 900 * 1024) {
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
                grid.innerHTML = streams.map(s => {
                    const loc = [s.lga, s.polling_unit].filter(Boolean).join(' • ');
                    const mediaHtml = s.stream_mode === 'CAMERA_LIVE'
                        ? (s.frame_url
                            ? `<img src="${escapeHtml(s.frame_url)}" alt="${escapeHtml(s.title)}" class="w-full h-full object-cover" data-live-stream-id="${s.id}">`
                            : `<div class="flex flex-col items-center justify-center h-full text-zinc-400 text-xs gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-500 animate-ping"></span><span>Connecting live camera feed...</span></div>`)
                        : `<div class="flex flex-col items-center justify-center h-full p-4 text-center gap-3 bg-gradient-to-br from-rose-950/70 to-black">
                             <div class="text-xs font-extrabold text-rose-300 uppercase tracking-wider">External Live Broadcast</div>
                             <a href="${escapeHtml(s.embed_url)}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold">Watch Live Stream &rarr;</a>
                           </div>`;

                    const adminEndBtn = IS_ADMIN
                        ? `<button type="button" onclick="window.adminEndStream(${s.id})" class="px-2.5 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-[10px] font-extrabold cursor-pointer">End</button>`
                        : '';

                    return `
                        <div class="kp-card-live rounded-2xl overflow-hidden">
                            <div class="relative aspect-video bg-black">
                                ${mediaHtml}
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-lg">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span> LIVE
                                </span>
                                <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-black/75 text-white text-[10px] font-bold">
                                    📍 ${escapeHtml(loc)}
                                </span>
                            </div>
                            <div class="p-3.5 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white truncate">${escapeHtml(s.title)}</div>
                                    <div class="text-[11px] text-zinc-400 truncate">By ${escapeHtml(s.broadcaster_name)} • Started ${escapeHtml(s.started_ago)}</div>
                                </div>
                                ${adminEndBtn}
                            </div>
                        </div>
                    `;
                }).join('');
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
                        mediaBlock = `
                            <a href="${escapeHtml(p.live_embed_url)}" target="_blank" rel="noopener noreferrer"
                               class="block p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 hover:border-rose-400 transition-colors">
                                <div class="text-[10px] font-black uppercase tracking-wider text-rose-300">🔴 Live / Video Link</div>
                                <div class="text-xs font-bold text-white break-all mt-0.5">${escapeHtml(p.live_embed_url)} &rarr;</div>
                            </a>
                        `;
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

            window.loadFeed = async function (forceRender = false) {
                const qs = new URLSearchParams();
                const lgaVal = document.getElementById('filter-lga')?.value || 'ALL';
                if (lgaVal !== 'ALL') qs.set('lga', lgaVal);
                if (activeFilter === 'ELECTION_UPDATE') qs.set('category', 'ELECTION_UPDATE');
                else if (activeFilter === 'video' || activeFilter === 'image') qs.set('media_type', activeFilter);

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
                    }
                    renderLiveStreams(data.live_streams || []);

                    // Do not disrupt active video playback or comment typing during background auto-refresh
                    const container = document.getElementById('feed-posts-container');
                    const isWatchingVideo = container && Array.from(container.querySelectorAll('video')).some(v => !v.paused && !v.ended);
                    const isTypingComment = container && container.contains(document.activeElement) && document.activeElement?.tagName === 'INPUT';
                    const nextFingerprint = JSON.stringify((data.posts || []).map(p => [p.id, p.likes_count, p.comments_count, p.shares_count, p.is_pinned, p.is_verified, p.media_path]));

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

            window.openGoLiveModal = function () {
                document.getElementById('live-modal-alert')?.classList.add('hidden');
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
                    localStream.getTracks().forEach(t => t.stop());
                }
                localStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: mode }, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: true,
                });
                const vid = document.getElementById('local-camera-video');
                vid.srcObject = localStream;
                vid.classList.remove('hidden');
                document.getElementById('camera-placeholder')?.classList.add('hidden');
                document.getElementById('flip-camera-btn')?.classList.remove('hidden');
            }

            window.flipCamera = async function () {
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

                    const res = await fetch('/api/live-streams/start', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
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
                        throw new Error(data.error || data.message || 'Could not start broadcast.');
                    }

                    if (liveMode === 'EXTERNAL_LIVE') {
                        showLiveAlert('ok', 'Your external Live Broadcast is now featured in the Ebonyi Live Situation Room!');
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

                    // Push live frames every 2.5s
                    setTimeout(captureAndPushFrame, 500);
                    frameInterval = setInterval(captureAndPushFrame, 2500);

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

            // Initial load + Live Auto-Refresh (live frames every 3s, full feed every 15s)
            window.loadFeed(true);
            setInterval(() => {
                document.querySelectorAll('img[data-live-stream-id]').forEach(img => {
                    const base = img.src.split('?')[0];
                    img.src = `${base}?t=${Date.now()}`;
                });
            }, 3000);
            setInterval(() => {
                if (!window.__isBroadcasting) {
                    window.loadFeed(false);
                }
            }, 15000);
        })();
    </script>
</body>
</html>
