<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#050B08">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Anyichuks Agent">
    <meta name="robots" content="noindex, nofollow">
    <title>Field Agent Portal — Igboke (Ohanivo) &amp; Anyichuks (Ebonyi 2027)</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="manifest" href="/agent-manifest.json">
    <link rel="stylesheet" href="{{ asset('css/agent-lite.css') }}?v=1">
</head>
<body>
    <div class="ag-bg-glow"></div>
    <div class="ag-page">
        <!-- Top Agent Identity Bar -->
        <header class="ag-header">
            <div class="ag-wrap ag-between">
                <div class="ag-min-0">
                    <div class="ag-wrap-row" style="gap:6px;">
                        <span class="ag-dot ag-dot-green"></span>
                        <span style="font-size:14px;font-weight:800;color:#fff;" class="ag-truncate">{{ $agent->name }}</span>
                        <span class="ag-pill ag-pill-green ag-mono">{{ $agent->agent_code }}</span>
                    </div>
                    <div class="ag-sub ag-truncate">
                        {{ $agent->role_title }}
                        @if($agent->assigned_lga)
                            • {{ $agent->assigned_lga }}@if($agent->assigned_ward) / {{ $agent->assigned_ward }}@endif
                        @endif
                    </div>
                </div>
                <form method="POST" action="/agent-logout" style="flex-shrink:0;">
                    @csrf
                    <button type="submit" class="ag-btn-danger">Log Out</button>
                </form>
            </div>
        </header>

        <main class="ag-main">
            <div class="ag-wrap ag-stack">

                <!-- LIVE NETWORK + OFFLINE OUTBOX STATUS BAR -->
                <div id="net-status-bar" class="ag-net-bar ag-net-online">
                    <div class="ag-wrap-row" style="gap:8px;">
                        <span id="net-dot" class="ag-dot ag-dot-green"></span>
                        <span id="net-label">Online • Village 2G &amp; Offline Mode Ready</span>
                    </div>
                    <div class="ag-wrap-row" style="gap:6px;">
                        <span id="offline-pack-pill" class="ag-pill ag-pill-green" style="font-size:9px;">Offline Ready</span>
                        <button type="button" id="outbox-sync-btn" onclick="window.syncOfflineOutbox(true)"
                            class="hidden ag-btn ag-btn-amber" style="padding:5px 10px;font-size:11px;border-radius:10px;">
                            ↻ Sync <span id="outbox-count">0</span> Queued
                        </button>
                    </div>
                </div>

                <!-- LIVE SHIFT & SAFETY GPS TRACKING CARD (CONSENT-BASED, ONLINE & OFFLINE) -->
                <section id="shift-safety-card" class="ag-card ag-card-emerald ag-stack-sm">
                    <div class="ag-between" style="flex-wrap:wrap;gap:8px;">
                        <div>
                            <div class="ag-kicker">Election Shift &amp; Safety GPS Tracking</div>
                            <div id="shift-status-text" style="font-size:13px;font-weight:800;color:#fff;margin-top:2px;">
                                {{ $agent->is_on_shift ? '🟢 ON SHIFT — Safety GPS Active' : '⚪ Off Shift — Tap Clock In at Polling Unit' }}
                            </div>
                        </div>
                        <div class="ag-wrap-row" style="gap:6px;">
                            <span id="gps-battery-pill" class="ag-pill ag-pill-green ag-mono" style="font-size:10px;">🔋 --%</span>
                            <span id="gps-ping-pill" class="ag-pill ag-pill-amber ag-mono" style="font-size:10px;">📍 Standby</span>
                        </div>
                    </div>

                    <div id="shift-consent-note" style="font-size:11px;color:#A1A1AA;line-height:1.45;">
                        By clocking in, you consent to sharing live GPS &amp; battery status with your Situation Room during your shift for safety check-ins &amp; emergency dispatch. Offline coordinates save locally and auto-sync when signal returns.
                    </div>

                    <div class="ag-grid-2" style="gap:8px;">
                        <button type="button" id="shift-toggle-btn" onclick="window.toggleAgentShift()"
                            class="ag-btn {{ $agent->is_on_shift ? 'ag-btn-amber' : 'ag-btn-primary' }}" style="padding:11px 14px;">
                            {{ $agent->is_on_shift ? '⏹ Clock Out (End Shift)' : '▶ Clock In & Start GPS' }}
                        </button>
                        <button type="button" id="safe-checkin-btn" onclick="window.sendSafetyCheckIn()"
                            class="ag-btn ag-btn-ghost" style="padding:11px 14px;color:#22E57A;border-color:rgba(34,229,122,0.35);">
                            ✓ I'm Safe Check-In
                        </button>
                    </div>

                    <div class="ag-grid-2" style="gap:8px;">
                        <button type="button" id="panic-sos-btn" onclick="window.triggerAgentPanicSos()"
                            class="ag-btn" style="background:#E11D48;color:#fff;padding:11px 14px;box-shadow:0 8px 24px rgba(225,29,72,0.35);">
                            🚨 PANIC SOS (Send Live GPS)
                        </button>
                        <button type="button" onclick="window.sendOfflineSmsGps()"
                            class="ag-btn ag-btn-sms" style="padding:11px 14px;">
                            📲 Offline SMS GPS Location
                        </button>
                    </div>

                    <!-- Secondary 2G Walkie-Talkie Voice Note (Ultra-Low Data Alternative) -->
                    <div>
                        <button type="button" id="agent-walkie-btn" onclick="window.agentToggleWalkieClip()"
                            class="ag-btn" style="width:100%;background:rgba(245,158,11,0.18);border:1px solid rgba(251,191,36,0.45);color:#FDE68A;padding:11px 14px;font-weight:800;">
                            📻 Send 2G Voice Clip to Command Centre
                        </button>
                    </div>

                    <!-- War Room Instant SOS Reply Banner (Flashes immediately when Command Centre replies!) -->
                    <div id="agent-sos-reply-box" class="hidden" style="padding:12px;border-radius:16px;background:rgba(6,55,34,0.92);border:2px solid #22E57A;box-shadow:0 12px 30px rgba(0,0,0,0.5);">
                        <div class="ag-between" style="gap:8px;">
                            <span style="font-size:10px;font-weight:900;letter-spacing:0.1em;color:#22E57A;text-transform:uppercase;">⚡ COMMAND CENTRE REPLY</span>
                            <span id="agent-sos-reply-time" style="font-size:10px;color:#A7F3D0;"></span>
                        </div>
                        <div id="agent-sos-reply-text" style="font-size:13px;font-weight:800;color:#fff;margin-top:4px;line-height:1.4;"></div>
                        <div id="agent-sos-reply-audio-wrap" style="margin-top:6px;"></div>
                        <div class="ag-wrap-row" style="gap:6px;margin-top:10px;">
                            <button type="button" onclick="window.agentAckSosReply(false)" class="ag-btn ag-btn-primary" style="padding:8px 12px;font-size:11px;">✓ Message Received</button>
                            <button type="button" onclick="window.agentAckSosReply(true)" class="ag-btn ag-btn-ghost" style="padding:8px 12px;font-size:11px;color:#22E57A;border-color:rgba(34,229,122,0.4);">✓ I'm Safe Now</button>
                        </div>
                        <div style="display:flex;gap:6px;margin-top:8px;">
                            <input type="text" id="agent-quick-reply-input" maxlength="400" placeholder="Type quick reply to Command Centre..." class="ag-input" style="padding:8px 10px;font-size:12px;">
                            <button type="button" onclick="window.agentSendTextReply()" class="ag-btn ag-btn-primary" style="padding:8px 12px;font-size:11px;white-space:nowrap;">Send</button>
                        </div>
                    </div>

                    <div class="ag-between" style="flex-wrap:wrap;gap:6px;padding-top:6px;border-top:1px solid rgba(255,255,255,0.08);font-size:11px;color:#A1A1AA;">
                        <span>Need screen-off background tracking on Android?</span>
                        <a href="/download/agent-apk" style="color:#22E57A;font-weight:800;">⬇ Download Android Agent APK</a>
                    </div>
                </section>

                <!-- 1. ELECTION RACE SWITCHER (IGBOKE vs ANYICHUKS) -->
                <section class="ag-card ag-stack-sm">
                    <div class="ag-between">
                        <span class="ag-kicker">Step 1 • Choose Election to Report For</span>
                        <span style="font-size:10px;font-weight:700;color:#A1A1AA;">Private • Works Offline</span>
                    </div>

                    <div class="ag-grid-2">
                        @if($canOhanivo)
                        <button type="button" id="race-btn-OHANIVO_REPS" onclick="window.selectRace('OHANIVO_REPS')" class="ag-race-btn">
                            <div class="ag-between">
                                <span class="ag-kicker ag-kicker-amber" style="font-size:10px;">Jan 16 • Ohanivo Federal</span>
                                <span id="race-badge-OHANIVO_REPS" class="hidden ag-pill ag-pill-solid">ACTIVE</span>
                            </div>
                            <div style="font-size:15px;font-weight:800;color:#fff;margin-top:4px;">Engr. Felix Ogbonnaya Igboke</div>
                            <div class="ag-sub">Ohaozara • Onicha • Ivo (34 Wards • 511 PUs)</div>
                        </button>
                        @endif

                        @if($canEbonyiGov)
                        <button type="button" id="race-btn-EBONYI_GOV" onclick="window.selectRace('EBONYI_GOV')" class="ag-race-btn">
                            <div class="ag-between">
                                <span class="ag-kicker" style="font-size:10px;">2027 • Ebonyi Governorship</span>
                                <span id="race-badge-EBONYI_GOV" class="hidden ag-pill ag-pill-solid">ACTIVE</span>
                            </div>
                            <div style="font-size:15px;font-weight:800;color:#fff;margin-top:4px;">Dr. Ifeanyi Chukwuma Odii</div>
                            <div class="ag-sub">All 13 LGAs • 171 Wards • 2,946 PUs (Anyichuks)</div>
                        </button>
                        @endif
                    </div>
                </section>

                <!-- 2. ACTION NAVIGATION TABS -->
                <nav class="ag-tabs">
                    <button type="button" id="tab-btn-ec8a" onclick="window.selectTab('ec8a')" class="ag-tab-btn">📄 Form EC8A</button>
                    <button type="button" id="tab-btn-media" onclick="window.selectTab('media')" class="ag-tab-btn">🎥 Videos, Photos &amp; Files</button>
                    <button type="button" id="tab-btn-report" onclick="window.selectTab('report')" class="ag-tab-btn">🚨 Field / SOS</button>
                    <button type="button" id="tab-btn-history" onclick="window.selectTab('history')" class="ag-tab-btn">✅ My Uploads <span id="tab-queued-badge" class="hidden ag-mono"></span></button>
                </nav>

                <!-- GLOBAL ALERT BANNER -->
                <div id="portal-alert" class="hidden ag-alert"></div>

                <!-- ================================================================ -->
                <!-- TAB 1: UPLOAD FORM EC8A RESULT SHEET (WORKS OFFLINE + 2G LITE)   -->
                <!-- ================================================================ -->
                <section id="panel-ec8a" class="ag-card ag-card-emerald ag-stack">
                    <div>
                        <div class="ag-kicker" id="ec8a-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                        <h2 class="ag-title" style="margin-top:3px;">Upload Signed Form EC8A Result Sheet</h2>
                        <p class="ag-sub">Photos auto-compress to ~120 KB for rural 2G. If there is ZERO network, it saves safely on your phone and auto-sends once you get signal.</p>
                    </div>

                    <form id="ec8a-form" class="ag-stack-sm">
                        <div class="ag-grid-2">
                            <div>
                                <label class="ag-label">LGA *</label>
                                <select id="ec8a-lga" required class="ag-select"></select>
                            </div>
                            <div>
                                <label class="ag-label">Official Ward *</label>
                                <select id="ec8a-ward" required class="ag-select"></select>
                                <input type="text" id="ec8a-ward-other" maxlength="120" placeholder="Enter Ward name" class="hidden ag-input" style="margin-top:6px;">
                            </div>
                        </div>

                        <div>
                            <label class="ag-label">Official Polling Unit *</label>
                            <select id="ec8a-pu" required class="ag-select"></select>
                            <input type="text" id="ec8a-pu-other" maxlength="160" placeholder="Enter Polling Unit name / code" class="hidden ag-input" style="margin-top:6px;">
                        </div>

                        <div class="ag-grid-4">
                            <div>
                                <label class="ag-label">PDP Votes *</label>
                                <input type="number" id="ec8a-pdp" required min="0" max="50000" value="0" class="ag-input ag-input-num ag-input-pdp">
                            </div>
                            <div>
                                <label class="ag-label ag-label-sky">APC Votes *</label>
                                <input type="number" id="ec8a-apc" required min="0" max="50000" value="0" class="ag-input ag-input-num">
                            </div>
                            <div>
                                <label class="ag-label ag-label-amber" id="ec8a-third-label">NDC Votes *</label>
                                <input type="number" id="ec8a-third" required min="0" max="50000" value="0" class="ag-input ag-input-num ag-input-third">
                            </div>
                            <div>
                                <label class="ag-label ag-label-muted">Others</label>
                                <input type="number" id="ec8a-other" min="0" max="50000" value="0" class="ag-input ag-input-num">
                            </div>
                        </div>

                        <div>
                            <label class="ag-label ag-label-muted">Total Accredited Voters (Optional)</label>
                            <input type="number" id="ec8a-accredited" min="0" max="100000" placeholder="e.g. 420" class="ag-input ag-input-num">
                        </div>

                        <div class="ag-drop ag-stack-xs">
                            <label class="ag-label" style="margin-bottom:4px;">📷 Snap Camera or Select Signed Form EC8A Photo *</label>
                            <input type="file" id="ec8a-photo" accept="image/*" required style="width:100%;font-size:12px;color:#D4D4D8;">
                            <div id="ec8a-size-note" class="ag-sub">Auto-shrinks to ultra-lite ~120 KB JPEG for fast 2G upload.</div>
                            <img id="ec8a-preview" src="" alt="Form EC8A Preview" class="hidden ag-preview-img">
                        </div>

                        <textarea id="ec8a-notes" rows="2" maxlength="600" placeholder="Optional remarks (e.g. Peaceful counting, all party agents signed)" class="ag-textarea"></textarea>

                        <button type="submit" id="ec8a-submit" class="ag-btn ag-btn-primary ag-btn-full">
                            Submit Form EC8A to War Room &rarr;
                        </button>

                        <button type="button" onclick="window.openOfflineSmsEc8a()" class="ag-btn ag-btn-sms">
                            📲 No Internet Data? Send Vote Numbers via Offline SMS
                        </button>
                    </form>
                </section>

                <!-- ================================================================ -->
                <!-- TAB 2: UPLOAD FIELD VIDEOS & PHOTOS (PRIVATE TO WAR ROOM)        -->
                <!-- ================================================================ -->
                <section id="panel-media" class="hidden ag-card ag-card-emerald ag-stack">
                    <div>
                        <div class="ag-kicker" id="media-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                        <h2 class="ag-title" style="margin-top:3px;">Upload Videos, Photos &amp; Files (Works 100% Offline!)</h2>
                        <p class="ag-sub">Videos (up to 60 MB), photos (auto-compressed), and documents/audio (PDF, Word, Excel, CSV, TXT, MP3/M4A up to 20 MB). No network? Everything saves safely on your phone and auto-uploads to Agent Videos &amp; Updates the moment signal returns!</p>
                    </div>

                    <form id="media-form" class="ag-stack-sm">
                        <div class="ag-grid-2">
                            <div>
                                <label class="ag-label">LGA *</label>
                                <select id="media-lga" required class="ag-select"></select>
                            </div>
                            <div>
                                <label class="ag-label">Official Ward *</label>
                                <select id="media-ward" required class="ag-select"></select>
                                <input type="text" id="media-ward-other" maxlength="120" placeholder="Enter Ward name" class="hidden ag-input" style="margin-top:6px;">
                            </div>
                        </div>

                        <div class="ag-grid-2">
                            <div>
                                <label class="ag-label">Polling Unit (Optional)</label>
                                <select id="media-pu" class="ag-select"></select>
                                <input type="text" id="media-pu-other" maxlength="160" placeholder="Enter Polling Unit name" class="hidden ag-input" style="margin-top:6px;">
                            </div>
                            <div>
                                <label class="ag-label">Category *</label>
                                <select id="media-category" required class="ag-select">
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
                            <label class="ag-label">Short Headline / Caption *</label>
                            <input type="text" id="media-title" required maxlength="160" placeholder="e.g. Result announcement at Central School PU 004" class="ag-input">
                        </div>

                        <div class="ag-drop ag-stack-xs">
                            <label class="ag-label" style="margin-bottom:4px;">🎥 Choose Video, Photo or File (MP4/MOV/3GP, JPG/PNG, PDF/Word/Excel/Audio) *</label>
                            <input type="file" id="media-file" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm,video/3gpp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,.mp3,.m4a,.ogg,.wav" required style="width:100%;font-size:12px;color:#D4D4D8;">
                            <div id="media-progress-wrap" class="hidden ag-stack-xs">
                                <div class="ag-between" style="font-size:11px;font-weight:800;color:#22E57A;">
                                    <span id="media-progress-label">Uploading chunks...</span>
                                    <span id="media-progress-pct" class="ag-mono">0%</span>
                                </div>
                                <div class="ag-progress-track">
                                    <div id="media-progress-bar" class="ag-progress-fill" style="width:0%"></div>
                                </div>
                            </div>
                            <img id="media-img-prev" src="" alt="Preview" class="hidden ag-preview-img">
                            <video id="media-vid-prev" controls playsinline class="hidden ag-preview-vid"></video>
                            <div id="media-doc-prev" class="hidden" style="padding:10px 12px;border-radius:12px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.16);font-size:12px;font-weight:700;color:#E4E4E7;"></div>
                        </div>

                        <textarea id="media-notes" rows="2" maxlength="1800" placeholder="Extra details for the Situation Room (optional)" class="ag-textarea"></textarea>

                        <button type="submit" id="media-submit" class="ag-btn ag-btn-primary ag-btn-full">
                            Save &amp; Upload Video / Photo / File &rarr;
                        </button>
                    </form>
                </section>

                <!-- ================================================================ -->
                <!-- TAB 3: SUBMIT FIELD / SOS SITUATION REPORT (WORKS OFFLINE!)      -->
                <!-- ================================================================ -->
                <section id="panel-report" class="hidden ag-card ag-card-amber ag-stack">
                    <div>
                        <div class="ag-kicker ag-kicker-amber" id="report-race-banner">OHANIVO ELECTION • ENGR. FELIX IGBOKE</div>
                        <h2 class="ag-title" style="margin-top:3px;">Send Field Situation / Urgent SOS Report</h2>
                        <p class="ag-sub">Works offline too! Saves to your phone if signal drops and auto-delivers to the War Room as soon as network returns.</p>
                    </div>

                    <div class="ag-wrap-row">
                        @foreach(['Peaceful Accreditation & Voting', 'INEC Materials Delayed', 'BVAS Machine Failure', 'Security / Thuggery Alert', 'Ballot Box Interference', 'Vote Buying Spotted'] as $chip)
                            <button type="button" onclick="document.getElementById('rep-title').value = @js($chip)" class="ag-chip">{{ $chip }}</button>
                        @endforeach
                    </div>

                    <form id="report-form" class="ag-stack-sm">
                        <div class="ag-grid-2">
                            <div>
                                <label class="ag-label ag-label-amber">Report Priority *</label>
                                <select id="rep-severity" required class="ag-select">
                                    <option value="NORMAL">Normal Field Update</option>
                                    <option value="HIGH">High Priority Issue</option>
                                    <option value="CRITICAL">🚨 CRITICAL SOS (Immediate Dispatch)</option>
                                </select>
                            </div>
                            <div>
                                <label class="ag-label ag-label-amber">LGA *</label>
                                <select id="rep-lga" required class="ag-select"></select>
                            </div>
                        </div>

                        <div class="ag-grid-2">
                            <div>
                                <label class="ag-label ag-label-amber">Official Ward</label>
                                <select id="rep-ward" class="ag-select"></select>
                                <input type="text" id="rep-ward-other" maxlength="120" placeholder="Enter Ward name" class="hidden ag-input" style="margin-top:6px;">
                            </div>
                            <div>
                                <label class="ag-label ag-label-amber">Polling Unit</label>
                                <select id="rep-pu" class="ag-select"></select>
                                <input type="text" id="rep-pu-other" maxlength="160" placeholder="Enter Polling Unit name" class="hidden ag-input" style="margin-top:6px;">
                            </div>
                        </div>

                        <div>
                            <label class="ag-label ag-label-amber">Report Title *</label>
                            <input type="text" id="rep-title" required maxlength="160" placeholder="What is happening at your polling unit?" class="ag-input">
                        </div>

                        <div>
                            <label class="ag-label ag-label-amber">Full Details *</label>
                            <textarea id="rep-notes" rows="3" required maxlength="2000" placeholder="Describe clearly what happened, time, and what support is needed..." class="ag-textarea"></textarea>
                        </div>

                        <div class="ag-drop ag-stack-xs" style="border-color:rgba(255,255,255,0.16);">
                            <label class="ag-label ag-label-muted" style="margin-bottom:4px;">📎 Optional Photo, Video, Document or Audio Evidence</label>
                            <input type="file" id="rep-file" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm,video/3gpp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,.mp3,.m4a,.ogg,.wav" style="width:100%;font-size:12px;color:#D4D4D8;">
                        </div>

                        <button type="submit" id="rep-submit" class="ag-btn ag-btn-amber ag-btn-full">
                            Send Report to War Room &rarr;
                        </button>

                        <button type="button" onclick="window.openOfflineSmsReport()" class="ag-btn ag-btn-sms">
                            📲 No Internet Data? Send Urgent Report via Offline SMS
                        </button>
                    </form>
                </section>

                <!-- ================================================================ -->
                <!-- TAB 4: MY SUBMISSIONS + OFFLINE OUTBOX QUEUE                     -->
                <!-- ================================================================ -->
                <section id="panel-history" class="hidden ag-card ag-stack">
                    <div class="ag-between">
                        <div>
                            <h2 class="ag-title">My Submitted Receipts &amp; Offline Outbox</h2>
                            <p class="ag-sub">Only your own uploads appear here. Queued offline items auto-upload as soon as signal returns.</p>
                        </div>
                        <button type="button" onclick="window.syncOfflineOutbox(true); window.loadMySubmissions();" class="ag-btn ag-btn-ghost" style="padding:7px 12px;font-size:12px;color:#22E57A;">
                            ↻ Refresh &amp; Sync
                        </button>
                    </div>

                    <div id="outbox-section" class="hidden ag-stack-xs">
                        <div class="ag-between">
                            <h3 class="ag-kicker ag-kicker-amber" style="margin:0;">⏳ Saved Offline on This Phone (Auto-Syncing)</h3>
                            <button type="button" onclick="window.syncOfflineOutbox(true)" class="ag-btn ag-btn-amber" style="padding:4px 10px;font-size:11px;border-radius:8px;">Send All Now</button>
                        </div>
                        <div id="my-outbox-list" class="ag-stack-xs"></div>
                    </div>

                    <div class="ag-stack-xs">
                        <h3 class="ag-kicker" style="margin:0;">Delivered Form EC8A Result Sheets</h3>
                        <div id="my-ec8a-list" class="ag-stack-xs" style="font-size:12px;color:#A1A1AA;">Loading...</div>
                    </div>

                    <div class="ag-divider ag-stack-xs">
                        <h3 class="ag-kicker ag-kicker-amber" style="margin:0;">Delivered Field Videos, Photos &amp; Reports</h3>
                        <div id="my-reports-list" class="ag-stack-xs" style="font-size:12px;color:#A1A1AA;">Loading...</div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/ebonyi-wards.js') }}?v=6"></script>
    <script>
        (function () {
            let CSRF = '{{ csrf_token() }}';
            const AGENT_CODE = @json($agent->agent_code);
            const ALL_LGAS = @json($allLgas);
            const OHANIVO_LGAS = @json($ohanivoLgas);
            const AGENT_DEFAULTS = {
                lga: @json($agent->assigned_lga ?? ''),
                ward: @json($agent->assigned_ward ?? ''),
                pu: @json($agent->assigned_polling_unit ?? ''),
            };

            let activeRace = @json($defaultRace);
            let activeTab = 'ec8a';
            let isSyncingOutbox = false;
            let isOnShift = @json((bool) $agent->is_on_shift);
            let lastLat = @json($agent->last_lat);
            let lastLng = @json($agent->last_lng);
            let lastAcc = null;
            let lastBat = null;
            let isCharging = false;
            let lastPingSentAt = 0;
            let lastPingLat = null;
            let lastPingLng = null;
            let gpsWatchId = null;
            const GPS_QUEUE_KEY = 'anyichuks_gps_queue_v1';

            // Register Offline-First Service Worker (caches portal + all 2,946 PUs locally!)
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/agent-sw.js?v=4', { scope: '/' }).then(() => {
                    const p = document.getElementById('offline-pack-pill');
                    if (p) p.textContent = '✓ Offline Pack (2,946 PUs)';
                }).catch(() => {});
                navigator.serviceWorker.addEventListener('message', (event) => {
                    if (event.data && event.data.type === 'TRIGGER_OUTBOX_SYNC' && navigator.onLine) {
                        window.syncOfflineOutbox(false);
                    }
                });
            }

            async function requestBackgroundOutboxSync() {
                try {
                    if ('serviceWorker' in navigator && 'SyncManager' in window) {
                        const reg = await navigator.serviceWorker.ready;
                        await reg.sync.register('anyichuks-outbox-sync');
                    }
                } catch {}
            }

            function formatBytes(bytes) {
                const n = Number(bytes || 0);
                if (n < 1024) return n + ' B';
                if (n < 1024 * 1024) return Math.round(n / 1024) + ' KB';
                return (n / (1024 * 1024)).toFixed(1) + ' MB';
            }

            function detectMediaKind(file) {
                if (!file) return 'file';
                const t = String(file.type || '').toLowerCase();
                if (t.startsWith('image/')) return 'image';
                if (t.startsWith('video/')) return 'video';
                const name = String(file.name || '').toLowerCase();
                if (/\.(jpe?g|png|webp)$/.test(name)) return 'image';
                if (/\.(mp4|mov|webm|m4v|3gp)$/.test(name)) return 'video';
                return 'file';
            }

            // =================================================================
            // INDEXEDDB OFFLINE OUTBOX (ZERO-NETWORK SAFE QUEUE)
            // =================================================================
            const IDB_NAME = 'anyichuks_agent_outbox_v1';
            const IDB_STORE = 'outbox';

            function openOutboxDb() {
                return new Promise((resolve, reject) => {
                    if (!('indexedDB' in window)) { reject(new Error('IndexedDB unavailable')); return; }
                    const req = indexedDB.open(IDB_NAME, 1);
                    req.onupgradeneeded = () => {
                        const db = req.result;
                        if (!db.objectStoreNames.contains(IDB_STORE)) {
                            db.createObjectStore(IDB_STORE, { keyPath: 'id' });
                        }
                    };
                    req.onsuccess = () => resolve(req.result);
                    req.onerror = () => reject(req.error);
                });
            }

            async function outboxPut(item) {
                const db = await openOutboxDb();
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(IDB_STORE, 'readwrite');
                    tx.objectStore(IDB_STORE).put(item);
                    tx.oncomplete = () => { db.close(); resolve(); };
                    tx.onerror = () => { db.close(); reject(tx.error); };
                });
            }

            async function outboxGetAll() {
                try {
                    const db = await openOutboxDb();
                    return await new Promise((resolve, reject) => {
                        const tx = db.transaction(IDB_STORE, 'readonly');
                        const req = tx.objectStore(IDB_STORE).getAll();
                        req.onsuccess = () => { db.close(); resolve(req.result || []); };
                        req.onerror = () => { db.close(); reject(req.error); };
                    });
                } catch {
                    return [];
                }
            }

            async function outboxDelete(id) {
                const db = await openOutboxDb();
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(IDB_STORE, 'readwrite');
                    tx.objectStore(IDB_STORE).delete(id);
                    tx.oncomplete = () => { db.close(); resolve(); };
                    tx.onerror = () => { db.close(); reject(tx.error); };
                });
            }

            function genSubId(prefix) {
                return prefix + '_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 9);
            }

            function esc(s) {
                return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            function showAlert(msg, tone = 'ok') {
                const el = document.getElementById('portal-alert');
                el.className = tone === 'ok'
                    ? 'ag-alert ag-alert-ok'
                    : (tone === 'warn' ? 'ag-alert ag-alert-warn' : 'ag-alert ag-alert-err');
                el.textContent = (tone === 'ok' ? '✓ ' : (tone === 'warn' ? '⏳ ' : '⚠ ')) + msg;
                el.classList.remove('hidden');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function updateNetworkUi() {
                const bar = document.getElementById('net-status-bar');
                const dot = document.getElementById('net-dot');
                const lbl = document.getElementById('net-label');
                if (!bar || !dot || !lbl) return;

                if (!navigator.onLine) {
                    bar.className = 'ag-net-bar ag-net-offline';
                    dot.className = 'ag-dot ag-dot-red';
                    lbl.textContent = 'Offline (Zero Signal) — Forms Save Safely to Phone Outbox';
                    return;
                }
                const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
                const eff = conn && conn.effectiveType ? String(conn.effectiveType) : '';
                if (eff === 'slow-2g' || eff === '2g') {
                    bar.className = 'ag-net-bar ag-net-weak';
                    dot.className = 'ag-dot ag-dot-amber';
                    lbl.textContent = 'Weak 2G Signal — Ultra-Lite ~120 KB Upload Mode Active';
                } else {
                    bar.className = 'ag-net-bar ag-net-online';
                    dot.className = 'ag-dot ag-dot-green';
                    lbl.textContent = 'Online • Ultra-Lite 2G & Offline Mode Ready';
                }
            }

            async function refreshOutboxBadges() {
                const items = await outboxGetAll();
                const cnt = items.length;
                const syncBtn = document.getElementById('outbox-sync-btn');
                const cntEl = document.getElementById('outbox-count');
                const tabBadge = document.getElementById('tab-queued-badge');
                if (cntEl) cntEl.textContent = String(cnt);
                if (syncBtn) syncBtn.classList.toggle('hidden', cnt === 0);
                if (tabBadge) {
                    tabBadge.textContent = cnt > 0 ? `(${cnt})` : '';
                    tabBadge.classList.toggle('hidden', cnt === 0);
                }

                const sec = document.getElementById('outbox-section');
                const listEl = document.getElementById('my-outbox-list');
                if (sec && listEl) {
                    sec.classList.toggle('hidden', cnt === 0);
                    listEl.innerHTML = items.map((it) => {
                        const raceLbl = it.race === 'OHANIVO_REPS' ? 'IGBOKE • OHANIVO' : 'ANYICHUKS • GOV';
                        let kindLbl = '🚨 Field / SOS Report';
                        if (it.kind === 'EC8A') {
                            kindLbl = '📄 Form EC8A';
                        } else if (it.kind === 'MEDIA') {
                            kindLbl = it.mediaKind === 'video' ? '🎥 Video' : (it.mediaKind === 'image' ? '📸 Photo' : '📁 File / Doc');
                        }
                        const sizeTxt = it.fileSize ? ` • ${formatBytes(it.fileSize)}` : '';
                        const totalChunks = Number(it.totalChunks || 0);
                        const doneChunks = Number(it.nextChunkIndex || 0);
                        const pct = it.mediaPath
                            ? 98
                            : (totalChunks > 0 ? Math.min(97, Math.round((doneChunks / totalChunks) * 100)) : 0);
                        const progressMeta = (it.kind === 'MEDIA' || (it.kind === 'REPORT' && it.fileBlob)) && totalChunks > 0
                            ? `<div style="margin-top:4px;">
                                <div class="ag-between" style="font-size:10px;color:#FCD34D;font-weight:700;">
                                    <span id="outbox-meta-${esc(it.id)}">${it.mediaPath ? 'File uploaded — sending report details...' : (doneChunks > 0 ? `Resuming chunk ${doneChunks}/${totalChunks} (${pct}%)` : `Queued (${totalChunks} chunk${totalChunks === 1 ? '' : 's'})${sizeTxt}`)}</span>
                                    <span id="outbox-pct-${esc(it.id)}" class="ag-mono">${pct}%</span>
                                </div>
                                <div class="ag-progress-track" style="margin-top:3px;"><div id="outbox-prog-${esc(it.id)}" class="ag-progress-fill" style="width:${pct}%"></div></div>
                               </div>`
                            : '';
                        const errHtml = it.permanentFailed
                            ? `<div style="font-size:10px;color:#FDA4AF;font-weight:800;">⚠ Needs attention (${esc(it.lastError || 'Rejected')}) — tap Send All Now to retry or ✕ Remove</div>`
                            : (it.lastError ? `<div style="font-size:10px;color:#FDA4AF;font-weight:700;">⚠ ${esc(it.lastError)}</div>` : '');
                        const summary = it.kind === 'EC8A'
                            ? `${esc(it.payload.lga)} • ${esc(it.payload.ward)} • ${esc(it.payload.polling_unit)} (PDP:${it.payload.pdp_votes}, APC:${it.payload.apc_votes})`
                            : `${esc(it.payload.title)} (${esc(it.payload.lga)})${sizeTxt}`;
                        return `<div class="ag-item ag-item-queued ag-stack-xs">
                            <div class="ag-between">
                                <span class="ag-pill ag-pill-amber">${kindLbl} • ${raceLbl}</span>
                                <button type="button" onclick="window.removeOutboxItem('${esc(it.id)}')" style="font-size:11px;font-weight:800;color:#FECDD3;">✕ Remove</button>
                            </div>
                            <div style="font-size:12px;font-weight:700;color:#fff;">${summary}</div>
                            ${progressMeta}
                            ${errHtml}
                            <div class="ag-sub">Saved ${esc(it.savedAtLabel || 'offline')} • Auto-syncs when network touches phone</div>
                        </div>`;
                    }).join('');
                }
            }

            window.removeOutboxItem = async function (id) {
                if (!confirm('Remove this unsent offline item from your phone?')) return;
                await outboxDelete(id);
                await refreshOutboxBadges();
            };

            async function refreshFreshCsrf() {
                try {
                    const res = await fetch('/api/agent/csrf-token', { headers: { Accept: 'application/json' } });
                    if (res.status === 401) { window.location.href = '/agent-login'; return false; }
                    if (res.ok) {
                        const d = await res.json().catch(() => ({}));
                        if (d.csrf_token) {
                            CSRF = d.csrf_token;
                            document.querySelectorAll('input[name="_token"]').forEach((el) => { el.value = CSRF; });
                        }
                        return true;
                    }
                } catch {}
                return false;
            }

            window.syncOfflineOutbox = async function (manual = false) {
                if (isSyncingOutbox) return;
                const items = await outboxGetAll();
                if (!items.length) {
                    await refreshOutboxBadges();
                    return;
                }
                if (!navigator.onLine) {
                    if (manual) showAlert('Still offline. Your ' + items.length + ' saved upload(s) remain safe on your phone and will send automatically once signal returns.', 'warn');
                    return;
                }

                isSyncingOutbox = true;
                const btn = document.getElementById('outbox-sync-btn');
                if (btn) { btn.disabled = true; btn.textContent = 'Syncing...'; }

                try {
                    const okCsrf = await refreshFreshCsrf();
                    if (!okCsrf) return;

                    let delivered = 0;
                    for (const item of items) {
                        if (!navigator.onLine) break;
                        if (item.permanentFailed) {
                            if (!manual) continue;
                            item.permanentFailed = false;
                            item.lastError = null;
                            await outboxPut(item);
                        }
                        try {
                            if (item.kind === 'EC8A') {
                                const fd = new FormData();
                                Object.entries(item.payload).forEach(([k, v]) => {
                                    if (v !== null && v !== undefined && v !== '') fd.append(k, String(v));
                                });
                                fd.append('client_submission_id', item.id);
                                if (item.fileBlob) {
                                    fd.append('sheet_image', item.fileBlob, item.fileName || 'ec8a.jpg');
                                }
                                const res = await fetch('/api/agent/ec8a', {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                                    body: fd,
                                });
                                if (res.status === 401) { window.location.href = '/agent-login'; return; }
                                if (res.ok) {
                                    await outboxDelete(item.id);
                                    delivered++;
                                } else if (res.status === 422 || res.status === 403) {
                                    const errD = await res.json().catch(() => ({}));
                                    item.permanentFailed = true;
                                    item.lastError = extractApiError(errD, 'Please check fields.');
                                    await outboxPut(item);
                                    showAlert('Queued EC8A could not be accepted: ' + item.lastError, 'err');
                                }
                            } else if (item.kind === 'MEDIA' || item.kind === 'REPORT') {
                                const updateInlineBar = (pct, labelTxt) => {
                                    const bar = document.getElementById('outbox-prog-' + item.id);
                                    const pctEl = document.getElementById('outbox-pct-' + item.id);
                                    const metaEl = document.getElementById('outbox-meta-' + item.id);
                                    if (bar) bar.style.width = pct + '%';
                                    if (pctEl) pctEl.textContent = pct + '%';
                                    if (metaEl && labelTxt) metaEl.textContent = labelTxt;
                                };

                                if (item.fileBlob && !item.mediaPath) {
                                    const fileObj = item.fileBlob instanceof File
                                        ? item.fileBlob
                                        : new File([item.fileBlob], item.fileName || 'upload.bin', { type: item.fileBlob.type || 'application/octet-stream' });
                                    const chunkSize = 512 * 1024;
                                    const totalChunks = Math.max(1, Math.ceil(fileObj.size / chunkSize));
                                    item.uploadId = item.uploadId || ('u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10));
                                    item.totalChunks = totalChunks;
                                    item.mediaKind = item.mediaKind || detectMediaKind(fileObj);

                                    const uploadedPath = await uploadFileInChunks(
                                        fileObj,
                                        (pct, doneIdx, tot) => updateInlineBar(pct, `Uploading chunk ${doneIdx}/${tot}...`),
                                        {
                                            uploadId: item.uploadId,
                                            startChunkIndex: Number(item.nextChunkIndex || 0),
                                            mediaKind: item.mediaKind,
                                            onChunkSaved: async (nextIdx) => {
                                                item.nextChunkIndex = nextIdx;
                                                item.lastError = null;
                                                await outboxPut(item);
                                            },
                                        }
                                    );
                                    item.mediaPath = uploadedPath;
                                    await outboxPut(item);
                                    updateInlineBar(98, 'File uploaded — saving to Agent Videos & Updates...');
                                }

                                const bodyObj = {
                                    ...item.payload,
                                    ward: item.payload.ward || null,
                                    polling_unit: item.payload.polling_unit || null,
                                    media_path: item.mediaPath || null,
                                    client_submission_id: item.id,
                                };
                                const res = await fetch('/api/agent/reports', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                                    body: JSON.stringify(bodyObj),
                                });
                                if (res.status === 401) { window.location.href = '/agent-login'; return; }
                                if (res.status === 419) {
                                    await refreshFreshCsrf();
                                    break;
                                }
                                if (res.ok) {
                                    await outboxDelete(item.id);
                                    delivered++;
                                } else if (res.status === 422 || res.status === 403) {
                                    const errD = await res.json().catch(() => ({}));
                                    item.permanentFailed = true;
                                    item.lastError = extractApiError(errD, 'Rejected by server.');
                                    await outboxPut(item);
                                }
                            }
                        } catch (syncErr) {
                            if (syncErr && syncErr.isAuth) {
                                window.location.href = '/agent-login';
                                return;
                            }
                            if (syncErr && syncErr.isPermanent) {
                                item.permanentFailed = true;
                                item.lastError = syncErr.message || 'Upload rejected.';
                                await outboxPut(item);
                                continue;
                            }
                            // Network dropped mid-sync — uploaded chunks are already persisted safely in IndexedDB!
                            break;
                        }
                    }

                    if (delivered > 0) {
                        showAlert(`Synced ${delivered} offline upload(s) straight to the War Room!`, 'ok');
                        if (activeTab === 'history') window.loadMySubmissions();
                    }
                } finally {
                    isSyncingOutbox = false;
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '↻ Sync <span id="outbox-count">0</span> Queued';
                    }
                    await refreshOutboxBadges();
                }
            };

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
                        puPlaceholder: lgas.length === 3 ? 'Select Polling Unit (511 OHANIVO PUs)' : 'Select LGA/Ward (2,946 Ebonyi PUs)',
                    });
                }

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
                    btn.classList.toggle('race-card-active', r === race);
                    badge?.classList.toggle('hidden', r !== race);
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
                    if (b) b.classList.toggle('tab-active', t === tab);
                });
                if (tab === 'history') {
                    refreshOutboxBadges();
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
                const docP = document.getElementById('media-doc-prev');
                imgP.classList.add('hidden');
                vidP.classList.add('hidden');
                if (docP) docP.classList.add('hidden');
                if (!file) return;
                const kind = detectMediaKind(file);
                if (kind === 'video') {
                    vidP.src = URL.createObjectURL(file);
                    vidP.classList.remove('hidden');
                } else if (kind === 'image') {
                    imgP.src = URL.createObjectURL(file);
                    imgP.classList.remove('hidden');
                } else if (docP) {
                    docP.textContent = `📁 Ready to save & upload: ${file.name} (${formatBytes(file.size)})`;
                    docP.classList.remove('hidden');
                }
            });

            // Ultra-Lite 2G image compression (~100-160 KB JPEG @ 1280px — crisp INEC stamps, 50x faster on rural 2G!)
            async function compressImageLite(file) {
                if (!file || !file.type.startsWith('image/') || file.size < 180 * 1024) return file;
                return new Promise((resolve) => {
                    const img = new Image();
                    const objUrl = URL.createObjectURL(file);
                    img.onload = () => {
                        URL.revokeObjectURL(objUrl);
                        const maxDim = 1280;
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
                            resolve(new File([blob], 'ec8a_lite.jpg', { type: 'image/jpeg' }));
                        }, 'image/jpeg', 0.72);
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

            // 1-Tap Offline SMS Fallback (when mobile data is completely dead!)
            window.openOfflineSmsEc8a = function () {
                const lga = document.getElementById('ec8a-lga')?.value || 'LGA';
                const ward = window.getSelectedWardValue ? window.getSelectedWardValue('ec8a-ward', 'ec8a-ward-other') : '';
                const pu = window.getSelectedPollingUnitValue ? window.getSelectedPollingUnitValue('ec8a-pu', 'ec8a-pu-other') : '';
                const pdp = document.getElementById('ec8a-pdp')?.value || '0';
                const apc = document.getElementById('ec8a-apc')?.value || '0';
                const third = document.getElementById('ec8a-third')?.value || '0';
                const oth = document.getElementById('ec8a-other')?.value || '0';
                const tag = activeRace === 'OHANIVO_REPS' ? 'OHA-IGBOKE' : 'EBN-ANYICHUKS';
                const thirdName = activeRace === 'OHANIVO_REPS' ? 'NDC' : 'LP';
                const body = `${tag}|${AGENT_CODE}|${lga}|${ward}|${pu}|PDP:${pdp}|APC:${apc}|${thirdName}:${third}|OTH:${oth}`;
                window.location.href = `sms:?&body=${encodeURIComponent(body)}`;
            };

            window.openOfflineSmsReport = function () {
                const lga = document.getElementById('rep-lga')?.value || 'LGA';
                const ward = window.getSelectedWardValue ? window.getSelectedWardValue('rep-ward', 'rep-ward-other') : '';
                const sev = document.getElementById('rep-severity')?.value || 'NORMAL';
                const title = (document.getElementById('rep-title')?.value || 'Field Report').trim();
                const notes = (document.getElementById('rep-notes')?.value || '').trim().slice(0, 140);
                const tag = activeRace === 'OHANIVO_REPS' ? 'OHA-SOS' : 'EBN-SOS';
                const body = `${tag}[${sev}]|${AGENT_CODE}|${lga}|${ward}|${title}: ${notes}`;
                window.location.href = `sms:?&body=${encodeURIComponent(body)}`;
            };

            // Resumable Chunked 2G/3G-safe uploader (512KB chunks, persists progress to IndexedDB for village dropouts!)
            async function uploadFileInChunks(file, onProgress, resumeState) {
                const prepared = file.type && file.type.startsWith('image/') ? await compressImageLite(file) : file;
                const mediaKind = (resumeState && resumeState.mediaKind) ? resumeState.mediaKind : detectMediaKind(prepared);
                const chunkSize = 512 * 1024;
                const totalChunks = Math.max(1, Math.ceil(prepared.size / chunkSize));
                const uploadId = (resumeState && resumeState.uploadId)
                    ? resumeState.uploadId
                    : ('u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10));
                let startIdx = Math.min(Math.max(0, Number(resumeState?.startChunkIndex || 0)), totalChunks - 1);
                let didChunkReset = false;
                let csrfRetriesOnChunk = 0;

                let finalData = null;
                for (let idx = startIdx; idx < totalChunks; idx++) {
                    const start = idx * chunkSize;
                    const end = Math.min(prepared.size, start + chunkSize);
                    const blob = prepared.slice(start, end);
                    const fd = new FormData();
                    fd.append('upload_id', uploadId);
                    fd.append('chunk_index', String(idx));
                    fd.append('total_chunks', String(totalChunks));
                    fd.append('media_kind', mediaKind);
                    fd.append('chunk', blob, 'part_' + idx);

                    let res;
                    try {
                        const ctrl = new AbortController();
                        const timer = setTimeout(() => ctrl.abort(), 35000);
                        res = await fetch('/api/agent/media-chunk', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                            body: fd,
                            signal: ctrl.signal,
                        });
                        clearTimeout(timer);
                    } catch (netErr) {
                        const err = new Error('Network dropped during upload. Saved safely — will resume automatically.');
                        err.isNetwork = true;
                        err.uploadId = uploadId;
                        err.nextChunkIndex = idx;
                        err.totalChunks = totalChunks;
                        throw err;
                    }

                    if (res.status === 419) {
                        await refreshFreshCsrf();
                        if (csrfRetriesOnChunk >= 1) {
                            const err = new Error('Session token refresh needed. Will retry automatically.');
                            err.isNetwork = true;
                            err.uploadId = uploadId;
                            err.nextChunkIndex = idx;
                            err.totalChunks = totalChunks;
                            throw err;
                        }
                        csrfRetriesOnChunk += 1;
                        idx -= 1;
                        continue;
                    }

                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) {
                        const err = new Error('Session expired.');
                        err.isAuth = true;
                        throw err;
                    }
                    if (res.status === 409 && d.reset_required && !didChunkReset) {
                        didChunkReset = true;
                        csrfRetriesOnChunk = 0;
                        idx = -1;
                        if (resumeState && typeof resumeState.onChunkSaved === 'function') {
                            await resumeState.onChunkSaved(0);
                        }
                        continue;
                    }
                    if (!res.ok || !d.success) {
                        const err = new Error(extractApiError(d, 'Media upload failed.'));
                        err.isPermanent = (res.status === 422 || res.status === 403);
                        throw err;
                    }
                    csrfRetriesOnChunk = 0;
                    if (resumeState && typeof resumeState.onChunkSaved === 'function') {
                        await resumeState.onChunkSaved(idx + 1);
                    }
                    if (onProgress) onProgress(Math.round(((idx + 1) / totalChunks) * 100), idx + 1, totalChunks);
                    if (d.complete) finalData = d;
                }
                if (!finalData || !finalData.media_path) {
                    const err = new Error('Media upload paused before assembly. Will resume cleanly.');
                    err.isNetwork = true;
                    throw err;
                }
                return finalData.media_path;
            }

            // Submit Form EC8A (ONLINE INSTANT OR ZERO-NETWORK OFFLINE OUTBOX!)
            document.getElementById('ec8a-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('ec8a-submit');
                const file = document.getElementById('ec8a-photo')?.files?.[0];
                if (!file) return;

                btn.disabled = true;
                btn.textContent = 'Compressing & Sending...';
                try {
                    const wardVal = window.getSelectedWardValue('ec8a-ward', 'ec8a-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('ec8a-pu', 'ec8a-pu-other');
                    if (!wardVal || !puVal) throw new Error('Please select both your Ward and Polling Unit.');

                    const optimizedSheet = await compressImageLite(file);
                    const subId = genSubId('ec8a');
                    const payload = {
                        election_race: activeRace,
                        lga: document.getElementById('ec8a-lga').value,
                        ward: wardVal,
                        polling_unit: puVal,
                        pdp_votes: document.getElementById('ec8a-pdp').value || '0',
                        apc_votes: document.getElementById('ec8a-apc').value || '0',
                        third_votes: document.getElementById('ec8a-third').value || '0',
                        other_votes: document.getElementById('ec8a-other').value || '0',
                        total_accredited: document.getElementById('ec8a-accredited').value || '',
                        notes: document.getElementById('ec8a-notes').value.trim(),
                    };

                    const saveOfflineFallback = async () => {
                        await outboxPut({
                            id: subId,
                            kind: 'EC8A',
                            race: activeRace,
                            payload,
                            fileBlob: optimizedSheet,
                            fileName: optimizedSheet.name || 'ec8a_lite.jpg',
                            savedAtLabel: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                        });
                        await refreshOutboxBadges();
                        showAlert(`No network right now — Form EC8A (${Math.round(optimizedSheet.size / 1024)} KB) saved safely in your Phone Outbox! It will auto-send to the War Room as soon as you catch 2G/3G signal.`, 'warn');
                        document.getElementById('ec8a-form').reset();
                        document.getElementById('ec8a-preview').classList.add('hidden');
                        window.selectRace(activeRace);
                    };

                    if (!navigator.onLine) {
                        await saveOfflineFallback();
                        return;
                    }

                    const fd = new FormData();
                    Object.entries(payload).forEach(([k, v]) => { if (v !== '') fd.append(k, String(v)); });
                    fd.append('client_submission_id', subId);
                    fd.append('sheet_image', optimizedSheet);

                    try {
                        const ctrl = new AbortController();
                        const timer = setTimeout(() => ctrl.abort(), 25000);
                        const res = await fetch('/api/agent/ec8a', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                            body: fd,
                            signal: ctrl.signal,
                        });
                        clearTimeout(timer);
                        if (res.status === 419) {
                            await refreshFreshCsrf();
                            await saveOfflineFallback();
                            window.syncOfflineOutbox(false);
                            return;
                        }
                        const d = await res.json().catch(() => ({}));
                        if (res.status === 401) { window.location.href = '/agent-login'; return; }
                        if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not submit Form EC8A.'));

                        showAlert(`${d.message} (${Math.round(optimizedSheet.size / 1024)} KB lite upload)`, 'ok');
                        document.getElementById('ec8a-form').reset();
                        document.getElementById('ec8a-preview').classList.add('hidden');
                        window.selectRace(activeRace);
                    } catch (netErr) {
                        if (netErr && (netErr.name === 'AbortError' || netErr instanceof TypeError || !navigator.onLine)) {
                            await saveOfflineFallback();
                            return;
                        }
                        throw netErr;
                    }
                } catch (err) {
                    if (err && err.name === 'QuotaExceededError') {
                        showAlert('Your phone storage is full — free up some space or record a shorter photo/video.', 'err');
                    } else {
                        showAlert(err.message || 'Upload failed. Please retry.', 'err');
                    }
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Submit Form EC8A to War Room →';
                }
            });

            // Submit Field Videos, Photos & Files (100% OFFLINE-SAFE WITH RESUMABLE CHUNK AUTO-SYNC!)
            document.getElementById('media-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('media-submit');
                const rawFile = document.getElementById('media-file')?.files?.[0];
                if (!rawFile) return;

                const mediaKind = detectMediaKind(rawFile);
                const maxLimit = mediaKind === 'video' ? 60 * 1024 * 1024 : (mediaKind === 'file' ? 20 * 1024 * 1024 : 15 * 1024 * 1024);
                if (rawFile.size > maxLimit) {
                    showAlert(
                        mediaKind === 'video'
                            ? 'Video exceeds 60 MB limit. Please record a shorter or lower-resolution clip.'
                            : (mediaKind === 'file' ? 'File exceeds 20 MB limit.' : 'Photo exceeds 15 MB limit.'),
                        'err'
                    );
                    return;
                }

                const progWrap = document.getElementById('media-progress-wrap');
                const progLabel = document.getElementById('media-progress-label');
                const progBar = document.getElementById('media-progress-bar');
                const progPct = document.getElementById('media-progress-pct');

                btn.disabled = true;
                btn.textContent = 'Preparing File...';

                try {
                    const prepared = mediaKind === 'image' ? await compressImageLite(rawFile) : rawFile;
                    const wardVal = window.getSelectedWardValue('media-ward', 'media-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('media-pu', 'media-pu-other');
                    const subId = genSubId('med');
                    const uploadId = 'u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
                    const totalChunks = Math.max(1, Math.ceil(prepared.size / (512 * 1024)));
                    const payload = {
                        election_race: activeRace,
                        report_type: 'MEDIA',
                        category: document.getElementById('media-category').value,
                        severity: document.getElementById('media-category').value === 'INCIDENT' ? 'HIGH' : 'NORMAL',
                        lga: document.getElementById('media-lga').value,
                        ward: wardVal || '',
                        polling_unit: puVal || '',
                        title: document.getElementById('media-title').value.trim(),
                        notes: document.getElementById('media-notes').value.trim(),
                    };

                    const kindLabel = mediaKind === 'video' ? 'Video' : (mediaKind === 'file' ? 'File' : 'Photo');
                    let savedNextChunk = 0;

                    const saveMediaOffline = async (nextChunk, uploadedPath) => {
                        await outboxPut({
                            id: subId,
                            kind: 'MEDIA',
                            race: activeRace,
                            payload,
                            fileBlob: prepared,
                            fileName: prepared.name || (mediaKind === 'video' ? 'village_video.mp4' : (mediaKind === 'file' ? 'field_file.pdf' : 'field_photo.jpg')),
                            fileSize: prepared.size,
                            mediaKind,
                            uploadId,
                            nextChunkIndex: Number(nextChunk || 0),
                            totalChunks,
                            mediaPath: uploadedPath || null,
                            savedAtLabel: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                        });
                        await refreshOutboxBadges();
                        await requestBackgroundOutboxSync();
                        const resumeMsg = Number(nextChunk || 0) > 0 ? ` (${nextChunk}/${totalChunks} chunks already uploaded — will resume right where it stopped!)` : '';
                        showAlert(`No network right now — your ${kindLabel} (${formatBytes(prepared.size)}) is saved safely on your phone${resumeMsg}! It will auto-upload to Agent Videos & Updates as soon as network touches your phone.`, 'warn');
                        document.getElementById('media-form').reset();
                        document.getElementById('media-img-prev').classList.add('hidden');
                        document.getElementById('media-vid-prev').classList.add('hidden');
                        document.getElementById('media-doc-prev')?.classList.add('hidden');
                        window.selectRace(activeRace);
                    };

                    if (!navigator.onLine) {
                        await saveMediaOffline(0, null);
                        return;
                    }

                    btn.textContent = `Uploading ${kindLabel}...`;
                    progWrap.classList.remove('hidden');
                    progBar.style.width = '5%';
                    progPct.textContent = '5%';
                    if (progLabel) progLabel.textContent = `Uploading ${kindLabel} (${formatBytes(prepared.size)})...`;

                    let mediaPath = null;
                    try {
                        mediaPath = await uploadFileInChunks(
                            prepared,
                            (pct, doneIdx, tot) => {
                                progBar.style.width = pct + '%';
                                progPct.textContent = pct + '%';
                                if (progLabel) progLabel.textContent = `Uploading chunk ${doneIdx}/${tot}...`;
                            },
                            {
                                uploadId,
                                startChunkIndex: 0,
                                mediaKind,
                                onChunkSaved: async (n) => { savedNextChunk = n; },
                            }
                        );

                        const res = await fetch('/api/agent/reports', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                            body: JSON.stringify({
                                ...payload,
                                ward: payload.ward || null,
                                polling_unit: payload.polling_unit || null,
                                media_path: mediaPath,
                                client_submission_id: subId,
                            }),
                        });
                        if (res.status === 419) {
                            await refreshFreshCsrf();
                            await saveMediaOffline(totalChunks, mediaPath);
                            window.syncOfflineOutbox(false);
                            return;
                        }
                        const d = await res.json().catch(() => ({}));
                        if (res.status === 401) { window.location.href = '/agent-login'; return; }
                        if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not save media upload.'));

                        showAlert(`${d.message} (${formatBytes(prepared.size)})`, 'ok');
                        document.getElementById('media-form').reset();
                        document.getElementById('media-img-prev').classList.add('hidden');
                        document.getElementById('media-vid-prev').classList.add('hidden');
                        document.getElementById('media-doc-prev')?.classList.add('hidden');
                        window.selectRace(activeRace);
                    } catch (netErr) {
                        if (netErr && netErr.isAuth) { window.location.href = '/agent-login'; return; }
                        if (netErr && (netErr.isNetwork || netErr instanceof TypeError || !navigator.onLine)) {
                            await saveMediaOffline(savedNextChunk, mediaPath);
                            return;
                        }
                        throw netErr;
                    }
                } catch (err) {
                    if (err && err.name === 'QuotaExceededError') {
                        showAlert('Your phone storage is full — free up some space or record a shorter video clip.', 'err');
                    } else {
                        showAlert(err.message || 'Media upload failed.', 'err');
                    }
                } finally {
                    progWrap.classList.add('hidden');
                    btn.disabled = false;
                    btn.textContent = 'Save & Upload Video / Photo / File →';
                }
            });

            // Submit Field / SOS Report (WORKS OFFLINE TOO!)
            document.getElementById('report-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('rep-submit');
                btn.disabled = true;
                btn.textContent = 'Sending Report...';

                try {
                    const wardVal = window.getSelectedWardValue('rep-ward', 'rep-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('rep-pu', 'rep-pu-other');
                    const sev = document.getElementById('rep-severity').value;
                    const rawFile = document.getElementById('rep-file')?.files?.[0] || null;
                    const preparedFile = rawFile && rawFile.type.startsWith('image/') ? await compressImageLite(rawFile) : rawFile;
                    const repMediaKind = preparedFile ? detectMediaKind(preparedFile) : null;
                    if (preparedFile) {
                        const maxLimit = repMediaKind === 'video' ? 60 * 1024 * 1024 : (repMediaKind === 'file' ? 20 * 1024 * 1024 : 15 * 1024 * 1024);
                        if (preparedFile.size > maxLimit) {
                            throw new Error(repMediaKind === 'video' ? 'Video exceeds 60 MB limit.' : (repMediaKind === 'file' ? 'File exceeds 20 MB limit.' : 'Photo exceeds 15 MB limit.'));
                        }
                    }
                    const repUploadId = preparedFile ? ('u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10)) : null;
                    const subId = genSubId('rep');

                    const payload = {
                        election_race: activeRace,
                        report_type: sev === 'CRITICAL' ? 'SOS' : 'REPORT',
                        category: sev === 'NORMAL' ? 'GENERAL' : 'INCIDENT',
                        severity: sev,
                        lga: document.getElementById('rep-lga').value,
                        ward: wardVal || '',
                        polling_unit: puVal || '',
                        title: document.getElementById('rep-title').value.trim(),
                        notes: document.getElementById('rep-notes').value.trim(),
                    };

                    const saveReportOffline = async (nextChunk, uploadedPath) => {
                        await outboxPut({
                            id: subId,
                            kind: 'REPORT',
                            race: activeRace,
                            payload,
                            fileBlob: preparedFile || null,
                            fileName: preparedFile ? preparedFile.name : null,
                            fileSize: preparedFile ? preparedFile.size : 0,
                            mediaKind: repMediaKind,
                            uploadId: repUploadId,
                            nextChunkIndex: Number(nextChunk || 0),
                            totalChunks: preparedFile ? Math.max(1, Math.ceil(preparedFile.size / (512 * 1024))) : 0,
                            mediaPath: uploadedPath || null,
                            savedAtLabel: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                        });
                        await refreshOutboxBadges();
                        await requestBackgroundOutboxSync();
                        showAlert('Offline! Your Field/SOS Report' + (preparedFile ? ` + attachment (${formatBytes(preparedFile.size)})` : '') + ' is saved in your Phone Outbox and will auto-deliver to the War Room as soon as signal returns.', 'warn');
                        document.getElementById('report-form').reset();
                        window.selectRace(activeRace);
                    };

                    if (!navigator.onLine) {
                        await saveReportOffline(0, null);
                        return;
                    }

                    let mediaPath = null;
                    let repNextChunk = 0;
                    try {
                        if (preparedFile) {
                            mediaPath = await uploadFileInChunks(preparedFile, null, {
                                uploadId: repUploadId,
                                startChunkIndex: 0,
                                mediaKind: repMediaKind,
                                onChunkSaved: async (n) => { repNextChunk = n; },
                            });
                        }
                        const res = await fetch('/api/agent/reports', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                            body: JSON.stringify({
                                ...payload,
                                ward: payload.ward || null,
                                polling_unit: payload.polling_unit || null,
                                media_path: mediaPath,
                                client_submission_id: subId,
                            }),
                        });
                        const d = await res.json().catch(() => ({}));
                        if (res.status === 401) { window.location.href = '/agent-login'; return; }
                        if (!res.ok || !d.success) throw new Error(extractApiError(d, 'Could not send report.'));

                        showAlert(d.message, 'ok');
                        document.getElementById('report-form').reset();
                        window.selectRace(activeRace);
                    } catch (netErr) {
                        if (netErr && netErr.isAuth) { window.location.href = '/agent-login'; return; }
                        if (netErr && (netErr.isNetwork || netErr instanceof TypeError || !navigator.onLine)) {
                            await saveReportOffline(repNextChunk, mediaPath);
                            return;
                        }
                        throw netErr;
                    }
                } catch (err) {
                    if (err && err.name === 'QuotaExceededError') {
                        showAlert('Your phone storage is full — free up some space or attach a smaller file.', 'err');
                    } else {
                        showAlert(err.message || 'Could not send report.', 'err');
                    }
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Send Report to War Room →';
                }
            });

            window.loadMySubmissions = async function () {
                const ecEl = document.getElementById('my-ec8a-list');
                const rpEl = document.getElementById('my-reports-list');
                if (!navigator.onLine) {
                    ecEl.innerHTML = '<div class="ag-item ag-sub">Offline — your newly saved offline sheets appear in the amber Outbox above.</div>';
                    rpEl.innerHTML = '<div class="ag-item ag-sub">Connect briefly to refresh delivered server receipts.</div>';
                    return;
                }
                try {
                    const res = await fetch('/api/agent/my-submissions', { headers: { Accept: 'application/json' } });
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    const d = await res.json();
                    if (!d.ec8a || d.ec8a.length === 0) {
                        ecEl.innerHTML = '<div class="ag-item ag-sub">No Form EC8A sheets delivered yet.</div>';
                    } else {
                        ecEl.innerHTML = d.ec8a.map((r) => {
                            const raceBadge = r.election_race === 'OHANIVO_REPS'
                                ? '<span class="ag-pill ag-pill-amber">IGBOKE • OHANIVO</span>'
                                : '<span class="ag-pill ag-pill-green">ANYICHUKS • GOV</span>';
                            const statusBadge = r.is_verified
                                ? '<span style="color:#22E57A;font-weight:800;font-size:11px;">✓ VERIFIED</span>'
                                : '<span style="color:#FCD34D;font-weight:700;font-size:11px;">⏳ Pending War Room Check</span>';
                            const thirdLbl = r.election_race === 'OHANIVO_REPS' ? 'NDC' : 'LP';
                            return `<div class="ag-item ag-stack-xs">
                                <div class="ag-between">${raceBadge} ${statusBadge}</div>
                                <div style="font-weight:700;color:#fff;">${esc(r.lga)} • ${esc(r.ward)} • ${esc(r.polling_unit)}</div>
                                <div class="ag-mono" style="font-size:11px;color:#D4D4D8;">PDP: <strong style="color:#22E57A;">${r.pdp_votes}</strong> | APC: <strong>${r.apc_votes}</strong> | ${thirdLbl}: <strong>${r.third_votes}</strong></div>
                                <div class="ag-sub">${esc(r.time_ago)}</div>
                            </div>`;
                        }).join('');
                    }

                    if (!d.reports || d.reports.length === 0) {
                        rpEl.innerHTML = '<div class="ag-item ag-sub">No videos, photos or reports delivered yet.</div>';
                    } else {
                        rpEl.innerHTML = d.reports.map((r) => {
                            const raceBadge = r.election_race === 'OHANIVO_REPS'
                                ? '<span class="ag-pill ag-pill-amber">IGBOKE • OHANIVO</span>'
                                : '<span class="ag-pill ag-pill-green">ANYICHUKS • GOV</span>';
                            return `<div class="ag-item ag-stack-xs">
                                <div class="ag-between">${raceBadge} <span style="font-size:10px;font-weight:800;color:#22E57A;">${esc(r.status)}</span></div>
                                <div style="font-weight:700;color:#fff;">${esc(r.title)}</div>
                                <div class="ag-sub">${esc(r.lga)}${r.ward ? ' • ' + esc(r.ward) : ''}${r.polling_unit ? ' • ' + esc(r.polling_unit) : ''}</div>
                                ${r.media_type === 'image' && r.media_path ? `<img src="${esc(r.media_path)}" class="ag-preview-img" style="max-height:160px;">` : ''}
                                ${r.media_type === 'video' && r.media_path ? `<video src="${esc(r.media_path)}" controls playsinline class="ag-preview-vid" style="max-height:180px;"></video>` : ''}
                                ${r.media_type === 'file' && r.media_path ? (/\.(mp3|m4a|ogg|wav)$/i.test(r.media_path)
                                    ? `<audio src="${esc(r.media_path)}" controls preload="metadata" style="width:100%;height:36px;margin-top:4px;"></audio>`
                                    : `<a href="${esc(r.media_path)}" target="_blank" rel="noopener" download class="ag-pill ag-pill-green" style="display:inline-flex;align-items:center;gap:4px;text-decoration:none;padding:6px 10px;">📁 Download Attached File</a>`) : ''}
                                <div class="ag-sub">${esc(r.report_type)} • ${esc(r.time_ago)}</div>
                            </div>`;
                        }).join('');
                    }
                } catch {
                    ecEl.textContent = 'Could not load server receipts right now.';
                }
            };

            function triggerReconnectPulse() {
                updateNetworkUi();
                window.syncOfflineOutbox(false);
                flushQueuedGpsPings();
                sendOnlineHeartbeat(true);
                // Backup pulse 2.5s after wake/reconnect in case 4G/WiFi handshake is still completing
                setTimeout(() => {
                    flushQueuedGpsPings();
                    sendOnlineHeartbeat(true);
                }, 2500);
            }

            window.addEventListener('online', triggerReconnectPulse);
            window.addEventListener('focus', () => { if (navigator.onLine) triggerReconnectPulse(); });
            window.addEventListener('pageshow', () => { if (navigator.onLine) triggerReconnectPulse(); });
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && navigator.onLine) triggerReconnectPulse();
            });
            window.addEventListener('offline', updateNetworkUi);
            setInterval(() => {
                updateNetworkUi();
                if (navigator.onLine) {
                    window.syncOfflineOutbox(false);
                    flushQueuedGpsPings();
                }
            }, 20000);
            setInterval(() => {
                if (navigator.onLine) sendOnlineHeartbeat(false);
            }, 45000);

            let lastHeartbeatAt = 0;
            async function sendOnlineHeartbeat(force = false, allowRetryAfterCsrf = true) {
                if (!navigator.onLine) return;
                const now = Date.now();
                if (!force && (now - lastHeartbeatAt) < 35000) return;
                lastHeartbeatAt = now;
                await sampleBattery();
                let pos = null;
                if (lastLat == null || lastLng == null || (force && isOnShift)) {
                    pos = await grabSingleGps();
                    if (pos) {
                        lastLat = pos.lat;
                        lastLng = pos.lng;
                        lastAcc = pos.acc;
                        if (typeof updateShiftUi === 'function') updateShiftUi();
                    }
                }
                try {
                    const res = await fetch('/api/agent/heartbeat', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            latitude: lastLat ?? undefined,
                            longitude: lastLng ?? undefined,
                            accuracy: lastAcc ?? undefined,
                            battery_pct: lastBat ?? undefined,
                            is_charging: isCharging,
                        }),
                    });
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (res.status === 419 && allowRetryAfterCsrf) {
                        const ok = await refreshFreshCsrf();
                        if (ok) return sendOnlineHeartbeat(true, false);
                    }
                    if (res.ok) {
                        const hd = await res.json().catch(() => ({}));
                        if ((hd.unread_sos_replies > 0 || hd.incoming_call_id) && typeof window.pollAgentDispatch === 'function') {
                            window.pollAgentDispatch();
                        }
                    }
                } catch {}
            }

            // =================================================================
            // ADAPTIVE BATTERY-AWARE GPS TRACKING + OFFLINE BREADCRUMB QUEUE
            // =================================================================
            function readGpsQueue() {
                try { return JSON.parse(localStorage.getItem(GPS_QUEUE_KEY) || '[]') || []; } catch { return []; }
            }
            function writeGpsQueue(arr) {
                try { localStorage.setItem(GPS_QUEUE_KEY, JSON.stringify(arr.slice(-100))); } catch {}
            }
            function haversineMeters(lat1, lng1, lat2, lng2) {
                if (lat1 == null || lng1 == null || lat2 == null || lng2 == null) return 999999;
                const R = 6371000;
                const toRad = (d) => (d * Math.PI) / 180;
                const dLat = toRad(lat2 - lat1), dLng = toRad(lng2 - lng1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }
            async function sampleBattery() {
                try {
                    if (navigator.getBattery) {
                        const b = await navigator.getBattery();
                        lastBat = Math.round((b.level || 0) * 100);
                        isCharging = Boolean(b.charging);
                        const pill = document.getElementById('gps-battery-pill');
                        if (pill) {
                            pill.textContent = (isCharging ? '⚡ ' : '🔋 ') + lastBat + '%';
                            pill.className = 'ag-pill ag-mono ' + (lastBat <= 20 ? 'ag-pill-red' : 'ag-pill-green');
                        }
                    }
                } catch {}
            }
            function updateShiftUi() {
                const st = document.getElementById('shift-status-text');
                const btn = document.getElementById('shift-toggle-btn');
                const pingPill = document.getElementById('gps-ping-pill');
                const qLen = readGpsQueue().length;
                if (st) st.textContent = isOnShift ? '🟢 ON SHIFT — Safety GPS Active' : '⚪ Off Shift — Tap Clock In at Polling Unit';
                if (btn) {
                    btn.textContent = isOnShift ? '⏹ Clock Out (End Shift)' : '▶ Clock In & Start GPS';
                    btn.className = 'ag-btn ' + (isOnShift ? 'ag-btn-amber' : 'ag-btn-primary');
                }
                if (pingPill) {
                    if (qLen > 0) {
                        pingPill.textContent = `📍 ${qLen} Offline Saved`;
                        pingPill.className = 'ag-pill ag-pill-amber ag-mono';
                    } else if (isOnShift && lastLat != null) {
                        pingPill.textContent = '📍 GPS Locked';
                        pingPill.className = 'ag-pill ag-pill-green ag-mono';
                    } else {
                        pingPill.textContent = isOnShift ? '📍 Acquiring GPS...' : '📍 Standby';
                        pingPill.className = 'ag-pill ag-pill-amber ag-mono';
                    }
                }
            }
            let isFlushingGps = false;
            async function flushQueuedGpsPings(allowRetryAfterCsrf = true) {
                if (isFlushingGps || !navigator.onLine) return;
                const all = readGpsQueue();
                if (!all.length) return;
                const batch = all.slice(0, 50);
                isFlushingGps = true;
                try {
                    const res = await fetch('/api/agent/location-pings', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({ pings: batch }),
                    });
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (res.status === 419 && allowRetryAfterCsrf) {
                        const refreshed = await refreshFreshCsrf();
                        isFlushingGps = false;
                        if (refreshed) return flushQueuedGpsPings(false);
                        return;
                    }
                    if (res.ok) {
                        const sentIds = new Set(batch.map((p) => p.client_ping_id));
                        const remaining = readGpsQueue().filter((p) => !sentIds.has(p.client_ping_id));
                        writeGpsQueue(remaining);
                        updateShiftUi();
                        if (remaining.length > 0) {
                            isFlushingGps = false;
                            return flushQueuedGpsPings(false);
                        }
                    }
                } catch {}
                finally {
                    isFlushingGps = false;
                }
            }
            async function recordGpsPoint(lat, lng, acc, force = false) {
                lastLat = Number(lat.toFixed(6));
                lastLng = Number(lng.toFixed(6));
                lastAcc = acc != null ? Math.round(acc) : null;
                await sampleBattery();

                const nowMs = Date.now();
                const moved = haversineMeters(lastPingLat, lastPingLng, lastLat, lastLng);
                // Adaptive Battery-Aware Interval: 2 min if moving >50m, 10 min if stationary
                const minInterval = moved >= 50 ? 120000 : 600000;
                if (!force && (nowMs - lastPingSentAt) < minInterval) {
                    updateShiftUi();
                    return;
                }

                lastPingSentAt = nowMs;
                lastPingLat = lastLat;
                lastPingLng = lastLng;

                const ping = {
                    client_ping_id: 'web_' + nowMs.toString(36) + '_' + Math.random().toString(36).slice(2, 7),
                    latitude: lastLat,
                    longitude: lastLng,
                    accuracy: lastAcc,
                    battery_pct: lastBat,
                    is_charging: isCharging,
                    election_race: activeRace,
                    source: 'WEB',
                    recorded_at: new Date().toISOString(),
                };

                const q = readGpsQueue();
                q.push(ping);
                writeGpsQueue(q);
                updateShiftUi();
                if (navigator.onLine) {
                    await flushQueuedGpsPings();
                }
            }

            function startGpsWatcher() {
                if (!navigator.geolocation || gpsWatchId !== null) return;
                gpsWatchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        if (isOnShift) {
                            recordGpsPoint(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, lastPingSentAt === 0);
                        }
                    },
                    () => {},
                    { enableHighAccuracy: true, maximumAge: 30000, timeout: 15000 }
                );
            }
            function stopGpsWatcher() {
                if (gpsWatchId !== null && navigator.geolocation) {
                    navigator.geolocation.clearWatch(gpsWatchId);
                    gpsWatchId = null;
                }
            }
            function grabSingleGps() {
                return new Promise((resolve) => {
                    if (!navigator.geolocation) { resolve(null); return; }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, acc: Math.round(pos.coords.accuracy || 0) }),
                        () => resolve(lastLat != null && lastLng != null ? { lat: lastLat, lng: lastLng, acc: lastAcc } : null),
                        { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
                    );
                });
            }

            window.toggleAgentShift = async function () {
                const action = isOnShift ? 'clock_out' : 'clock_in';
                if (action === 'clock_in') {
                    if (!confirm('Clock In for Election Shift?\n\nYour phone will share live safety GPS & battery level with the Situation Room while you are on shift (and queue offline if signal drops).')) return;
                }
                await sampleBattery();
                const pos = await grabSingleGps();
                if (pos) { lastLat = pos.lat; lastLng = pos.lng; lastAcc = pos.acc; }

                try {
                    const res = await fetch('/api/agent/shift', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            action,
                            consent_accepted: true,
                            latitude: pos?.lat ?? undefined,
                            longitude: pos?.lng ?? undefined,
                            accuracy: pos?.acc ?? undefined,
                            battery_pct: lastBat ?? undefined,
                            is_charging: isCharging,
                            election_race: activeRace,
                            source: 'WEB',
                        }),
                    });
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d.success) {
                        isOnShift = Boolean(d.is_on_shift);
                        if (isOnShift) startGpsWatcher(); else stopGpsWatcher();
                        updateShiftUi();
                        showAlert(d.message, 'ok');
                    } else {
                        showAlert(extractApiError(d, 'Could not update shift status.'), 'err');
                    }
                } catch {
                    // Offline shift toggle fallback
                    isOnShift = action === 'clock_in';
                    if (isOnShift) startGpsWatcher(); else stopGpsWatcher();
                    updateShiftUi();
                    showAlert(isOnShift ? 'Offline Clock-In started! GPS breadcrumbs are recording locally until signal returns.' : 'Shift paused offline.', 'warn');
                }
            };

            window.sendSafetyCheckIn = async function () {
                await sampleBattery();
                const pos = await grabSingleGps();
                if (pos) { lastLat = pos.lat; lastLng = pos.lng; lastAcc = pos.acc; }
                try {
                    const res = await fetch('/api/agent/shift', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            action: 'checkin',
                            latitude: pos?.lat ?? undefined,
                            longitude: pos?.lng ?? undefined,
                            accuracy: pos?.acc ?? undefined,
                            battery_pct: lastBat ?? undefined,
                            is_charging: isCharging,
                            election_race: activeRace,
                            source: 'WEB',
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 401) { window.location.href = '/agent-login'; return; }
                    if (res.ok && d.success) {
                        showAlert(d.message, 'ok');
                    } else {
                        showAlert(extractApiError(d, 'Check-in failed.'), 'err');
                    }
                } catch {
                    if (pos) await recordGpsPoint(pos.lat, pos.lng, pos.acc, true);
                    showAlert('Offline — Check-In GPS saved locally and will auto-sync on signal!', 'warn');
                }
            };

            window.triggerAgentPanicSos = async function () {
                const note = prompt('🚨 EMERGENCY PANIC SOS — Optional quick note (e.g. Thugs at PU 004, need security):', 'Urgent assistance needed at my Polling Unit');
                if (note === null) return;
                await sampleBattery();
                const pos = await grabSingleGps();
                if (pos) { lastLat = pos.lat; lastLng = pos.lng; lastAcc = pos.acc; }

                if (!navigator.onLine) {
                    showAlert('No mobile data! Opening Offline SMS with your exact Google Maps GPS right now...', 'warn');
                    window.sendOfflineSmsGps('🚨 EMERGENCY PANIC SOS: ' + note);
                    return;
                }
                try {
                    const res = await fetch('/api/agent/panic-sos', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({
                            latitude: pos?.lat ?? undefined,
                            longitude: pos?.lng ?? undefined,
                            accuracy: pos?.acc ?? undefined,
                            battery_pct: lastBat ?? undefined,
                            note: note.trim() || 'EMERGENCY PANIC SOS',
                            election_race: activeRace,
                            source: 'WEB',
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d.success) {
                        isOnShift = true;
                        startGpsWatcher();
                        updateShiftUi();
                        showAlert(d.message, 'err');
                    } else {
                        throw new Error(d.error || 'Could not reach server');
                    }
                } catch {
                    window.sendOfflineSmsGps('🚨 EMERGENCY PANIC SOS: ' + note);
                }
            };

            window.sendOfflineSmsGps = async function (prefixMsg) {
                await sampleBattery();
                const pos = await grabSingleGps();
                const lat = pos?.lat ?? lastLat;
                const lng = pos?.lng ?? lastLng;
                const tag = activeRace === 'OHANIVO_REPS' ? 'OHA-GPS' : 'EBN-GPS';
                const mapLink = (lat != null && lng != null)
                    ? `https://maps.google.com/?q=${Number(lat).toFixed(6)},${Number(lng).toFixed(6)}`
                    : 'GPS_ACQUIRING';
                const batStr = lastBat != null ? `BAT:${lastBat}%` : '';
                const head = prefixMsg ? `${prefixMsg} | ` : '';
                const body = `${head}${tag}|${AGENT_CODE}|${batStr}|${mapLink}`;
                window.location.href = `sms:?&body=${encodeURIComponent(body)}`;
            };

            window.getAgentPortalGpsSnapshot = function () {
                return (lastLat != null && lastLng != null) ? { lat: lastLat, lng: lastLng, acc: lastAcc } : null;
            };
            window.getAgentPortalCsrf = function () { return CSRF; };

            sampleBattery();
            updateShiftUi();
            if (isOnShift) startGpsWatcher();

            updateNetworkUi();
            refreshOutboxBadges();
            window.selectRace(activeRace);
            window.selectTab('ec8a');
            if (navigator.onLine) {
                window.syncOfflineOutbox(false);
                flushQueuedGpsPings();
                sendOnlineHeartbeat(true);
            }
        })();
    </script>
    <script src="/js/agent-voice-dispatch.js?v=5"></script>
    <script>
        (function () {
            const DISPATCH_CLIENT_VERSION = 5;
            let latestUnreadMsgId = null;
            let lastAlertedMsgId = null;
            let dispatchSosActive = false;

            const voiceEngine = window.createAgentVoiceEngine ? window.createAgentVoiceEngine({
                role: 'AGENT',
                getCsrf: () => (typeof window.getAgentPortalCsrf === 'function' ? window.getAgentPortalCsrf() : ''),
                getCurrentGps: () => (typeof window.getAgentPortalGpsSnapshot === 'function' ? window.getAgentPortalGpsSnapshot() : null),
                onRecordingChanged: (isRecordingClip) => {
                    const walkieMainBtn = document.getElementById('agent-walkie-btn');
                    if (walkieMainBtn) {
                        walkieMainBtn.textContent = isRecordingClip ? '⏹ Stop & Send Voice Clip' : '📻 Send 2G Voice Clip to Command Centre';
                    }
                },
            }) : null;

            window.pollAgentDispatch = async function () {
                if (!navigator.onLine) return;
                try {
                    const res = await fetch('/api/agent/dispatch-poll?_t=' + Date.now(), {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (!res.ok) return;
                    const d = await res.json();
                    if (!d.success) return;

                    if (d.client_version && Number(d.client_version) > DISPATCH_CLIENT_VERSION && !voiceEngine?.isRecording()) {
                        window.location.reload();
                        return;
                    }

                    dispatchSosActive = Boolean(d.sos_active);

                    // Display unread War Room SOS Reply / 2G Voice Clip
                    const replyBox = document.getElementById('agent-sos-reply-box');
                    if (d.latest_reply && replyBox) {
                        latestUnreadMsgId = d.latest_reply.id;
                        replyBox.classList.remove('hidden');
                        document.getElementById('agent-sos-reply-text').textContent = d.latest_reply.body || 'Command Centre Voice Dispatch';
                        document.getElementById('agent-sos-reply-time').textContent = d.latest_reply.time_short || d.latest_reply.time_ago || 'just now';
                        const audioWrap = document.getElementById('agent-sos-reply-audio-wrap');
                        if (audioWrap) {
                            const safeAudio = typeof d.latest_reply.audio_url === 'string' && /^\/api\/call\/voice-clip\/\d+$/.test(d.latest_reply.audio_url)
                                ? d.latest_reply.audio_url
                                : '';
                            audioWrap.innerHTML = safeAudio
                                ? `<audio controls autoplay src="${safeAudio}" style="width:100%;height:34px;"></audio>`
                                : '';
                        }
                        if (lastAlertedMsgId !== d.latest_reply.id) {
                            lastAlertedMsgId = d.latest_reply.id;
                            voiceEngine?.playTone('sos');
                        }
                    } else if (replyBox && d.unread_count === 0) {
                        replyBox.classList.add('hidden');
                    }
                } catch {}
            };

            window.agentToggleWalkieClip = async function () {
                if (!voiceEngine) return;
                try {
                    await voiceEngine.toggleWalkieClip(null, () => {
                        voiceEngine.playTone('ok');
                        alert('✓ 2G Voice Clip sent directly to Command Centre with your live GPS!');
                    });
                } catch (err) {
                    alert(err?.message || 'Could not access microphone.');
                }
            };

            window.agentAckSosReply = async function (markSafe) {
                const pos = typeof window.getAgentPortalGpsSnapshot === 'function' ? window.getAgentPortalGpsSnapshot() : null;
                try {
                    const res = await fetch('/api/agent/sos-ack', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': typeof window.getAgentPortalCsrf === 'function' ? window.getAgentPortalCsrf() : '',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify({
                            ack_message_id: latestUnreadMsgId || undefined,
                            mark_safe: Boolean(markSafe),
                            body: markSafe ? "✓ I'm safe now — Command Centre reply received." : undefined,
                            latitude: pos?.lat ?? undefined,
                            longitude: pos?.lng ?? undefined,
                        }),
                    });
                    if (res.ok) {
                        document.getElementById('agent-sos-reply-box')?.classList.add('hidden');
                        latestUnreadMsgId = null;
                    }
                } catch {}
            };

            window.agentSendTextReply = async function () {
                const inp = document.getElementById('agent-quick-reply-input');
                const body = (inp?.value || '').trim();
                if (!body) return;
                const pos = typeof window.getAgentPortalGpsSnapshot === 'function' ? window.getAgentPortalGpsSnapshot() : null;
                try {
                    const res = await fetch('/api/agent/sos-ack', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': typeof window.getAgentPortalCsrf === 'function' ? window.getAgentPortalCsrf() : '',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify({
                            ack_message_id: latestUnreadMsgId || undefined,
                            body,
                            latitude: pos?.lat ?? undefined,
                            longitude: pos?.lng ?? undefined,
                        }),
                    });
                    if (res.ok) {
                        inp.value = '';
                        voiceEngine?.playTone('ok');
                        document.getElementById('agent-sos-reply-box')?.classList.add('hidden');
                    }
                } catch {}
            };

            function scheduleNextDispatchPoll() {
                setTimeout(async () => {
                    await window.pollAgentDispatch();
                    scheduleNextDispatchPoll();
                }, dispatchSosActive ? 3500 : 6000);
            }
            window.pollAgentDispatch().finally(scheduleNextDispatchPoll);
        })();
    </script>
</body>
</html>
