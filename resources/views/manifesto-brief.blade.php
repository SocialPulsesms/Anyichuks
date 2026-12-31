<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Official 2027 Manifesto &amp; Delivery Brief — Dr. Ifeanyi Chukwuma Odii (Anyi Ga Emeya)</title>
    <meta name="description" content="Printable official summary of the Anyi Ga Emeya 2027 Manifesto and Governor's Delivery Unit plan for Ebonyi State by Dr. Ifeanyi Chukwuma Odii.">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    @vite(['resources/css/app.css'])
    <style>
        body {
            background: #04100B;
            color: #F4F4F5;
        }
        .sheet {
            background: #FFFFFF;
            color: #0F172A;
        }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { background: #FFFFFF !important; color: #0F172A !important; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
            .page-break { break-before: page; }
        }
    </style>
</head>
<body class="antialiased min-h-screen py-6 px-3 sm:px-6">
    <!-- Non-Printable Action Toolbar -->
    <div class="no-print max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-[#082418] border border-[#22E57A]/35 rounded-2xl px-4 py-3">
        <a href="/" class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-200 hover:text-white">
            <span>&larr; Back to Website</span>
        </a>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="/grassroots" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold">
                🌱 Join Grassroots Network
            </a>
            <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-[#22E57A] hover:bg-[#1FD06E] text-[#04120B] text-xs font-black cursor-pointer shadow-lg">
                🖨️ Print / Save as Official PDF
            </button>
        </div>
    </div>

    <!-- Printable Executive A4 Document -->
    <article class="sheet max-w-4xl mx-auto rounded-3xl shadow-2xl border border-slate-200 p-6 sm:p-12 space-y-8">
        <!-- Cover / Masthead -->
        <header class="border-b-4 border-emerald-700 pb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="text-[11px] font-black uppercase tracking-widest text-emerald-700">Ebonyi State Governorship 2027 • Peoples Democratic Party (PDP)</div>
                <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-slate-900">ANYI G’EMEYA 2027</h1>
                <p class="text-sm font-bold text-slate-600">Official Policy Manifesto &amp; Governor’s Delivery Brief — Dr. Ifeanyi Chukwuma Odii</p>
            </div>
            <img src="{{ asset('images/favicon.jpg') }}" alt="Anyi Ga Emeya 2027 Emblem" class="w-16 h-16 rounded-2xl object-cover border-2 border-amber-500 shrink-0">
        </header>

        <!-- Mission Quote -->
        <section class="bg-emerald-50 border-l-4 border-emerald-700 rounded-r-2xl p-5 space-y-2">
            <div class="text-xs font-black uppercase tracking-widest text-emerald-800">Our Promise — “We Will Do It”</div>
            <p class="text-sm text-slate-800 leading-relaxed">
                “As a son of the soil, my promise is rooted in a deep understanding of Ebonyi — more than two decades building businesses across manufacturing, haulage, agro-allied, construction, real estate, and healthcare, and years serving our communities through the Ebele and AnyiChuks Foundation.”
            </p>
            <div class="text-xs font-extrabold text-slate-900">— Dr. Ifeanyi Chukwuma Odii (Anyichuks)</div>
        </section>

        <!-- Ebonyi Reality Snapshot -->
        <section class="space-y-3">
            <h2 class="text-lg font-black text-slate-900 uppercase tracking-wide border-b border-slate-200 pb-1.5">1. Ebonyi State Today: Rich in Land, People &amp; Minerals</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="p-3 rounded-xl bg-slate-100 border border-slate-200">
                    <div class="text-2xl font-black text-emerald-800">3.5M</div>
                    <div class="text-[11px] font-bold text-slate-600">Total Population (1.14M Youth)</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-100 border border-slate-200">
                    <div class="text-2xl font-black text-amber-700">2.6M MT</div>
                    <div class="text-[11px] font-bold text-slate-600">Mineral Production (20+ Types)</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-100 border border-slate-200">
                    <div class="text-2xl font-black text-emerald-800">13 / 171</div>
                    <div class="text-[11px] font-bold text-slate-600">LGAs &amp; Official Wards</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-100 border border-slate-200">
                    <div class="text-2xl font-black text-sky-800">40+</div>
                    <div class="text-[11px] font-bold text-slate-600">Tourism &amp; Heritage Sites</div>
                </div>
            </div>
        </section>

        <!-- 4 Pillars -->
        <section class="space-y-4">
            <h2 class="text-lg font-black text-slate-900 uppercase tracking-wide border-b border-slate-200 pb-1.5">2. The Four-Pillar ANYI Agenda</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl border border-emerald-200 bg-emerald-50/40 space-y-1.5">
                    <div class="text-[11px] font-black uppercase text-emerald-800">Pillar 1</div>
                    <h3 class="text-base font-black text-slate-900">Economic Development &amp; Industry</h3>
                    <p class="text-xs text-slate-700 leading-relaxed">Commercial farming, modern rice/cassava/yam processing, manufacturing clusters, responsible solid-mineral beneficiation, SME credit desks, and tourism — building true internally generated wealth.</p>
                </div>
                <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/40 space-y-1.5">
                    <div class="text-[11px] font-black uppercase text-amber-800">Pillar 2</div>
                    <h3 class="text-base font-black text-slate-900">New &amp; Existing Infrastructure</h3>
                    <p class="text-xs text-slate-700 leading-relaxed">Farm-to-market rural roads, urban broadband, industrial &amp; solar power partnerships, affordable housing, and clean ward water systems built with preventative maintenance units.</p>
                </div>
                <div class="p-4 rounded-2xl border border-sky-200 bg-sky-50/40 space-y-1.5">
                    <div class="text-[11px] font-black uppercase text-sky-800">Pillar 3</div>
                    <h3 class="text-base font-black text-slate-900">Youth, Education &amp; Healthcare</h3>
                    <p class="text-xs text-slate-700 leading-relaxed">Enterprise finance, vocational/tech hubs for 1.14M young Ebonyians aged 15–34, strengthened free public schooling, and equipped primary healthcare centres in every ward.</p>
                </div>
                <div class="p-4 rounded-2xl border border-slate-300 bg-slate-50 space-y-1.5">
                    <div class="text-[11px] font-black uppercase text-slate-700">Pillar 4</div>
                    <h3 class="text-base font-black text-slate-900">Institutions, Rule of Law &amp; Security</h3>
                    <p class="text-xs text-slate-700 leading-relaxed">Merit-based civil service, faster digital land titling, timely justice delivery, open procurement, and community-centred security trusted across all 13 LGAs.</p>
                </div>
            </div>
        </section>

        <!-- Funding & Delivery -->
        <section class="space-y-3">
            <h2 class="text-lg font-black text-slate-900 uppercase tracking-wide border-b border-slate-200 pb-1.5">3. Funding, Execution &amp; Governor’s Delivery Unit</h2>
            <ol class="space-y-2 text-xs sm:text-sm text-slate-700 list-decimal pl-5 leading-relaxed">
                <li><strong>Visionary Leadership:</strong> Direct strategic oversight by the Governor to align annual budgets, institutional priorities, and competent performance-driven appointments.</li>
                <li><strong>Effective &amp; Efficient Execution:</strong> Immediate Day-1 roadmap coordinated by a dedicated <strong>Governor’s Delivery Unit</strong> enforcing signed MDA performance agreements and clear quarterly milestones.</li>
                <li><strong>Transparency &amp; Accountability:</strong> Periodic public progress scorecards on every priority project plus open citizen feedback across all 13 LGAs, 171 Wards, and 2,946 Polling Units.</li>
            </ol>
        </section>

        <!-- Footer -->
        <footer class="pt-5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px] text-slate-600">
            <div><strong>Anyi Ga Emeya 2027 Campaign Organisation</strong> • https://anyigaemeya.org</div>
            <div>Register &amp; Join Your Ward: <strong>anyigaemeya.org/grassroots</strong></div>
        </footer>
    </article>
</body>
</html>
