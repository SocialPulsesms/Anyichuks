<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Accredited Field Agent Login — Igboke (Ohanivo) &amp; Anyichuks (Ebonyi 2027)</title>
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
            input { font-size: 16px !important; }
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased">
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(65% 45% at 50% 0%, rgba(34,229,122,0.18) 0%, rgba(5,11,8,0) 70%), #050B08;"></div>

    <header class="relative z-10 border-b border-white/10 bg-[#050B08]/90 backdrop-blur-xl px-4 py-3">
        <div class="max-w-lg mx-auto flex items-center justify-between gap-2">
            <div>
                <div class="text-xs font-black uppercase tracking-widest text-[#22E57A]">ACCREDITED FIELD AGENT PORTAL</div>
                <div class="text-[11px] text-zinc-400">Engr. Felix Igboke (Ohanivo) &amp; Dr. Ifeanyi Odii (Ebonyi 2027)</div>
            </div>
            <a href="/" class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-zinc-200 hover:text-[#22E57A]">Home</a>
        </div>
    </header>

    <main class="relative z-10 flex-grow flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md bg-[#0A1510]/95 border border-[#22E57A]/35 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
            <div class="text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#22E57A]/15 border border-[#22E57A]/40 flex items-center justify-center text-2xl">
                    🛡️
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#22E57A]/12 border border-[#22E57A]/35 text-[10px] font-black uppercase tracking-wider text-[#22E57A]">
                    Secured Polling Unit &amp; Ward Access
                </span>
                <h1 class="text-2xl font-extrabold text-white">Field Agent Sign In</h1>
                <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                    Enter your accredited phone number and the 6-digit Agent PIN issued by the Situation Room to upload Form EC8A sheets, field videos, photos &amp; reports.
                </p>
            </div>

            <div id="login-error" class="hidden px-4 py-3 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-xs sm:text-sm font-bold text-rose-200"></div>

            <form id="agent-login-form" class="space-y-4">
                <div>
                    <label for="agent-phone" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] mb-1.5">
                        Registered Phone / WhatsApp Number
                    </label>
                    <input
                        type="tel"
                        id="agent-phone"
                        name="phone"
                        required
                        autocomplete="tel"
                        placeholder="e.g. 0803 123 4567"
                        class="w-full px-4 py-3 rounded-xl bg-white/[0.06] border border-white/15 text-sm text-white placeholder:text-zinc-500 focus:outline-none focus:border-[#22E57A]"
                    >
                </div>

                <div>
                    <label for="agent-pin" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#22E57A] mb-1.5">
                        6-Digit Agent PIN
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="agent-pin"
                            name="pin"
                            required
                            inputmode="numeric"
                            pattern="\d{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            placeholder="••••••"
                            class="w-full px-4 py-3 pr-16 rounded-xl bg-white/[0.06] border border-white/15 text-lg font-mono-num font-extrabold tracking-[0.35em] text-white placeholder:text-zinc-500 focus:outline-none focus:border-[#22E57A]"
                        >
                        <button
                            type="button"
                            id="toggle-pin"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-extrabold text-[#22E57A] px-2 py-1 rounded-lg hover:bg-white/5 cursor-pointer"
                        >
                            SHOW
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    id="login-btn"
                    class="w-full py-3.5 rounded-2xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold text-sm uppercase tracking-wider shadow-xl shadow-[#22E57A]/25 transition-colors cursor-pointer"
                >
                    Sign In to Agent Portal &rarr;
                </button>
            </form>

            <div class="pt-4 border-t border-white/10 text-center space-y-1.5">
                <p class="text-[11px] text-zinc-400">
                    Need your 6-digit Agent PIN or accreditation? Contact your Ward/LGA Situation Room Coordinator.
                </p>
                <p class="text-[11px] text-zinc-500">
                    Looking for the public supporter feed? <a href="/live-feed" class="text-[#22E57A] font-bold hover:underline">Open Ebonyi Live Feed</a>
                </p>
            </div>
        </div>
    </main>

    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            const pinInput = document.getElementById('agent-pin');
            const toggleBtn = document.getElementById('toggle-pin');
            toggleBtn?.addEventListener('click', () => {
                const isPass = pinInput.type === 'password';
                pinInput.type = isPass ? 'text' : 'password';
                toggleBtn.textContent = isPass ? 'HIDE' : 'SHOW';
            });

            pinInput?.addEventListener('input', () => {
                pinInput.value = pinInput.value.replace(/\D/g, '').slice(0, 6);
            });

            document.getElementById('agent-login-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('login-btn');
                const errEl = document.getElementById('login-error');
                errEl.classList.add('hidden');
                btn.disabled = true;
                btn.textContent = 'Verifying Agent PIN...';

                try {
                    const res = await fetch('/agent-login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            Accept: 'application/json',
                        },
                        body: JSON.stringify({
                            phone: document.getElementById('agent-phone').value.trim(),
                            pin: pinInput.value.trim(),
                            race: @json($raceHint ?? ''),
                        }),
                    });
                    const d = await res.json().catch(() => ({}));
                    if (!res.ok || !d.success) {
                        throw new Error(d.error || d.message || 'Login failed. Check your phone and 6-digit PIN.');
                    }
                    window.location.href = d.redirect || '/agent-portal';
                } catch (err) {
                    errEl.textContent = err.message || 'Network error. Please retry.';
                    errEl.classList.remove('hidden');
                    btn.disabled = false;
                    btn.textContent = 'Sign In to Agent Portal →';
                }
            });
        })();
    </script>
</body>
</html>
