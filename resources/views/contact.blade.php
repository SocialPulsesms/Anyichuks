<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Anyichuks Executive AI &amp; Contact — Dr. Ifeanyi Chukwuma Odii</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #060B09;
            color: #F3F7F6;
            overflow-x: clip;
            -webkit-tap-highlight-color: transparent;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }
        @media (max-width: 767px) {
            input, textarea, select { font-size: 16px !important; }
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.02); }
        ::-webkit-scrollbar-thumb { background: rgba(34, 229, 122, 0.35); border-radius: 99px; }

        .dot-bounce { animation: dotBounce 1.3s infinite ease-in-out both; }
        .dot-bounce:nth-child(1) { animation-delay: -0.28s; }
        .dot-bounce:nth-child(2) { animation-delay: -0.14s; }
        @keyframes dotBounce {
            0%, 80%, 100% { transform: scale(0.3); opacity: 0.4; }
            40% { transform: scale(1); opacity: 1; }
        }
        @keyframes msgPop {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .msg-pop { animation: msgPop 0.24s ease-out both; }
    </style>
</head>

<body class="antialiased text-white min-h-screen flex flex-col bg-[#060B09]">

    <!-- Clean Ambient Glow -->
    <div class="fixed inset-0 pointer-events-none z-0"
         style="background: radial-gradient(55% 45% at 50% 0%, rgba(34,229,122,0.13) 0%, rgba(6,11,9,0) 70%), #060B09;"></div>

    <!-- Minimal Top Header -->
    <header class="sticky top-0 z-30 w-full bg-[#060B09]/92 backdrop-blur-xl border-b border-white/[0.08] px-4 sm:px-6 lg:px-10 py-3">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <a href="/" class="inline-flex items-center gap-1.5 text-zinc-300 hover:text-[#22E57A] font-bold text-sm transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Home</span>
            </a>

            <a href="/" class="text-sm sm:text-base font-extrabold tracking-tight text-white uppercase truncate">
                ANYI GA EMEYA <span class="text-[#22E57A]">2027</span>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a href="/live-feed" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-rose-600/15 hover:bg-rose-600 border border-rose-500/40 text-rose-300 hover:text-white text-xs font-extrabold transition-colors">
                    <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping"></span>
                    <span>Live Feed</span>
                </a>
                <a href="/contacts-login" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-[#22E57A]/15 border border-white/10 hover:border-[#22E57A]/40 text-zinc-200 hover:text-[#22E57A] text-xs font-bold transition-colors">
                    <span>Admin</span>
                </a>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT: SIDE-BY-SIDE AI STUDIO + OFFICIAL CONTACT OFFICE -->
    <main class="relative z-10 flex-grow w-full max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-10 py-5 lg:py-8 flex items-center">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 w-full items-stretch">

        <!-- =================================================================== -->
        <!-- LEFT (7 COLS): CLEAN, SPACIOUS, INTERACTIVE ANYICHUKS AI STUDIO     -->
        <!-- =================================================================== -->
        <section id="panel-ai" class="lg:col-span-7 flex flex-col bg-[#0A130F]/95 border border-[#22E57A]/22 rounded-3xl overflow-hidden shadow-2xl h-[600px] sm:h-[660px] lg:h-[700px]">

            <!-- Sleek Minimal AI Header -->
            <div class="px-4 sm:px-6 py-3.5 bg-gradient-to-r from-[#0F2119] to-[#0A140F] border-b border-white/[0.08] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative w-10 h-10 rounded-full bg-[#22E57A]/15 border-2 border-[#22E57A]/60 flex items-center justify-center shrink-0">
                        <span class="text-[#22E57A] font-black text-sm">AI</span>
                        <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-[#22E57A] border-2 border-[#0A130F]"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-sm sm:text-base font-extrabold text-white truncate">Anyichuks AI</h1>
                            <span class="px-2 py-0.5 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/35 text-[10px] font-black text-[#22E57A] uppercase">Gemini 2.5</span>
                        </div>
                        <p class="text-xs text-zinc-400 truncate">Dr. Ifeanyi Chukwuma Odii • Official Executive Assistant</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <!-- Quick Language Toggle -->
                    <select id="ai-lang-mode" aria-label="Preferred language"
                        class="px-2.5 py-1.5 rounded-xl bg-white/[0.06] border border-white/12 text-xs font-bold text-zinc-200 focus:outline-none focus:border-[#22E57A] cursor-pointer">
                        <option value="auto" class="bg-[#0A130F]">Auto Lang</option>
                        <option value="en" class="bg-[#0A130F]">English</option>
                        <option value="ig" class="bg-[#0A130F]">Asụsụ Igbo</option>
                        <option value="pcm" class="bg-[#0A130F]">Pidgin</option>
                    </select>
                    <button type="button" id="ai-reset-btn"
                        class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.14] border border-white/12 text-xs font-bold text-zinc-200 transition-colors cursor-pointer">
                        ↺ New
                    </button>
                </div>
            </div>

            <!-- Chat Stream Area -->
            <div id="ai-chat-messages" class="flex-1 overflow-y-auto px-4 sm:px-6 py-5 space-y-5 flex flex-col">
                <!-- Clean Zero-Clutter Starter Hero (Auto-hides after first message!) -->
                <div id="ai-empty-hero" class="my-auto py-4 sm:py-6 flex flex-col items-center text-center space-y-6">
                    <div class="space-y-2 max-w-lg">
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                            Ask <span class="text-[#22E57A]">Anyichuks AI</span> Anything
                        </h2>
                        <p class="text-sm sm:text-base text-zinc-400">
                            Direct, intelligent answers to your exact question — in English, Igbo, or Pidgin.
                        </p>
                    </div>

                    <!-- 4 Clean Interactive Starter Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full max-w-2xl text-left">
                        <button type="button" data-prompt="How will Dr. Odii fund 40,000 jobs in Ebonyi without heavy debt?"
                            class="quick-prompt-btn group p-4 rounded-2xl bg-white/[0.04] hover:bg-[#22E57A]/12 border border-white/10 hover:border-[#22E57A]/50 transition-all cursor-pointer flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-[#22E57A]/15 text-lg flex items-center justify-center shrink-0">📊</span>
                            <div>
                                <div class="text-sm font-extrabold text-white group-hover:text-[#22E57A]">40,000 Jobs Plan</div>
                                <div class="text-xs text-zinc-400">Funding &amp; sector chart</div>
                            </div>
                        </button>

                        <button type="button" data-prompt="Show me the verified impact of Ebele & Anyichuks Foundation."
                            class="quick-prompt-btn group p-4 rounded-2xl bg-white/[0.04] hover:bg-[#22E57A]/12 border border-white/10 hover:border-[#22E57A]/50 transition-all cursor-pointer flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-amber-400/15 text-lg flex items-center justify-center shrink-0">🏠</span>
                            <div>
                                <div class="text-sm font-extrabold text-white group-hover:text-[#22E57A]">140+ Free Homes</div>
                                <div class="text-xs text-zinc-400">Philanthropy proof</div>
                            </div>
                        </button>

                        <button type="button" data-prompt="What is the latest news about Dr. Ifeanyi Odii right now?"
                            class="quick-prompt-btn group p-4 rounded-2xl bg-white/[0.04] hover:bg-[#22E57A]/12 border border-white/10 hover:border-[#22E57A]/50 transition-all cursor-pointer flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-cyan-400/15 text-lg flex items-center justify-center shrink-0">📰</span>
                            <div>
                                <div class="text-sm font-extrabold text-white group-hover:text-[#22E57A]">Latest 2027 News</div>
                                <div class="text-xs text-zinc-400">Live synced headlines</div>
                            </div>
                        </button>

                        <button type="button" data-prompt="Kedu atụmatụ Dr. Odii nwere maka ndị Ebonyi na 2027?"
                            class="quick-prompt-btn group p-4 rounded-2xl bg-white/[0.04] hover:bg-[#22E57A]/12 border border-white/10 hover:border-[#22E57A]/50 transition-all cursor-pointer flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-emerald-400/15 text-lg flex items-center justify-center shrink-0">🇳🇬</span>
                            <div>
                                <div class="text-sm font-extrabold text-white group-hover:text-[#22E57A]">Speak Asụsụ Igbo</div>
                                <div class="text-xs text-zinc-400">Atụmatụ 2027 n’Igbo</div>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Interactive Input Bar with Voice Mic -->
            <form id="ai-chat-form" class="p-3.5 sm:p-4 bg-[#070E0B] border-t border-white/10 flex items-center gap-2 shrink-0">
                <button type="button" id="ai-mic-btn" title="Speak your question"
                    class="w-11 h-11 rounded-xl bg-white/[0.06] hover:bg-white/[0.14] border border-white/12 text-zinc-200 flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                    🎤
                </button>
                <input type="text" id="ai-chat-input" placeholder="Ask any question..."
                    class="flex-1 min-w-0 bg-white/[0.05] border border-white/12 rounded-xl px-4 py-3 text-base text-white placeholder-zinc-400 focus:outline-none focus:border-[#22E57A] transition-colors"
                    autocomplete="off" required>
                <button type="submit" id="ai-send-btn"
                    class="px-5 py-3 bg-[#22E57A] hover:bg-[#1AD46E] disabled:opacity-50 text-[#04120B] font-extrabold rounded-xl text-sm transition-all active:scale-95 flex items-center gap-1.5 shrink-0 cursor-pointer">
                    <span>Ask</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </form>
        </section>

        <!-- =================================================================== -->
        <!-- RIGHT (5 COLS): OFFICIAL EXECUTIVE CONTACT FORM (SIDE-BY-SIDE)      -->
        <!-- =================================================================== -->
        <section id="panel-form" class="lg:col-span-5 flex flex-col justify-between bg-[#0A130F]/95 border border-white/12 rounded-3xl p-5 sm:p-7 shadow-2xl w-full relative overflow-hidden lg:h-[700px]">
            <div id="contact-form-container" class="flex flex-col h-full justify-between space-y-4">
                <div class="space-y-4 overflow-y-auto pr-0.5">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-white">Contact Office</h2>
                        <p class="text-sm text-zinc-400 mt-1">Direct message to Dr. Ifeanyi Chukwuma Odii's executive team.</p>
                    </div>

                    <form id="contact-form" class="space-y-3.5">
                        <div>
                            <label for="name" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Full Name</label>
                            <input type="text" id="name" required placeholder="e.g. Chief John Doe"
                                class="w-full bg-white/[0.05] border border-white/12 rounded-xl px-4 py-2.5 text-sm sm:text-base text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="email" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Email</label>
                                <input type="email" id="email" required placeholder="john@example.com"
                                    class="w-full bg-white/[0.05] border border-white/12 rounded-xl px-3.5 py-2.5 text-sm sm:text-base text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
                            </div>
                            <div>
                                <label for="phone" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Phone / WhatsApp</label>
                                <input type="tel" id="phone" required placeholder="+234 803..."
                                    class="w-full bg-white/[0.05] border border-white/12 rounded-xl px-3.5 py-2.5 text-sm sm:text-base text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A]">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="location" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Local Government Area</label>
                                <select id="location" required
                                    class="w-full bg-[#0A130F] border border-white/12 rounded-xl px-3.5 py-2.5 text-sm sm:text-base text-white focus:outline-none focus:border-[#22E57A]">
                                    <option value="" disabled selected>Select LGA</option>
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
                                    <option value="Onicha (Onicha Igboeze)">Onicha (Onicha Igboeze)</option>
                                    <option value="Diaspora / Outside Ebonyi">Diaspora / Outside Ebonyi</option>
                                </select>
                            </div>
                            <div>
                                <label for="reason" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Purpose</label>
                                <select id="reason" required
                                    class="w-full bg-[#0A130F] border border-white/12 rounded-xl px-3.5 py-2.5 text-sm sm:text-base text-white focus:outline-none focus:border-[#22E57A]">
                                    <option value="" disabled selected>Select reason</option>
                                    <option value="Business Partnership">Business Partnership</option>
                                    <option value="Philanthropy / Sponsorship">Philanthropy / Sponsorship</option>
                                    <option value="Political Engagement">Political Engagement</option>
                                    <option value="Media & Press Inquiry">Media &amp; Press Inquiry</option>
                                    <option value="Other Inquiries">Other Inquiries</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="message" class="text-xs font-bold text-[#22E57A] uppercase tracking-wider block mb-1">Your Message</label>
                            <textarea id="message" required rows="4" placeholder="Write your message clearly..."
                                class="w-full bg-white/[0.05] border border-white/12 rounded-xl px-4 py-2.5 text-sm sm:text-base text-white placeholder-zinc-500 focus:outline-none focus:border-[#22E57A] resize-none"></textarea>
                        </div>
                    </form>
                </div>

                <div class="pt-3 border-t border-white/[0.08] space-y-2.5 shrink-0">
                    <div id="contact-inline-error" class="hidden px-4 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-300 text-xs sm:text-sm font-bold"></div>
                    <button type="button" id="submit-contact-btn"
                        class="w-full py-3.5 bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold tracking-wider uppercase rounded-xl text-sm shadow-xl shadow-[#22E57A]/20 transition-all cursor-pointer">
                        Submit Official Inquiry &rarr;
                    </button>
                </div>
            </div>

            <!-- Sending Overlay -->
            <div id="contact-sending-container" class="hidden absolute inset-0 bg-black/90 flex flex-col items-center justify-center p-8 text-center rounded-3xl z-20">
                <div class="w-14 h-14 rounded-full border-4 border-[#22E57A]/20 border-t-[#22E57A] animate-spin mb-4"></div>
                <h3 class="text-lg font-extrabold text-white">Sending Inquiry...</h3>
            </div>

            <!-- Success Receipt -->
            <div id="contact-success-container" class="hidden absolute inset-0 bg-[#07110C] flex flex-col items-center justify-center p-6 sm:p-8 text-center rounded-3xl z-20 space-y-5">
                <div class="w-16 h-16 rounded-full bg-[#22E57A]/15 border-2 border-[#22E57A] flex items-center justify-center text-[#22E57A] text-2xl font-black">✓</div>
                <div class="space-y-1">
                    <h3 class="text-2xl font-extrabold text-white">Message Sent!</h3>
                    <p class="text-sm text-zinc-300">Thank you, <span id="success-client-name" class="font-bold text-[#22E57A]">---</span>.</p>
                </div>
                <div class="w-full max-w-sm bg-white/[0.04] border border-white/10 rounded-2xl p-4 text-left space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-zinc-400">Ref ID:</span><span id="success-ref-id" class="font-mono-num text-[#22E57A] font-bold">---</span></div>
                    <div class="flex justify-between"><span class="text-zinc-400">Purpose:</span><span id="success-purpose" class="text-white font-semibold">---</span></div>
                    <div class="flex justify-between"><span class="text-zinc-400">Email:</span><span id="success-email" class="text-zinc-200 truncate max-w-[200px]">---</span></div>
                </div>
                <button type="button" onclick="window.location.reload()" class="px-6 py-3 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold text-sm cursor-pointer">
                    Done
                </button>
            </div>
        </section>

        </div>
    </main>

    <script>
        (function () {

            const chatMessages = document.getElementById('ai-chat-messages');
            const chatForm = document.getElementById('ai-chat-form');
            const chatInput = document.getElementById('ai-chat-input');
            const sendBtn = document.getElementById('ai-send-btn');
            const resetBtn = document.getElementById('ai-reset-btn');
            const micBtn = document.getElementById('ai-mic-btn');
            const langSelect = document.getElementById('ai-lang-mode');
            const emptyHeroHtml = document.getElementById('ai-empty-hero')?.outerHTML || '';

            let chatHistory = [];
            let isAiBusy = false;

            const escHtml = (s) => String(s ?? '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

            function renderMarkdown(rawText) {
                const lines = String(rawText || '').replace(/\r\n/g, '\n').split('\n');
                let html = '';
                let listType = null; // 'ul' | 'ol'
                let i = 0;

                const closeList = () => {
                    if (listType === 'ul') html += '</ul>';
                    else if (listType === 'ol') html += '</ol>';
                    listType = null;
                };

                const inline = (t) => escHtml(t)
                    .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-white/10 text-[#22E57A] font-mono text-[13px]">$1</code>')
                    .replace(/\*\*(.+?)\*\*/g, '<strong class="text-white font-bold">$1</strong>')
                    .replace(/\*(.+?)\*/g, '<em class="text-amber-200">$1</em>');

                while (i < lines.length) {
                    const l = lines[i].trim();

                    if (!l) {
                        closeList();
                        i++;
                        continue;
                    }

                    // Fenced code block detection
                    if (l.startsWith('```')) {
                        closeList();
                        i++;
                        const codeLines = [];
                        while (i < lines.length && !lines[i].trim().startsWith('```')) {
                            codeLines.push(lines[i]);
                            i++;
                        }
                        if (i < lines.length) i++;
                        html += `<pre class="overflow-x-auto my-2.5 p-3.5 rounded-xl bg-black/60 border border-white/12 text-xs sm:text-sm font-mono text-[#22E57A] leading-relaxed"><code>${escHtml(codeLines.join('\n'))}</code></pre>`;
                        continue;
                    }

                    if (/^---+$/.test(l)) {
                        closeList();
                        html += '<hr class="border-white/12 my-3">';
                        i++;
                        continue;
                    }

                    // Markdown table detection
                    if (l.includes('|') && i + 1 < lines.length && /^\|?[\s:-]+\|[\s|:-]+$/.test(lines[i + 1].trim())) {
                        closeList();
                        const parseCells = (row) => row.replace(/^\||\|$/g, '').split('|').map(c => c.trim());
                        const headers = parseCells(l);
                        i += 2;
                        let bodyRows = '';
                        while (i < lines.length && lines[i].trim().includes('|')) {
                            const cells = parseCells(lines[i].trim());
                            bodyRows += '<tr class="border-t border-white/10">' +
                                cells.map(c => `<td class="px-3 py-2 text-sm text-zinc-200">${inline(c)}</td>`).join('') +
                                '</tr>';
                            i++;
                        }
                        html += `<div class="overflow-x-auto my-2.5 rounded-xl border border-white/12 bg-black/35">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-white/[0.06]">
                                    <tr>${headers.map(h => `<th class="px-3 py-2 text-xs font-extrabold uppercase tracking-wider text-[#22E57A]">${inline(h)}</th>`).join('')}</tr>
                                </thead>
                                <tbody>${bodyRows}</tbody>
                            </table>
                        </div>`;
                        continue;
                    }

                    if (/^#{1,3}\s+/.test(l)) {
                        closeList();
                        html += `<h4 class="text-base font-extrabold text-white pt-2 pb-0.5">${inline(l.replace(/^#{1,3}\s+/, ''))}</h4>`;
                    } else if (/^>\s+/.test(l)) {
                        closeList();
                        html += `<blockquote class="border-l-2 border-[#22E57A] pl-3.5 py-1 my-1.5 text-zinc-300 italic">${inline(l.replace(/^>\s+/, ''))}</blockquote>`;
                    } else if (/^[-•*]\s+/.test(l)) {
                        if (listType !== 'ul') {
                            closeList();
                            html += '<ul class="space-y-2 my-2">';
                            listType = 'ul';
                        }
                        html += `<li class="flex items-start gap-2.5 text-zinc-100"><span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] mt-2.5 shrink-0"></span><span>${inline(l.replace(/^[-•*]\s+/, ''))}</span></li>`;
                    } else if (/^\d+\.\s+/.test(l)) {
                        if (listType !== 'ol') {
                            closeList();
                            html += '<ol class="space-y-2 my-2 list-decimal list-inside marker:text-[#22E57A] marker:font-bold">';
                            listType = 'ol';
                        }
                        html += `<li class="text-zinc-100 leading-7">${inline(l.replace(/^\d+\.\s+/, ''))}</li>`;
                    } else {
                        closeList();
                        html += `<p class="text-zinc-100">${inline(l)}</p>`;
                    }
                    i++;
                }
                closeList();
                return html;
            }

            function renderChart(chart) {
                if (!chart || !Array.isArray(chart.items) || chart.items.length < 2) return '';
                const maxVal = Math.max(...chart.items.map(i => Number(i.value) || 0), 1);
                const pal = {
                    emerald: ['from-[#22E57A] to-emerald-400', 'text-[#22E57A]'],
                    amber: ['from-amber-400 to-yellow-300', 'text-amber-300'],
                    cyan: ['from-cyan-400 to-sky-300', 'text-cyan-300'],
                    rose: ['from-rose-500 to-pink-400', 'text-rose-300'],
                };
                const rows = chart.items.map(it => {
                    const pct = Math.max(10, Math.min(100, Math.round((Number(it.value) / maxVal) * 100)));
                    const c = pal[it.color] || pal.emerald;
                    return `
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span class="text-zinc-200 font-semibold">${escHtml(it.label)}</span>
                                <span class="font-mono-num font-extrabold ${c[1]} shrink-0">${escHtml(it.display)}</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-white/[0.08] overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r ${c[0]}" style="width:${pct}%"></div>
                            </div>
                        </div>
                    `;
                }).join('');
                return `
                    <div class="mt-4 p-4 rounded-2xl bg-black/50 border border-[#22E57A]/30 space-y-3">
                        <div>
                            <div class="text-sm font-extrabold text-white">${escHtml(chart.title)}</div>
                            ${chart.subtitle ? `<div class="text-xs text-zinc-400 mt-0.5">${escHtml(chart.subtitle)}</div>` : ''}
                        </div>
                        <div class="space-y-3">${rows}</div>
                    </div>
                `;
            }

            function scrollBottom() {
                chatMessages.scrollTo({ top: chatMessages.scrollHeight, behavior: 'smooth' });
            }

            function appendUserBubble(text) {
                document.getElementById('ai-empty-hero')?.remove();
                const el = document.createElement('div');
                el.className = 'flex flex-col max-w-[86%] self-end items-end msg-pop';
                el.innerHTML = `<div class="bg-[#22E57A] text-[#04120B] px-4 py-3 rounded-2xl rounded-tr-sm font-bold text-[15px] sm:text-base leading-relaxed shadow-lg">${escHtml(text)}</div>`;
                chatMessages.appendChild(el);
                scrollBottom();
            }

            function speakText(text, btn) {
                if (!('speechSynthesis' in window)) return;
                if (window.speechSynthesis.speaking) {
                    window.speechSynthesis.cancel();
                    btn.textContent = '🔊 Listen';
                    return;
                }
                const clean = String(text || '').replace(/\*\*/g, '').replace(/[#•*]/g, '');
                const u = new SpeechSynthesisUtterance(clean);
                u.rate = 1.02;
                u.onend = () => { btn.textContent = '🔊 Listen'; };
                u.onerror = () => { btn.textContent = '🔊 Listen'; };
                btn.textContent = '⏹ Stop';
                window.speechSynthesis.speak(u);
            }

            function appendAiBubble(data) {
                const wrap = document.createElement('div');
                wrap.className = 'flex flex-col max-w-[96%] sm:max-w-[92%] self-start items-start space-y-2 msg-pop';
                const rawReply = String(data.reply || '');
                const chartHtml = renderChart(data.chart);
                const badgeHtml = data.summary_badge
                    ? `<span class="px-2.5 py-0.5 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/35 text-[11px] font-extrabold text-[#22E57A]">${escHtml(data.summary_badge)}</span>`
                    : `<span class="text-xs font-extrabold text-[#22E57A] tracking-wide">Anyichuks AI</span>`;
                const ctaHtml = (data.cta && data.cta.url && data.cta.label)
                    ? `<div class="pt-3 mt-3 border-t border-white/10">
                           <a href="${escHtml(data.cta.url)}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#22E57A]/15 hover:bg-[#22E57A] text-[#22E57A] hover:text-[#04120B] border border-[#22E57A]/40 text-xs sm:text-sm font-extrabold transition-colors">
                               <span>${escHtml(data.cta.label)}</span><span>&rarr;</span>
                           </a>
                       </div>`
                    : '';

                wrap.innerHTML = `
                    <div class="flex items-center gap-2 ml-1 flex-wrap">
                        ${badgeHtml}
                        <button type="button" class="ai-listen-btn px-2 py-0.5 rounded-lg bg-white/[0.05] hover:bg-white/[0.12] text-xs font-semibold text-zinc-300 cursor-pointer">🔊 Listen</button>
                        <button type="button" class="ai-copy-btn px-2 py-0.5 rounded-lg bg-white/[0.05] hover:bg-white/[0.12] text-xs font-semibold text-zinc-300 cursor-pointer">📋 Copy</button>
                    </div>
                    <div class="w-full bg-white/[0.05] border border-white/12 px-5 py-4 rounded-2xl rounded-tl-sm text-[15px] sm:text-base leading-7 space-y-2.5 shadow-xl">
                        ${renderMarkdown(rawReply)}
                        ${chartHtml}
                        ${ctaHtml}
                    </div>
                `;

                const copyBtn = wrap.querySelector('.ai-copy-btn');
                copyBtn?.addEventListener('click', () => {
                    navigator.clipboard?.writeText(rawReply).then(() => {
                        copyBtn.textContent = '✓ Copied';
                        setTimeout(() => { copyBtn.textContent = '📋 Copy'; }, 1800);
                    }).catch(() => {});
                });
                const listenBtn = wrap.querySelector('.ai-listen-btn');
                listenBtn?.addEventListener('click', () => speakText(rawReply, listenBtn));

                if (Array.isArray(data.follow_ups) && data.follow_ups.length > 0) {
                    const row = document.createElement('div');
                    row.className = 'flex flex-wrap gap-2 pt-0.5';
                    data.follow_ups.forEach(q => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'text-left text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-xl bg-white/[0.05] hover:bg-[#22E57A]/18 border border-white/12 hover:border-[#22E57A]/50 text-zinc-200 hover:text-[#22E57A] transition-all cursor-pointer';
                        b.textContent = q;
                        b.addEventListener('click', () => submitQuestion(q));
                        row.appendChild(b);
                    });
                    wrap.appendChild(row);
                }

                chatMessages.appendChild(wrap);
                scrollBottom();
            }

            function showTyping() {
                const ind = document.createElement('div');
                ind.id = 'ai-typing-indicator';
                ind.className = 'flex items-center gap-2.5 self-start px-4 py-3 rounded-2xl bg-white/[0.05] border border-[#22E57A]/25 text-sm text-zinc-300 msg-pop';
                ind.innerHTML = `
                    <span class="flex items-center gap-1">
                        <span class="w-2 h-2 bg-[#22E57A] rounded-full dot-bounce"></span>
                        <span class="w-2 h-2 bg-[#22E57A] rounded-full dot-bounce"></span>
                        <span class="w-2 h-2 bg-[#22E57A] rounded-full dot-bounce"></span>
                    </span>
                    <span>Thinking...</span>
                `;
                chatMessages.appendChild(ind);
                scrollBottom();
            }

            async function submitQuestion(rawText) {
                const clean = String(rawText || '').trim();
                if (!clean || isAiBusy) return;
                isAiBusy = true;
                if (sendBtn) sendBtn.disabled = true;

                appendUserBubble(clean);
                showTyping();

                const lang = langSelect?.value || 'auto';
                const langHint = lang === 'ig' ? ' (Reply in natural Asụsụ Igbo)'
                    : (lang === 'pcm' ? ' (Reply in smart, warm Nigerian Pidgin)'
                    : (lang === 'en' ? ' (Reply in crisp English)' : ''));

                try {
                    const res = await fetch('/api/ai-chat', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({
                            message: clean + langHint,
                            history: chatHistory.slice(-20),
                        }),
                    });
                    document.getElementById('ai-typing-indicator')?.remove();
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.reply) {
                        chatHistory.push({ role: 'user', text: clean });
                        chatHistory.push({ role: 'model', text: String(data.reply).slice(0, 1900) });
                        if (chatHistory.length > 24) chatHistory = chatHistory.slice(-24);
                        appendAiBubble(data);
                    } else {
                        appendAiBubble({
                            reply: data.reply || data.error || 'Please try asking again in a moment.',
                        });
                    }
                } catch {
                    document.getElementById('ai-typing-indicator')?.remove();
                    appendAiBubble({
                        reply: 'Network connection interrupted. Check your internet and tap Ask again.',
                    });
                } finally {
                    isAiBusy = false;
                    if (sendBtn) sendBtn.disabled = false;
                    chatInput?.focus();
                }
            }

            function bindQuickPrompts() {
                document.querySelectorAll('.quick-prompt-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const q = btn.getAttribute('data-prompt') || btn.textContent.trim();
                        submitQuestion(q);
                    });
                });
            }
            bindQuickPrompts();

            resetBtn?.addEventListener('click', () => {
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                chatHistory = [];
                chatMessages.innerHTML = emptyHeroHtml;
                bindQuickPrompts();
            });

            chatForm?.addEventListener('submit', (e) => {
                e.preventDefault();
                const val = chatInput.value;
                chatInput.value = '';
                submitQuestion(val);
            });

            // Voice Input via Web Speech API (Chrome / Safari / Android / iOS)
            micBtn?.addEventListener('click', () => {
                const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (!SpeechRec) {
                    chatInput.placeholder = 'Voice input not supported on this browser — type your question...';
                    chatInput.focus();
                    return;
                }
                const rec = new SpeechRec();
                rec.lang = 'en-NG';
                rec.interimResults = false;
                micBtn.textContent = '🔴';
                rec.onresult = (ev) => {
                    const spoken = ev.results?.[0]?.[0]?.transcript || '';
                    if (spoken) {
                        chatInput.value = spoken;
                        submitQuestion(spoken);
                    }
                };
                rec.onend = () => { micBtn.textContent = '🎤'; };
                rec.onerror = () => { micBtn.textContent = '🎤'; };
                rec.start();
            });

            // --- CONTACT FORM SUBMISSION ---
            const contactForm = document.getElementById('contact-form');
            const submitContactBtn = document.getElementById('submit-contact-btn');
            const sendingContainer = document.getElementById('contact-sending-container');
            const successContainer = document.getElementById('contact-success-container');
            const formErrBox = document.getElementById('contact-inline-error');

            submitContactBtn?.addEventListener('click', async () => {
                if (!contactForm.reportValidity()) return;
                formErrBox?.classList.add('hidden');
                sendingContainer.classList.remove('hidden');

                const payload = {
                    name: document.getElementById('name').value,
                    email: document.getElementById('email').value,
                    phone: document.getElementById('phone').value,
                    location: document.getElementById('location').value,
                    reason: document.getElementById('reason').value,
                    message: document.getElementById('message').value,
                };

                try {
                    const response = await fetch('/api/contacts', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const data = await response.json().catch(() => ({}));
                    sendingContainer.classList.add('hidden');
                    if (response.ok && data.success) {
                        document.getElementById('success-client-name').textContent = payload.name;
                        document.getElementById('success-ref-id').textContent = data.ref_id || 'ANYI-2027';
                        document.getElementById('success-purpose').textContent = payload.reason;
                        document.getElementById('success-email').textContent = payload.email;
                        successContainer.classList.remove('hidden');
                    } else {
                        formErrBox.textContent = data.error || data.message || 'Could not submit inquiry. Please verify your details.';
                        formErrBox.classList.remove('hidden');
                    }
                } catch {
                    sendingContainer.classList.add('hidden');
                    formErrBox.textContent = 'Network error. Please check your connection and try again.';
                    formErrBox.classList.remove('hidden');
                }
            });
        })();
    </script>
</body>
</html>
