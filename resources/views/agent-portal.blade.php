<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Field Agent Portal — Igboke (Ohanivo) &amp; Anyichuks (Ebonyi 2027)</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@700;800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #050B08;
            color: #F3F7F6;
        }
        @media (max-width: 767px) {
            input, textarea, select { font-size: 16px !important; }
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }
        .race-card-active {
            background: linear-gradient(135deg, rgba(34,229,122,0.22), rgba(10,32,21,0.95));
            border-color: rgba(34,229,122,0.85);
            box-shadow: 0 0 24px rgba(34,229,122,0.18);
        }
        .tab-active {
            background-color: #22E57A;
            color: #04120B;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased pb-10">
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(65% 40% at 50% 0%, rgba(34,229,122,0.16) 0%, rgba(5,11,8,0) 70%), #050B08;"></div>

    <!-- Top Agent Identity Bar -->
    <header class="sticky top-0 z-40 border-b border-white/10 bg-[#050B08]/95 backdrop-blur-xl px-4 py-3">
        <div class="max-w-3xl mx-auto flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#22E57A] animate-pulse shrink-0"></span>
                    <span class="text-xs sm:text-sm font-extrabold text-white truncate">{{ $agent->name }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[10px] font-mono-num font-bold text-[#22E57A] shrink-0">{{ $agent->agent_code }}</span>
                </div>
                <div class="text-[11px] text-zinc-400 truncate mt-0.5">
                    {{ $agent->role_title }}
                    @if($agent->assigned_lga)
                        • {{ $agent->assigned_lga }}@if($agent->assigned_ward) / {{ $agent->assigned_ward }}@endif
                    @endif
                </div>
            </div>
            <form method="POST" action="/agent-logout" class="shrink-0">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/35 text-[11px] font-extrabold text-rose-200 cursor-pointer">
                    Log Out
                </button>
            </form>
        </div>
    </header>

    <main class="relative z-10 flex-grow max-w-3xl w-full mx-auto px-3.5 sm:px-5 pt-5 space-y-5">
        <!-- 1. ELECTION RACE SWITCHER (IGBOKE vs ANYICHUKS) -->
        <section class="bg-[#0A1510]/95 border border-white/10 rounded-3xl p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-[#22E57A]">Step 1 • Choose Election to Report For</span>
                <span class="text-[10px] font-bold text-zinc-400">Private &amp; Encrypted</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @if($canOhanivo)
                <button type="button" id="race-btn-OHANIVO_REPS" onclick="window.selectRace('OHANIVO_REPS')"
                    class="text-left rounded-2xl p-4 border border-white/15 bg-white/[0.03] hover:bg-white/[0.06] transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-black uppercase tracking-wider text-amber-300">Jan 16 • Ohanivo Federal</span>
                        <span id="race-badge-OHANIVO_REPS" class="hidden px-2 py-0.5 rounded-full bg-[#22E57A] text-[#04120B] text-[9px] font-black">ACTIVE</span>
                    </div>
                    <div class="text-sm sm:text-base font-extrabold text-white mt-1">Engr. Felix Ogbonnaya Igboke</div>
                    <div class="text-[11px] text-zinc-400 mt-0.5">Ohaozara • Onicha • Ivo (34 Wards • 511 PUs)</div>
                </button>
                @endif

                @if($canEbonyiGov)
                <button type="button" id="race-btn-EBONYI_GOV" onclick="window.selectRace('EBONYI_GOV')"
                    class="text-left rounded-2xl p-4 border border-white/15 bg-white/[0.03] hover:bg-white/[0.06] transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#22E57A]">2027 • Ebonyi Governorship</span>
                        <span id="race-badge-EBONYI_GOV" class="hidden px-2 py-0.5 rounded-full bg-[#22E57A] text-[#04120B] text-[9px] font-black">ACTIVE</span>
                    </div>
                    <div class="text-sm sm:text-base font-extrabold text-white mt-1">Dr. Ifeanyi Chukwuma Odii</div>
                    <div class="text-[11px] text-zinc-400 mt-0.5">All 13 LGAs • 171 Wards • 2,946 PUs (Anyichuks)</div>
                </button>
                @endif
            </div>
        </section>

        <!-- 2. ACTION NAVIGATION TABS -->
        <nav class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-[#0A1510]/95 border border-white/10 rounded-2xl p-1.5">
            <button type="button" id="tab-btn-ec8a" onclick="window.selectTab('ec8a')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:bg-white/5">
                📄 Form EC8A
            </button>
            <button type="button" id="tab-btn-media" onclick="window.selectTab('media')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:bg-white/5">
                🎥 Videos &amp; Photos
            </button>
            <button type="button" id="tab-btn-report" onclick="window.selectTab('report')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:bg-white/5">
                🚨 Field / SOS Report
            </button>
            <button type="button" id="tab-btn-history" onclick="window.selectTab('history')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:bg-white/5">
                ✅ My Uploads
            </button>
        </nav>

        <!-- GLOBAL ALERT BANNER -->
        <div id="portal-alert" class="hidden px-4 py-3.5 rounded-2xl text-xs sm:text-sm font-bold"></div>

        <!-- ================================================================ -->
        <!-- TAB 1: UPLOAD FORM EC8A RESULT SHEET                             -->
        <!-- ================================================================ -->
        <section id="panel-ec8a" class="bg-[#0A1510]/95 border border-[#22E57A]/30 rounded-3xl p-5 sm:p-6 space-y-4">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-[#22E57A]" id="ec8a-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                <h2 class="text-lg sm:text-xl font-extrabold text-white mt-0.5">Upload Signed Form EC8A Result Sheet</h2>
                <p class="text-xs text-zinc-400">Sent strictly to your Situation Room War Room for verification — never exposed publicly.</p>
            </div>

            <form id="ec8a-form" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">LGA *</label>
                        <select id="ec8a-lga" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Official Ward *</label>
                        <select id="ec8a-ward" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                        <input type="text" id="ec8a-ward-other" maxlength="120" placeholder="Enter Ward name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Official Polling Unit *</label>
                    <select id="ec8a-pu" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                    <input type="text" id="ec8a-pu-other" maxlength="160" placeholder="Enter Polling Unit name / code"
                        class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-black text-[#22E57A] mb-1">PDP Votes *</label>
                        <input type="number" id="ec8a-pdp" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border-2 border-[#22E57A]/50 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-sky-300 mb-1">APC Votes *</label>
                        <input type="number" id="ec8a-apc" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-amber-300 mb-1" id="ec8a-third-label">NDC Votes *</label>
                        <input type="number" id="ec8a-third" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-amber-400/40 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-zinc-300 mb-1">Others</label>
                        <input type="number" id="ec8a-other" min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-base font-mono-num font-bold text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-zinc-300 mb-1">Total Accredited Voters (Optional)</label>
                    <input type="number" id="ec8a-accredited" min="0" max="100000" placeholder="e.g. 420"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm font-mono-num text-white">
                </div>

                <div class="p-4 rounded-2xl bg-black/45 border border-dashed border-[#22E57A]/50 space-y-2.5">
                    <label class="block text-xs font-extrabold text-[#22E57A]">📷 Snap Camera or Select Signed Form EC8A Photo *</label>
                    <input type="file" id="ec8a-photo" accept="image/*" required class="w-full text-xs text-zinc-300">
                    <img id="ec8a-preview" src="" alt="Form EC8A Preview" class="hidden w-full max-h-64 object-contain rounded-xl border border-white/15 bg-black/60">
                </div>

                <textarea id="ec8a-notes" rows="2" maxlength="600" placeholder="Optional remarks (e.g. Peaceful counting, all party agents signed)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white"></textarea>

                <button type="submit" id="ec8a-submit"
                    class="w-full py-3.5 rounded-2xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold text-sm uppercase tracking-wider shadow-xl shadow-[#22E57A]/25 cursor-pointer">
                    Submit Form EC8A to War Room &rarr;
                </button>
            </form>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 2: UPLOAD FIELD VIDEOS & PHOTOS (PRIVATE TO WAR ROOM)        -->
        <!-- ================================================================ -->
        <section id="panel-media" class="hidden bg-[#0A1510]/95 border border-[#22E57A]/30 rounded-3xl p-5 sm:p-6 space-y-4">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-[#22E57A]" id="media-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                <h2 class="text-lg sm:text-xl font-extrabold text-white mt-0.5">Upload Field Videos &amp; Photos</h2>
                <p class="text-xs text-zinc-400">Record polling unit queues, result announcements, or evidence videos (up to 60 MB) &amp; photos (up to 15 MB). Sent privately to the War Room.</p>
            </div>

            <form id="media-form" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">LGA *</label>
                        <select id="media-lga" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Official Ward *</label>
                        <select id="media-ward" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                        <input type="text" id="media-ward-other" maxlength="120" placeholder="Enter Ward name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Polling Unit (Optional)</label>
                        <select id="media-pu" class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                        <input type="text" id="media-pu-other" maxlength="160" placeholder="Enter Polling Unit name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Category *</label>
                        <select id="media-category" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white">
                            <option value="ACCREDITATION">Accreditation &amp; Turnout</option>
                            <option value="VOTING">Voting in Progress</option>
                            <option value="COUNTING">Counting / Result Announcement</option>
                            <option value="INCIDENT">Malpractice / Evidence Clip</option>
                            <option value="VICTORY">Victory / Crowd Celebration</option>
                            <option value="GENERAL">General Update</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-[#22E57A] mb-1">Short Headline / Caption *</label>
                    <input type="text" id="media-title" required maxlength="160" placeholder="e.g. Result announcement at Central School PU 004"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                </div>

                <div class="p-4 rounded-2xl bg-black/45 border border-dashed border-[#22E57A]/50 space-y-2.5">
                    <label class="block text-xs font-extrabold text-[#22E57A]">🎥 Choose Video (MP4/MOV/WebM) or Photo (JPG/PNG/WebP) *</label>
                    <input type="file" id="media-file" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" required class="w-full text-xs text-zinc-300">
                    <div id="media-progress-wrap" class="hidden space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-bold text-[#22E57A]">
                            <span id="media-progress-label">Uploading chunks...</span>
                            <span id="media-progress-pct" class="font-mono-num">0%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                            <div id="media-progress-bar" class="h-full bg-[#22E57A] transition-all duration-150" style="width:0%"></div>
                        </div>
                    </div>
                    <img id="media-img-prev" src="" alt="Preview" class="hidden w-full max-h-56 object-contain rounded-xl border border-white/15 bg-black/60">
                    <video id="media-vid-prev" controls playsinline class="hidden w-full max-h-56 rounded-xl border border-white/15 bg-black"></video>
                </div>

                <textarea id="media-notes" rows="2" maxlength="1800" placeholder="Extra details for the Situation Room (optional)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white"></textarea>

                <button type="submit" id="media-submit"
                    class="w-full py-3.5 rounded-2xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold text-sm uppercase tracking-wider shadow-xl shadow-[#22E57A]/25 cursor-pointer">
                    Upload Video / Photo Privately &rarr;
                </button>
            </form>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 3: SUBMIT FIELD / SOS SITUATION REPORT                       -->
        <!-- ================================================================ -->
        <section id="panel-report" class="hidden bg-[#0A1510]/95 border border-amber-400/35 rounded-3xl p-5 sm:p-6 space-y-4">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-amber-300" id="report-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                <h2 class="text-lg sm:text-xl font-extrabold text-white mt-0.5">Send Field Situation / Urgent SOS Report</h2>
                <p class="text-xs text-zinc-400">Report BVAS issues, late INEC materials, security alerts, or peaceful progress directly to the Situation Room Desk.</p>
            </div>

            <div class="flex flex-wrap gap-1.5">
                @foreach(['Peaceful Accreditation & Voting', 'INEC Materials Delayed', 'BVAS Machine Failure', 'Security / Thuggery Alert', 'Ballot Box Interference', 'Vote Buying Spotted'] as $chip)
                    <button type="button" onclick="document.getElementById('rep-title').value = @js($chip)"
                        class="px-2.5 py-1 rounded-full bg-white/[0.06] hover:bg-amber-400/20 border border-white/10 text-[11px] font-bold text-zinc-200 cursor-pointer">
                        {{ $chip }}
                    </button>
                @endforeach
            </div>

            <form id="report-form" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">Report Priority *</label>
                        <select id="rep-severity" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white">
                            <option value="NORMAL">Normal Field Update</option>
                            <option value="HIGH">High Priority Issue</option>
                            <option value="CRITICAL">🚨 CRITICAL SOS (Immediate Dispatch)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">LGA *</label>
                        <select id="rep-lga" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">Official Ward</label>
                        <select id="rep-ward" class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                        <input type="text" id="rep-ward-other" maxlength="120" placeholder="Enter Ward name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">Polling Unit</label>
                        <select id="rep-pu" class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white"></select>
                        <input type="text" id="rep-pu-other" maxlength="160" placeholder="Enter Polling Unit name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">Report Title *</label>
                    <input type="text" id="rep-title" required maxlength="160" placeholder="What is happening at your polling unit?"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-amber-300 mb-1">Full Details *</label>
                    <textarea id="rep-notes" rows="3" required maxlength="2000" placeholder="Describe clearly what happened, time, and what support is needed..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white"></textarea>
                </div>

                <div class="p-3.5 rounded-2xl bg-black/40 border border-white/10 space-y-2">
                    <label class="block text-xs font-bold text-zinc-300">📎 Optional Photo or Video Evidence</label>
                    <input type="file" id="rep-file" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" class="w-full text-xs text-zinc-300">
                </div>

                <button type="submit" id="rep-submit"
                    class="w-full py-3.5 rounded-2xl bg-amber-400 hover:bg-amber-300 text-[#04120B] font-extrabold text-sm uppercase tracking-wider shadow-xl shadow-amber-400/20 cursor-pointer">
                    Send Report to War Room &rarr;
                </button>
            </form>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 4: MY SUBMISSIONS RECEIPT LOG (STRICTLY OWN RECORDS ONLY)    -->
        <!-- ================================================================ -->
        <section id="panel-history" class="hidden bg-[#0A1510]/95 border border-white/15 rounded-3xl p-5 sm:p-6 space-y-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-white">My Submitted Receipts</h2>
                    <p class="text-xs text-zinc-400">Only your own uploads appear here for strict election security.</p>
                </div>
                <button type="button" onclick="window.loadMySubmissions()" class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-[#22E57A] cursor-pointer">
                    Refresh
                </button>
            </div>

            <div class="space-y-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-[#22E57A]">Form EC8A Result Sheets</h3>
                <div id="my-ec8a-list" class="space-y-2.5 text-xs text-zinc-400">Loading...</div>
            </div>

            <div class="space-y-3 pt-3 border-t border-white/10">
                <h3 class="text-xs font-black uppercase tracking-wider text-amber-300">Field Videos, Photos &amp; Reports</h3>
                <div id="my-reports-list" class="space-y-2.5 text-xs text-zinc-400">Loading...</div>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/ebonyi-wards.js') }}?v=6"></script>
    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            const ALL_LGAS = @json($allLgas);
            const OHANIVO_LGAS = @json($ohanivoLgas);
            const AGENT_DEFAULTS = {
                lga: @json($agent->assigned_lga ?? ''),
                ward: @json($agent->assigned_ward ?? ''),
                pu: @json($agent->assigned_polling_unit ?? ''),
            };

            let activeRace = @json($defaultRace);
            let activeTab = 'ec8a';

            function showAlert(msg, ok = true) {
                const el = document.getElementById('portal-alert');
                el.className = ok
                    ? 'px-4 py-3.5 rounded-2xl text-xs sm:text-sm font-bold bg-[#22E57A]/15 border border-[#22E57A]/45 text-[#22E57A]'
                    : 'px-4 py-3.5 rounded-2xl text-xs sm:text-sm font-bold bg-rose-500/15 border border-rose-500/45 text-rose-200';
                el.textContent = (ok ? '✓ ' : '⚠ ') + msg;
                el.classList.remove('hidden');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function populateLgasForPrefix(prefix, lgas) {
                const sel = document.getElementById(prefix + '-lga');
                if (!sel) return;
                sel.innerHTML = '<option value="" disabled selected>Select LGA *</option>' +
                    lgas.map((l) => `<option value="${l.replace(/"/g, '&quot;')}">${l}</option>`).join('');

                if (window.bindEbonyiLocationCascade) {
                    window.bindEbonyiLocationCascade({
                        lgaId: prefix + '-lga',
                        wardId: prefix + '-ward',
                        wardOtherId: prefix + '-ward-other',
                        puId: prefix + '-pu',
                        puOtherId: prefix + '-pu-other',
                        allowedLgas: lgas,
                        puPlaceholder: lgas.length === 3 ? 'Select Ward first (511 OHANIVO PUs)' : 'Select Ward first (2,946 Ebonyi PUs)',
                    });
                }

                // Auto-select agent's assigned LGA & Ward if valid for this race
                if (AGENT_DEFAULTS.lga && lgas.includes(AGENT_DEFAULTS.lga)) {
                    sel.value = AGENT_DEFAULTS.lga;
                    sel.dispatchEvent(new Event('change'));
                    if (AGENT_DEFAULTS.ward) {
                        const wardSel = document.getElementById(prefix + '-ward');
                        if (wardSel) {
                            const match = Array.from(wardSel.options).find(
                                (o) => o.value.toLowerCase() === AGENT_DEFAULTS.ward.toLowerCase()
                            );
                            if (match) {
                                wardSel.value = match.value;
                                wardSel.dispatchEvent(new Event('change'));
                            }
                        }
                    }
                }
            }

            window.selectRace = function (race) {
                activeRace = race;
                ['OHANIVO_REPS', 'EBONYI_GOV'].forEach((r) => {
                    const btn = document.getElementById('race-btn-' + r);
                    const badge = document.getElementById('race-badge-' + r);
                    if (!btn) return;
                    if (r === race) {
                        btn.classList.add('race-card-active');
                        badge?.classList.remove('hidden');
                    } else {
                        btn.classList.remove('race-card-active');
                        badge?.classList.add('hidden');
                    }
                });

                const isOhanivo = race === 'OHANIVO_REPS';
                const bannerText = isOhanivo
                    ? 'OHANIVO ELECTION (JAN 16) • ENGR. FELIX OGBONNAYA IGBOKE'
                    : 'EBONYI GOVERNORSHIP (2027) • DR. IFEANYI CHUKWUMA ODII (ANYICHUKS)';
                ['ec8a-race-banner', 'media-race-banner', 'report-race-banner'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = bannerText;
                });

                const thirdLbl = document.getElementById('ec8a-third-label');
                if (thirdLbl) thirdLbl.textContent = isOhanivo ? 'NDC Votes *' : 'LP Votes *';

                const lgas = isOhanivo ? OHANIVO_LGAS : ALL_LGAS;
                ['ec8a', 'media', 'rep'].forEach((p) => populateLgasForPrefix(p, lgas));
            };

            window.selectTab = function (tab) {
                activeTab = tab;
                ['ec8a', 'media', 'report', 'history'].forEach((t) => {
                    document.getElementById('panel-' + t)?.classList.toggle('hidden', t !== tab);
                    const b = document.getElementById('tab-btn-' + t);
                    if (b) {
                        b.classList.toggle('tab-active', t === tab);
                        b.classList.toggle('text-zinc-300', t !== tab);
                    }
                });
                if (tab === 'history') {
                    window.loadMySubmissions();
                }
            };

            // Preview handlers
            document.getElementById('ec8a-photo')?.addEventListener('change', (e) => {
                const file = e.target.files?.[0];
                const prev = document.getElementById('ec8a-preview');
                if (!file || !prev) return;
                const r = new FileReader();
                r.onload = (ev) => { prev.src = ev.target.result; prev.classList.remove('hidden'); };
                r.readAsDataURL(file);
            });

            document.getElementById('media-file')?.addEventListener('change', (e) => {
                const file = e.target.files?.[0];
                const imgP = document.getElementById('media-img-prev');
                const vidP = document.getElementById('media-vid-prev');
                imgP.classList.add('hidden');
                vidP.classList.add('hidden');
                if (!file) return;
                const url = URL.createObjectURL(file);
                if (file.type.startsWith('video/')) {
                    vidP.src = url;
                    vidP.classList.remove('hidden');
                } else {
                    imgP.src = url;
                    imgP.classList.remove('hidden');
                }
            });

            // Fast mobile image compression (keeps EC8A stamps sharp at 1600px while shrinking 8MB photos to ~400KB for 3G)
            async function compressImageIfNeeded(file) {
                if (!file || !file.type.startsWith('image/') || file.size < 650 * 1024) return file;
                return new Promise((resolve) => {
                    const img = new Image();
                    const objUrl = URL.createObjectURL(file);
                    img.onload = () => {
                        URL.revokeObjectURL(objUrl);
                        const maxDim = 1600;
                        let w = img.width, h = img.height;
                        if (w > maxDim || h > maxDim) {
                            const scale = maxDim / Math.max(w, h);
                            w = Math.round(w * scale);
                            h = Math.round(h * scale);
                        }
                        const c = document.createElement('canvas');
                        c.width = w;
                        c.height = h;
                        c.getContext('2d').drawImage(img, 0, 0, w, h);
                        c.toBlob((blob) => {
                            if (!blob || blob.size >= file.size) { resolve(file); return; }
                            resolve(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                        }, 'image/jpeg', 0.84);
                    };
                    img.onerror = () => { URL.revokeObjectURL(objUrl); resolve(file); };
                    img.src = objUrl;
                });
            }

            function extractApiError(d, fallback) {
                if (d && d.error) return d.error;
                if (d && d.errors && typeof d.errors === 'object') {
                    const first = Object.values(d.errors).flat()[0];
                    if (first) return first;
                }
                return (d && d.message) ? d.message : fallback;
            }

            // Chunked 3G/4G-safe uploader helper (750KB chunks for reliable rural mobile uploads)
            async function uploadFileInChunks(file, onProgress) {
                const prepared = file.type.startsWith('image/') ? await compressImageIfNeeded(file) : file;
                const mediaKind = prepared.type.startsWith('video/') ? 'video' : 'image';
                const chunkSize = 750 * 1024;
                const totalChunks = Math.max(1, Math.ceil(prepared.size / chunkSize));
                const uploadId = 'u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);

                let finalData = null;
                for (let idx = 0; idx < totalChunks; idx++) {
                    const start = idx * chunkSize;
                    const end = Math.min(prepared.size, start + chunkSize);
                    const blob = prepared.slice(start, end);
                    const fd = new FormData();
                    fd.append('upload_id', uploadId);
                    fd.append('chunk_index', String(idx));
                    fd.append('total_chunks', String(totalChunks));
                    fd.append('media_kind', mediaKind);
                    fd.append('chunk', blob, 'part_' + idx);

                    const res = await fetch('/api/agent/media-chunk', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) {
                        window.location.href = '/agent-login';
                        throw new Error('Session expired. Please sign in again.');
                    }
                    if (!res.ok || !d.success) {
                        throw new Error(extractApiError(d, 'Media upload failed.'));
                    }
                    if (onProgress) onProgress(Math.round(((idx + 1) / totalChunks) * 100));
                    if (d.complete) finalData = d;
                }
                if (!finalData || !finalData.media_path) {
                    throw new Error('Media upload did not complete cleanly. Please retry.');
                }
                return finalData.media_path;
            }

            // Submit Form EC8A
            document.getElementById('ec8a-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('ec8a-submit');
                const file = document.getElementById('ec8a-photo')?.files?.[0];
                if (!file) return;

                btn.disabled = true;
                btn.textContent = 'Sending Form EC8A...';
                try {
                    const wardVal = window.getSelectedWardValue('ec8a-ward', 'ec8a-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('ec8a-pu', 'ec8a-pu-other');
                    if (!wardVal || !puVal) throw new Error('Please select both your Ward and Polling Unit.');

                    const optimizedSheet = await compressImageIfNeeded(file);
                    const fd = new FormData();
                    fd.append('election_race', activeRace);
                    fd.append('lga', document.getElementById('ec8a-lga').value);
                    fd.append('ward', wardVal);
                    fd.append('polling_unit', puVal);
                    fd.append('pdp_votes', document.getElementById('ec8a-pdp').value || '0');
                    fd.append('apc_votes', document.getElementById('ec8a-apc').value || '0');
                    fd.append('third_votes', document.getElementById('ec8a-third').value || '0');
                    fd.append('other_votes', document.getElementById('ec8a-other').value || '0');
                    if (document.getElementById('ec8a-accredited').value) {
                        fd.append('total_accredited', document.getElementById('ec8a-accredited').value);
                    }
                    fd.append('notes', document.getElementById('ec8a-notes').value.trim());
                    fd.append('sheet_image', optimizedSheet);

                    const res = await fetch('/api/agent/ec8a', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not submit Form EC8A.'));

                    showAlert(d.message, true);
                    document.getElementById('ec8a-form').reset();
                    document.getElementById('ec8a-preview').classList.add('hidden');
                    window.selectRace(activeRace);
                } catch (err) {
                    showAlert(err.message || 'Upload failed. Please retry.', false);
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Submit Form EC8A to War Room →';
                }
            });

            // Submit Field Videos & Photos
            document.getElementById('media-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('media-submit');
                const file = document.getElementById('media-file')?.files?.[0];
                if (!file) return;

                const progWrap = document.getElementById('media-progress-wrap');
                const progBar = document.getElementById('media-progress-bar');
                const progPct = document.getElementById('media-progress-pct');

                btn.disabled = true;
                btn.textContent = 'Uploading Media...';
                progWrap.classList.remove('hidden');
                progBar.style.width = '5%';
                progPct.textContent = '5%';

                try {
                    const wardVal = window.getSelectedWardValue('media-ward', 'media-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('media-pu', 'media-pu-other');
                    const mediaPath = await uploadFileInChunks(file, (pct) => {
                        progBar.style.width = pct + '%';
                        progPct.textContent = pct + '%';
                    });

                    const res = await fetch('/api/agent/reports', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            election_race: activeRace,
                            report_type: 'MEDIA',
                            category: document.getElementById('media-category').value,
                            severity: document.getElementById('media-category').value === 'INCIDENT' ? 'HIGH' : 'NORMAL',
                            lga: document.getElementById('media-lga').value,
                            ward: wardVal || null,
                            polling_unit: puVal || null,
                            title: document.getElementById('media-title').value.trim(),
                            notes: document.getElementById('media-notes').value.trim(),
                            media_path: mediaPath,
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not save media upload.'));

                    showAlert(d.message, true);
                    document.getElementById('media-form').reset();
                    document.getElementById('media-img-prev').classList.add('hidden');
                    document.getElementById('media-vid-prev').classList.add('hidden');
                    window.selectRace(activeRace);
                } catch (err) {
                    showAlert(err.message || 'Media upload failed.', false);
                } finally {
                    progWrap.classList.add('hidden');
                    btn.disabled = false;
                    btn.textContent = 'Upload Video / Photo Privately →';
                }
            });

            // Submit Field / SOS Report
            document.getElementById('report-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('rep-submit');
                btn.disabled = true;
                btn.textContent = 'Sending Report...';

                try {
                    const wardVal = window.getSelectedWardValue('rep-ward', 'rep-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('rep-pu', 'rep-pu-other');
                    const sev = document.getElementById('rep-severity').value;
                    const file = document.getElementById('rep-file')?.files?.[0];
                    let mediaPath = null;
                    if (file) {
                        mediaPath = await uploadFileInChunks(file);
                    }

                    const res = await fetch('/api/agent/reports', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            election_race: activeRace,
                            report_type: sev === 'CRITICAL' ? 'SOS' : 'REPORT',
                            category: sev === 'NORMAL' ? 'GENERAL' : 'INCIDENT',
                            severity: sev,
                            lga: document.getElementById('rep-lga').value,
                            ward: wardVal || null,
                            polling_unit: puVal || null,
                            title: document.getElementById('rep-title').value.trim(),
                            notes: document.getElementById('rep-notes').value.trim(),
                            media_path: mediaPath,
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not send report.'));

                    showAlert(d.message, true);
                    document.getElementById('report-form').reset();
                    window.selectRace(activeRace);
                } catch (err) {
                    showAlert(err.message || 'Could not send report.', false);
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Send Report to War Room →';
                }
            });

            function esc(s) {
                return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            window.loadMySubmissions = async function () {
                const ecEl = document.getElementById('my-ec8a-list');
                const rpEl = document.getElementById('my-reports-list');
                try {
                    const res = await fetch('/api/agent/my-submissions', { headers: { Accept: 'application/json' } });
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    const d = await res.json();
                    if (!d.ec8a || d.ec8a.length === 0) {
                        ecEl.innerHTML = '<div class="p-3 rounded-xl bg-white/[0.03] text-zinc-400">No Form EC8A sheets uploaded yet.</div>';
                    } else {
                        ecEl.innerHTML = d.ec8a.map((r) => {
                            const raceBadge = r.election_race === 'OHANIVO_REPS'
                                ? '<span class="px-2 py-0.5 rounded-full bg-amber-400/15 text-amber-300 text-[10px] font-black">IGBOKE • OHANIVO</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/15 text-[#22E57A] text-[10px] font-black">ANYICHUKS • GOV</span>';
                            const statusBadge = r.is_verified
                                ? '<span class="text-[#22E57A] font-black">✓ VERIFIED</span>'
                                : '<span class="text-amber-300 font-bold">⏳ Pending War Room Check</span>';
                            const thirdLbl = r.election_race === 'OHANIVO_REPS' ? 'NDC' : 'LP';
                            return `<div class="p-3.5 rounded-2xl bg-black/40 border border-white/10 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">${raceBadge} ${statusBadge}</div>
                                <div class="font-bold text-white">${esc(r.lga)} • ${esc(r.ward)} • ${esc(r.polling_unit)}</div>
                                <div class="font-mono-num text-[11px] text-zinc-300">PDP: <strong class="text-[#22E57A]">${r.pdp_votes}</strong> | APC: <strong>${r.apc_votes}</strong> | ${thirdLbl}: <strong>${r.third_votes}</strong></div>
                                <div class="text-[10px] text-zinc-500">${esc(r.time_ago)}</div>
                            </div>`;
                        }).join('');
                    }

                    if (!d.reports || d.reports.length === 0) {
                        rpEl.innerHTML = '<div class="p-3 rounded-xl bg-white/[0.03] text-zinc-400">No videos, photos or reports uploaded yet.</div>';
                    } else {
                        rpEl.innerHTML = d.reports.map((r) => {
                            const raceBadge = r.election_race === 'OHANIVO_REPS'
                                ? '<span class="px-2 py-0.5 rounded-full bg-amber-400/15 text-amber-300 text-[10px] font-black">IGBOKE • OHANIVO</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/15 text-[#22E57A] text-[10px] font-black">ANYICHUKS • GOV</span>';
                            return `<div class="p-3.5 rounded-2xl bg-black/40 border border-white/10 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">${raceBadge} <span class="text-[10px] font-black text-[#22E57A]">${esc(r.status)}</span></div>
                                <div class="font-bold text-white">${esc(r.title)}</div>
                                <div class="text-[11px] text-zinc-400">${esc(r.lga)}${r.ward ? ' • ' + esc(r.ward) : ''}${r.polling_unit ? ' • ' + esc(r.polling_unit) : ''}</div>
                                ${r.media_type === 'image' && r.media_path ? `<img src="${esc(r.media_path)}" class="mt-2 max-h-40 rounded-xl border border-white/10">` : ''}
                                ${r.media_type === 'video' && r.media_path ? `<video src="${esc(r.media_path)}" controls playsinline class="mt-2 max-h-44 rounded-xl border border-white/10 w-full bg-black"></video>` : ''}
                                <div class="text-[10px] text-zinc-500">${esc(r.report_type)} • ${esc(r.time_ago)}</div>
                            </div>`;
                        }).join('');
                    }
                } catch {
                    ecEl.textContent = 'Could not load submissions.';
                }
            };

            // Initialize default race & tab
            window.selectRace(activeRace);
            window.selectTab('ec8a');
        })();
    </script>
</body>
</html>
