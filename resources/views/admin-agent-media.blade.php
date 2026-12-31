<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Videos &amp; Field Updates — Anyi Ga Emeya 2027</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/jpeg" href="/images/favicon.jpg">
    @vite(['resources/css/app.css'])
    <style>
        body {
            background: radial-gradient(circle at top right, #062116 0%, #030A07 60%, #020604 100%);
            color: #F4F4F5;
        }
        .panel-card {
            background: rgba(8, 22, 16, 0.86);
            border: 1px solid rgba(34, 229, 122, 0.22);
            backdrop-filter: blur(14px);
        }
        .race-tab-active {
            background: #22E57A;
            color: #04120B;
            font-weight: 900;
        }
    </style>
</head>
<body class="has-admin-sidebar antialiased min-h-screen flex flex-col">
    @include('partials.admin-sidebar')

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <!-- Header -->
        <header class="panel-card rounded-3xl p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[11px] font-black uppercase tracking-widest text-[#22E57A]">
                    <span>🎥</span>
                    <span>Dedicated Field Media &amp; Reports Desk</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Agent Videos, Photos &amp; Field Updates</h1>
                <p class="text-xs sm:text-sm text-zinc-300">Review videos, photos, and incident reports sent by accredited polling unit agents across all 13 Ebonyi LGAs, and publish verified updates straight to the live public feed.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="/admin/war-room?open=agents" class="px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-extrabold text-white">
                    👥 Manage Agents
                </a>
                <a href="/admin/agent-gps-map" class="px-3.5 py-2.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-xs font-extrabold text-sky-200">
                    🟢 Find Active Agents
                </a>
                <button type="button" id="am-refresh-btn" onclick="window.loadDedicatedFieldMedia(true)"
                    class="px-4 py-2.5 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">
                    ↻ Refresh Feed
                </button>
            </div>
        </header>

        <!-- Summary Counters -->
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="panel-card rounded-2xl p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total Submissions</div>
                <div id="stat-total" class="text-3xl font-black text-white mt-1">0</div>
            </div>
            <div class="panel-card rounded-2xl p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-cyan-300">Field Videos</div>
                <div id="stat-videos" class="text-3xl font-black text-cyan-300 mt-1">0</div>
            </div>
            <div class="panel-card rounded-2xl p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#22E57A]">Field Photos</div>
                <div id="stat-images" class="text-3xl font-black text-[#22E57A] mt-1">0</div>
            </div>
            <div class="panel-card rounded-2xl p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Files &amp; Docs</div>
                <div id="stat-files" class="text-3xl font-black text-amber-300 mt-1">0</div>
            </div>
            <div class="panel-card rounded-2xl p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-300">SOS / Urgent Alerts</div>
                <div id="stat-sos" class="text-3xl font-black text-rose-400 mt-1">0</div>
            </div>
        </section>

        <!-- Race Switcher + Filters -->
        <section class="panel-card rounded-3xl p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex p-1 rounded-2xl bg-black/50 border border-white/10 gap-1 flex-wrap">
                    <button type="button" id="race-tab-ALL" onclick="window.setMediaRace('ALL')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold text-zinc-200 cursor-pointer race-tab-active">
                        🌍 All Elections
                    </button>
                    <button type="button" id="race-tab-EBONYI_GOV" onclick="window.setMediaRace('EBONYI_GOV')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold text-zinc-200 hover:bg-white/10 cursor-pointer">
                        🏛️ Ebonyi Governorship (Anyichuks)
                    </button>
                    <button type="button" id="race-tab-OHANIVO_REPS" onclick="window.setMediaRace('OHANIVO_REPS')"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold text-zinc-200 hover:bg-white/10 cursor-pointer">
                        ⚡ Ohanivo Jan 16 (Igboke)
                    </button>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <select id="filter-lga" onchange="window.loadDedicatedFieldMedia(false)"
                        class="px-3 py-2 rounded-xl bg-black/60 border border-white/15 text-xs font-bold text-white outline-none focus:border-[#22E57A]">
                        <option value="ALL">All 13 Ebonyi LGAs</option>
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

                    <select id="filter-type" onchange="window.loadDedicatedFieldMedia(false)"
                        class="px-3 py-2 rounded-xl bg-black/60 border border-white/15 text-xs font-bold text-white outline-none focus:border-[#22E57A]">
                        <option value="ALL">All Types</option>
                        <option value="VIDEO">🎥 Videos Only</option>
                        <option value="IMAGE">📸 Photos Only</option>
                        <option value="FILE">📁 Files &amp; Documents</option>
                        <option value="MEDIA">🎬 Videos, Photos &amp; Files</option>
                        <option value="REPORT">📋 Field Reports</option>
                        <option value="SOS">🚨 SOS Alerts</option>
                    </select>
                </div>
            </div>

            <div id="media-feedback" class="hidden rounded-xl px-4 py-2.5 text-xs font-bold"></div>

            <!-- Cards Grid -->
            <div id="dedicated-media-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <div class="col-span-full text-center py-12 text-sm text-zinc-400">Loading agent videos, photos &amp; reports...</div>
            </div>
        </section>
    </main>

    <!-- Full-Size Photo Preview Modal -->
    <div id="photo-lightbox" onclick="if (event.target === this) this.classList.add('hidden');"
        class="hidden fixed inset-0 z-[120] bg-black/90 backdrop-blur-md flex items-center justify-center p-4">
        <div class="relative max-w-4xl w-full flex flex-col items-center gap-3">
            <button type="button" onclick="document.getElementById('photo-lightbox').classList.add('hidden')"
                class="self-end px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-black cursor-pointer">✕ Close</button>
            <img id="photo-lightbox-img" src="" alt="Agent evidence photo" class="max-h-[82vh] w-auto rounded-2xl border border-white/20 shadow-2xl">
        </div>
    </div>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let currentRace = 'ALL';

            function esc(s) {
                return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            function safeMediaUrl(path) {
                if (typeof path !== 'string') return '';
                const clean = path.trim();
                return clean.startsWith('/uploads/') || clean.startsWith('/storage/') ? clean : '';
            }

            function showFb(msg, ok) {
                const el = document.getElementById('media-feedback');
                if (!el) return;
                el.classList.remove('hidden');
                el.className = ok
                    ? 'rounded-xl px-4 py-2.5 text-xs font-bold bg-[#22E57A]/15 border border-[#22E57A]/45 text-[#22E57A]'
                    : 'rounded-xl px-4 py-2.5 text-xs font-bold bg-rose-500/20 border border-rose-500/50 text-rose-200';
                el.textContent = msg;
                setTimeout(() => el.classList.add('hidden'), 4000);
            }

            window.setMediaRace = function (race) {
                currentRace = race;
                ['ALL', 'EBONYI_GOV', 'OHANIVO_REPS'].forEach((r) => {
                    const btn = document.getElementById('race-tab-' + r);
                    if (!btn) return;
                    btn.classList.toggle('race-tab-active', r === race);
                });
                window.loadDedicatedFieldMedia(false);
            };

            window.openPhotoLightbox = function (src) {
                const safe = safeMediaUrl(src);
                if (!safe) return;
                const img = document.getElementById('photo-lightbox-img');
                const box = document.getElementById('photo-lightbox');
                if (img && box) {
                    img.src = safe;
                    box.classList.remove('hidden');
                }
            };

            window.loadDedicatedFieldMedia = async function (manual) {
                const btn = document.getElementById('am-refresh-btn');
                if (manual && btn) { btn.disabled = true; btn.textContent = '↻ Loading...'; }
                const lga = document.getElementById('filter-lga')?.value || 'ALL';
                const type = document.getElementById('filter-type')?.value || 'ALL';
                const grid = document.getElementById('dedicated-media-grid');

                try {
                    const res = await fetch(`/api/admin/field-reports?race=${encodeURIComponent(currentRace)}&lga=${encodeURIComponent(lga)}&type=${encodeURIComponent(type)}&_t=${Date.now()}`, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403) {
                        window.location.href = '/war-room-login?next=' + encodeURIComponent('/admin/agent-media');
                        return;
                    }
                    const d = await res.json();
                    if (!d.success) return;

                    document.getElementById('stat-total').textContent = d.counts?.total ?? 0;
                    document.getElementById('stat-videos').textContent = d.counts?.videos ?? 0;
                    document.getElementById('stat-images').textContent = d.counts?.images ?? 0;
                    const statFilesEl = document.getElementById('stat-files');
                    if (statFilesEl) statFilesEl.textContent = d.counts?.files ?? 0;
                    document.getElementById('stat-sos').textContent = d.counts?.sos ?? 0;

                    const items = d.reports || [];
                    if (!items.length) {
                        grid.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-white/15 bg-black/25 p-10 text-center space-y-2">
                            <div class="text-3xl">🎥</div>
                            <div class="text-sm font-black text-white">No agent videos, photos or reports match this filter yet</div>
                            <div class="text-xs text-zinc-400">Once accredited agents upload from the Agent Portal or Android App, their videos and field updates appear here immediately.</div>
                        </div>`;
                        return;
                    }

                    function formatFileSize(bytes) {
                        const n = Number(bytes || 0);
                        if (!n) return '';
                        if (n < 1024) return n + ' B';
                        if (n < 1024 * 1024) return Math.round(n / 1024) + ' KB';
                        return (n / (1024 * 1024)).toFixed(1) + ' MB';
                    }

                    function docTypeBadge(url) {
                        const u = String(url || '').toLowerCase();
                        if (u.endsWith('.pdf')) return '📄 PDF Document';
                        if (u.endsWith('.doc') || u.endsWith('.docx')) return '📝 Word Document';
                        if (u.endsWith('.xls') || u.endsWith('.xlsx') || u.endsWith('.csv')) return '📊 Spreadsheet / CSV';
                        if (u.endsWith('.txt')) return '📃 Text Report';
                        return '📎 Attached File';
                    }

                    grid.innerHTML = items.map((r) => {
                        const mediaUrl = safeMediaUrl(r.media_path);
                        const isSos = r.report_type === 'SOS' || r.severity === 'CRITICAL';
                        const raceLabel = r.election_race === 'OHANIVO_REPS' ? '⚡ Ohanivo (Igboke)' : '🏛️ Ebonyi Gov (Anyichuks)';
                        let mediaHtml = '';
                        if (mediaUrl) {
                            if (r.media_type === 'video') {
                                mediaHtml = `<video controls preload="metadata" playsinline class="w-full h-52 rounded-2xl bg-black object-cover border border-white/10"><source src="${esc(mediaUrl)}"></video>`;
                            } else if (r.media_type === 'image') {
                                mediaHtml = `<img src="${esc(mediaUrl)}" onclick="window.openPhotoLightbox('${esc(mediaUrl)}')" loading="lazy" alt="${esc(r.title || 'Field photo')}" class="w-full h-52 rounded-2xl object-cover border border-white/10 cursor-zoom-in">`;
                            } else if (r.media_type === 'file') {
                                const isAudio = /\.(mp3|m4a|ogg|wav|webm)$/i.test(mediaUrl);
                                const sz = formatFileSize(r.media_size);
                                mediaHtml = isAudio
                                    ? `<div class="rounded-2xl p-3.5 bg-amber-500/10 border border-amber-400/35 space-y-2">
                                        <div class="flex items-center justify-between text-[11px] font-black text-amber-200"><span>🎙️ Audio Evidence File</span><span>${esc(sz)}</span></div>
                                        <audio controls preload="metadata" src="${esc(mediaUrl)}" class="w-full h-9"></audio>
                                        <a href="${esc(mediaUrl)}" target="_blank" rel="noopener" download class="inline-flex items-center gap-1.5 text-[11px] font-extrabold text-[#22E57A] hover:underline">⬇️ Download Audio File</a>
                                       </div>`
                                    : `<div class="rounded-2xl p-4 bg-amber-500/10 border border-amber-400/35 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-xs font-black text-amber-200">${docTypeBadge(mediaUrl)}</div>
                                            <div class="text-[11px] text-zinc-400 mt-0.5">${sz ? esc(sz) + ' • ' : ''}Uploaded from Field Agent</div>
                                        </div>
                                        <a href="${esc(mediaUrl)}" target="_blank" rel="noopener" download
                                            class="px-3 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-[#04120B] text-[11px] font-black shrink-0">⬇️ Open / Download</a>
                                       </div>`;
                            }
                        }

                        const statusBadge = r.status === 'REVIEWED' || r.status === 'VERIFIED'
                            ? '<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] text-[10px] font-black">✓ Reviewed</span>'
                            : (r.status === 'FLAGGED'
                                ? '<span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 text-[10px] font-black">⚑ Flagged</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-200 text-[10px] font-black">● Pending</span>');

                        return `<article class="rounded-2xl p-4 bg-black/45 border ${isSos ? 'border-rose-500/60' : 'border-white/10'} flex flex-col justify-between gap-3">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full bg-white/10 text-[10px] font-extrabold text-zinc-200">${raceLabel}</span>
                                    <div class="flex items-center gap-1.5">
                                        ${statusBadge}
                                        ${r.is_published_to_feed ? '<span class="px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-300 text-[10px] font-black">🌐 Live Public</span>' : ''}
                                    </div>
                                </div>
                                ${mediaHtml}
                                <div>
                                    <h3 class="text-sm font-black text-white leading-snug">${esc(r.title || r.category || 'Field Agent Update')}</h3>
                                    ${r.notes ? `<p class="text-xs text-zinc-300 mt-1 leading-relaxed">${esc(r.notes)}</p>` : ''}
                                </div>
                                <div class="text-[11px] text-zinc-400 space-y-0.5 pt-1 border-t border-white/10">
                                    <div><strong class="text-zinc-200">${esc(r.agent_name)}</strong> (${esc(r.agent_code)}) • ${esc(r.time_ago)}</div>
                                    <div>📍 ${esc(r.lga || 'Ebonyi')}${r.ward ? ' • ' + esc(r.ward) : ''}${r.polling_unit ? ' • ' + esc(r.polling_unit) : ''}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-white/10">
                                ${r.status !== 'REVIEWED' ? `<button type="button" onclick="window.updateMediaStatus(${r.id}, 'REVIEWED')" class="px-2.5 py-1.5 rounded-xl bg-[#22E57A]/20 hover:bg-[#22E57A]/35 text-[#22E57A] text-[11px] font-black cursor-pointer">✓ Mark Reviewed</button>` : ''}
                                ${!r.is_published_to_feed ? `<button type="button" onclick="window.publishMediaToFeed(${r.id})" class="px-2.5 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 text-sky-200 text-[11px] font-black cursor-pointer">🚀 Publish Live</button>` : ''}
                                ${r.agent_phone ? `<a href="tel:${esc(r.agent_phone)}" class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold">📞 Call</a>` : ''}
                                <button type="button" onclick="window.deleteFieldMedia(${r.id})" class="ml-auto px-2.5 py-1.5 rounded-xl bg-rose-600/20 hover:bg-rose-600/35 text-rose-300 text-[11px] font-extrabold cursor-pointer">🗑️ Delete</button>
                            </div>
                        </article>`;
                    }).join('');
                } catch {
                    showFb('Could not load agent videos right now. Please retry.', false);
                } finally {
                    if (manual && btn) { btn.disabled = false; btn.textContent = '↻ Refresh Feed'; }
                }
            };

            window.updateMediaStatus = async function (id, status) {
                try {
                    const res = await fetch(`/api/admin/field-reports/${id}/status`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({ status }),
                    });
                    if (res.ok) {
                        showFb('✓ Report marked as ' + status, true);
                        window.loadDedicatedFieldMedia(false);
                    }
                } catch {}
            };

            window.publishMediaToFeed = async function (id) {
                if (!confirm('Publish this verified agent update to the public Ebonyi Live Updates page?')) return;
                try {
                    const res = await fetch(`/api/admin/field-reports/${id}/publish`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d.success) {
                        showFb('🚀 Published live to Ebonyi Live Updates!', true);
                        window.loadDedicatedFieldMedia(false);
                    } else {
                        showFb(d.error || 'Could not publish update.', false);
                    }
                } catch {}
            };

            window.deleteFieldMedia = async function (id) {
                if (!confirm('Permanently delete this agent report/media?')) return;
                try {
                    const res = await fetch(`/api/admin/field-reports/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    });
                    if (res.ok) {
                        showFb('🗑️ Report deleted.', true);
                        window.loadDedicatedFieldMedia(false);
                    }
                } catch {}
            };

            window.loadDedicatedFieldMedia(false);
            setInterval(() => window.loadDedicatedFieldMedia(false), 12000);
        })();
    </script>
</body>
</html>
