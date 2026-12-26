<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Election War Room Access — ANYI GA EMEYA 2027</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #040907;
            color: #F3F7F6;
        }
        @media (max-width: 767px) {
            input, select { font-size: 16px !important; }
        }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col justify-between relative">
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(60% 45% at 50% 0%, rgba(34,229,122,0.16) 0%, rgba(4,9,7,0) 70%), #040907;"></div>

    <header class="relative z-10 border-b border-white/10 bg-[#050C09]/90 backdrop-blur-xl px-4 py-3">
        <div class="max-w-lg mx-auto flex items-center justify-between gap-2">
            <a href="/" class="text-xs font-extrabold uppercase tracking-wider text-white">
                ANYI GA EMEYA <span class="text-amber-400">2027</span>
            </a>
            <div class="flex items-center gap-2">
                @if(session('admin_logged_in') === true)
                    <a href="/contacts-dashboard" class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-zinc-200 hover:text-amber-300">&larr; CRM</a>
                @endif
                <a href="/" class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-zinc-200 hover:text-[#22E57A]">Home</a>
            </div>
        </div>
    </header>

    <main class="relative z-10 flex-grow flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md bg-[#091410]/95 border border-[#22E57A]/35 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
            <div class="text-center space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-[10px] font-black uppercase tracking-widest text-amber-300">
                    🔒 Restricted Election Situation Room
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">War Room Security Lock</h1>
                <p class="text-xs text-zinc-400 leading-relaxed">
                    Enter the dedicated Election War Room passcode to unlock live collation dashboards for <strong class="text-amber-300">OHANIVO (Jan 16)</strong> and <strong class="text-[#22E57A]">Ebonyi Governorship (Feb 6)</strong>.
                </p>
            </div>

            <!-- Room Destination Selector -->
            <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-black/50 border border-white/10">
                <button type="button" id="dest-ohanivo" onclick="selectRoom('/admin/ohanivo-war-room')"
                    class="py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer {{ $next === '/admin/ohanivo-war-room' ? 'bg-amber-400 text-[#04120B]' : 'text-zinc-300 hover:text-white' }}">
                    ⚡ OHANIVO (Jan 16)
                </button>
                <button type="button" id="dest-gov" onclick="selectRoom('/admin/war-room')"
                    class="py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer {{ $next === '/admin/war-room' ? 'bg-[#22E57A] text-[#04120B]' : 'text-zinc-300 hover:text-white' }}">
                    🏛️ Governor (Feb 6)
                </button>
            </div>

            <form id="war-room-login-form" class="space-y-4">
                <input type="hidden" id="wr-next" value="{{ $next }}">
                <div class="space-y-1.5">
                    <label for="wr-password" class="text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] block">War Room Passcode</label>
                    <div class="relative">
                        <input type="password" id="wr-password" required autocomplete="current-password" placeholder="Enter War Room passcode"
                            class="w-full pl-4 pr-11 py-3 rounded-xl bg-white/[0.06] border border-white/15 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
                        <button type="button" id="wr-toggle-pw" aria-label="Toggle passcode visibility"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-white cursor-pointer">
                            <svg id="wr-eye-open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="wr-eye-closed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="wr-error" class="hidden px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs font-bold"></div>

                <button type="submit" id="wr-submit-btn"
                    class="w-full py-3.5 rounded-xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-[#22E57A]/20 cursor-pointer transition-colors">
                    🔓 Unlock War Room &rarr;
                </button>
            </form>
        </div>
    </main>

    <footer class="relative z-10 text-center py-4 border-t border-white/10 text-[11px] text-zinc-500">
        Encrypted Executive Situation Room • Separate from CRM Login
    </footer>

    <script>
        function selectRoom(path) {
            document.getElementById('wr-next').value = path;
            const oh = document.getElementById('dest-ohanivo');
            const gv = document.getElementById('dest-gov');
            if (path === '/admin/ohanivo-war-room') {
                oh.className = 'py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer bg-amber-400 text-[#04120B]';
                gv.className = 'py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:text-white';
            } else {
                gv.className = 'py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer bg-[#22E57A] text-[#04120B]';
                oh.className = 'py-2 px-3 rounded-xl text-xs font-extrabold transition-colors cursor-pointer text-zinc-300 hover:text-white';
            }
        }

        (function () {
            const pw = document.getElementById('wr-password');
            const errBox = document.getElementById('wr-error');
            const btn = document.getElementById('wr-submit-btn');

            document.getElementById('wr-toggle-pw')?.addEventListener('click', () => {
                const isHidden = pw.type === 'password';
                pw.type = isHidden ? 'text' : 'password';
                document.getElementById('wr-eye-open')?.classList.toggle('hidden', isHidden);
                document.getElementById('wr-eye-closed')?.classList.toggle('hidden', !isHidden);
            });

            document.getElementById('war-room-login-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                errBox.classList.add('hidden');
                btn.disabled = true;
                btn.textContent = 'Verifying Passcode...';
                try {
                    const res = await fetch('/war-room-login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify({
                            password: pw.value,
                            next: document.getElementById('wr-next').value,
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d.success) {
                        window.location.href = d.redirect || '/admin/war-room';
                        return;
                    }
                    errBox.textContent = d.error || (res.status === 429 ? 'Too many attempts. Please wait 1 minute and try again.' : 'Incorrect War Room passcode.');
                    errBox.classList.remove('hidden');
                    pw.value = '';
                    pw.focus();
                } catch {
                    errBox.textContent = 'Connection error. Please try again.';
                    errBox.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                    btn.textContent = '🔓 Unlock War Room →';
                }
            });
        })();
    </script>
</body>
</html>
