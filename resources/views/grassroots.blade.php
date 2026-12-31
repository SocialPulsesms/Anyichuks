<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Join Ebonyi Supporters &amp; Invite Others | Anyi Ga Emeya 2027</title>
    <meta name="description" content="Register into the official Anyi Ga Emeya 2027 Ebonyi Grassroots Mobilization Network, get your personal recruitment link, and mobilize your Polling Unit, Ward, and Community.">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="/js/ebonyi-wards.js?v=4"></script>
    <script src="/js/qrcode.min.js?v=1"></script>
    <script src="/js/ambassador-card.js?v=1"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top center, #08301E 0%, #030E09 55%, #020805 100%);
            color: #F4F4F5;
            min-height: 100vh;
        }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; }
        .glass-card {
            background: rgba(6, 22, 15, 0.88);
            border: 1px solid rgba(34, 229, 122, 0.22);
            backdrop-filter: blur(14px);
        }
        .field-input {
            width: 100%;
            padding: 11px 14px;
            border-radius: 13px;
            background: rgba(0, 0, 0, 0.48);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #FFFFFF;
            font-size: 13px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .field-input:focus {
            border-color: #22E57A;
            box-shadow: 0 0 0 3px rgba(34, 229, 122, 0.16);
        }
        .field-input option {
            background: #061810;
            color: #FFFFFF;
        }
        .tab-btn {
            padding: 10px 16px;
            border-radius: 14px;
            font-size: 12px;
            font-weight: 800;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.04);
            color: #D4D4D8;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tab-btn.is-active {
            background: linear-gradient(135deg, #22E57A, #16A34A);
            border-color: #22E57A;
            color: #04120B;
            box-shadow: 0 6px 20px rgba(34, 229, 122, 0.25);
        }
    </style>
</head>
<body class="antialiased">
    <!-- Top Public Header -->
    <header class="sticky top-0 z-50 bg-[#030E09]/92 backdrop-blur-md border-b border-[#22E57A]/20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="/" class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/50 flex items-center justify-center text-sm font-black text-[#22E57A] shrink-0">🌱</span>
                <div class="leading-tight min-w-0">
                    <div class="text-xs sm:text-sm font-black tracking-wide text-white truncate">ANYI GA EMEYA 2027</div>
                    <div class="text-[10px] font-bold text-[#22E57A] truncate">Ebonyi Supporters &amp; Recruitment Network</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-2 text-xs font-bold">
                <a href="/" class="px-3 py-1.5 rounded-xl text-zinc-300 hover:text-white hover:bg-white/10">Home</a>
                <a href="/campaign-2027" class="px-3 py-1.5 rounded-xl text-zinc-300 hover:text-white hover:bg-white/10">Campaign 2027</a>
                <a href="/live-feed" class="px-3 py-1.5 rounded-xl text-zinc-300 hover:text-white hover:bg-white/10">🔴 Live Updates</a>
                <a href="/grassroots" class="px-3 py-1.5 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/40 text-[#22E57A] font-extrabold">🌱 Supporters</a>
            </nav>

            <div class="flex items-center gap-2">
                <button type="button" onclick="window.switchGrassrootsTab('portal')"
                    class="px-3 py-2 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/45 text-amber-200 text-xs font-extrabold cursor-pointer">
                    🤝 My Recruiter Link
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-9 space-y-6">
        <!-- Hero Banner -->
        <section class="glass-card rounded-3xl p-5 sm:p-8 relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[#22E57A]/10 blur-3xl pointer-events-none"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[11px] font-black uppercase tracking-widest text-[#22E57A]">
                        <span>🌱</span><span>13 LGAs • 171 Wards • 2,946 Polling Units</span>
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-black text-white leading-tight">
                        Register &amp; Recruit Your Community for <span class="text-[#22E57A]">Dr. Ifeanyi Chukwuma Odii</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed">
                        Every registered mobilizer gets a <strong>personal recruitment link &amp; Member ID</strong>. Share your link on WhatsApp or register neighbors right on your phone — every person you bring in is permanently logged under your name, LGA, Ward, Polling Unit, and Community.
                    </p>
                    <div class="flex items-center gap-2 flex-wrap pt-1">
                        <button type="button" data-grtab="register" onclick="window.switchGrassrootsTab('register')" class="tab-btn is-active">📝 Register Now</button>
                        <button type="button" data-grtab="portal" onclick="window.switchGrassrootsTab('portal')" class="tab-btn">🤝 My Invite Link &amp; Team</button>
                        <button type="button" data-grtab="leaderboard" onclick="window.switchGrassrootsTab('leaderboard')" class="tab-btn">🏆 Top Recruiters &amp; LGAs</button>
                    </div>
                </div>

                <!-- Live Counters Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 gap-2.5 shrink-0 lg:w-72">
                    <div class="rounded-2xl bg-black/45 border border-[#22E57A]/30 p-3">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-zinc-400">Total Registered</div>
                        <div id="stat-total-members" class="text-2xl font-black font-mono-num text-[#22E57A] mt-0.5">--</div>
                    </div>
                    <div class="rounded-2xl bg-black/45 border border-amber-400/30 p-3">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-200">Active Recruiters</div>
                        <div id="stat-total-recruiters" class="text-2xl font-black font-mono-num text-amber-300 mt-0.5">--</div>
                    </div>
                    <div class="rounded-2xl bg-black/45 border border-white/10 p-3">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-zinc-400">LGAs / Wards</div>
                        <div class="text-lg font-black font-mono-num text-white mt-0.5">
                            <span id="stat-lgas">--</span><span class="text-xs text-zinc-500">/13</span> • <span id="stat-wards">--</span>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-black/45 border border-white/10 p-3">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-zinc-400">Communities / PUs</div>
                        <div class="text-lg font-black font-mono-num text-sky-300 mt-0.5">
                            <span id="stat-communities">--</span> • <span id="stat-pus">--</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Dynamic Referral Attribution Banner (shown when arriving via ?ref=CODE) -->
        <section id="referral-welcome-banner"
            class="{{ $referredBy ? '' : 'hidden' }} rounded-2xl p-4 bg-gradient-to-r from-amber-500/20 via-[#0A291A] to-emerald-500/15 border border-amber-400/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-0.5">
                <div class="text-[10px] font-black uppercase tracking-widest text-amber-300">🤝 OFFICIAL RECRUITMENT INVITATION</div>
                <div id="ref-banner-text" class="text-sm font-bold text-white">
                    @if($referredBy)
                        You were invited by <span class="text-[#22E57A]">{{ $referredBy['full_name'] }}</span>
                        (<span class="font-mono-num text-amber-200">{{ $referredBy['member_code'] }}</span>) — {{ $referredBy['lga'] }} LGA • {{ $referredBy['community_name'] }}.
                    @endif
                </div>
                <div class="text-[11px] text-zinc-300">Complete the form below so your registration is credited to their grassroots mobilization team.</div>
            </div>
            <button type="button" onclick="window.clearReferralCode()"
                class="px-3 py-1.5 rounded-xl bg-black/40 hover:bg-black/60 border border-white/15 text-[11px] font-bold text-zinc-300 shrink-0 cursor-pointer">
                Change Recruiter
            </button>
        </section>

        <!-- Assisted Recruitment Banner (when a recruiter clicks "Register Someone Under Me") -->
        <section id="assisted-mode-banner"
            class="hidden rounded-2xl p-4 bg-gradient-to-r from-[#0B3B24] to-[#082436] border-2 border-[#22E57A] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-0.5">
                <div class="text-[10px] font-black uppercase tracking-widest text-[#22E57A]">📲 ON-THE-GROUND RECRUITER MODE ACTIVE</div>
                <div id="assisted-banner-text" class="text-sm font-extrabold text-white"></div>
                <div class="text-[11px] text-emerald-200">Enter your neighbor's or supporter's details below. They will automatically be logged under YOUR recruitment team!</div>
            </div>
            <button type="button" onclick="window.exitAssistedMode()"
                class="px-3 py-1.5 rounded-xl bg-black/50 hover:bg-black/75 border border-white/20 text-xs font-extrabold text-white shrink-0 cursor-pointer">
                ✕ Done Recruiting
            </button>
        </section>

        <!-- TAB 1: GRASSROOTS REGISTRATION + INSTANT RECRUITER KIT -->
        <section id="panel-register" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 glass-card rounded-3xl p-5 sm:p-7 space-y-5">
                <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-3.5">
                    <div>
                        <h2 id="reg-form-heading" class="text-lg font-black text-white">📝 Grassroots Member Registration</h2>
                        <p class="text-xs text-zinc-400 mt-0.5">Fill in your real name, phone, LGA, Ward, Polling Unit, and Community.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/35 text-[10px] font-black text-[#22E57A]">100% FREE</span>
                </div>

                <!-- Registration Success / Personal Recruiter Victory Card -->
                <div id="reg-success-card" class="hidden rounded-2xl p-5 bg-gradient-to-br from-[#072B1A] via-[#061D14] to-[#081522] border-2 border-[#22E57A] space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-black uppercase tracking-widest text-[#22E57A]">✅ OFFICIALLY REGISTERED!</div>
                            <h3 id="succ-name" class="text-xl font-black text-white mt-0.5"></h3>
                            <div id="succ-meta" class="text-xs text-zinc-300 mt-0.5"></div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[10px] font-bold uppercase text-zinc-400">Your Member ID</div>
                            <div id="succ-code" class="text-base sm:text-lg font-black font-mono-num text-amber-300"></div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-black/50 border border-[#22E57A]/35 p-3.5 space-y-2.5">
                        <div class="text-xs font-extrabold text-[#22E57A]">🚀 Start Recruiting Others Right Now — Share Your Personal Link:</div>
                        <div class="flex items-center gap-2">
                            <input id="succ-invite-url" type="text" readonly class="field-input font-mono-num text-xs text-emerald-200 !py-2">
                            <button type="button" onclick="window.copyTextFromInput('succ-invite-url', this)"
                                class="px-3.5 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black shrink-0 cursor-pointer">📋 Copy</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
                            <a id="succ-wa-btn" href="#" target="_blank" rel="noopener"
                                class="py-2.5 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#04120B] text-xs font-black text-center">💬 Share on WhatsApp</a>
                            <a id="succ-sms-btn" href="#"
                                class="py-2.5 px-3 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold text-center">📩 Invite via SMS</a>
                            <button type="button" id="succ-assist-btn" onclick="window.startAssistedRecruitFromSuccess()"
                                class="py-2.5 px-3 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-xs font-black cursor-pointer">➕ Recruit Someone Now</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between flex-wrap gap-2 text-xs">
                        <button type="button" onclick="window.openMyPortalAfterRegister()"
                            class="text-[#22E57A] hover:underline font-extrabold cursor-pointer">👥 Open My Recruiter Dashboard →</button>
                        <button type="button" onclick="window.resetForAnotherRegistration()"
                            class="text-zinc-300 hover:text-white font-bold cursor-pointer">Register Another Person</button>
                    </div>

                    <!-- Official HD Digital Ambassador ID Card Showcase -->
                    <div class="rounded-2xl bg-black/50 border border-amber-400/40 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <div class="text-[11px] font-black uppercase tracking-wider text-amber-300">🪪 Your Official Digital Ambassador ID Card</div>
                                <div class="text-[11px] text-zinc-400">Add your photo (stays private on your phone), download HD PNG, and post straight to WhatsApp Status!</div>
                            </div>
                            <label class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-[11px] font-extrabold text-white cursor-pointer">
                                📸 Add My Photo
                                <input id="succ-card-photo-input" type="file" accept="image/*" class="hidden">
                            </label>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-4">
                            <canvas id="ambassador-card-canvas" width="1080" height="1350"
                                class="w-48 sm:w-52 h-auto rounded-2xl border border-amber-400/45 shadow-2xl bg-[#041E13] shrink-0"></canvas>
                            <div class="flex flex-col gap-2 w-full">
                                <button type="button" onclick="window.downloadAmbassadorCard('success')"
                                    class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-[#04120B] text-xs font-black cursor-pointer">
                                    ⬇️ Download HD ID Card (PNG)
                                </button>
                                <button type="button" onclick="window.shareAmbassadorCard('success')"
                                    class="w-full py-2.5 px-4 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">
                                    📲 Share Card to WhatsApp Status
                                </button>
                                <p class="text-[10px] text-zinc-400 leading-relaxed">
                                    Includes your official Member ID, LGA, Ward, Polling Unit, Community, and a <strong>scannable QR code</strong> linked directly to your personal recruitment page.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="grassroots-register-form" class="space-y-4">
                    <div id="reg-error-box" class="hidden p-3.5 rounded-xl bg-rose-500/20 border border-rose-500/50 text-xs font-bold text-rose-100"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-zinc-300 mb-1.5">Full Name *</label>
                            <input id="gr-full-name" name="full_name" type="text" required placeholder="e.g. Chinedu Okafor" class="field-input">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-zinc-300 mb-1.5">Phone Number (WhatsApp / Call) *</label>
                            <input id="gr-phone" name="phone" type="tel" required placeholder="e.g. 0803 123 4567" class="field-input">
                        </div>
                    </div>

                    <!-- Official Ebonyi 13 LGAs -> 171 Wards -> 2,946 Polling Units -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] mb-1.5">Local Government Area (LGA) *</label>
                            <select id="gr-lga" name="lga" required class="field-input">
                                <option value="">Select Ebonyi LGA...</option>
                                <option value="Abakaliki">Abakaliki</option>
                                <option value="Afikpo North">Afikpo North</option>
                                <option value="Afikpo South (Edda)">Afikpo South (Edda)</option>
                                <option value="Ebonyi">Ebonyi</option>
                                <option value="Ezza North">Ezza North</option>
                                <option value="Ezza South">Ezza South</option>
                                <option value="Ikwo">Ikwo</option>
                                <option value="Ishielu">Ishielu</option>
                                <option value="Ivo">Ivo</option>
                                <option value="Izzi">Izzi</option>
                                <option value="Ohaozara">Ohaozara</option>
                                <option value="Ohaukwu">Ohaukwu</option>
                                <option value="Onicha">Onicha</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] mb-1.5">Registration Area (Ward) *</label>
                            <select id="gr-ward" name="ward" required class="field-input">
                                <option value="">Select Ward...</option>
                            </select>
                            <input id="gr-ward-other" type="text" placeholder="Type your Ward name..." class="field-input mt-2 hidden">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] mb-1.5">Official Polling Unit *</label>
                            <select id="gr-pu" name="polling_unit" required class="field-input">
                                <option value="">Select Polling Unit...</option>
                            </select>
                            <input id="gr-pu-other" type="text" placeholder="Type your Polling Unit name / code..." class="field-input mt-2 hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-amber-300 mb-1.5">Community / Village Name *</label>
                            <input id="gr-community" name="community_name" type="text" required placeholder="e.g. Uburu Central, Amagu, Ekoli Edda" class="field-input">
                        </div>
                    </div>

                    <!-- Location / Street + Optional 1-Tap GPS Capture -->
                    <div class="rounded-2xl bg-black/35 border border-white/10 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <label class="text-[11px] font-extrabold uppercase tracking-wider text-sky-300">📍 Current Location / Town / Landmark</label>
                            <button type="button" id="btn-detect-gps" onclick="window.captureRegistrantGps()"
                                class="px-3 py-1 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-[11px] font-extrabold cursor-pointer">
                                📍 Find My Current Location
                            </button>
                        </div>
                        <input id="gr-location" name="location_text" type="text" placeholder="e.g. Near Obiozara Market Square, Ohaozara (or tap Find My Current Location)" class="field-input">
                        <input id="gr-lat" type="hidden">
                        <input id="gr-lng" type="hidden">
                        <div id="gr-gps-status" class="text-[11px] text-zinc-400">Optional: Tap "Find My Current Location" to automatically fill in where you are right now.</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-zinc-300 mb-1.5">Mobilization Role</label>
                            <select id="gr-role" name="role" class="field-input">
                                <option value="Grassroots Mobilizer">Grassroots Mobilizer</option>
                                <option value="Polling Unit Canvasser">Polling Unit Canvasser</option>
                                <option value="Community Coordinator">Community Coordinator</option>
                                <option value="Ward Coordinator">Ward Coordinator</option>
                                <option value="Youth Leader / Mobilizer">Youth Leader / Mobilizer</option>
                                <option value="Women Leader / Mobilizer">Women Leader / Mobilizer</option>
                                <option value="Student / Campus Mobilizer">Student / Campus Mobilizer</option>
                                <option value="Diaspora Supporter">Diaspora Supporter</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-zinc-300 mb-1.5">Email Address (Optional)</label>
                            <input id="gr-email" name="email" type="email" placeholder="you@example.com" class="field-input">
                        </div>
                    </div>

                    <!-- Who Recruited You? -->
                    <div class="rounded-2xl bg-amber-500/10 border border-amber-400/35 p-3.5 space-y-2">
                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-amber-300">🤝 Who Recruited / Invited You? (Recruiter Code or Phone — Optional)</label>
                        <input id="gr-ref-code" name="referral_code" type="text" value="{{ $initialRefCode }}"
                            placeholder="e.g. GR-OHA-4829 or Recruiter's Phone Number (leave blank if self-registered)"
                            class="field-input font-mono-num">
                        <div id="gr-ref-preview" class="text-[11px] text-emerald-300 font-bold">
                            @if($referredBy)
                                ✓ Verified Recruiter: {{ $referredBy['full_name'] }} ({{ $referredBy['member_code'] }}) — {{ $referredBy['lga'] }} LGA
                            @endif
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs text-zinc-200 cursor-pointer select-none">
                        <input id="gr-has-pvc" type="checkbox" checked class="w-4 h-4 accent-[#22E57A] rounded">
                        <span>I have a valid Permanent Voter's Card (PVC) or I am registering for my PVC.</span>
                    </label>

                    <button id="gr-submit-btn" type="submit"
                        class="w-full py-3.5 px-5 rounded-2xl bg-gradient-to-r from-[#22E57A] to-emerald-500 hover:from-[#1FD06E] hover:to-emerald-400 text-[#04120B] text-sm font-black tracking-wide shadow-xl shadow-emerald-500/20 cursor-pointer">
                        ✅ Complete Grassroots Registration &amp; Get My Invite Link
                    </button>
                </form>
            </div>

            <!-- Right Column: How Recruitment Works + Live Top Recruiters Preview -->
            <div class="lg:col-span-5 space-y-5">
                <div class="glass-card rounded-3xl p-5 space-y-3.5">
                    <h3 class="text-sm font-black text-white uppercase tracking-wider">🚀 How Grassroots Recruitment Works</h3>
                    <div class="space-y-3 text-xs text-zinc-300">
                        <div class="flex gap-3">
                            <span class="w-7 h-7 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/40 text-[#22E57A] font-black flex items-center justify-center shrink-0">1</span>
                            <div><strong class="text-white">Register Once:</strong> Select your exact Ebonyi LGA, Ward, Polling Unit, and Community Name to receive your unique ID (e.g. <span class="font-mono-num text-amber-300">GR-OHA-4829</span>).</div>
                        </div>
                        <div class="flex gap-3">
                            <span class="w-7 h-7 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/40 text-[#22E57A] font-black flex items-center justify-center shrink-0">2</span>
                            <div><strong class="text-white">Recruit Your Community:</strong> Share your 1-tap WhatsApp link OR use <em>"Recruit Someone Now"</em> directly on your phone for elders &amp; village supporters without smartphones.</div>
                        </div>
                        <div class="flex gap-3">
                            <span class="w-7 h-7 rounded-xl bg-[#22E57A]/20 border border-[#22E57A]/40 text-[#22E57A] font-black flex items-center justify-center shrink-0">3</span>
                            <div><strong class="text-white">Earn Official Campaign Recognition:</strong> Every single recruit is permanently logged in the Executive War Room under your name — climb from <strong>Unit Mobilizer (3+)</strong> to <strong>Community Captain (10+)</strong>, <strong>Ward General (20+)</strong>, and <strong>LGA Commander (50+)</strong>!</div>
                        </div>
                    </div>
                </div>

                <div class="glass-card rounded-3xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-black text-white">🏆 Top Grassroots Recruiters</h3>
                        <button type="button" onclick="window.switchGrassrootsTab('leaderboard')" class="text-[11px] font-extrabold text-[#22E57A] hover:underline cursor-pointer">Full Board →</button>
                    </div>
                    <div id="sidebar-top-recruiters" class="space-y-2 text-xs text-zinc-400">Loading top mobilizers...</div>
                </div>
            </div>
        </section>

        <!-- TAB 2: MY RECRUITER PORTAL & TEAM -->
        <section id="panel-portal" class="hidden space-y-5">
            <div class="glass-card rounded-3xl p-5 sm:p-7 max-w-3xl mx-auto space-y-4">
                <div>
                    <h2 class="text-lg font-black text-white">🤝 My Recruiter Portal &amp; Team Tracker</h2>
                    <p class="text-xs text-zinc-400 mt-0.5">Already registered? Enter your registered phone number to retrieve your personal invite link, register new supporters under you, and see everyone you recruited.</p>
                </div>
                <form id="portal-lookup-form" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-5">
                        <input id="portal-phone" type="tel" required placeholder="Registered Phone (e.g. 0803 123 4567)" class="field-input">
                    </div>
                    <div class="sm:col-span-4">
                        <input id="portal-code" type="text" placeholder="Member Code (optional)" class="field-input font-mono-num">
                    </div>
                    <div class="sm:col-span-3">
                        <button id="portal-lookup-btn" type="submit" class="w-full h-full py-2.5 px-4 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">🔍 Open My Team</button>
                    </div>
                </form>
                <div id="portal-error" class="hidden p-3 rounded-xl bg-rose-500/20 border border-rose-500/45 text-xs font-bold text-rose-100"></div>
            </div>

            <div id="portal-result" class="hidden space-y-5">
                <div class="glass-card rounded-3xl p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span id="p-rank-badge" class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-400/45 text-amber-200 text-[10px] font-black uppercase"></span>
                                <span id="p-code-badge" class="font-mono-num text-xs font-black text-[#22E57A]"></span>
                            </div>
                            <h3 id="p-full-name" class="text-xl font-black text-white mt-1"></h3>
                            <div id="p-geo" class="text-xs text-zinc-300 mt-0.5"></div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="px-4 py-2.5 rounded-2xl bg-[#22E57A]/15 border border-[#22E57A]/40 text-center">
                                <div class="text-[10px] font-black uppercase text-emerald-200">People You Recruited</div>
                                <div id="p-recruits-count" class="text-2xl font-black font-mono-num text-[#22E57A]">0</div>
                            </div>
                            <button type="button" onclick="window.startAssistedRecruitFromPortal()"
                                class="px-4 py-3 rounded-2xl bg-sky-500 hover:bg-sky-400 text-[#04120B] text-xs font-black cursor-pointer">
                                ➕ Register Someone Under Me
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-black/45 border border-white/10 p-3.5 space-y-2.5">
                        <div class="text-xs font-extrabold text-emerald-200">🔗 Your Personal Recruitment Invite Link:</div>
                        <div class="flex items-center gap-2">
                            <input id="p-invite-url" type="text" readonly class="field-input font-mono-num text-xs text-emerald-200 !py-2">
                            <button type="button" onclick="window.copyTextFromInput('p-invite-url', this)"
                                class="px-3.5 py-2 rounded-xl bg-[#22E57A] text-[#04120B] text-xs font-black shrink-0 cursor-pointer">📋 Copy</button>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <a id="p-wa-btn" href="#" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#04120B] text-xs font-black">💬 Share on WhatsApp</a>
                            <a id="p-sms-btn" href="#" class="px-3.5 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold">📩 Share via SMS</a>
                        </div>
                    </div>

                    <!-- Official HD Digital Ambassador ID Card inside Portal -->
                    <div class="rounded-2xl bg-black/45 border border-amber-400/35 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <div class="text-xs font-black uppercase tracking-wider text-amber-300">🪪 My Official Digital Ambassador ID Card</div>
                                <div class="text-[11px] text-zinc-400">Share your personalized QR poster so friends &amp; neighbors scan straight into your team.</div>
                            </div>
                            <label class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-[11px] font-extrabold text-white cursor-pointer">
                                📸 Add My Photo
                                <input id="portal-card-photo-input" type="file" accept="image/*" class="hidden">
                            </label>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-4">
                            <canvas id="portal-card-canvas" width="1080" height="1350"
                                class="w-44 sm:w-48 h-auto rounded-2xl border border-amber-400/45 shadow-2xl bg-[#041E13] shrink-0"></canvas>
                            <div class="flex flex-col gap-2 w-full sm:max-w-xs">
                                <button type="button" onclick="window.downloadAmbassadorCard('portal')"
                                    class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-[#04120B] text-xs font-black cursor-pointer">
                                    ⬇️ Download HD ID Card (PNG)
                                </button>
                                <button type="button" onclick="window.shareAmbassadorCard('portal')"
                                    class="w-full py-2.5 px-4 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">
                                    📲 Share Card to WhatsApp Status
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="glass-card rounded-3xl p-5 sm:p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-black text-white">👥 People You Have Recruited</h3>
                        <span id="p-team-sub" class="text-xs text-zinc-400"></span>
                    </div>
                    <div id="p-recruits-list" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
                </div>
            </div>
        </section>

        <!-- TAB 3: FULL LEADERBOARD & LGA COVERAGE -->
        <section id="panel-leaderboard" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 glass-card rounded-3xl p-5 sm:p-6 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-white">🏆 Top Ebonyi Grassroots Recruiters</h2>
                    <button type="button" onclick="window.loadGrassrootsStats()" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white cursor-pointer">↻ Refresh</button>
                </div>
                <div id="full-leaderboard-list" class="space-y-2.5"></div>
            </div>

            <div class="lg:col-span-5 glass-card rounded-3xl p-5 sm:p-6 space-y-3.5">
                <h2 class="text-base font-black text-white">🗺️ Mobilization by Ebonyi LGA</h2>
                <div id="lga-breakdown-list" class="space-y-2.5"></div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const REF_STORAGE_KEY = 'anyichuks_gr_ref_v1';
            const MY_MEMBER_KEY = 'anyichuks_gr_my_member_v1';

            let assistedModeRecruiter = null;
            let lastRegisteredMember = null;
            let lastSuccessCardMember = null;
            let currentPortalMember = null;
            let successPhotoDataUrl = null;
            let portalPhotoDataUrl = null;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Initialize Official Ebonyi LGA -> Ward -> Polling Unit Cascade
            if (window.bindEbonyiLocationCascade) {
                window.bindEbonyiLocationCascade({
                    lgaId: 'gr-lga',
                    wardId: 'gr-ward',
                    wardOtherId: 'gr-ward-other',
                    puId: 'gr-pu',
                    puOtherId: 'gr-pu-other',
                    puPlaceholder: 'Select Official Polling Unit...',
                });
            }

            // Persist ?ref= code across refreshes + pre-fill ?lga= and ?ward= from Homepage "My LGA & My Ward 2027 Plan"
            const params = new URLSearchParams(window.location.search);
            const urlRef = (params.get('ref') || '').trim().toUpperCase();
            const urlLga = (params.get('lga') || '').trim();
            const urlWard = (params.get('ward') || '').trim();
            if (urlLga) {
                const lgaSel = document.getElementById('gr-lga');
                if (lgaSel) {
                    const matchLga = Array.from(lgaSel.options).find((o) => o.value.toLowerCase() === urlLga.toLowerCase());
                    if (matchLga) {
                        lgaSel.value = matchLga.value;
                        lgaSel.dispatchEvent(new Event('change'));
                        if (urlWard) {
                            setTimeout(() => {
                                const wardSel = document.getElementById('gr-ward');
                                if (wardSel) {
                                    const matchWard = Array.from(wardSel.options).find((o) => o.value.toLowerCase() === urlWard.toLowerCase());
                                    if (matchWard) {
                                        wardSel.value = matchWard.value;
                                        wardSel.dispatchEvent(new Event('change'));
                                    }
                                }
                            }, 80);
                        }
                    }
                }
            }
            const refInput = document.getElementById('gr-ref-code');
            if (urlRef) {
                try { localStorage.setItem(REF_STORAGE_KEY, urlRef); } catch {}
                if (refInput) refInput.value = urlRef;
            } else if (refInput && !refInput.value) {
                try {
                    const savedRef = localStorage.getItem(REF_STORAGE_KEY);
                    if (savedRef) {
                        refInput.value = savedRef;
                        lookupRecruiterPreview(savedRef, true);
                    }
                } catch {}
            }

            let refLookupTimer = null;
            if (refInput) {
                refInput.addEventListener('input', () => {
                    clearTimeout(refLookupTimer);
                    const val = refInput.value.trim().toUpperCase();
                    if (!val) {
                        document.getElementById('gr-ref-preview').textContent = '';
                        return;
                    }
                    refLookupTimer = setTimeout(() => lookupRecruiterPreview(val, false), 350);
                });
            }

            async function lookupRecruiterPreview(code, showBanner) {
                if (!code || !code.startsWith('GR-')) return;
                try {
                    const res = await fetch(`/api/grassroots/recruiter/${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } });
                    const d = await res.json();
                    const prev = document.getElementById('gr-ref-preview');
                    if (res.ok && d.found && d.recruiter) {
                        const r = d.recruiter;
                        if (prev) prev.textContent = `✓ Verified Recruiter: ${r.full_name} (${r.member_code}) — ${r.lga} LGA • ${r.community_name}`;
                        if (showBanner) {
                            const b = document.getElementById('referral-welcome-banner');
                            const bt = document.getElementById('ref-banner-text');
                            if (b && bt) {
                                bt.innerHTML = `You were invited by <span class="text-[#22E57A]">${esc(r.full_name)}</span> (<span class="font-mono-num text-amber-200">${esc(r.member_code)}</span>) — ${esc(r.lga)} LGA • ${esc(r.community_name)}.`;
                                b.classList.remove('hidden');
                            }
                        }
                    } else if (prev) {
                        prev.textContent = '';
                    }
                } catch {}
            }

            window.clearReferralCode = function () {
                try { localStorage.removeItem(REF_STORAGE_KEY); } catch {}
                if (refInput) { refInput.value = ''; refInput.readOnly = false; }
                document.getElementById('gr-ref-preview').textContent = '';
                document.getElementById('referral-welcome-banner')?.classList.add('hidden');
            };

            window.switchGrassrootsTab = function (tab) {
                ['register', 'portal', 'leaderboard'].forEach((t) => {
                    document.getElementById(`panel-${t}`)?.classList.toggle('hidden', t !== tab);
                });
                document.querySelectorAll('[data-grtab]').forEach((b) => {
                    b.classList.toggle('is-active', b.getAttribute('data-grtab') === tab);
                });
                if (tab === 'leaderboard') window.loadGrassrootsStats();
            };

            window.copyTextFromInput = function (inputId, btn) {
                const el = document.getElementById(inputId);
                if (!el || !el.value) return;
                navigator.clipboard?.writeText(el.value).then(() => {
                    if (btn) {
                        const orig = btn.textContent;
                        btn.textContent = '✓ Copied!';
                        setTimeout(() => { btn.textContent = orig; }, 1600);
                    }
                }).catch(() => {
                    el.select();
                    document.execCommand('copy');
                });
            };

            function buildShareUrls(member) {
                const inviteUrl = member.invite_url || `${window.location.origin}/grassroots?ref=${encodeURIComponent(member.member_code)}`;
                const msg = `🌱 Join me in the official Anyi Ga Emeya 2027 Ebonyi Grassroots Mobilization Network for Dr. Ifeanyi Chukwuma Odii! Register your LGA, Ward, Polling Unit & Community in 30 seconds using my invite link: ${inviteUrl}`;
                return {
                    inviteUrl,
                    waUrl: `https://wa.me/?text=${encodeURIComponent(msg)}`,
                    smsUrl: `sms:?&body=${encodeURIComponent(msg)}`,
                };
            }

            window.captureRegistrantGps = function () {
                const btn = document.getElementById('btn-detect-gps');
                const statusEl = document.getElementById('gr-gps-status');
                if (!navigator.geolocation) {
                    if (statusEl) statusEl.textContent = '⚠️ GPS not supported on this browser — just type your community/town above.';
                    return;
                }
                if (btn) { btn.disabled = true; btn.textContent = '📡 Detecting GPS...'; }
                if (statusEl) statusEl.textContent = 'Requesting your GPS coordinates...';

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = Number(pos.coords.latitude.toFixed(6));
                        const lng = Number(pos.coords.longitude.toFixed(6));
                        document.getElementById('gr-lat').value = String(lat);
                        document.getElementById('gr-lng').value = String(lng);
                        if (btn) { btn.disabled = false; btn.textContent = '✓ GPS Captured'; }
                        if (statusEl) statusEl.innerHTML = `<span class="text-[#22E57A] font-bold">✓ Exact GPS captured (${lat}, ${lng})</span>`;

                        const locInput = document.getElementById('gr-location');
                        if (locInput && !locInput.value.trim()) {
                            fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`, {
                                headers: { Accept: 'application/json' },
                            })
                                .then((r) => (r.ok ? r.json() : null))
                                .then((geo) => {
                                    if (geo && geo.display_name && !locInput.value.trim()) {
                                        locInput.value = geo.display_name.slice(0, 210);
                                    }
                                })
                                .catch(() => {});
                        }
                    },
                    () => {
                        if (btn) { btn.disabled = false; btn.textContent = '📍 Auto-Detect My GPS Location'; }
                        if (statusEl) statusEl.textContent = 'Location permission not granted — no problem, just type your town/landmark above.';
                    },
                    { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 }
                );
            };

            function resetCascadeDropdowns() {
                const lgaEl = document.getElementById('gr-lga');
                if (lgaEl) {
                    lgaEl.value = '';
                    lgaEl.dispatchEvent(new Event('change'));
                }
            }

            function enterAssistedMode(recruiter) {
                assistedModeRecruiter = recruiter;
                window.switchGrassrootsTab('register');
                document.getElementById('reg-success-card')?.classList.add('hidden');
                const form = document.getElementById('grassroots-register-form');
                if (form) {
                    form.classList.remove('hidden');
                    form.reset();
                }
                resetCascadeDropdowns();
                document.getElementById('gr-lat').value = '';
                document.getElementById('gr-lng').value = '';
                document.getElementById('gr-gps-status').textContent = 'Optional: Tap Auto-Detect GPS to capture this recruitment location.';
                if (refInput) {
                    refInput.value = recruiter.member_code;
                    refInput.readOnly = true;
                }
                document.getElementById('gr-ref-preview').textContent = `✓ Assisted Recruitment under ${recruiter.full_name} (${recruiter.member_code})`;
                const ab = document.getElementById('assisted-mode-banner');
                const abt = document.getElementById('assisted-banner-text');
                if (ab && abt) {
                    abt.textContent = `Recruiting under ${recruiter.full_name} (${recruiter.member_code})`;
                    ab.classList.remove('hidden');
                }
                document.getElementById('reg-form-heading').textContent = `➕ Register New Member Under ${recruiter.full_name}`;
                document.getElementById('gr-full-name')?.focus();
            }

            window.exitAssistedMode = function () {
                assistedModeRecruiter = null;
                if (refInput) refInput.readOnly = false;
                document.getElementById('assisted-mode-banner')?.classList.add('hidden');
                document.getElementById('reg-form-heading').textContent = '📝 Grassroots Member Registration';
            };

            window.startAssistedRecruitFromSuccess = function () {
                const targetRecruiter = assistedModeRecruiter || lastRegisteredMember;
                if (targetRecruiter) enterAssistedMode(targetRecruiter);
            };

            window.startAssistedRecruitFromPortal = function () {
                if (currentPortalMember) enterAssistedMode(currentPortalMember);
            };

            window.resetForAnotherRegistration = function () {
                document.getElementById('reg-success-card')?.classList.add('hidden');
                const form = document.getElementById('grassroots-register-form');
                if (form) {
                    form.classList.remove('hidden');
                    form.reset();
                }
                resetCascadeDropdowns();
                document.getElementById('gr-lat').value = '';
                document.getElementById('gr-lng').value = '';
                if (assistedModeRecruiter && refInput) {
                    refInput.value = assistedModeRecruiter.member_code;
                }
            };

            window.openMyPortalAfterRegister = function () {
                window.switchGrassrootsTab('portal');
                if (lastRegisteredMember && lastRegisteredMember._rawPhone) {
                    document.getElementById('portal-phone').value = lastRegisteredMember._rawPhone;
                    document.getElementById('portal-code').value = lastRegisteredMember.member_code;
                    document.getElementById('portal-lookup-form')?.dispatchEvent(new Event('submit'));
                } else if (document.getElementById('portal-phone')?.value.trim()) {
                    document.getElementById('portal-lookup-form')?.dispatchEvent(new Event('submit'));
                }
            };

            // Registration Submit Handler
            document.getElementById('grassroots-register-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const errBox = document.getElementById('reg-error-box');
                const btn = document.getElementById('gr-submit-btn');
                errBox?.classList.add('hidden');

                const wardVal = window.getSelectedWardValue ? window.getSelectedWardValue('gr-ward', 'gr-ward-other') : document.getElementById('gr-ward').value;
                const puVal = window.getSelectedPollingUnitValue ? window.getSelectedPollingUnitValue('gr-pu', 'gr-pu-other') : document.getElementById('gr-pu').value;

                if (!wardVal || !puVal) {
                    errBox.textContent = 'Please select both your official Ward and Polling Unit (or choose "Other" and type it).';
                    errBox.classList.remove('hidden');
                    return;
                }

                const rawPhone = document.getElementById('gr-phone').value.trim();
                const latVal = document.getElementById('gr-lat').value.trim();
                const lngVal = document.getElementById('gr-lng').value.trim();

                const payload = {
                    full_name: document.getElementById('gr-full-name').value.trim(),
                    phone: rawPhone,
                    email: document.getElementById('gr-email').value.trim() || null,
                    lga: document.getElementById('gr-lga').value.trim(),
                    ward: wardVal,
                    polling_unit: puVal,
                    community_name: document.getElementById('gr-community').value.trim(),
                    location_text: document.getElementById('gr-location').value.trim() || null,
                    latitude: latVal !== '' ? Number(latVal) : null,
                    longitude: lngVal !== '' ? Number(lngVal) : null,
                    role: document.getElementById('gr-role').value,
                    has_pvc: document.getElementById('gr-has-pvc').checked,
                    referral_code: document.getElementById('gr-ref-code').value.trim() || null,
                    assisted_by_recruiter: Boolean(assistedModeRecruiter),
                };

                btn.disabled = true;
                btn.textContent = '⏳ Saving Grassroots Record...';

                try {
                    const res = await fetch('/api/grassroots/register', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                        },
                        body: JSON.stringify(payload),
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) {
                        const firstErr = d.error || (d.errors ? Object.values(d.errors)[0]?.[0] : null) || 'Could not complete registration.';
                        errBox.textContent = firstErr;
                        errBox.classList.remove('hidden');
                        return;
                    }

                    const m = d.member;
                    m._rawPhone = rawPhone;
                    if (!assistedModeRecruiter) {
                        lastRegisteredMember = m;
                        try {
                            localStorage.setItem(MY_MEMBER_KEY, JSON.stringify({ phone: rawPhone, code: m.member_code }));
                        } catch {}
                    }

                    const shareTarget = assistedModeRecruiter || m;
                    const shares = buildShareUrls(shareTarget);

                    document.getElementById('succ-name').textContent = assistedModeRecruiter
                        ? `${m.full_name} added under ${assistedModeRecruiter.full_name}'s Team!`
                        : m.full_name;
                    document.getElementById('succ-meta').textContent = `📍 ${m.lga} LGA • ${m.ward} Ward • ${m.polling_unit} • Community: ${m.community_name}`;
                    document.getElementById('succ-code').textContent = m.member_code;
                    document.getElementById('succ-invite-url').value = shares.inviteUrl;
                    document.getElementById('succ-wa-btn').href = shares.waUrl;
                    document.getElementById('succ-sms-btn').href = shares.smsUrl;

                    lastSuccessCardMember = m;
                    successPhotoDataUrl = null;
                    if (window.AnyichuksAmbassadorCard) {
                        window.AnyichuksAmbassadorCard.render(
                            document.getElementById('ambassador-card-canvas'),
                            m,
                            null
                        );
                    }

                    document.getElementById('grassroots-register-form').classList.add('hidden');
                    document.getElementById('reg-success-card').classList.remove('hidden');
                    // Client-side Digital Ambassador ID Card photo picker, download & share helpers
            function bindCardPhotoPicker(inputId, mode) {
                const input = document.getElementById(inputId);
                if (!input) return;
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (!file || !String(file.type || '').startsWith('image/')) return;
                    const reader = new FileReader();
                    reader.onload = () => {
                        const dataUrl = String(reader.result || '');
                        if (mode === 'success') {
                            successPhotoDataUrl = dataUrl;
                            if (window.AnyichuksAmbassadorCard && lastSuccessCardMember) {
                                window.AnyichuksAmbassadorCard.render(
                                    document.getElementById('ambassador-card-canvas'),
                                    lastSuccessCardMember,
                                    successPhotoDataUrl
                                );
                            }
                        } else {
                            portalPhotoDataUrl = dataUrl;
                            if (window.AnyichuksAmbassadorCard && currentPortalMember) {
                                window.AnyichuksAmbassadorCard.render(
                                    document.getElementById('portal-card-canvas'),
                                    currentPortalMember,
                                    portalPhotoDataUrl
                                );
                            }
                        }
                    };
                    reader.readAsDataURL(file);
                });
            }
            bindCardPhotoPicker('succ-card-photo-input', 'success');
            bindCardPhotoPicker('portal-card-photo-input', 'portal');

            window.downloadAmbassadorCard = function (mode) {
                if (!window.AnyichuksAmbassadorCard) return;
                const canvas = document.getElementById(mode === 'portal' ? 'portal-card-canvas' : 'ambassador-card-canvas');
                const member = mode === 'portal' ? currentPortalMember : lastSuccessCardMember;
                if (canvas && member) {
                    window.AnyichuksAmbassadorCard.downloadPng(canvas, member.member_code);
                }
            };

            window.shareAmbassadorCard = function (mode) {
                if (!window.AnyichuksAmbassadorCard) return;
                const canvas = document.getElementById(mode === 'portal' ? 'portal-card-canvas' : 'ambassador-card-canvas');
                const member = mode === 'portal' ? currentPortalMember : lastSuccessCardMember;
                if (canvas && member) {
                    window.AnyichuksAmbassadorCard.shareCard(canvas, member);
                }
            };

            window.loadGrassrootsStats();
                } catch {
                    errBox.textContent = 'Network error — please check your internet connection and try again.';
                    errBox.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                    btn.textContent = '✅ Complete Grassroots Registration & Get My Invite Link';
                }
            });

            // My Recruiter Portal Lookup
            document.getElementById('portal-lookup-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const errEl = document.getElementById('portal-error');
                const btn = document.getElementById('portal-lookup-btn');
                errEl?.classList.add('hidden');

                const phone = document.getElementById('portal-phone').value.trim();
                const member_code = document.getElementById('portal-code').value.trim() || null;

                btn.disabled = true;
                btn.textContent = 'Searching...';

                try {
                    const res = await fetch('/api/grassroots/my-portal', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                        },
                        body: JSON.stringify({ phone, member_code }),
                    });
                    const d = await res.json();
                    if (!res.ok || !d.success) {
                        errEl.textContent = d.error || 'Member not found.';
                        errEl.classList.remove('hidden');
                        document.getElementById('portal-result')?.classList.add('hidden');
                        return;
                    }

                    const m = d.member;
                    currentPortalMember = m;
                    const shares = buildShareUrls(m);

                    document.getElementById('p-rank-badge').textContent = '🏅 ' + m.rank;
                    document.getElementById('p-code-badge').textContent = m.member_code;
                    document.getElementById('p-full-name').textContent = m.full_name;
                    document.getElementById('p-geo').textContent = `📍 ${m.lga} LGA • ${m.ward} Ward • ${m.polling_unit} • Community: ${m.community_name}`;
                    document.getElementById('p-recruits-count').textContent = m.recruits_count;
                    document.getElementById('p-invite-url').value = shares.inviteUrl;
                    document.getElementById('p-wa-btn').href = shares.waUrl;
                    document.getElementById('p-sms-btn').href = shares.smsUrl;

                    portalPhotoDataUrl = null;
                    if (window.AnyichuksAmbassadorCard) {
                        window.AnyichuksAmbassadorCard.render(
                            document.getElementById('portal-card-canvas'),
                            m,
                            null
                        );
                    }

                    const recruits = d.recruits || [];
                    document.getElementById('p-team-sub').textContent = `${recruits.length} direct recruit(s) logged`;
                    const listEl = document.getElementById('p-recruits-list');
                    if (!recruits.length) {
                        listEl.innerHTML = `<div class="md:col-span-2 text-center py-8 text-xs text-zinc-400">You haven't recruited anyone yet! Share your WhatsApp link above or click <strong class="text-sky-300">➕ Register Someone Under Me</strong> to build your team.</div>`;
                    } else {
                        listEl.innerHTML = recruits.map((r) => `
                            <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold text-white truncate">${esc(r.full_name)}</span>
                                    <span class="font-mono-num text-[10px] font-bold text-[#22E57A]">${esc(r.member_code)}</span>
                                </div>
                                <div class="text-[11px] text-zinc-300">📍 ${esc(r.lga)} • ${esc(r.ward)} Ward</div>
                                <div class="text-[11px] text-zinc-400">🗳️ ${esc(r.polling_unit)}</div>
                                <div class="text-[11px] text-amber-200">🏘️ Community: ${esc(r.community_name)}</div>
                                <div class="flex items-center justify-between text-[10px] text-zinc-500 pt-1">
                                    <span>${r.phone_masked ? '📞 ' + esc(r.phone_masked) : (r.channel === 'RECRUITER_ASSISTED' ? 'Registered by You' : 'Invited by Link')}</span>
                                    <span>${esc(r.registered_at || '')}</span>
                                </div>
                            </div>
                        `).join('');
                    }

                    document.getElementById('portal-result')?.classList.remove('hidden');
                } catch {
                    errEl.textContent = 'Network error. Please try again.';
                    errEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                    btn.textContent = '🔍 Open My Team';
                }
            });

            // Load Public Live Stats & Leaderboard
            window.loadGrassrootsStats = async function () {
                try {
                    const res = await fetch('/api/grassroots/stats', { headers: { Accept: 'application/json' } });
                    const d = await res.json();
                    if (!res.ok || !d.success) return;

                    const s = d.summary || {};
                    document.getElementById('stat-total-members').textContent = (s.total_members ?? 0).toLocaleString();
                    document.getElementById('stat-total-recruiters').textContent = (s.total_recruiters ?? 0).toLocaleString();
                    document.getElementById('stat-lgas').textContent = s.lgas_covered ?? 0;
                    document.getElementById('stat-wards').textContent = s.wards_covered ?? 0;
                    document.getElementById('stat-communities').textContent = s.communities_covered ?? 0;
                    document.getElementById('stat-pus').textContent = s.polling_units_covered ?? 0;

                    const top = d.top_recruiters || [];
                    const sideHtml = top.length
                        ? top.slice(0, 6).map((r, i) => `
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white truncate">#${i + 1} ${esc(r.full_name)}</div>
                                    <div class="text-[10px] text-zinc-400 truncate">${esc(r.lga)} • ${esc(r.community_name)}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] font-mono-num text-[11px] font-black shrink-0">${r.recruits_count}</span>
                            </div>
                        `).join('')
                        : `<div class="text-center py-6 text-xs text-zinc-400">Be the first recruiter on the Ebonyi leaderboard! Register and share your invite link.</div>`;

                    const sideEl = document.getElementById('sidebar-top-recruiters');
                    if (sideEl) sideEl.innerHTML = sideHtml;

                    const fullEl = document.getElementById('full-leaderboard-list');
                    if (fullEl) {
                        fullEl.innerHTML = top.length
                            ? top.map((r, i) => `
                                <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-white/[0.03] border ${i === 0 ? 'border-amber-400/50 bg-amber-500/10' : 'border-white/10'}">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-8 h-8 rounded-xl ${i === 0 ? 'bg-amber-400 text-black' : 'bg-white/10 text-white'} font-black text-xs flex items-center justify-center shrink-0">#${i + 1}</span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-extrabold text-white truncate">${esc(r.full_name)} <span class="font-mono-num text-[11px] text-emerald-300">(${esc(r.member_code)})</span></div>
                                            <div class="text-[11px] text-zinc-300 truncate">📍 ${esc(r.lga)} LGA • ${esc(r.ward)} Ward • 🏘️ ${esc(r.community_name)}</div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-lg font-black font-mono-num text-[#22E57A]">${r.recruits_count}</div>
                                        <div class="text-[10px] font-bold text-amber-300">${esc(r.rank)}</div>
                                    </div>
                                </div>
                            `).join('')
                            : `<div class="text-center py-8 text-xs text-zinc-400">No recruiters yet — register now and invite your Polling Unit!</div>`;
                    }

                    const lgaEl = document.getElementById('lga-breakdown-list');
                    const lgaList = d.lga_breakdown || [];
                    if (lgaEl) {
                        const maxVal = Math.max(1, ...lgaList.map((x) => x.total));
                        lgaEl.innerHTML = lgaList.length
                            ? lgaList.map((row) => {
                                const pct = Math.max(6, Math.round((row.total / maxVal) * 100));
                                return `<div class="space-y-1">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-white">${esc(row.lga)}</span>
                                        <span class="font-mono-num font-black text-[#22E57A]">${row.total}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-white/10 overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-[#22E57A] to-emerald-400" style="width:${pct}%"></div>
                                    </div>
                                </div>`;
                            }).join('')
                            : `<div class="text-center py-8 text-xs text-zinc-400">LGA breakdown will populate live as members register across Ebonyi's 13 LGAs.</div>`;
                    }
                } catch {}
            };

            // Pre-fill My Portal phone if they previously registered on this device
            try {
                const savedMe = JSON.parse(localStorage.getItem(MY_MEMBER_KEY) || 'null');
                if (savedMe && savedMe.phone) {
                    document.getElementById('portal-phone').value = savedMe.phone;
                    if (savedMe.code) document.getElementById('portal-code').value = savedMe.code;
                }
            } catch {}

            // Client-side Digital Ambassador ID Card photo picker, download & share helpers
            function bindCardPhotoPicker(inputId, mode) {
                const input = document.getElementById(inputId);
                if (!input) return;
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (!file || !String(file.type || '').startsWith('image/')) return;
                    const reader = new FileReader();
                    reader.onload = () => {
                        const dataUrl = String(reader.result || '');
                        if (mode === 'success') {
                            successPhotoDataUrl = dataUrl;
                            if (window.AnyichuksAmbassadorCard && lastSuccessCardMember) {
                                window.AnyichuksAmbassadorCard.render(
                                    document.getElementById('ambassador-card-canvas'),
                                    lastSuccessCardMember,
                                    successPhotoDataUrl
                                );
                            }
                        } else {
                            portalPhotoDataUrl = dataUrl;
                            if (window.AnyichuksAmbassadorCard && currentPortalMember) {
                                window.AnyichuksAmbassadorCard.render(
                                    document.getElementById('portal-card-canvas'),
                                    currentPortalMember,
                                    portalPhotoDataUrl
                                );
                            }
                        }
                    };
                    reader.readAsDataURL(file);
                });
            }
            bindCardPhotoPicker('succ-card-photo-input', 'success');
            bindCardPhotoPicker('portal-card-photo-input', 'portal');

            window.downloadAmbassadorCard = function (mode) {
                if (!window.AnyichuksAmbassadorCard) return;
                const canvas = document.getElementById(mode === 'portal' ? 'portal-card-canvas' : 'ambassador-card-canvas');
                const member = mode === 'portal' ? currentPortalMember : lastSuccessCardMember;
                if (canvas && member) {
                    window.AnyichuksAmbassadorCard.downloadPng(canvas, member.member_code);
                }
            };

            window.shareAmbassadorCard = function (mode) {
                if (!window.AnyichuksAmbassadorCard) return;
                const canvas = document.getElementById(mode === 'portal' ? 'portal-card-canvas' : 'ambassador-card-canvas');
                const member = mode === 'portal' ? currentPortalMember : lastSuccessCardMember;
                if (canvas && member) {
                    window.AnyichuksAmbassadorCard.shareCard(canvas, member);
                }
            };

            window.loadGrassrootsStats();
        })();
    </script>
</body>
</html>
