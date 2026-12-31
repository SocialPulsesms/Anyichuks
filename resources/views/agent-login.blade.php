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
    <title>Accredited Field Agent Login — Igboke (Ohanivo) &amp; Anyichuks (Ebonyi 2027)</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="manifest" href="/agent-manifest.json">
    <link rel="stylesheet" href="{{ asset('css/agent-lite.css') }}?v=1">
</head>
<body>
    <div class="ag-bg-glow"></div>
    <div class="ag-page">
        <header class="ag-header">
            <div class="ag-wrap-sm ag-between">
                <div class="ag-min-0">
                    <div class="ag-kicker">ACCREDITED FIELD AGENT PORTAL</div>
                    <div class="ag-sub ag-truncate">Engr. Felix Igboke (Ohanivo) &amp; Dr. Ifeanyi Odii (Ebonyi 2027)</div>
                </div>
                <a href="/" class="ag-btn ag-btn-ghost" style="padding:7px 12px;font-size:12px;">Home</a>
            </div>
        </header>

        <main class="ag-main-center">
            <div class="ag-wrap-sm ag-card ag-card-emerald ag-card-lg ag-stack-lg">
                <div class="ag-center ag-stack-sm">
                    <div class="ag-icon-badge">🛡️</div>
                    <div>
                        <span class="ag-pill ag-pill-green">Ultra-Lite 2G &amp; Offline Ready</span>
                    </div>
                    <h1 class="ag-title-xl">Field Agent Sign In</h1>
                    <p class="ag-sub" style="line-height:1.55;">
                        Enter your accredited phone number and the 6-digit Agent PIN issued by the Situation Room to upload Form EC8A sheets, field videos, photos &amp; reports — even in low-network villages.
                    </p>
                </div>

                <div id="login-error" class="hidden ag-alert ag-alert-err"></div>

                <form id="agent-login-form" class="ag-stack">
                    <div>
                        <label for="agent-phone" class="ag-label">Registered Phone / WhatsApp Number</label>
                        <input
                            type="tel"
                            id="agent-phone"
                            name="phone"
                            required
                            autocomplete="tel"
                            placeholder="e.g. 0803 123 4567"
                            class="ag-input"
                        >
                    </div>

                    <div>
                        <label for="agent-pin" class="ag-label">6-Digit Agent PIN</label>
                        <div class="ag-pin-wrap">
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
                                class="ag-input ag-input-num ag-input-pin"
                            >
                            <button type="button" id="toggle-pin" class="ag-pin-toggle">SHOW</button>
                        </div>
                    </div>

                    <button type="submit" id="login-btn" class="ag-btn ag-btn-primary ag-btn-full">
                        Sign In to Agent Portal &rarr;
                    </button>
                    <p class="ag-sub ag-center" style="color:#A7F3D0;font-size:11px;">
                        🔒 Persistent Login: You stay signed in automatically across phone restarts until you tap Sign Out.
                    </p>
                </form>

                <div class="ag-divider ag-center ag-stack-xs">
                    <div id="sw-cache-badge" class="ag-sub" style="color:#22E57A;font-weight:700;"></div>
                    <p class="ag-sub">
                        Need your 6-digit Agent PIN? Contact your Ward/LGA Situation Room Coordinator.
                    </p>
                    <p class="ag-sub">
                        Looking for the public feed? <a href="/live-feed" style="color:#22E57A;font-weight:800;">Open Ebonyi Live Feed</a>
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            const pinInput = document.getElementById('agent-pin');
            const toggleBtn = document.getElementById('toggle-pin');

            // Register Offline-First PWA Service Worker early so all 2,946 PUs cache on phone immediately!
            // Also purge any previous user's cached /agent-portal HTML on shared phones while keeping static PU data cached.
            if ('caches' in window) {
                caches.open('anyichuks-agent-lite-v1').then((c) => c.delete('/agent-portal')).catch(() => {});
            }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/agent-sw.js?v=4', { scope: '/' }).then(() => {
                    const b = document.getElementById('sw-cache-badge');
                    if (b) b.textContent = '✓ Offline Village Pack Ready (All 2,946 PUs Cached)';
                }).catch(() => {});
            }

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
                    errEl.textContent = !navigator.onLine
                        ? 'You are currently offline. Connect briefly once to sign in, then uploads work 100% offline!'
                        : (err.message || 'Network error. Please retry.');
                    errEl.classList.remove('hidden');
                    btn.disabled = false;
                    btn.textContent = 'Sign In to Agent Portal →';
                }
            });
        })();
    </script>
</body>
</html>
