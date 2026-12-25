<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Us - Ifeanyi Chukwuma Odii</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/favicon.jpg') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #060B09;
            overflow-x: clip;
        }
        @media (max-width: 767px) {
            input, textarea, select { font-size: 16px !important; }
        }

        /* Custom Scrollbar for premium feel */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(251, 191, 36, 0.3);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(251, 191, 36, 0.5);
        }

        /* Bouncing Dots Animation for AI Typing */
        .dot-bounce {
            animation: dotBounce 1.4s infinite ease-in-out both;
        }
        .dot-bounce:nth-child(1) { animation-delay: -0.32s; }
        .dot-bounce:nth-child(2) { animation-delay: -0.16s; }

        @keyframes dotBounce {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1.0); }
        }

    </style>
</head>

<body class="antialiased text-white min-h-screen relative flex flex-col justify-between bg-[#060B09]">

    <!-- Subtle Obsidian-Emerald Atmosphere -->
    <div class="fixed inset-0 pointer-events-none z-0" style="background: radial-gradient(60% 50% at 75% 20%, rgba(34,229,122,0.12) 0%, rgba(6,11,9,0) 70%), #060B09;"></div>

    <!-- Navigation Header -->
    <header class="sticky top-0 z-30 w-full bg-[#060B09]/90 backdrop-blur-xl border-b border-white/10 px-4 sm:px-6 lg:px-12 py-3.5">
        <div class="max-w-7xl mx-auto flex justify-between items-center gap-2">
            <!-- Back Button -->
            <a href="/" class="flex items-center gap-1.5 group text-zinc-300 hover:text-[#22E57A] font-bold text-xs sm:text-sm transition-all duration-200 shrink-0">
                <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Home
            </a>

            <!-- Logo -->
            <a href="/" class="text-sm sm:text-lg font-extrabold tracking-tight text-white uppercase select-none truncate">
                ANYI GA EMEYA <span class="text-[#22E57A]">2027</span>
            </a>

            <!-- Admin Panel Button -->
            <a href="/contacts-login" class="flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-white/5 border border-white/10 hover:border-[#22E57A]/50 hover:bg-[#22E57A]/10 text-zinc-300 hover:text-[#22E57A] font-bold text-xs transition-all duration-300 shrink-0">
                <svg class="w-3.5 h-3.5 text-[#22E57A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span class="hidden sm:inline">Admin Console</span>
                <span class="sm:hidden">Admin</span>
            </a>
        </div>
    </header>

    <!-- Main Content Grid -->
    <main class="relative z-10 flex-grow w-full max-w-7xl mx-auto px-4 md:px-8 lg:px-12 py-6 lg:py-12 flex items-center">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 w-full items-stretch">
            
            <!-- Left Side: Interactive AI Assistant Console (lg:col-span-7) -->
            <div class="lg:col-span-7 flex flex-col bg-[#0B1410]/95 backdrop-blur-xl border border-[#22E57A]/20 rounded-3xl overflow-hidden shadow-2xl h-[490px] sm:h-[580px] lg:h-[640px]">
                <!-- AI Console Header -->
                <div class="bg-gradient-to-r from-[#0F2018] via-[#0B1611] to-[#0E1B15] border-b border-[#22E57A]/20 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative w-10 h-10 rounded-full bg-gradient-to-br from-[#22E57A]/25 to-amber-400/20 flex items-center justify-center border border-[#22E57A]/45 shrink-0 shadow-[0_0_18px_rgba(34,229,122,0.22)]">
                            <span class="text-[#22E57A] font-black text-xs tracking-tight">AI</span>
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-[#22E57A] rounded-full border-2 border-[#060B09]"></span>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <div class="flex items-center gap-2">
                                <h2 class="text-xs sm:text-sm font-extrabold tracking-wide text-white truncate">Anyichuks Executive AI</h2>
                                <span class="hidden sm:inline-flex px-2 py-0.5 rounded-full bg-[#22E57A]/15 border border-[#22E57A]/35 text-[9px] font-black uppercase tracking-wider text-[#22E57A]">Gemini 2.5</span>
                            </div>
                            <span class="text-[10px] text-zinc-400 font-semibold truncate">Policy Strategist • English, Igbo &amp; Pidgin • Multi-Turn Memory</span>
                        </div>
                    </div>
                    <button type="button" id="ai-reset-btn"
                        class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-[11px] font-bold text-zinc-300 hover:text-white transition-colors shrink-0 cursor-pointer"
                        title="Start a fresh conversation">
                        ↺ New Chat
                    </button>
                </div>

                <!-- Chat Messages Area -->
                <div id="ai-chat-messages" class="flex-grow overflow-y-auto p-4 sm:p-6 space-y-4 flex flex-col">
                    <!-- Initial AI Welcome Bubble -->
                    <div class="flex flex-col items-start max-w-[92%] sm:max-w-[88%] self-start space-y-2">
                        <div class="flex items-center gap-2 ml-1">
                            <span class="text-[10px] text-[#22E57A] font-extrabold uppercase tracking-wider">Anyichuks Executive AI</span>
                            <span class="px-2 py-0.5 rounded-full bg-white/[0.06] border border-white/10 text-[9px] font-bold text-zinc-300">Live Context Ready</span>
                        </div>
                        <div class="bg-gradient-to-br from-white/[0.06] to-white/[0.03] text-zinc-100 px-4 py-3.5 rounded-2xl rounded-tl-none border border-[#22E57A]/20 shadow-lg leading-relaxed text-sm space-y-2">
                            <p class="font-semibold text-white">Welcome to the Official Executive AI Desk for Dr. Ifeanyi Chukwuma Odii (Anyichuks).</p>
                            <p class="text-zinc-300 text-xs sm:text-sm">Ask me tough, detailed questions in <strong>English, Asụsụ Igbo, or Pidgin</strong>—about his 2027 economic blueprint, how he plans to fund 40,000 jobs, Orient Global &amp; Ultimus Holdings, the Ebele &amp; Anyichuks Foundation, or today's latest headlines.</p>
                        </div>
                    </div>
                </div>

                <!-- AI Quick-Start Prompts Container -->
                <div class="px-4 sm:px-6 py-2.5 bg-black/30 border-t border-white/5 flex gap-2 overflow-x-auto shrink-0 select-none whitespace-nowrap">
                    <button type="button" class="quick-prompt-btn text-[11px] font-semibold bg-white/[0.05] hover:bg-[#22E57A] hover:text-[#04120B] border border-white/10 rounded-full px-3.5 py-1.5 transition-all active:scale-95 cursor-pointer">
                        📊 How will Dr. Odii fund 40,000 jobs in Ebonyi?
                    </button>
                    <button type="button" class="quick-prompt-btn text-[11px] font-semibold bg-white/[0.05] hover:bg-[#22E57A] hover:text-[#04120B] border border-white/10 rounded-full px-3.5 py-1.5 transition-all active:scale-95 cursor-pointer">
                        🏠 Show his Foundation's verified impact
                    </button>
                    <button type="button" class="quick-prompt-btn text-[11px] font-semibold bg-white/[0.05] hover:bg-[#22E57A] hover:text-[#04120B] border border-white/10 rounded-full px-3.5 py-1.5 transition-all active:scale-95 cursor-pointer">
                        📰 What is the latest news about Anyichuks?
                    </button>
                    <button type="button" class="quick-prompt-btn text-[11px] font-semibold bg-white/[0.05] hover:bg-[#22E57A] hover:text-[#04120B] border border-white/10 rounded-full px-3.5 py-1.5 transition-all active:scale-95 cursor-pointer">
                        🇳🇬 Kedu atụmatụ Dr. Odii maka 2027?
                    </button>
                </div>

                <!-- Message Input Area -->
                <form id="ai-chat-form" class="bg-black/35 border-t border-white/10 px-4 sm:px-6 py-3.5 flex gap-2.5 shrink-0">
                    <input type="text" id="ai-chat-input" placeholder="Ask about Dr. Ifeanyi Odii..."
                        class="flex-grow min-w-0 bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-gray-400 focus:outline-none focus:border-[#22E57A]/60 transition-colors"
                        autocomplete="off" required>
                    <button type="submit"
                        class="px-4 sm:px-5 py-2.5 bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold rounded-xl text-xs sm:text-sm transition-all active:scale-95 flex items-center gap-1.5 shrink-0 cursor-pointer">
                        <span>Ask AI</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>
            </div>

            <!-- Right Side: Contact Form Card (lg:col-span-5) -->
            <div class="lg:col-span-5 flex flex-col bg-[#0B1410]/95 backdrop-blur-xl border border-white/10 rounded-3xl overflow-hidden shadow-2xl p-5 sm:p-7 justify-between min-h-[540px] lg:min-h-[640px] relative">
                
                <!-- Standard Form Content -->
                <div id="contact-form-container" class="flex flex-col h-full justify-between">
                    <div>
                        <h2 class="text-xl md:text-2xl font-bold tracking-wide text-white">Contact Us</h2>
                        <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">
                            Submit your inquiry directly to Dr. Ifeanyi Chukwuma Odii's executive team. We review all formal inquiries within 48 business hours.
                        </p>

                        <!-- Form Fields -->
                        <form id="contact-form" class="mt-6 space-y-4">
                            <!-- Full Name -->
                            <div class="flex flex-col gap-1">
                                <label for="name" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Full Name</label>
                                <input type="text" id="name" required placeholder="e.g. Chief John Doe"
                                    class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm placeholder-gray-500 focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30">
                            </div>

                            <!-- Email & Phone Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1">
                                    <label for="email" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Email Address</label>
                                    <input type="email" id="email" required placeholder="e.g. john@example.com"
                                        class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm placeholder-gray-500 focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30">
                                </div>
                                <div class="flex flex-col gap-1">
                                    <label for="phone" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Phone Number</label>
                                    <input type="tel" id="phone" required placeholder="e.g. +234 803..."
                                        class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm placeholder-gray-500 focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30">
                                </div>
                            </div>

                            <!-- Location & Purpose Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1">
                                    <label for="location" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Location</label>
                                    <input type="text" id="location" required placeholder="e.g. Abakaliki, Lagos, New York"
                                        class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm placeholder-gray-500 focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30">
                                </div>
                                <div class="flex flex-col gap-1">
                                    <label for="reason" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Purpose</label>
                                    <select id="reason" required
                                        class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30 text-gray-300">
                                        <option value="" disabled selected class="bg-neutral-900 text-gray-500">Select inquiry reason</option>
                                        <option value="Business Partnership" class="bg-neutral-900 text-white">Business Partnership</option>
                                        <option value="Philanthropy / Sponsorship" class="bg-neutral-900 text-white">Philanthropy / Sponsorship</option>
                                        <option value="Political Engagement" class="bg-neutral-900 text-white">Political Engagement</option>
                                        <option value="Media & Press Inquiry" class="bg-neutral-900 text-white">Media & Press Inquiry</option>
                                        <option value="Other Inquiries" class="bg-neutral-900 text-white">Other Inquiries</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Reason / Message Description -->
                            <div class="flex flex-col gap-1">
                                <label for="message" class="text-[11px] font-bold tracking-wider text-amber-400 uppercase">Inquiry Overview</label>
                                <textarea id="message" required rows="3" placeholder="Provide a brief overview of your proposal, partnership opportunity, or inquiry details..."
                                    class="bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm placeholder-gray-500 focus:outline-none focus:border-amber-400/50 transition-colors w-full focus:ring-1 focus:ring-amber-400/30 resize-none"></textarea>
                            </div>
                        </form>
                    </div>

                    <!-- Submit Area -->
                    <div class="mt-6 pt-4 border-t border-white/5 space-y-2.5">
                        <div id="contact-inline-error" class="hidden px-3.5 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-300 text-xs font-bold"></div>
                        <button type="button" id="submit-contact-btn"
                            class="w-full py-3.5 bg-[#22E57A] hover:bg-[#1AD46E] text-[#04120B] font-extrabold tracking-wider uppercase rounded-xl text-xs shadow-xl shadow-[#22E57A]/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                            <span>Submit Inquiry</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Sending Loading State (Hidden by default) -->
                <div id="contact-sending-container" class="hidden absolute inset-0 bg-black/85 flex flex-col items-center justify-center p-8 text-center rounded-3xl animate-fade-in z-20">
                    <div class="w-16 h-16 rounded-full border-4 border-amber-400/20 border-t-amber-400 animate-spin mb-4"></div>
                    <h3 class="text-lg font-bold tracking-wider text-white">SENDING INQUIRY...</h3>
                    <p class="text-xs text-gray-400 mt-2 max-w-xs leading-relaxed">
                        Establishing a secure connection to Dr. Ifeanyi Chukwuma Odii's executive office. Please wait.
                    </p>
                </div>

                <!-- Success Confirmation Receipt Panel (Hidden by default) -->
                <div id="contact-success-container" class="hidden absolute inset-0 bg-black/90 flex flex-col items-center justify-between p-8 text-center rounded-3xl animate-fade-in z-20">
                    <div class="flex flex-col items-center justify-center flex-grow">
                        <!-- Animated Checkmark -->
                        <div class="w-16 h-16 rounded-full bg-emerald-500/10 border-2 border-emerald-500 flex items-center justify-center mb-6">
                            <svg class="w-8 h-8 text-emerald-400 animate-bounce" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>

                        <h3 class="text-xl font-bold tracking-wide text-white uppercase">Message Sent!</h3>
                        <p class="text-xs text-gray-300 mt-2 leading-relaxed max-w-sm">
                            Thank you, <span id="success-client-name" class="font-bold text-amber-400">---</span>. Your contact inquiry has been successfully submitted and queued for executive review.
                        </p>

                        <!-- Brief Receipt Summary -->
                        <div class="w-full bg-white/5 border border-white/10 rounded-2xl p-4 mt-6 text-left space-y-2">
                            <div class="flex justify-between text-[11px] border-b border-white/5 pb-1">
                                <span class="text-gray-400 uppercase tracking-wider">Reference ID:</span>
                                <span id="success-ref-id" class="font-mono text-amber-400 font-bold">ANYI-93829-26</span>
                            </div>
                            <div class="flex justify-between text-[11px] border-b border-white/5 pb-1">
                                <span class="text-gray-400 uppercase tracking-wider">Purpose:</span>
                                <span id="success-purpose" class="text-gray-200">---</span>
                            </div>
                            <div class="flex justify-between text-[11px] border-b border-white/5 pb-1">
                                <span class="text-gray-400 uppercase tracking-wider">Email Queue:</span>
                                <span id="success-email" class="text-gray-200 font-medium">---</span>
                            </div>
                            <div class="flex justify-between text-[11px]">
                                <span class="text-gray-400 uppercase tracking-wider">Priority:</span>
                                <span class="text-emerald-400 font-bold uppercase tracking-wider">Standard Review</span>
                            </div>
                        </div>
                    </div>

                    <!-- Return Button -->
                    <div class="w-full border-t border-white/5 pt-4">
                        <a href="/"
                            class="block w-full py-3.5 bg-white/10 hover:bg-white/15 text-white font-bold tracking-wider uppercase rounded-xl text-xs transition-colors">
                            Return to Home Page
                        </a>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <!-- Footer Area -->
    <footer class="relative z-10 w-full text-center py-6 border-t border-white/10 bg-black/40 text-xs text-gray-400 shrink-0">
        <p>© 2026 Dr. Ifeanyi Chukwuma Odii. All rights reserved.</p>
    </footer>

    <!-- AI Agent & Form Interactive Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // --- EXECUTIVE AI AGENT CONSOLE LOGIC (MULTI-TURN + RICH MARKDOWN + VISUAL CHARTS) ---
            const chatMessagesContainer = document.getElementById('ai-chat-messages');
            const chatForm = document.getElementById('ai-chat-form');
            const chatInput = document.getElementById('ai-chat-input');
            const quickPromptBtns = document.querySelectorAll('.quick-prompt-btn');
            const resetBtn = document.getElementById('ai-reset-btn');
            let chatHistory = [];
            let isAiBusy = false;

            const escHtml = (s) => String(s ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            function renderExecutiveMarkdown(rawText) {
                const lines = String(rawText || '').replace(/\r\n/g, '\n').split('\n');
                let html = '';
                let inList = false;

                const formatInline = (txt) => escHtml(txt)
                    .replace(/\*\*(.+?)\*\*/g, '<strong class="text-white font-bold">$1</strong>')
                    .replace(/\*(.+?)\*/g, '<em class="text-amber-200">$1</em>');

                for (const rawLine of lines) {
                    const line = rawLine.trim();
                    if (!line) {
                        if (inList) { html += '</ul>'; inList = false; }
                        continue;
                    }
                    if (/^[-•*]\s+/.test(line)) {
                        if (!inList) { html += '<ul class="space-y-1.5 my-2">'; inList = true; }
                        html += `<li class="flex items-start gap-2 text-zinc-200"><span class="w-1.5 h-1.5 rounded-full bg-[#22E57A] mt-2 shrink-0"></span><span>${formatInline(line.replace(/^[-•*]\s+/, ''))}</span></li>`;
                    } else if (/^#{1,3}\s+/.test(line)) {
                        if (inList) { html += '</ul>'; inList = false; }
                        html += `<h4 class="text-xs sm:text-sm font-extrabold text-[#22E57A] uppercase tracking-wider pt-2">${formatInline(line.replace(/^#{1,3}\s+/, ''))}</h4>`;
                    } else {
                        if (inList) { html += '</ul>'; inList = false; }
                        html += `<p class="leading-relaxed text-zinc-200">${formatInline(line)}</p>`;
                    }
                }
                if (inList) html += '</ul>';
                return html;
            }

            function renderChartCard(chart) {
                if (!chart || !Array.isArray(chart.items) || chart.items.length < 2) return '';
                const maxVal = Math.max(...chart.items.map(i => Number(i.value) || 0), 1);
                const palette = {
                    emerald: { bar: 'from-[#22E57A] to-emerald-400', text: 'text-[#22E57A]' },
                    amber: { bar: 'from-amber-400 to-yellow-300', text: 'text-amber-300' },
                    cyan: { bar: 'from-cyan-400 to-sky-300', text: 'text-cyan-300' },
                    rose: { bar: 'from-rose-500 to-pink-400', text: 'text-rose-300' },
                };
                const rows = chart.items.map(it => {
                    const pct = Math.max(8, Math.min(100, Math.round((Number(it.value) / maxVal) * 100)));
                    const c = palette[it.color] || palette.emerald;
                    return `
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="text-zinc-200 font-semibold truncate">${escHtml(it.label)}</span>
                                <span class="font-mono font-extrabold ${c.text} shrink-0">${escHtml(it.display)}</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-white/[0.06] overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r ${c.bar} transition-all duration-700" style="width:${pct}%"></div>
                            </div>
                        </div>
                    `;
                }).join('');

                return `
                    <div class="mt-3 p-3.5 rounded-2xl bg-black/45 border border-[#22E57A]/25 space-y-2.5">
                        <div>
                            <div class="text-[11px] font-extrabold text-white tracking-wide">${escHtml(chart.title)}</div>
                            ${chart.subtitle ? `<div class="text-[10px] text-zinc-400">${escHtml(chart.subtitle)}</div>` : ''}
                        </div>
                        <div class="space-y-2.5">${rows}</div>
                    </div>
                `;
            }

            function scrollChatToBottom() {
                chatMessagesContainer.scrollTo({ top: chatMessagesContainer.scrollHeight, behavior: 'smooth' });
            }

            function appendUserMessage(text) {
                const wrap = document.createElement('div');
                wrap.className = 'flex flex-col max-w-[85%] self-end items-end';
                wrap.innerHTML = `
                    <span class="text-[10px] text-zinc-400 font-bold uppercase tracking-wider mb-1 mr-2">You</span>
                    <div class="bg-[#22E57A] text-[#04120B] px-4 py-2.5 rounded-2xl rounded-tr-none font-bold shadow-md leading-relaxed text-sm">${escHtml(text)}</div>
                `;
                chatMessagesContainer.appendChild(wrap);
                scrollChatToBottom();
            }

            function appendExecutiveAiReply(data) {
                const wrap = document.createElement('div');
                wrap.className = 'flex flex-col max-w-[94%] sm:max-w-[90%] self-start items-start space-y-2';

                const badge = data.summary_badge || 'Executive Briefing';
                const chartHtml = renderChartCard(data.chart);
                const ctaHtml = (data.cta && data.cta.url && data.cta.label)
                    ? `<div class="pt-2.5 mt-2.5 border-t border-white/10 flex items-center justify-between gap-2">
                           <a href="${escHtml(data.cta.url)}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#22E57A]/15 hover:bg-[#22E57A] text-[#22E57A] hover:text-[#04120B] border border-[#22E57A]/35 text-[11px] font-extrabold transition-colors">
                               <span>${escHtml(data.cta.label)}</span><span>&rarr;</span>
                           </a>
                       </div>`
                    : '';

                const rawCopyText = String(data.reply || '');
                wrap.innerHTML = `
                    <div class="flex items-center gap-2 ml-1 flex-wrap">
                        <span class="text-[10px] text-[#22E57A] font-extrabold uppercase tracking-wider">Anyichuks AI</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-400/12 border border-amber-400/30 text-[9px] font-bold text-amber-300">${escHtml(badge)}</span>
                        <button type="button" class="ai-copy-btn text-[10px] text-zinc-400 hover:text-white font-semibold cursor-pointer">Copy</button>
                    </div>
                    <div class="bg-gradient-to-br from-white/[0.06] to-white/[0.025] px-4 py-3.5 rounded-2xl rounded-tl-none border border-white/10 shadow-lg text-xs sm:text-sm space-y-2 w-full">
                        ${renderExecutiveMarkdown(data.reply)}
                        ${chartHtml}
                        ${ctaHtml}
                    </div>
                `;

                const copyBtn = wrap.querySelector('.ai-copy-btn');
                copyBtn?.addEventListener('click', () => {
                    navigator.clipboard?.writeText(rawCopyText).then(() => {
                        copyBtn.textContent = '✓ Copied';
                        setTimeout(() => { copyBtn.textContent = 'Copy'; }, 1800);
                    }).catch(() => {});
                });

                // Render smart context-aware follow-up chips
                if (Array.isArray(data.follow_ups) && data.follow_ups.length > 0) {
                    const chipRow = document.createElement('div');
                    chipRow.className = 'flex flex-wrap gap-1.5 pl-1 pt-0.5';
                    data.follow_ups.forEach(q => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'text-left text-[11px] font-semibold px-3 py-1.5 rounded-full bg-white/[0.04] hover:bg-[#22E57A]/20 border border-white/10 hover:border-[#22E57A]/50 text-zinc-300 hover:text-[#22E57A] transition-colors cursor-pointer';
                        btn.textContent = q;
                        btn.addEventListener('click', () => handleUserMessageSubmit(q));
                        chipRow.appendChild(btn);
                    });
                    wrap.appendChild(chipRow);
                }

                chatMessagesContainer.appendChild(wrap);
                scrollChatToBottom();
            }

            function showTypingIndicator() {
                const indicator = document.createElement('div');
                indicator.id = 'ai-typing-indicator';
                indicator.className = 'flex flex-col max-w-[85%] self-start items-start';
                indicator.innerHTML = `
                    <span class="text-[10px] text-[#22E57A] font-extrabold uppercase tracking-wider mb-1 ml-1">Anyichuks AI</span>
                    <div class="bg-white/[0.05] px-4 py-3 rounded-2xl rounded-tl-none border border-[#22E57A]/20 shadow-md flex items-center gap-2 text-xs text-zinc-300">
                        <span class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 bg-[#22E57A] rounded-full dot-bounce"></span>
                            <span class="w-1.5 h-1.5 bg-[#22E57A] rounded-full dot-bounce"></span>
                            <span class="w-1.5 h-1.5 bg-[#22E57A] rounded-full dot-bounce"></span>
                        </span>
                        <span>Analyzing policy brief &amp; live data...</span>
                    </div>
                `;
                chatMessagesContainer.appendChild(indicator);
                scrollChatToBottom();
            }

            function removeTypingIndicator() {
                document.getElementById('ai-typing-indicator')?.remove();
            }

            async function handleUserMessageSubmit(messageText) {
                const clean = String(messageText || '').trim();
                if (!clean || isAiBusy) return;
                isAiBusy = true;

                appendUserMessage(clean);
                showTypingIndicator();

                const historyToSend = chatHistory.slice(-8);

                try {
                    const response = await fetch('/api/ai-chat', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ message: clean, history: historyToSend })
                    });

                    removeTypingIndicator();

                    if (response.ok) {
                        const data = await response.json();
                        chatHistory.push({ role: 'user', text: clean });
                        chatHistory.push({ role: 'model', text: String(data.reply || '') });
                        if (chatHistory.length > 16) chatHistory = chatHistory.slice(-16);
                        appendExecutiveAiReply(data);
                    } else {
                        const errorData = await response.json().catch(() => ({}));
                        appendExecutiveAiReply({
                            reply: errorData.reply || errorData.error || 'I encountered a brief delay connecting to the Executive AI desk. Please try again.',
                            summary_badge: 'Connection Notice',
                        });
                    }
                } catch {
                    removeTypingIndicator();
                    appendExecutiveAiReply({
                        reply: 'A connection blip occurred. Please check your internet connection and ask again.',
                        summary_badge: 'Network Notice',
                    });
                } finally {
                    isAiBusy = false;
                }
            }

            resetBtn?.addEventListener('click', () => {
                chatHistory = [];
                const firstWelcome = chatMessagesContainer.firstElementChild;
                chatMessagesContainer.innerHTML = '';
                if (firstWelcome) chatMessagesContainer.appendChild(firstWelcome);
            });

            chatForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const text = chatInput.value;
                chatInput.value = '';
                handleUserMessageSubmit(text);
            });

            quickPromptBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    handleUserMessageSubmit(this.textContent.replace(/^[\p{Emoji}\uFE0F\s]+/u, '').trim() || this.textContent.trim());
                });
            });


            // --- CONTACT FORM SUBMISSION FLOW ---
            const contactForm = document.getElementById('contact-form');
            const submitContactBtn = document.getElementById('submit-contact-btn');
            const formContainer = document.getElementById('contact-form-container');
            const sendingContainer = document.getElementById('contact-sending-container');
            const successContainer = document.getElementById('contact-success-container');

            submitContactBtn.addEventListener('click', async function () {
                // Check browser validity
                if (!contactForm.reportValidity()) {
                    return;
                }

                const clientName = document.getElementById('name').value;
                const clientEmail = document.getElementById('email').value;
                const clientPhone = document.getElementById('phone').value;
                const clientLocation = document.getElementById('location').value;
                const clientPurpose = document.getElementById('reason').value;
                const clientMessage = document.getElementById('message').value;

                // 1. Show Sending overlay
                sendingContainer.classList.remove('hidden');

                try {
                    // 2. Perform actual server submission
                    const response = await fetch('/api/contacts', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            name: clientName,
                            email: clientEmail,
                            phone: clientPhone,
                            location: clientLocation,
                            reason: clientPurpose,
                            message: clientMessage
                        })
                    });

                    // A brief slight delay to ensure a premium loader experience
                    await new Promise(resolve => setTimeout(resolve, 800));

                    sendingContainer.classList.add('hidden');

                    if (response.ok) {
                        const data = await response.json();

                        // Hide the standard form container
                        formContainer.classList.add('hidden');

                        // Populate success panel details with verified database response
                        document.getElementById('success-client-name').textContent = data.name;
                        document.getElementById('success-purpose').textContent = data.reason;
                        document.getElementById('success-email').textContent = data.email;
                        document.getElementById('success-ref-id').textContent = data.ref_id;

                        // Show success container
                        successContainer.classList.remove('hidden');
                    } else {
                        const errBox = document.getElementById('contact-inline-error');
                        if (errBox) {
                            errBox.textContent = 'Unable to process inquiry. Please ensure all fields are correctly formatted and try again.';
                            errBox.classList.remove('hidden');
                        }
                    }

                } catch (error) {
                    sendingContainer.classList.add('hidden');
                    const errBox = document.getElementById('contact-inline-error');
                    if (errBox) {
                        errBox.textContent = 'A connection error occurred. Please check your internet connection and try again.';
                        errBox.classList.remove('hidden');
                    }
                }
            });

        });
    </script>
</body>

</html>
