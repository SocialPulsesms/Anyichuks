<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Supporters, Recruiters &amp; Activity History | Anyi Ga Emeya 2027</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top right, #082B1B 0%, #030D08 55%, #020805 100%);
            color: #F4F4F5;
            min-height: 100vh;
        }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; }
        .glass-panel {
            background: rgba(6, 20, 14, 0.88);
            border: 1px solid rgba(34, 229, 122, 0.2);
            backdrop-filter: blur(12px);
        }
        .tab-pill {
            padding: 8px 14px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.04);
            color: #D4D4D8;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tab-pill.is-active {
            background: #22E57A;
            border-color: #22E57A;
            color: #04120B;
        }
        .filter-input {
            padding: 8px 12px;
            border-radius: 11px;
            background: rgba(0, 0, 0, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #FFFFFF;
            font-size: 12px;
            outline: none;
        }
        .filter-input:focus { border-color: #22E57A; }
        .filter-input option { background: #05160E; color: #FFFFFF; }
    </style>
</head>
<body class="has-admin-sidebar antialiased">
    @include('partials.admin-sidebar')

    <main class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <!-- Top Header -->
        <header class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/40 text-[10px] font-black uppercase tracking-widest text-[#22E57A]">
                    <span>🌱</span><span>SUPPORTERS &amp; RECRUITMENT RECORDS</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white mt-1.5">Supporters, Recruiters &amp; Full Activity History</h1>
                <p class="text-xs text-zinc-400 mt-0.5">Complete records of everyone who invited others, who they brought in, their Location, LGA, Ward, Polling Unit, and Community Name.</p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="/grassroots" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-extrabold">
                    🌐 Open Public Supporters Page
                </a>
                <a href="/api/admin/grassroots/export?type=recruiters"
                    class="px-3.5 py-2 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 border border-amber-400/45 text-amber-200 text-xs font-extrabold">
                    📥 Download Recruiters (Excel)
                </a>
                <a href="/api/admin/grassroots/export?type=members"
                    class="px-3.5 py-2 rounded-xl bg-[#22E57A]/20 hover:bg-[#22E57A]/35 border border-[#22E57A]/45 text-[#22E57A] text-xs font-extrabold">
                    📥 Download All Supporters (Excel)
                </a>
                <a href="/api/admin/grassroots/export?type=logs"
                    class="px-3.5 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-xs font-extrabold">
                    📥 Download Full History (Excel)
                </a>
                <button type="button" id="btn-sync-gr" onclick="window.loadAdminGrassroots(true)"
                    class="px-3.5 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer">
                    ↻ Refresh List
                </button>
            </div>
        </header>

        <!-- KPI Summary Strip -->
        <section class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3">
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">Total Members</div>
                <div id="kpi-total" class="text-2xl font-black font-mono-num text-[#22E57A] mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-amber-300">Active Recruiters</div>
                <div id="kpi-recruiters" class="text-2xl font-black font-mono-num text-amber-300 mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-sky-300">Recruited Via Team</div>
                <div id="kpi-recruited" class="text-2xl font-black font-mono-num text-sky-300 mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">LGAs Covered</div>
                <div class="text-2xl font-black font-mono-num text-white mt-0.5"><span id="kpi-lgas">0</span><span class="text-xs text-zinc-500">/13</span></div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">Wards Covered</div>
                <div id="kpi-wards" class="text-2xl font-black font-mono-num text-white mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">Polling Units</div>
                <div id="kpi-pus" class="text-2xl font-black font-mono-num text-emerald-300 mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">Communities</div>
                <div id="kpi-communities" class="text-2xl font-black font-mono-num text-amber-200 mt-0.5">0</div>
            </div>
            <div class="glass-panel rounded-2xl p-3.5">
                <div class="text-[10px] font-black uppercase text-zinc-400">Activity Records</div>
                <div id="kpi-logs" class="text-2xl font-black font-mono-num text-zinc-200 mt-0.5">0</div>
            </div>
        </section>

        <!-- Navigation Tabs + Filters Bar -->
        <section class="glass-panel rounded-2xl p-3.5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" data-admintab="recruiters" onclick="window.switchAdminTab('recruiters')" class="tab-pill is-active">🏆 Recruiters &amp; People They Invited</button>
                <button type="button" data-admintab="members" onclick="window.switchAdminTab('members')" class="tab-pill">👥 All Registered Supporters</button>
                <button type="button" data-admintab="logs" onclick="window.switchAdminTab('logs')" class="tab-pill">📜 Full Activity History</button>
                <button type="button" data-admintab="coverage" onclick="window.switchAdminTab('coverage')" class="tab-pill">🗺️ LGA &amp; Community Reach</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <select id="filter-lga" onchange="window.loadAdminGrassroots(false)" class="filter-input">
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
                <input id="filter-search" type="search" placeholder="Search name, code, phone, ward, PU, community..."
                    class="filter-input w-64 sm:w-72">
                <span id="admin-gr-updated" class="text-[11px] text-zinc-400 font-mono-num"></span>
            </div>
        </section>

        <!-- TAB 1: RECRUITERS & THEIR EXACT DOWNLINE (WHO RECRUITED WHOM) -->
        <section id="tab-recruiters" class="space-y-3.5">
            <div id="recruiters-tree-list" class="space-y-3.5">
                <div class="glass-panel rounded-2xl p-8 text-center text-xs text-zinc-400">Loading grassroots recruiters and their recruited teams...</div>
            </div>
        </section>

        <!-- TAB 2: COMPLETE REGISTERED MEMBERS DIRECTORY -->
        <section id="tab-members" class="hidden glass-panel rounded-3xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-black/45 border-b border-white/10 text-[10px] font-black uppercase tracking-wider text-zinc-400">
                            <th class="py-3 px-4">Member &amp; Code</th>
                            <th class="py-3 px-3">Phone</th>
                            <th class="py-3 px-3">LGA / Ward / Polling Unit</th>
                            <th class="py-3 px-3">Community &amp; Location</th>
                            <th class="py-3 px-3">Recruited By</th>
                            <th class="py-3 px-3 text-center">Recruits</th>
                            <th class="py-3 px-3">Registered</th>
                            <th class="py-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="members-table-body" class="divide-y divide-white/5"></tbody>
                </table>
            </div>
        </section>

        <!-- TAB 3: COMPLETE IMMUTABLE RECRUITMENT & ACTIVITY LOGS -->
        <section id="tab-logs" class="hidden glass-panel rounded-3xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-black/45 border-b border-white/10 text-[10px] font-black uppercase tracking-wider text-zinc-400">
                            <th class="py-3 px-4">Timestamp &amp; Event</th>
                            <th class="py-3 px-3">Registered Individual</th>
                            <th class="py-3 px-3">Recruited By</th>
                            <th class="py-3 px-3">LGA / Ward / Polling Unit</th>
                            <th class="py-3 px-3">Community &amp; Exact Location</th>
                            <th class="py-3 px-3">Audit Note &amp; IP</th>
                        </tr>
                    </thead>
                    <tbody id="logs-table-body" class="divide-y divide-white/5"></tbody>
                </table>
            </div>
        </section>

        <!-- TAB 4: LGA & COMMUNITY COVERAGE BREAKDOWN -->
        <section id="tab-coverage" class="hidden glass-panel rounded-3xl p-5 space-y-4">
            <h2 class="text-sm font-black text-white uppercase tracking-wider">🗺️ Ebonyi 13-LGA Grassroots Penetration Breakdown</h2>
            <div id="coverage-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5"></div>
        </section>
    </main>

    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let activeTab = 'recruiters';
            let searchTimer = null;

            function humanChannel(ch) {
                if (ch === 'RECRUITER_ASSISTED') return 'Registered by Team Leader';
                if (ch === 'REFERRAL_LINK') return 'Invited by Link';
                if (ch === 'SELF_WEB') return 'Joined Directly';
                return ch || 'Joined Directly';
            }

            function humanEvent(ev) {
                if (ev === 'RECRUITER_ASSISTED') return 'Team Leader Registered';
                if (ev === 'RECRUITED') return 'Invited Member';
                if (ev === 'REGISTERED') return 'New Member';
                if (ev === 'ADMIN_DELETED') return 'Removed by Office';
                return ev || 'Activity';
            }

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            window.switchAdminTab = function (tab) {
                activeTab = tab;
                ['recruiters', 'members', 'logs', 'coverage'].forEach((t) => {
                    document.getElementById(`tab-${t}`)?.classList.toggle('hidden', t !== tab);
                });
                document.querySelectorAll('[data-admintab]').forEach((b) => {
                    b.classList.toggle('is-active', b.getAttribute('data-admintab') === tab);
                });
            };

            document.getElementById('filter-search')?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => window.loadAdminGrassroots(false), 300);
            });

            window.deleteGrassrootsMember = async function (id, name) {
                if (!confirm(`Delete grassroots record for "${name}"? An audit log entry will be recorded.`)) return;
                try {
                    const res = await fetch(`/api/admin/grassroots/members/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    });
                    if (res.ok) window.loadAdminGrassroots(false);
                } catch {}
            };

            function renderRecruiters(recruiters) {
                const container = document.getElementById('recruiters-tree-list');
                if (!container) return;
                if (!recruiters.length) {
                    container.innerHTML = `<div class="glass-panel rounded-2xl p-10 text-center space-y-2 text-xs text-zinc-400">
                        <div class="text-2xl">🌱</div>
                        <div class="font-bold text-white">No recruiters match this filter yet</div>
                        <div>Share <a href="/grassroots" target="_blank" class="text-[#22E57A] underline font-bold">${esc(window.location.origin)}/grassroots</a> — every individual who recruits others will appear here with their full team tree.</div>
                    </div>`;
                    return;
                }

                container.innerHTML = recruiters.map((r, idx) => `
                    <details class="glass-panel rounded-3xl overflow-hidden" ${idx < 3 ? 'open' : ''}>
                        <summary class="p-4 sm:p-5 cursor-pointer hover:bg-white/[0.03] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 list-none">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-400/20 border border-amber-400/45 text-amber-200 text-[10px] font-black">#${idx + 1} • ${esc(r.rank)}</span>
                                    <span class="font-mono-num text-xs font-black text-[#22E57A]">${esc(r.member_code)}</span>
                                    <span class="text-xs font-bold text-zinc-300">📞 ${esc(r.phone)}</span>
                                </div>
                                <div class="text-base sm:text-lg font-black text-white">${esc(r.full_name)}</div>
                                <div class="text-xs text-zinc-300 flex items-center gap-3 flex-wrap">
                                    <span>🏛️ <strong>${esc(r.lga)}</strong> LGA</span>
                                    <span>• Ward: <strong>${esc(r.ward)}</strong></span>
                                    <span>• PU: <strong>${esc(r.polling_unit)}</strong></span>
                                    <span>• 🏘️ Community: <strong class="text-amber-200">${esc(r.community_name)}</strong></span>
                                </div>
                                <div class="text-[11px] text-sky-200">
                                    📍 Location: ${esc(r.location_text || 'Not specified')}
                                    ${r.latitude != null && r.longitude != null ? `<span class="font-mono-num text-[#22E57A] ml-2">GPS: ${Number(r.latitude).toFixed(5)}, ${Number(r.longitude).toFixed(5)}</span>` : ''}
                                </div>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <div class="px-4 py-2 rounded-2xl bg-[#22E57A]/15 border border-[#22E57A]/40 text-center">
                                    <div class="text-[9px] font-black uppercase text-emerald-200">Total Recruited</div>
                                    <div class="text-2xl font-black font-mono-num text-[#22E57A]">${r.recruits_count}</div>
                                </div>
                                <span class="px-3 py-1.5 rounded-xl bg-white/10 text-xs font-bold text-white">▼ View Recruits</span>
                            </div>
                        </summary>
                        <div class="border-t border-white/10 bg-black/35 p-4 overflow-x-auto">
                            <div class="text-[11px] font-black uppercase tracking-wider text-emerald-300 mb-2.5">
                                👥 Individuals Recruited by ${esc(r.full_name)} (${r.recruits.length} record${r.recruits.length === 1 ? '' : 's'}):
                            </div>
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="text-[10px] font-black uppercase text-zinc-400 border-b border-white/10">
                                        <th class="py-2 pr-3">Recruited Person</th>
                                        <th class="py-2 pr-3">Phone</th>
                                        <th class="py-2 pr-3">LGA / Ward / Polling Unit</th>
                                        <th class="py-2 pr-3">Community &amp; Location</th>
                                        <th class="py-2 pr-3">Method</th>
                                        <th class="py-2">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    ${r.recruits.map((c) => `
                                        <tr class="hover:bg-white/[0.02]">
                                            <td class="py-2.5 pr-3">
                                                <div class="font-extrabold text-white">${esc(c.full_name)}</div>
                                                <div class="font-mono-num text-[10px] text-[#22E57A]">${esc(c.member_code)} ${c.recruits_count > 0 ? `<span class="text-amber-300">• Also recruited ${c.recruits_count}</span>` : ''}</div>
                                            </td>
                                            <td class="py-2.5 pr-3 font-mono-num text-zinc-200">${esc(c.phone)}</td>
                                            <td class="py-2.5 pr-3">
                                                <div class="text-white font-semibold">${esc(c.lga)} • ${esc(c.ward)}</div>
                                                <div class="text-[11px] text-zinc-400">🗳️ ${esc(c.polling_unit)}</div>
                                            </td>
                                            <td class="py-2.5 pr-3">
                                                <div class="text-amber-200 font-bold">🏘️ ${esc(c.community_name)}</div>
                                                <div class="text-[11px] text-zinc-400">📍 ${esc(c.location_text || '--')}${c.latitude != null && c.longitude != null ? ` (${Number(c.latitude).toFixed(4)}, ${Number(c.longitude).toFixed(4)})` : ''}</div>
                                            </td>
                                            <td class="py-2.5 pr-3">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black ${c.channel === 'RECRUITER_ASSISTED' ? 'bg-sky-500/20 text-sky-200' : 'bg-[#22E57A]/15 text-[#22E57A]'}">${esc(humanChannel(c.channel))}</span>
                                            </td>
                                            <td class="py-2.5 text-[11px] text-zinc-400 whitespace-nowrap">${esc(c.created_at)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </details>
                `).join('');
            }

            function renderMembers(members) {
                const tbody = document.getElementById('members-table-body');
                if (!tbody) return;
                if (!members.length) {
                    tbody.innerHTML = `<tr><td colspan="8" class="py-10 text-center text-zinc-400">No grassroots members found matching your filter.</td></tr>`;
                    return;
                }
                tbody.innerHTML = members.map((m) => `
                    <tr class="hover:bg-white/[0.02]">
                        <td class="py-3 px-4">
                            <div class="font-extrabold text-white">${esc(m.full_name)}</div>
                            <div class="font-mono-num text-[10px] text-[#22E57A]">${esc(m.member_code)} • <span class="text-zinc-400">${esc(m.role)}</span></div>
                        </td>
                        <td class="py-3 px-3 font-mono-num text-zinc-200 whitespace-nowrap">
                            <div>${esc(m.phone)}</div>
                            ${m.email ? `<div class="text-[10px] text-zinc-400">${esc(m.email)}</div>` : ''}
                        </td>
                        <td class="py-3 px-3">
                            <div class="text-white font-bold">${esc(m.lga)} • ${esc(m.ward)}</div>
                            <div class="text-[11px] text-zinc-400">🗳️ ${esc(m.polling_unit)}</div>
                        </td>
                        <td class="py-3 px-3">
                            <div class="text-amber-200 font-bold">🏘️ ${esc(m.community_name)}</div>
                            <div class="text-[11px] text-zinc-400">📍 ${esc(m.location_text || '--')}</div>
                            ${m.latitude != null && m.longitude != null ? `<div class="font-mono-num text-[10px] text-sky-300">${Number(m.latitude).toFixed(5)}, ${Number(m.longitude).toFixed(5)}</div>` : ''}
                        </td>
                        <td class="py-3 px-3">
                            ${m.recruited_by_name
                                ? `<div class="text-[#22E57A] font-extrabold">${esc(m.recruited_by_name)}</div><div class="font-mono-num text-[10px] text-zinc-400">${esc(m.recruited_by_code)} (${esc(humanChannel(m.registration_channel))})</div>`
                                : `<span class="px-2 py-0.5 rounded-full bg-white/10 text-zinc-300 text-[10px] font-bold">Joined Directly</span>`}
                        </td>
                        <td class="py-3 px-3 text-center font-mono-num font-black ${m.recruits_count > 0 ? 'text-amber-300 text-sm' : 'text-zinc-500'}">${m.recruits_count}</td>
                        <td class="py-3 px-3 text-[11px] text-zinc-400 whitespace-nowrap">${esc(m.created_at)}</td>
                        <td class="py-3 px-3 text-right">
                            <button type="button" data-name="${esc(m.full_name)}" onclick="window.deleteGrassrootsMember(${m.id}, this.dataset.name)"
                                class="px-2.5 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 text-[10px] font-bold cursor-pointer">Delete</button>
                        </td>
                    </tr>
                `).join('');
            }

            function renderLogs(logs) {
                const tbody = document.getElementById('logs-table-body');
                if (!tbody) return;
                if (!logs.length) {
                    tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-zinc-400">No recruitment log entries yet.</td></tr>`;
                    return;
                }
                tbody.innerHTML = logs.map((l) => {
                    const badgeCls = l.event_type === 'RECRUITED'
                        ? 'bg-[#22E57A]/20 text-[#22E57A]'
                        : (l.event_type === 'RECRUITER_ASSISTED'
                            ? 'bg-sky-500/20 text-sky-200'
                            : (l.event_type === 'ADMIN_DELETED' ? 'bg-rose-500/25 text-rose-200' : 'bg-white/10 text-zinc-200'));
                    return `<tr class="hover:bg-white/[0.02]">
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black ${badgeCls}">${esc(humanEvent(l.event_type))}</span>
                            <div class="text-[10px] font-mono-num text-zinc-400 mt-1">${esc(l.created_at)}</div>
                        </td>
                        <td class="py-3 px-3">
                            <div class="font-extrabold text-white">${esc(l.member_name)}</div>
                            <div class="font-mono-num text-[10px] text-[#22E57A]">${esc(l.member_code)} • ${esc(l.member_phone || '')}</div>
                        </td>
                        <td class="py-3 px-3">
                            ${l.recruiter_name
                                ? `<div class="font-extrabold text-amber-200">${esc(l.recruiter_name)}</div><div class="font-mono-num text-[10px] text-zinc-400">${esc(l.recruiter_code)}</div>`
                                : `<span class="text-zinc-500">— Direct —</span>`}
                        </td>
                        <td class="py-3 px-3">
                            <div class="text-white font-bold">${esc(l.lga)} • ${esc(l.ward || '--')}</div>
                            <div class="text-[11px] text-zinc-400">🗳️ ${esc(l.polling_unit || '--')}</div>
                        </td>
                        <td class="py-3 px-3">
                            <div class="text-amber-200 font-bold">🏘️ ${esc(l.community_name || '--')}</div>
                            <div class="text-[11px] text-zinc-400">📍 ${esc(l.location_text || '--')}</div>
                            ${l.latitude != null && l.longitude != null ? `<div class="font-mono-num text-[10px] text-sky-300">${Number(l.latitude).toFixed(5)}, ${Number(l.longitude).toFixed(5)}</div>` : ''}
                        </td>
                        <td class="py-3 px-3 max-w-xs">
                            <div class="text-[11px] text-zinc-200">${esc(l.notes || '')}</div>
                            ${l.ip_address ? `<div class="font-mono-num text-[10px] text-zinc-500 mt-0.5">IP: ${esc(l.ip_address)}</div>` : ''}
                        </td>
                    </tr>`;
                }).join('');
            }

            function renderCoverage(list) {
                const grid = document.getElementById('coverage-grid');
                if (!grid) return;
                if (!list.length) {
                    grid.innerHTML = `<div class="col-span-full text-center py-8 text-xs text-zinc-400">No LGA coverage data yet.</div>`;
                    return;
                }
                grid.innerHTML = list.map((row) => `
                    <div class="rounded-2xl bg-black/40 border border-white/10 p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-black text-white">${esc(row.lga)} LGA</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#22E57A]/20 text-[#22E57A] font-mono-num text-xs font-black">${row.members} members</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px] text-zinc-300">
                            <div>🏆 Recruiters: <strong class="text-amber-300">${row.recruiters}</strong></div>
                            <div>🤝 Recruited: <strong class="text-sky-300">${row.recruited}</strong></div>
                            <div>🗺️ Wards: <strong class="text-white">${row.wards}</strong></div>
                            <div>🏘️ Communities: <strong class="text-amber-200">${row.communities}</strong></div>
                        </div>
                    </div>
                `).join('');
            }

            window.loadAdminGrassroots = async function (showBtnFeedback) {
                const btn = document.getElementById('btn-sync-gr');
                if (showBtnFeedback && btn) { btn.disabled = true; btn.textContent = '⟳ Syncing...'; }

                const lga = document.getElementById('filter-lga')?.value || 'ALL';
                const q = (document.getElementById('filter-search')?.value || '').trim();

                try {
                    const res = await fetch(`/api/admin/grassroots/overview?lga=${encodeURIComponent(lga)}&q=${encodeURIComponent(q)}&_t=${Date.now()}`, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (res.status === 403 || res.status === 401) {
                        window.location.href = '/war-room-login?next=' + encodeURIComponent('/admin/grassroots');
                        return;
                    }
                    const d = await res.json();
                    if (!d.success) return;

                    const s = d.summary || {};
                    document.getElementById('kpi-total').textContent = (s.total_members ?? 0).toLocaleString();
                    document.getElementById('kpi-recruiters').textContent = (s.total_recruiters ?? 0).toLocaleString();
                    document.getElementById('kpi-recruited').textContent = (s.total_recruited ?? 0).toLocaleString();
                    document.getElementById('kpi-lgas').textContent = s.lgas_covered ?? 0;
                    document.getElementById('kpi-wards').textContent = s.wards_covered ?? 0;
                    document.getElementById('kpi-pus').textContent = s.polling_units_covered ?? 0;
                    document.getElementById('kpi-communities').textContent = s.communities_covered ?? 0;
                    document.getElementById('kpi-logs').textContent = (s.total_logs ?? 0).toLocaleString();

                    renderRecruiters(d.recruiters || []);
                    renderMembers(d.members || []);
                    renderLogs(d.logs || []);
                    renderCoverage(d.lga_breakdown || []);

                    const ts = document.getElementById('admin-gr-updated');
                    if (ts) ts.textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                } finally {
                    if (showBtnFeedback && btn) {
                        btn.textContent = '✓ Updated';
                        setTimeout(() => { btn.textContent = '↻ Refresh List'; btn.disabled = false; }, 1200);
                    }
                }
            };

            window.loadAdminGrassroots(false);
            setInterval(() => window.loadAdminGrassroots(false), 15000);
        })();
    </script>
</body>
</html>
