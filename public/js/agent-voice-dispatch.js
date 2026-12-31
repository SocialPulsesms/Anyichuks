/**
 * Anyichuks Python Real-Time Low-Bandwidth Voice Call + Live GPS + 2G Walkie-Talkie Engine (v4)
 * - Uses our VPS Python 3 real-time audio relay over standard HTTPS port 443 (zero WebRTC NAT/TURN blocks!).
 * - Streams continuous 8 kHz G.711 mu-law (~8 KB/s, NO silence gate drop) with native sample-rate upsampling,
 *   DynamicsCompressor + 2.2x speaker gain boost, and post-getUserMedia AudioContext resume for iOS/Android.
 * - Streams live caller GPS every 4s during the call so Command Centre hears AND tracks the agent simultaneously.
 * - Heavy non-stop vibration + insistent ringtone loop until agent taps Answer or Decline.
 * - Preserves 2G Walkie-Talkie clips & all existing Call/SMS/WA buttons as secondary alternatives.
 */
(function () {
    'use strict';

    const TARGET_SR = 8000;
    const CHUNK_SAMPLES = 2000; // 250ms @ 8 kHz = 2,000 bytes (2 KB per chunk)

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    // ---- G.711 mu-law encode/decode (exact telephony standard, 2x smaller than 16-bit PCM!) ----
    const MULAW_BIAS = 0x84;
    const MULAW_CLIP = 32635;

    function linearToMulaw(sampleFloat) {
        let s = Math.max(-1, Math.min(1, sampleFloat)) * 32767;
        let sign = 0;
        if (s < 0) {
            sign = 0x80;
            s = -s;
        }
        if (s > MULAW_CLIP) s = MULAW_CLIP;
        s = (s | 0) + MULAW_BIAS;

        let exponent = 7;
        for (let expMask = 0x4000; (s & expMask) === 0 && exponent > 0; exponent--, expMask >>= 1) {}
        const mantissa = (s >> (exponent + 3)) & 0x0F;
        return (~(sign | (exponent << 4) | mantissa)) & 0xFF;
    }

    const MULAW_DECODE_TABLE = new Float32Array(256);
    for (let i = 0; i < 256; i++) {
        const u = (~i) & 0xFF;
        const sign = (u & 0x80) ? -1 : 1;
        const exponent = (u >> 4) & 0x07;
        const mantissa = u & 0x0F;
        const sample = (((mantissa << 3) + MULAW_BIAS) << exponent) - MULAW_BIAS;
        MULAW_DECODE_TABLE[i] = (sign * sample) / 32768.0;
    }

    function uint8ToBase64(bytes) {
        let bin = '';
        const step = 0x8000;
        for (let i = 0; i < bytes.length; i += step) {
            bin += String.fromCharCode.apply(null, bytes.subarray(i, i + step));
        }
        return btoa(bin);
    }

    function base64ToUint8(b64) {
        const bin = atob(b64);
        const out = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
        return out;
    }

    // ---- Shared AudioContext + Synchronous Mobile Speaker Unlock ----
    let sharedAudioCtx = null;
    function unlockAudioContext() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            if (!sharedAudioCtx || sharedAudioCtx.state === 'closed') {
                sharedAudioCtx = new Ctx();
            }
            if (sharedAudioCtx.state === 'suspended') {
                sharedAudioCtx.resume().catch(() => {});
            }
            // Play 1-frame silent buffer inside click gesture to satisfy iOS Safari & Android Chrome autoplay lock
            const buf = sharedAudioCtx.createBuffer(1, 1, sharedAudioCtx.sampleRate || 22050);
            const src = sharedAudioCtx.createBufferSource();
            src.buffer = buf;
            src.connect(sharedAudioCtx.destination);
            src.start(0);
            return sharedAudioCtx;
        } catch {
            return null;
        }
    }

    ['touchstart', 'pointerdown', 'click', 'keydown'].forEach((ev) => {
        window.addEventListener(ev, () => { unlockAudioContext(); }, { once: true, passive: true });
    });

    function playTone(type) {
        try {
            const ctx = unlockAudioContext();
            if (ctx) {
                const now = ctx.currentTime;
                const notes = (type === 'ring' || type === 'heavy_ring')
                    ? [[740, 0, 0.22], [988, 0.24, 0.24], [740, 0.52, 0.22], [988, 0.76, 0.28]]
                    : type === 'sos'
                        ? [[880, 0, 0.14], [1175, 0.17, 0.18], [880, 0.38, 0.14]]
                        : [[523, 0, 0.09], [659, 0.11, 0.12]];
                const vol = type === 'heavy_ring' ? 0.36 : 0.22;
                notes.forEach(([freq, delay, dur]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = type === 'heavy_ring' ? 'triangle' : 'sine';
                    osc.frequency.setValueAtTime(freq, now + delay);
                    gain.gain.setValueAtTime(0.001, now + delay);
                    gain.gain.exponentialRampToValueAtTime(vol, now + delay + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + delay + dur);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + delay);
                    osc.stop(now + delay + dur + 0.03);
                });
            }
        } catch {}

        if (navigator.vibrate) {
            try {
                if (type === 'heavy_ring') {
                    // Heavy continuous phone-call vibration until agent picks up
                    navigator.vibrate([1000, 120, 1000, 120, 1000]);
                } else if (type === 'ring') {
                    navigator.vibrate([600, 150, 600]);
                } else if (type === 'sos') {
                    navigator.vibrate([600, 140, 600, 140, 700]);
                } else {
                    navigator.vibrate([160, 80, 160]);
                }
            } catch {}
        }
    }

    let activeRingLoopTimer = null;
    function startIncomingRingLoop(mode = 'heavy') {
        if (activeRingLoopTimer) return;
        const toneType = mode === 'heavy' ? 'heavy_ring' : 'ring';
        playTone(toneType);
        activeRingLoopTimer = setInterval(() => {
            playTone(toneType);
        }, 2350);
    }

    function stopIncomingRingLoop() {
        if (activeRingLoopTimer) {
            clearInterval(activeRingLoopTimer);
            activeRingLoopTimer = null;
        }
        if (navigator.vibrate) {
            try { navigator.vibrate(0); } catch {}
        }
        if (window.AnyichuksNative && typeof window.AnyichuksNative.stopRing === 'function') {
            try { window.AnyichuksNative.stopRing(); } catch {}
        }
    }

    function testSpeaker() {
        const ctx = unlockAudioContext();
        if (ctx && ctx.state !== 'running') {
            ctx.resume().catch(() => {});
        }
        playTone('sos');
        return ctx ? ctx.state : 'unsupported';
    }

    function fmtTimer(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return `${m}:${s}`;
    }

    window.createAgentVoiceEngine = function (opts) {
        const role = opts.role === 'ADMIN' ? 'ADMIN' : 'AGENT';
        const getCsrf = opts.getCsrf || (() => document.querySelector('meta[name="csrf-token"]')?.content || '');

        let activeCall = null;
        let localStream = null;
        let captureSource = null;
        let captureProcessor = null;
        let silentSink = null;
        let playbackCompressor = null;
        let playbackGain = null;
        let callPollTimer = null;
        let gpsPushTimer = null;
        let durationTimer = null;
        let callSeconds = 0;
        let isMuted = false;
        let isAudioStreaming = false;
        let audioPullAbort = null;
        let lastAudioSeq = 0;
        let nextPlayTime = 0;
        let micLevel = 0;
        let remoteLevel = 0;
        let framesSent = 0;
        let framesReceived = 0;
        let linkState = 'IDLE'; // IDLE | RINGING | CONNECTING | LIVE_PYTHON | MIC_BLOCKED | WALKIE_FALLBACK
        let relayEngineName = 'python';
        let micErrorMsg = '';

        // Downsampler buffer
        let pcmAccum = new Float32Array(CHUNK_SAMPLES * 2);
        let pcmAccumLen = 0;
        let pushInFlight = false;
        let pendingPushQueue = [];
        let lastSentNonSilentAt = 0;

        // 2G Walkie-Talkie clip fallback
        let mediaRecorder = null;
        let recordChunks = [];
        let recordStartedAt = 0;
        let isRecordingClip = false;

        function apiHeaders(isJson = true) {
            const h = { Accept: 'application/json', 'X-Dispatch-Role': role };
            const csrf = getCsrf();
            if (csrf) h['X-CSRF-TOKEN'] = csrf;
            if (isJson) h['Content-Type'] = 'application/json';
            return h;
        }

        function notifyUi() {
            if (typeof opts.onCallChanged === 'function') {
                opts.onCallChanged({
                    call: activeCall,
                    webRtcState: linkState,
                    relayEngineName,
                    isMuted,
                    durationText: fmtTimer(callSeconds),
                    isRecordingClip,
                    micLevel,
                    remoteLevel,
                    framesSent,
                    framesReceived,
                    micErrorMsg,
                });
            }
        }

        async function getMicStream() {
            if (localStream && localStream.getAudioTracks().some((t) => t.readyState === 'live')) {
                return localStream;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                micErrorMsg = 'Browser does not support microphone capture (use HTTPS Chrome/Safari).';
                return null;
            }
            try {
                localStream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                        channelCount: 1,
                    },
                    video: false,
                });
                micErrorMsg = '';
                // Re-resume AudioContext after getUserMedia switches mobile OS audio session category!
                const ctx = unlockAudioContext();
                if (ctx && ctx.state !== 'running') {
                    await ctx.resume().catch(() => {});
                }
                return localStream;
            } catch (err) {
                micErrorMsg = 'Microphone permission blocked — allow Mic in browser to speak (you can still hear!).';
                return null;
            }
        }

        function grabQuickGps() {
            return new Promise((resolve) => {
                const cached = typeof opts.getCurrentGps === 'function' ? opts.getCurrentGps() : null;
                if (!navigator.geolocation) { resolve(cached || null); return; }
                navigator.geolocation.getCurrentPosition(
                    (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, acc: Math.round(pos.coords.accuracy || 0) }),
                    () => resolve(cached || null),
                    { enableHighAccuracy: true, timeout: 4000, maximumAge: 6000 }
                );
            });
        }

        // ---- Live Speaker Decoder, Native-Rate Upsampler & Compressed Loud Playback ----
        function playIncomingMulawFrame(b64Data, sr) {
            const ctx = unlockAudioContext();
            if (!ctx) return;
            if (ctx.state === 'suspended' || ctx.state === 'interrupted') {
                ctx.resume().catch(() => {});
            }
            try {
                const bytes = base64ToUint8(b64Data);
                if (!bytes.length) return;
                const srcRate = (sr >= 8000 && sr <= 24000) ? sr : TARGET_SR;
                const dstRate = ctx.sampleRate || 48000;

                // Decode 8-bit mu-law -> linear float and measure RMS
                const decoded = new Float32Array(bytes.length);
                let sumSq = 0;
                for (let i = 0; i < bytes.length; i++) {
                    const s = MULAW_DECODE_TABLE[bytes[i]];
                    decoded[i] = s;
                    sumSq += s * s;
                }
                const rms = Math.sqrt(sumSq / bytes.length);
                remoteLevel = Math.min(100, Math.round(rms * 420));

                // Linearly resample into hardware ctx.sampleRate to prevent Android WebView / iOS 8kHz buffer silence bugs
                const outLen = Math.max(1, Math.round((decoded.length * dstRate) / srcRate));
                const audioBuf = ctx.createBuffer(1, outLen, dstRate);
                const ch = audioBuf.getChannelData(0);
                const step = (decoded.length - 1) / Math.max(1, outLen - 1);
                for (let i = 0; i < outLen; i++) {
                    const pos = i * step;
                    const idx = pos | 0;
                    const frac = pos - idx;
                    const s0 = decoded[idx];
                    const s1 = idx + 1 < decoded.length ? decoded[idx + 1] : s0;
                    ch[i] = s0 + (s1 - s0) * frac;
                }

                if (!playbackGain || playbackGain.context !== ctx) {
                    playbackGain = ctx.createGain();
                    playbackGain.gain.value = 2.2; // Loud clear voice boost for noisy field environments
                    if (typeof ctx.createDynamicsCompressor === 'function') {
                        playbackCompressor = ctx.createDynamicsCompressor();
                        playbackCompressor.threshold.value = -24;
                        playbackCompressor.knee.value = 18;
                        playbackCompressor.ratio.value = 6;
                        playbackCompressor.attack.value = 0.005;
                        playbackCompressor.release.value = 0.12;
                        playbackGain.connect(playbackCompressor);
                        playbackCompressor.connect(ctx.destination);
                    } else {
                        playbackGain.connect(ctx.destination);
                    }
                }

                const src = ctx.createBufferSource();
                src.buffer = audioBuf;
                src.connect(playbackGain);

                const now = ctx.currentTime;
                if (nextPlayTime < now || nextPlayTime > now + 0.9) {
                    nextPlayTime = now + 0.035;
                }
                src.start(nextPlayTime);
                nextPlayTime += audioBuf.duration;
                framesReceived += 1;
                linkState = 'LIVE_PYTHON';
                notifyUi();
            } catch {}
        }

        // ---- Continuous Full-Duplex Python Audio Pull Loop ----
        async function runAudioPullLoop(callId) {
            while (isAudioStreaming && activeCall && Number(activeCall.id) === Number(callId)) {
                try {
                    audioPullAbort = new AbortController();
                    const res = await fetch(`/api/call/${callId}/audio/pull?after=${lastAudioSeq}&wait=1.5`, {
                        headers: apiHeaders(false),
                        cache: 'no-store',
                        signal: audioPullAbort.signal,
                    });
                    if (!res.ok) {
                        await new Promise((r) => setTimeout(r, 500));
                        continue;
                    }
                    const d = await res.json();
                    if (d.ended) break;
                    if (d.engine) relayEngineName = d.engine;
                    if (d.last_seq && d.last_seq > lastAudioSeq) {
                        lastAudioSeq = d.last_seq;
                    }
                    const frames = d.frames || [];
                    if (frames.length > 0) {
                        frames.forEach((f) => {
                            if (f && f.data) playIncomingMulawFrame(f.data, f.sr || TARGET_SR);
                        });
                    } else {
                        if (remoteLevel > 0) {
                            remoteLevel = Math.max(0, remoteLevel - 35);
                            notifyUi();
                        }
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') break;
                    await new Promise((r) => setTimeout(r, 400));
                }
            }
        }

        // ---- Continuous Full-Duplex Mic Push Queue ----
        async function drainPushQueue(callId) {
            if (pushInFlight) return;
            pushInFlight = true;
            try {
                while (pendingPushQueue.length > 0 && isAudioStreaming && activeCall && Number(activeCall.id) === Number(callId)) {
                    // Keep latency low: if queue backed up on slow 2G, drop oldest stale chunks
                    if (pendingPushQueue.length > 3) {
                        pendingPushQueue = pendingPushQueue.slice(-2);
                    }
                    const b64 = pendingPushQueue.shift();
                    try {
                        const res = await fetch(`/api/call/${callId}/audio/push`, {
                            method: 'POST',
                            headers: apiHeaders(true),
                            body: JSON.stringify({ data: b64, sr: TARGET_SR, codec: 'mulaw' }),
                        });
                        if (res.ok) {
                            const d = await res.json().catch(() => ({}));
                            if (d.engine) relayEngineName = d.engine;
                            framesSent += 1;
                            if (linkState !== 'LIVE_PYTHON') linkState = 'LIVE_PYTHON';
                            notifyUi();
                        } else if (res.status === 409) {
                            break;
                        }
                    } catch {}
                }
            } finally {
                pushInFlight = false;
            }
        }

        function startLiveAudioStream(callId, stream) {
            if (isAudioStreaming) return;
            isAudioStreaming = true;
            lastAudioSeq = 0;
            nextPlayTime = 0;
            framesSent = 0;
            framesReceived = 0;
            pendingPushQueue = [];
            pcmAccumLen = 0;
            linkState = 'LIVE_PYTHON';

            // 1. Always start incoming audio pull loop immediately (even if mic was denied, you still hear!)
            runAudioPullLoop(callId);

            // 2. Start mic downsampling -> 8 kHz G.711 mu-law push stream
            const ctx = unlockAudioContext();
            if (!ctx || !stream) {
                if (!stream) linkState = 'MIC_BLOCKED';
                notifyUi();
                return;
            }

            try {
                const inSr = ctx.sampleRate || 48000;
                const ratio = inSr / TARGET_SR;
                captureSource = ctx.createMediaStreamSource(stream);
                captureProcessor = ctx.createScriptProcessor(4096, 1, 1);
                silentSink = ctx.createGain();
                silentSink.gain.value = 0; // Prevents local echo feedback

                captureProcessor.onaudioprocess = (ev) => {
                    if (!isAudioStreaming || !activeCall || activeCall.status !== 'ACTIVE') return;
                    if (isMuted) {
                        if (micLevel !== 0) { micLevel = 0; notifyUi(); }
                        return;
                    }
                    const input = ev.inputBuffer.getChannelData(0);
                    const outLen = Math.floor(input.length / ratio);
                    let sumSq = 0;
                    for (let i = 0; i < outLen; i++) {
                        const start = Math.floor(i * ratio);
                        const end = Math.min(input.length, Math.floor((i + 1) * ratio));
                        let acc = 0;
                        const cnt = Math.max(1, end - start);
                        for (let j = start; j < end; j++) acc += input[j];
                        const s = acc / cnt;
                        sumSq += s * s;
                        if (pcmAccumLen < pcmAccum.length) {
                            pcmAccum[pcmAccumLen++] = s;
                        }
                    }
                    const rms = Math.sqrt(sumSq / Math.max(1, outLen));
                    micLevel = Math.min(100, Math.round(rms * 420));

                    if (pcmAccumLen >= CHUNK_SAMPLES) {
                        // Continuous streaming (no silence gate) — 2 KB per 250ms so soft voices are NEVER clipped!
                        const mulaw = new Uint8Array(CHUNK_SAMPLES);
                        for (let k = 0; k < CHUNK_SAMPLES; k++) {
                            mulaw[k] = linearToMulaw(pcmAccum[k]);
                        }
                        pendingPushQueue.push(uint8ToBase64(mulaw));
                        drainPushQueue(callId);
                        // Shift leftover samples
                        const rem = pcmAccumLen - CHUNK_SAMPLES;
                        if (rem > 0) {
                            pcmAccum.copyWithin(0, CHUNK_SAMPLES, pcmAccumLen);
                        }
                        pcmAccumLen = Math.max(0, rem);
                    }
                    notifyUi();
                };

                captureSource.connect(captureProcessor);
                captureProcessor.connect(silentSink);
                silentSink.connect(ctx.destination);
            } catch {
                linkState = 'WALKIE_FALLBACK';
            }
            notifyUi();
        }

        function stopLiveAudioStream() {
            isAudioStreaming = false;
            if (audioPullAbort) {
                try { audioPullAbort.abort(); } catch {}
                audioPullAbort = null;
            }
            if (captureProcessor) {
                try { captureProcessor.disconnect(); captureProcessor.onaudioprocess = null; } catch {}
                captureProcessor = null;
            }
            if (captureSource) {
                try { captureSource.disconnect(); } catch {}
                captureSource = null;
            }
            if (silentSink) {
                try { silentSink.disconnect(); } catch {}
                silentSink = null;
            }
            pendingPushQueue = [];
            micLevel = 0;
            remoteLevel = 0;
        }

        function startLiveCallLoops() {
            clearInterval(callPollTimer);
            clearInterval(gpsPushTimer);
            clearInterval(durationTimer);

            callPollTimer = setInterval(pollActiveCallState, 1600);
            durationTimer = setInterval(() => {
                if (activeCall && activeCall.status === 'ACTIVE') {
                    callSeconds += 1;
                    notifyUi();
                }
            }, 1000);

            // Agent side: stream live GPS every 4 seconds throughout the entire call!
            if (role === 'AGENT') {
                const pushGps = async () => {
                    if (!activeCall || ['ENDED', 'MISSED', 'DECLINED'].includes(activeCall.status)) return;
                    const pos = await grabQuickGps();
                    if (!pos || pos.lat == null || pos.lng == null) return;
                    try {
                        await fetch(`/api/call/${activeCall.id}/ice`, {
                            method: 'POST',
                            headers: apiHeaders(true),
                            body: JSON.stringify({
                                latitude: pos.lat,
                                longitude: pos.lng,
                                accuracy: pos.acc,
                            }),
                        });
                    } catch {}
                };
                pushGps();
                gpsPushTimer = setInterval(pushGps, 4000);
            }
        }

        async function pollActiveCallState() {
            if (!activeCall) return;
            try {
                const res = await fetch(`/api/call/${activeCall.id}/state`, {
                    headers: apiHeaders(false),
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const d = await res.json();
                if (!d.success || !d.call) return;

                activeCall = d.call;
                if (['ENDED', 'MISSED', 'DECLINED'].includes(activeCall.status)) {
                    const endedStatus = activeCall.status;
                    cleanupCall(true);
                    if (typeof opts.onCallEnded === 'function') opts.onCallEnded(endedStatus);
                    return;
                }

                // Start Python full-duplex audio stream the exact moment callee answers!
                if (activeCall.status === 'ACTIVE' && !isAudioStreaming) {
                    const stream = await getMicStream();
                    startLiveAudioStream(activeCall.id, stream);
                    playTone('ok');
                }

                if (role === 'ADMIN' && typeof opts.onCallGps === 'function') {
                    opts.onCallGps(activeCall, d.latest_agent_clip || null);
                }
                notifyUi();
            } catch {}
        }

        function cleanupCall(stopTracks = true) {
            stopIncomingRingLoop();
            stopLiveAudioStream();
            clearInterval(callPollTimer); callPollTimer = null;
            clearInterval(gpsPushTimer); gpsPushTimer = null;
            clearInterval(durationTimer); durationTimer = null;
            if (stopTracks && localStream) {
                localStream.getTracks().forEach((t) => { try { t.stop(); } catch {} });
                localStream = null;
            }
            activeCall = null;
            callSeconds = 0;
            isMuted = false;
            framesSent = 0;
            framesReceived = 0;
            linkState = 'IDLE';
            micErrorMsg = '';
            notifyUi();
        }

        async function startCall(targetAgentId = null) {
            if (activeCall) return activeCall;
            // Synchronously unlock speaker audio right inside the button click gesture!
            unlockAudioContext();
            linkState = 'RINGING';
            callSeconds = 0;

            // Request mic immediately while inside user click gesture
            await getMicStream();

            const url = role === 'ADMIN' ? `/api/admin/agents/${targetAgentId}/call/start` : '/api/agent/call/start';
            const body = { offer_sdp: 'PYTHON_PCM_MULAW_8K' };
            if (role === 'AGENT') {
                const pos = await grabQuickGps();
                if (pos) { body.latitude = pos.lat; body.longitude = pos.lng; body.accuracy = pos.acc; }
            }

            const res = await fetch(url, {
                method: 'POST',
                headers: apiHeaders(true),
                body: JSON.stringify(body),
            });
            const d = await res.json().catch(() => ({}));
            if (!res.ok || !d.success || !d.call) {
                cleanupCall(true);
                throw new Error(d.error || d.message || `Could not start in-app call (HTTP ${res.status}).`);
            }

            activeCall = d.call;
            startLiveCallLoops();
            notifyUi();
            if (role === 'ADMIN' && typeof opts.onCallGps === 'function') opts.onCallGps(activeCall, null);
            return activeCall;
        }

        async function answerIncomingCall(callObj) {
            if (!callObj) return;
            // Synchronously unlock speaker audio right inside the Answer button click!
            unlockAudioContext();
            cleanupCall(true);
            activeCall = callObj;
            linkState = 'CONNECTING';
            callSeconds = 0;

            const stream = await getMicStream();
            const body = { answer_sdp: 'PYTHON_PCM_MULAW_8K' };
            if (role === 'AGENT') {
                const pos = await grabQuickGps();
                if (pos) { body.latitude = pos.lat; body.longitude = pos.lng; }
            }

            const res = await fetch(`/api/call/${callObj.id}/answer`, {
                method: 'POST',
                headers: apiHeaders(true),
                body: JSON.stringify(body),
            });
            const d = await res.json().catch(() => ({}));
            if (!res.ok || !d.success) {
                cleanupCall(true);
                throw new Error(d.error || d.message || `Could not answer call (HTTP ${res.status}).`);
            }

            activeCall = d.call;
            startLiveAudioStream(activeCall.id, stream);
            startLiveCallLoops();
            playTone('ok');
            notifyUi();
            if (role === 'ADMIN' && typeof opts.onCallGps === 'function') opts.onCallGps(activeCall, null);
            return activeCall;
        }

        async function endCall(reason = 'ENDED', explicitCallId = null) {
            const targetId = explicitCallId || (activeCall ? activeCall.id : null);
            if (!explicitCallId || (activeCall && Number(activeCall.id) === Number(explicitCallId))) {
                cleanupCall(true);
            }
            if (!targetId) return;
            try {
                await fetch(`/api/call/${targetId}/end`, {
                    method: 'POST',
                    headers: apiHeaders(true),
                    body: JSON.stringify({ reason }),
                });
            } catch {}
        }

        function toggleMute() {
            isMuted = !isMuted;
            if (localStream) {
                localStream.getAudioTracks().forEach((t) => { t.enabled = !isMuted; });
            }
            notifyUi();
            return isMuted;
        }

        async function toggleWalkieClip(targetAgentId, onUploaded) {
            if (isRecordingClip && mediaRecorder) {
                try { mediaRecorder.stop(); } catch {}
                return 'STOPPING';
            }
            unlockAudioContext();
            const stream = await getMicStream();
            if (!stream || typeof MediaRecorder === 'undefined') {
                throw new Error('Microphone recording is not supported on this browser. Use text reply or Phone Call.');
            }

            recordChunks = [];
            recordStartedAt = Date.now();
            const mimeCandidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            const chosenMime = mimeCandidates.find((m) => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(m)) || '';
            const recOpts = chosenMime ? { mimeType: chosenMime, audioBitsPerSecond: 12000 } : { audioBitsPerSecond: 12000 };

            mediaRecorder = new MediaRecorder(stream, recOpts);
            isRecordingClip = true;
            notifyUi();

            mediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) recordChunks.push(e.data);
            };
            mediaRecorder.onstop = async () => {
                isRecordingClip = false;
                notifyUi();
                const dur = Math.max(1, Math.round((Date.now() - recordStartedAt) / 1000));
                const blob = new Blob(recordChunks, { type: chosenMime || 'audio/webm' });
                if (blob.size < 200) return;

                const fd = new FormData();
                const ext = (chosenMime || '').includes('mp4') ? 'm4a' : ((chosenMime || '').includes('ogg') ? 'ogg' : 'webm');
                fd.append('audio_clip', blob, `walkie_${Date.now()}.${ext}`);
                fd.append('audio_duration_sec', String(dur));
                fd.append('body', role === 'ADMIN' ? `🎙️ Command Voice (${dur}s)` : `🎙️ Agent Voice (${dur}s)`);

                if (role === 'AGENT') {
                    const pos = await grabQuickGps();
                    if (pos) { fd.append('latitude', String(pos.lat)); fd.append('longitude', String(pos.lng)); }
                }

                const url = role === 'ADMIN' ? `/api/admin/agents/${targetAgentId}/sos-reply` : '/api/agent/sos-ack';
                try {
                    const res = await fetch(url, { method: 'POST', headers: apiHeaders(false), body: fd });
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d.success && typeof onUploaded === 'function') {
                        onUploaded(d.message);
                    }
                } catch {}
            };

            mediaRecorder.start();
            setTimeout(() => {
                if (isRecordingClip && mediaRecorder && mediaRecorder.state === 'recording') {
                    try { mediaRecorder.stop(); } catch {}
                }
            }, 15000);
            return 'RECORDING';
        }

        return {
            startCall,
            answerIncomingCall,
            endCall,
            toggleMute,
            toggleWalkieClip,
            playTone,
            testSpeaker,
            startIncomingRingLoop,
            stopIncomingRingLoop,
            unlockAudioContext,
            getActiveCall: () => activeCall,
            isRecording: () => isRecordingClip,
            esc,
        };
    };
})();
