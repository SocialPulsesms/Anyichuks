@php
    $curPath = '/' . ltrim(request()->path(), '/');
    $isOnWarRoom = in_array($curPath, ['/admin/war-room', '/admin/ohanivo-war-room'], true);
    $warRoomBase = $curPath === '/admin/ohanivo-war-room' ? '/admin/ohanivo-war-room' : '/admin/war-room';
@endphp
<style>
    @media (min-width: 1024px) {
        body.has-admin-sidebar {
            padding-left: 256px !important;
        }
    }
    #exec-admin-sidebar {
        scrollbar-width: thin;
        scrollbar-color: rgba(34,229,122,0.35) transparent;
    }
    .exec-sb-link {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 11px;
        border-radius: 11px;
        font-size: 12px;
        font-weight: 700;
        color: #D4D4D8;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .exec-sb-link:hover {
        background: rgba(255, 255, 255, 0.07);
        color: #FFFFFF;
    }
    .exec-sb-link.is-active {
        background: rgba(34, 229, 122, 0.18);
        border: 1px solid rgba(34, 229, 122, 0.42);
        color: #22E57A;
        font-weight: 800;
    }
    .exec-sb-link.is-active-amber {
        background: rgba(251, 191, 36, 0.18);
        border: 1px solid rgba(251, 191, 36, 0.45);
        color: #FCD34D;
        font-weight: 800;
    }
    .exec-sb-link.is-active-rose {
        background: rgba(244, 63, 94, 0.22);
        border: 1px solid rgba(244, 63, 94, 0.52);
        color: #FDA4AF;
        font-weight: 800;
    }
</style>

<!-- Mobile Sidebar Toggle Pill -->
<button type="button" id="exec-sb-mobile-btn" onclick="window.toggleExecSidebar(true)"
    aria-label="Open Admin Menu"
    class="lg:hidden fixed bottom-4 left-4 z-[95] px-3.5 py-2.5 rounded-2xl bg-[#052417] border border-[#22E57A]/55 text-[#22E57A] text-xs font-extrabold shadow-2xl flex items-center gap-2 cursor-pointer">
    <span>☰</span>
    <span>All Pages</span>
</button>

<!-- Mobile Backdrop -->
<div id="exec-sb-backdrop" onclick="window.toggleExecSidebar(false)"
    class="lg:hidden fixed inset-0 z-[96] bg-black/75 backdrop-blur-sm hidden"></div>

<!-- Fixed Executive Left Sidebar (All Admin & Platform Pages) -->
<aside id="exec-admin-sidebar"
    class="fixed top-0 left-0 bottom-0 z-[97] w-64 bg-[#040D09]/98 border-r border-[#22E57A]/20 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 shadow-2xl">
    <div class="p-4 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
        <a href="/" class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-[#22E57A]/15 border border-[#22E57A]/45 flex items-center justify-center text-sm font-black text-[#22E57A] shrink-0">A</span>
            <div class="min-w-0 leading-tight">
                <div class="text-xs font-extrabold tracking-wide text-white truncate">ANYI GA EMEYA</div>
                <div class="text-[10px] font-bold text-[#22E57A] truncate">Command Navigation</div>
            </div>
        </a>
        <button type="button" onclick="window.toggleExecSidebar(false)"
            class="lg:hidden w-7 h-7 rounded-lg bg-white/10 text-white text-xs font-bold cursor-pointer">✕</button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        <!-- Group 1: Election Situation Rooms -->
        <div class="space-y-1">
            <div class="px-2.5 text-[10px] font-black uppercase tracking-widest text-[#22E57A]/80 mb-1.5">Election War Rooms</div>
            <a href="/admin/war-room" class="exec-sb-link {{ $curPath === '/admin/war-room' ? 'is-active' : '' }}">
                <span>🏛️</span><span>Ebonyi Gov War Room</span>
            </a>
            <a href="/admin/ohanivo-war-room" class="exec-sb-link {{ $curPath === '/admin/ohanivo-war-room' ? 'is-active-amber' : '' }}">
                <span>⚡</span><span>Ohanivo War Room (Jan 16)</span>
            </a>
            <a href="/admin/agent-gps-map" class="exec-sb-link {{ $curPath === '/admin/agent-gps-map' ? 'is-active' : '' }}">
                <span>🟢</span><span>Live Agents GPS Map</span>
            </a>
            <a href="/admin/offline-agents" class="exec-sb-link {{ $curPath === '/admin/offline-agents' ? 'is-active-rose' : '' }}">
                <span>📵</span><span>Offline &amp; Dead Phones</span>
            </a>
            <a href="/admin/grassroots" class="exec-sb-link {{ $curPath === '/admin/grassroots' ? 'is-active' : '' }}">
                <span>🌱</span><span>Grassroots &amp; Recruit Logs</span>
            </a>
            @if($isOnWarRoom)
                <button type="button" onclick="window.toggleExecSidebar(false); window.openAgentManagerModal && window.openAgentManagerModal();"
                    class="exec-sb-link w-full text-left cursor-pointer">
                    <span>👥</span><span>Manage Field Agents</span>
                </button>
            @else
                <a href="/admin/war-room#agent-media-desk" class="exec-sb-link">
                    <span>👥</span><span>Field Agents &amp; Media</span>
                </a>
            @endif
            <a href="{{ $isOnWarRoom ? '#agent-media-desk' : $warRoomBase . '#agent-media-desk' }}"
               onclick="window.toggleExecSidebar(false)" class="exec-sb-link">
                <span>🎥</span><span>Agent Videos &amp; Reports</span>
            </a>
        </div>

        <!-- Group 2: Admin & Intelligence -->
        <div class="space-y-1">
            <div class="px-2.5 text-[10px] font-black uppercase tracking-widest text-amber-300/80 mb-1.5">Admin &amp; Intelligence</div>
            <a href="/contacts-dashboard" class="exec-sb-link {{ $curPath === '/contacts-dashboard' ? 'is-active-amber' : '' }}">
                <span>📬</span><span>Contact Inquiries &amp; CRM</span>
            </a>
            <a href="/admin/media-intelligence" class="exec-sb-link {{ $curPath === '/admin/media-intelligence' ? 'is-active' : '' }}">
                <span>📡</span><span>Media Intelligence</span>
            </a>
            <a href="/admin/media-intelligence/health" class="exec-sb-link {{ $curPath === '/admin/media-intelligence/health' ? 'is-active' : '' }}">
                <span>💓</span><span>Media Intel Health</span>
            </a>
            <a href="/admin/system-health" class="exec-sb-link {{ $curPath === '/admin/system-health' ? 'is-active' : '' }}">
                <span>🖥️</span><span>System Health</span>
            </a>
        </div>

        <!-- Group 3: Field Apps & Public Pages -->
        <div class="space-y-1">
            <div class="px-2.5 text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1.5">Field &amp; Public Pages</div>
            <a href="/agent-login" target="_blank" rel="noopener" class="exec-sb-link">
                <span>🛡️</span><span>Field Agent Portal</span>
            </a>
            <a href="/download/agent-apk" class="exec-sb-link" style="color:#6EE7B7;">
                <span>📲</span><span>Download Android APK</span>
            </a>
            <a href="/live-feed" target="_blank" rel="noopener" class="exec-sb-link">
                <span>🔴</span><span>Ebonyi Live Feed</span>
            </a>
            <a href="/campaign-2027" target="_blank" rel="noopener" class="exec-sb-link">
                <span>🗳️</span><span>Campaign 2027 Hub</span>
            </a>
            <a href="/grassroots" target="_blank" rel="noopener" class="exec-sb-link" style="color:#6EE7B7;">
                <span>🌱</span><span>Public Grassroots Page</span>
            </a>
            <a href="/press" target="_blank" rel="noopener" class="exec-sb-link">
                <span>📰</span><span>Press &amp; Media Kit</span>
            </a>
            <a href="/contact" target="_blank" rel="noopener" class="exec-sb-link">
                <span>📞</span><span>Contact Office</span>
            </a>
            <a href="/" target="_blank" rel="noopener" class="exec-sb-link">
                <span>🌐</span><span>Main Website</span>
            </a>
        </div>
    </nav>

    <div class="p-3 border-t border-white/10 space-y-2 shrink-0 bg-black/40">
        @if($isOnWarRoom)
            <form action="/war-room-logout" method="POST">
                @csrf
                <input type="hidden" name="next" value="{{ $curPath }}">
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/35 text-[11px] font-extrabold text-rose-200 cursor-pointer">
                    🔒 Lock War Room
                </button>
            </form>
        @else
            <form action="/contacts-logout" method="POST">
                @csrf
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/35 text-[11px] font-extrabold text-rose-200 cursor-pointer">
                    🔒 Sign Out Admin
                </button>
            </form>
        @endif
    </div>
</aside>

<script>
    window.toggleExecSidebar = function (open) {
        const sb = document.getElementById('exec-admin-sidebar');
        const bd = document.getElementById('exec-sb-backdrop');
        if (!sb) return;
        if (open) {
            sb.classList.remove('-translate-x-full');
            bd?.classList.remove('hidden');
        } else {
            sb.classList.add('-translate-x-full');
            bd?.classList.add('hidden');
        }
    };
</script>
