<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>OHANIVO Jan 16 Election — Field Agent Form EC8A Upload</title>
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
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased">
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(60% 45% at 50% 0%, rgba(34,229,122,0.16) 0%, rgba(5,11,8,0) 70%), #050B08;"></div>

    <header class="relative z-10 border-b border-white/10 bg-[#050B08]/90 backdrop-blur-xl px-4 py-3">
        <div class="max-w-xl mx-auto flex items-center justify-between gap-2">
            <div>
                <div class="text-xs font-black uppercase tracking-widest text-[#22E57A]">OHANIVO FEDERAL CONSTITUENCY</div>
                <div class="text-[11px] text-zinc-400">Jan 16, 2027 • Ohaozara • Onicha • Ivo (511 PUs)</div>
            </div>
            <a href="/" class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-bold text-zinc-200 hover:text-[#22E57A]">Home</a>
        </div>
    </header>

    <main class="relative z-10 flex-grow flex items-center justify-center px-3.5 py-6">
        <div class="w-full max-w-xl bg-[#0A1510]/95 border border-[#22E57A]/30 rounded-3xl p-5 sm:p-7 shadow-2xl space-y-5">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-[10px] font-black uppercase tracking-wider text-amber-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                    Polling Unit Agent Portal • Jan 16
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">Upload OHANIVO Form EC8A Sheet</h1>
                <p class="text-xs sm:text-sm text-zinc-400">Snap a clear photo of the signed INEC Form EC8A sheet at your Polling Unit and send directly to the OHANIVO Situation Room.</p>
            </div>

            <div id="oh-alert" class="hidden px-4 py-3 rounded-2xl text-xs sm:text-sm font-bold"></div>

            <form id="oh-ec8a-form" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[#22E57A] block mb-1">Agent Full Name *</label>
                        <input type="text" id="oh-name" required maxlength="120" placeholder="Your Full Name"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white focus:outline-none focus:border-[#22E57A]">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[#22E57A] block mb-1">Phone / WhatsApp</label>
                        <input type="tel" id="oh-phone" maxlength="40" placeholder="0803..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white focus:outline-none focus:border-[#22E57A]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[#22E57A] block mb-1">OHANIVO LGA *</label>
                        <select id="oh-lga" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white focus:outline-none focus:border-[#22E57A]">
                            <option value="" disabled selected>Select LGA *</option>
                            @foreach($lgas as $lga)
                                <option value="{{ $lga }}">{{ $lga }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[#22E57A] block mb-1">Official Ward *</label>
                        <select id="oh-ward" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white focus:outline-none focus:border-[#22E57A] cursor-pointer">
                            <option value="">Select Ward (34 Official Wards)</option>
                        </select>
                        <input type="text" id="oh-ward-other" maxlength="120" placeholder="Enter Ward name"
                            class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                    </div>
                </div>

                <div>
                    <label class="text-[11px] font-bold uppercase text-[#22E57A] block mb-1">Official INEC Polling Unit *</label>
                    <select id="oh-pu" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#07110C] border border-white/15 text-sm text-white focus:outline-none focus:border-[#22E57A] cursor-pointer">
                        <option value="">Select Ward first (511 Official PUs)</option>
                    </select>
                    <input type="text" id="oh-pu-other" maxlength="160" placeholder="Enter Polling Unit name / INEC code"
                        class="hidden mt-2 w-full px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="text-[11px] font-black text-[#22E57A] block mb-1">PDP Votes *</label>
                        <input type="number" id="oh-pdp" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border-2 border-[#22E57A]/50 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="text-[11px] font-black text-sky-300 block mb-1">APC Votes *</label>
                        <input type="number" id="oh-apc" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="text-[11px] font-black text-amber-300 block mb-1">NDC Votes *</label>
                        <input type="number" id="oh-ndc" required min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-amber-400/40 text-base font-mono-num font-bold text-white">
                    </div>
                    <div>
                        <label class="text-[11px] font-black text-zinc-300 block mb-1">Others</label>
                        <input type="number" id="oh-other" min="0" max="50000" value="0"
                            class="w-full px-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/15 text-base font-mono-num font-bold text-white">
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-black/45 border border-dashed border-[#22E57A]/45 space-y-2">
                    <label class="block text-xs font-extrabold text-[#22E57A]">📷 Snap Camera or Choose Signed Form EC8A from Gallery *</label>
                    <input type="file" id="oh-photo" accept="image/*" required class="w-full text-xs text-zinc-300">
                    <img id="oh-preview" src="" alt="Preview" class="hidden w-full max-h-56 object-contain rounded-xl border border-white/15 bg-black/60">
                </div>

                <textarea id="oh-notes" rows="2" maxlength="600" placeholder="Optional remarks (e.g., Peaceful voting, all agents signed)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-sm text-white focus:outline-none"></textarea>

                <button type="submit" id="oh-submit"
                    class="w-full py-3.5 rounded-2xl bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold text-sm uppercase tracking-wider shadow-xl shadow-[#22E57A]/25 cursor-pointer">
                    Send Form EC8A to OHANIVO War Room &rarr;
                </button>
            </form>
        </div>
    </main>

    <script src="{{ asset('js/ebonyi-wards.js') }}?v=4"></script>
    <script>
        (function () {
            const CSRF = '{{ csrf_token() }}';
            if (window.bindEbonyiLocationCascade) {
                window.bindEbonyiLocationCascade({
                    lgaId: 'oh-lga',
                    wardId: 'oh-ward',
                    wardOtherId: 'oh-ward-other',
                    puId: 'oh-pu',
                    puOtherId: 'oh-pu-other',
                    allowedLgas: ['Ohaozara', 'Onicha', 'Ivo'],
                    puPlaceholder: 'Select Ward first (511 Official PUs)'
                });
            }

            document.getElementById('oh-photo')?.addEventListener('change', (e) => {
                const file = e.target.files && e.target.files[0];
                const prev = document.getElementById('oh-preview');
                if (!file || !prev) return;
                const r = new FileReader();
                r.onload = (ev) => { prev.src = ev.target.result; prev.classList.remove('hidden'); };
                r.readAsDataURL(file);
            });

            document.getElementById('oh-ec8a-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('oh-submit');
                const alertEl = document.getElementById('oh-alert');
                const file = document.getElementById('oh-photo')?.files?.[0];
                if (!file) return;

                btn.disabled = true;
                btn.textContent = 'Uploading Form EC8A...';
                alertEl.classList.add('hidden');

                try {
                    const wardVal = window.getSelectedWardValue('oh-ward', 'oh-ward-other');
                    const puVal = window.getSelectedPollingUnitValue('oh-pu', 'oh-pu-other');
                    if (!wardVal || !puVal) {
                        throw new Error('Please select or type both your Official Ward and Polling Unit.');
                    }

                    const fd = new FormData();
                    fd.append('submitter_name', document.getElementById('oh-name').value.trim());
                    fd.append('submitter_phone', document.getElementById('oh-phone').value.trim());
                    fd.append('lga', document.getElementById('oh-lga').value);
                    fd.append('ward', wardVal);
                    fd.append('polling_unit', puVal);
                    fd.append('pdp_votes', document.getElementById('oh-pdp').value || '0');
                    fd.append('apc_votes', document.getElementById('oh-apc').value || '0');
                    fd.append('ndc_votes', document.getElementById('oh-ndc').value || '0');
                    fd.append('other_votes', document.getElementById('oh-other').value || '0');
                    fd.append('notes', document.getElementById('oh-notes').value.trim());
                    fd.append('sheet_image', file);

                    const res = await fetch('/api/ohanivo/ec8a', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: fd,
                    });
                    const d = await res.json().catch(() => ({}));
                    if (!res.ok || !d.success) throw new Error(d.error || d.message || 'Upload failed.');

                    alertEl.className = 'px-4 py-3 rounded-2xl text-xs sm:text-sm font-bold bg-[#22E57A]/15 border border-[#22E57A]/40 text-[#22E57A]';
                    alertEl.textContent = '✓ ' + d.message;
                    alertEl.classList.remove('hidden');
                    document.getElementById('oh-ec8a-form').reset();
                    document.getElementById('oh-lga')?.dispatchEvent(new Event('change'));
                    document.getElementById('oh-preview')?.classList.add('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (err) {
                    alertEl.className = 'px-4 py-3 rounded-2xl text-xs sm:text-sm font-bold bg-rose-500/15 border border-rose-500/40 text-rose-200';
                    alertEl.textContent = err.message || 'Network error. Please retry.';
                    alertEl.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Send Form EC8A to OHANIVO War Room →';
                }
            });
        })();
    </script>
</body>
</html>
