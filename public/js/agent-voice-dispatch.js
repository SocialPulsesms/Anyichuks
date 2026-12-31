/**
 * Anyichuks Ultra-Low-Bandwidth In-App Voice Call + 2G Walkie-Talkie + SOS Dispatch Engine
 * - Tier 1: Direct WebRTC Opus voice tuned to 14 kbps mono + FEC + DTX (works on weak 2G/3G networks)
 * - Tier 2: Automatic 12 kbps 2G Walkie-Talkie voice clip fallback if carrier NAT blocks P2P UDP
 * - Live GPS Lock-On: Continuously streams caller GPS every 6s during active calls so Command Centre
 *   listens live AND watches/navigates to the agent's real-time pin simultaneously.
 * - Secondary alternative only: Never replaces phone call (tel:), 2G SMS, or WhatsApp buttons.
 */
(function () {
    'use strict';

    const ICE_SERVERS = [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        { urls: 'stun:stun2.l.google.com:19302' },
    ];

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /**
     * Tune Opus SDP to ultra-low-bandwidth village network profile (14 kbps mono + FEC + DTX).
     */
    function tuneLowBandwidthSdp(sdp) {
        if (!sdp) return sdp;
        const lines = sdp.split('\r\n');
        let opusPt = null;
        for (const ln of lines) {
            const m = ln.match(/^a=rtpmap:(\d+)\s+opus\/48000/i);
            if (m) { opusPt = m[1]; break; }
        }
        if (!opusPt) return sdp;

        const out = [];
        let patchedFmtp = false;
        const fmtpPrefix = `a=fmtp:${opusPt} `;
        for (let i = 0; i < lines.length; i++) {
            let ln = lines[i];
            if (ln.startsWith(fmtpPrefix)) {
                if (!/maxaveragebitrate=/i.test(ln)) ln += ';maxaveragebitrate=14000';
                if (!/useinbandfec=/i.test(ln)) ln += ';useinbandfec=1';
                if (!/usedtx=/i.test(ln)) ln += ';usedtx=1';
                if (!/stereo=/i.test(ln)) ln += ';stereo=0';
                patchedFmtp = true;
            }
            out.push(ln);
        }
        if (!patchedFmtp) {
            const idx = out.findIndex((l) => l.startsWith(`a=rtpmap:${opusPt} `));
            if (idx >= 0) {
                out.splice(idx + 1, 0, `a=fmtp:${opusPt} minptime=20;useinbandfec=1;usedtx=1;stereo=0;maxaveragebitrate=14000`);
            }
        }
        return out.join('\r\n');
    }

    let sharedAudioCtx = null;
    function getUnlockedAudioCtx() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            if (!sharedAudioCtx || sharedAudioCtx.state === 'closed') {
                sharedAudioCtx = new Ctx();
            }
            if (sharedAudioCtx.state === 'suspended') {
                sharedAudioCtx.resume().catch(() => {});
            }
            return sharedAudioCtx;
        } catch {
            return null;
        }
    }
    ['touchstart', 'pointerdown', 'click', 'keydown'].forEach((ev) => {
        window.addEventListener(ev, () => { getUnlockedAudioCtx(); }, { once: true, passive: true });
    });

    function playTone(type) {
        try {
            const ctx = getUnlockedAudioCtx();
            if (ctx) {
                const now = ctx.currentTime;
                const notes = type === 'ring' || type === 'heavy_ring'
                    ? [[740, 0, 0.22], [988, 0.25, 0.24], [740, 0.55, 0.22], [988, 0.80, 0.26]]
                    : type === 'sos'
                        ? [[880, 0, 0.14], [1175, 0.17, 0.18], [880, 0.38, 0.14]]
                        : [[523, 0, 0.1], [659, 0.12, 0.12]];
                const vol = type === 'heavy_ring' ? 0.32 : 0.20;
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
                    // Strong unmistakable phone-call vibration for noisy field/polling unit environments
                    navigator.vibrate([850, 180, 850, 180, 1000]);
                } else if (type === 'ring') {
                    navigator.vibrate([500, 160, 500]);
                } else if (type === 'sos') {
                    navigator.vibrate([500, 140, 500, 140, 650]);
                } else {
                    navigator.vibrate([180, 80, 180]);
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
        }, 2500);
    }
    function stopIncomingRingLoop() {
        if (activeRingLoopTimer) {
            clearInterval(activeRingLoopTimer);
            activeRingLoopTimer = null;
        }
        if (navigator.vibrate) {
            try { navigator.vibrate(0); } catch {}
        }
    }

    function fmtTimer(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return `${m}:${s}`;
    }

    /**
     * Create an ultra-low-bandwidth WebRTC + 2G Walkie-Talkie controller.
     * opts: { role: 'ADMIN' | 'AGENT', getCsrf: () => string, onCallGps?: (call) => void, onCallChanged?: (call) => void }
     */
    window.createAgentVoiceEngine = function (opts) {
        const role = opts.role === 'ADMIN' ? 'ADMIN' : 'AGENT';
        const getCsrf = opts.getCsrf || (() => document.querySelector('meta[name="csrf-token"]')?.content || '');

        let activeCall = null;
        let pc = null;
        let localStream = null;
        let remoteAudioEl = null;
        let callPollTimer = null;
        let gpsPushTimer = null;
        let durationTimer = null;
        let callSeconds = 0;
        let isMuted = false;
        let appliedRemoteIceCount = 0;
        let appliedRemoteSdp = false;
        let pendingLocalIce = [];
        let iceFlushTimer = null;
        let connectWatchdogTimer = null;
        let webRtcState = 'IDLE';

        // 2G Walkie-Talkie recorder state
        let mediaRecorder = null;
        let recordChunks = [];
        let recordStartedAt = 0;
        let isRecordingClip = false;

        function ensureAudioEl() {
            if (!remoteAudioEl) {
                remoteAudioEl = document.createElement('audio');
                remoteAudioEl.autoplay = true;
                remoteAudioEl.playsInline = true;
                remoteAudioEl.style.display = 'none';
                document.body.appendChild(remoteAudioEl);
            }
            return remoteAudioEl;
        }

        function apiHeaders(isJson = true) {
            const h = { Accept: 'application/json', 'X-Dispatch-Role': role };
            const csrf = getCsrf();
            if (csrf) h['X-CSRF-TOKEN'] = csrf;
            if (isJson) h['Content-Type'] = 'application/json';
            return h;
        }

        async function getMicStream() {
            if (localStream && localStream.getAudioTracks().some((t) => t.readyState === 'live')) {
                return localStream;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                return null;
            }
            try {
                localStream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                        channelCount: 1,
                        sampleRate: 16000,
                    },
                    video: false,
                });
                return localStream;
            } catch {
                return null;
            }
        }

        function grabQuickGps() {
            return new Promise((resolve) => {
                if (typeof opts.getCurrentGps === 'function') {
                    const cached = opts.getCurrentGps();
                    if (!navigator.geolocation) { resolve(cached || null); return; }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, acc: Math.round(pos.coords.accuracy || 0) }),
                        () => resolve(cached || null),
                        { enableHighAccuracy: true, timeout: 4500, maximumAge: 10000 }
                    );
                    return;
                }
                if (!navigator.geolocation) { resolve(null); return; }
                navigator.geolocation.getCurrentPosition(
                    (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, acc: Math.round(pos.coords.accuracy || 0) }),
                    () => resolve(null),
                    { enableHighAccuracy: true, timeout: 4500, maximumAge: 10000 }
                );
            });
        }

        function notifyUi() {
            if (typeof opts.onCallChanged === 'function') {
                opts.onCallChanged({
                    call: activeCall,
                    webRtcState,
                    isMuted,
                    durationText: fmtTimer(callSeconds),
                    isRecordingClip,
                });
            }
        }

        async function flushLocalIce() {
            if (!activeCall || pendingLocalIce.length === 0) return;
            const batch = pendingLocalIce.splice(0, 25);
            try {
                const res = await fetch(`/api/call/${activeCall.id}/ice`, {
                    method: 'POST',
                    headers: apiHeaders(true),
                    body: JSON.stringify({ candidates: batch }),
                });
                if (!res.ok) {
                    pendingLocalIce = batch.concat(pendingLocalIce).slice(0, 40);
                }
            } catch {
                // Re-queue on transient 2G packet drop so ICE candidates are never lost
                pendingLocalIce = batch.concat(pendingLocalIce).slice(0, 40);
            }
        }

        function setupPeerConnection(stream) {
            if (typeof RTCPeerConnection === 'undefined') {
                webRtcState = 'WALKIE_FALLBACK';
                return null;
            }
            const peer = new RTCPeerConnection({ iceServers: ICE_SERVERS });
            if (stream) {
                stream.getTracks().forEach((track) => peer.addTrack(track, stream));
            }
            peer.onicecandidate = (e) => {
                if (e.candidate && activeCall) {
                    pendingLocalIce.push(e.candidate.toJSON());
                    clearTimeout(iceFlushTimer);
                    iceFlushTimer = setTimeout(flushLocalIce, 350);
                }
            };
            peer.ontrack = (e) => {
                const audio = ensureAudioEl();
                if (e.streams && e.streams[0]) {
                    audio.srcObject = e.streams[0];
                    audio.play().catch(() => {});
                }
            };
            peer.oniceconnectionstatechange = () => {
                const st = peer.iceConnectionState;
                if (st === 'connected' || st === 'completed') {
                    webRtcState = 'CONNECTED';
                } else if (st === 'failed' || st === 'disconnected') {
                    webRtcState = 'WALKIE_FALLBACK';
                } else if (st === 'checking') {
                    webRtcState = 'CONNECTING';
                }
                notifyUi();
            };
            return peer;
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

            // Agent side: push live high-frequency GPS every 6 seconds while on call!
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
                gpsPushTimer = setInterval(pushGps, 6000);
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
                    cleanupCall(false);
                    if (typeof opts.onCallEnded === 'function') opts.onCallEnded(endedStatus);
                    return;
                }

                // Apply remote answer SDP if we are caller
                const amCaller = activeCall.initiated_by === role;
                if (pc && amCaller && activeCall.answer_sdp && !appliedRemoteSdp) {
                    appliedRemoteSdp = true;
                    try {
                        await pc.setRemoteDescription(new RTCSessionDescription({ type: 'answer', sdp: activeCall.answer_sdp }));
                    } catch {
                        webRtcState = 'WALKIE_FALLBACK';
                    }
                }

                // Apply newly arrived remote ICE candidates
                const remoteIce = amCaller ? (activeCall.callee_ice || []) : (activeCall.caller_ice || []);
                if (pc && appliedRemoteSdp && remoteIce.length > appliedRemoteIceCount) {
                    for (let i = appliedRemoteIceCount; i < remoteIce.length; i++) {
                        try {
                            await pc.addIceCandidate(new RTCIceCandidate(remoteIce[i]));
                        } catch {}
                    }
                    appliedRemoteIceCount = remoteIce.length;
                }

                // Start 12s WebRTC watchdog once ACTIVE — if carrier NAT blocks P2P UDP, surface 2G Walkie-Talkie mode cleanly
                if (activeCall.status === 'ACTIVE' && !connectWatchdogTimer && webRtcState !== 'CONNECTED') {
                    connectWatchdogTimer = setTimeout(() => {
                        if (activeCall && activeCall.status === 'ACTIVE' && webRtcState !== 'CONNECTED') {
                            webRtcState = 'WALKIE_FALLBACK';
                            notifyUi();
                        }
                    }, 12000);
                }

                // Flush any re-queued ICE candidates after 2G recovery
                if (pendingLocalIce.length > 0) {
                    flushLocalIce();
                }

                // Notify Command Centre map of caller's live GPS + any live 2G Walkie-Talkie voice clip
                if (role === 'ADMIN' && typeof opts.onCallGps === 'function') {
                    opts.onCallGps(activeCall, d.latest_agent_clip || null);
                }

                notifyUi();
            } catch {}
        }

        function cleanupCall(stopTracks = true) {
            stopIncomingRingLoop();
            clearInterval(callPollTimer); callPollTimer = null;
            clearInterval(gpsPushTimer); gpsPushTimer = null;
            clearInterval(durationTimer); durationTimer = null;
            clearTimeout(iceFlushTimer); iceFlushTimer = null;
            clearTimeout(connectWatchdogTimer); connectWatchdogTimer = null;
            if (pc) { try { pc.close(); } catch {} pc = null; }
            if (stopTracks && localStream) {
                localStream.getTracks().forEach((t) => { try { t.stop(); } catch {} });
                localStream = null;
            }
            if (remoteAudioEl) {
                try { remoteAudioEl.srcObject = null; } catch {}
            }
            activeCall = null;
            callSeconds = 0;
            isMuted = false;
            appliedRemoteIceCount = 0;
            appliedRemoteSdp = false;
            pendingLocalIce = [];
            webRtcState = 'IDLE';
            notifyUi();
        }

        async function startCall(targetAgentId = null) {
            if (activeCall) return activeCall;
            webRtcState = 'CONNECTING';
            appliedRemoteIceCount = 0;
            appliedRemoteSdp = false;
            callSeconds = 0;

            const stream = await getMicStream();
            let offerSdp = null;
            pc = setupPeerConnection(stream);
            if (pc) {
                try {
                    const offer = await pc.createOffer({ offerToReceiveAudio: true });
                    offer.sdp = tuneLowBandwidthSdp(offer.sdp);
                    await pc.setLocalDescription(offer);
                    offerSdp = offer.sdp;
                } catch {
                    webRtcState = 'WALKIE_FALLBACK';
                }
            } else {
                webRtcState = 'WALKIE_FALLBACK';
            }

            const url = role === 'ADMIN' ? `/api/admin/agents/${targetAgentId}/call/start` : '/api/agent/call/start';
            const body = { offer_sdp: offerSdp };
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
                throw new Error(d.error || 'Could not start in-app call.');
            }

            activeCall = d.call;
            flushLocalIce();
            startLiveCallLoops();
            notifyUi();
            if (role === 'ADMIN' && typeof opts.onCallGps === 'function') opts.onCallGps(activeCall);
            return activeCall;
        }

        async function answerIncomingCall(callObj) {
            if (!callObj) return;
            cleanupCall(true);
            activeCall = callObj;
            webRtcState = 'CONNECTING';
            appliedRemoteIceCount = 0;
            appliedRemoteSdp = false;
            callSeconds = 0;

            const stream = await getMicStream();
            let answerSdp = null;
            pc = setupPeerConnection(stream);

            if (pc && callObj.offer_sdp) {
                try {
                    await pc.setRemoteDescription(new RTCSessionDescription({ type: 'offer', sdp: callObj.offer_sdp }));
                    appliedRemoteSdp = true;
                    const callerIce = callObj.caller_ice || [];
                    for (const cand of callerIce) {
                        try { await pc.addIceCandidate(new RTCIceCandidate(cand)); } catch {}
                    }
                    appliedRemoteIceCount = callerIce.length;
                    const answer = await pc.createAnswer();
                    answer.sdp = tuneLowBandwidthSdp(answer.sdp);
                    await pc.setLocalDescription(answer);
                    answerSdp = answer.sdp;
                } catch {
                    webRtcState = 'WALKIE_FALLBACK';
                }
            } else {
                webRtcState = 'WALKIE_FALLBACK';
            }

            const body = { answer_sdp: answerSdp };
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
                throw new Error(d.error || 'Could not answer call.');
            }

            activeCall = d.call;
            flushLocalIce();
            startLiveCallLoops();
            notifyUi();
            if (role === 'ADMIN' && typeof opts.onCallGps === 'function') opts.onCallGps(activeCall);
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

        /**
         * 2G Walkie-Talkie ultra-compressed voice clip (12 kbps Opus, ~10 KB per 7s clip).
         * Starts recording on first call, stops & uploads on second call.
         */
        async function toggleWalkieClip(targetAgentId, onUploaded) {
            if (isRecordingClip && mediaRecorder) {
                try { mediaRecorder.stop(); } catch {}
                return 'STOPPING';
            }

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
            // Auto-stop at 15s to keep 2G payloads tiny (< 25 KB!)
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
            startIncomingRingLoop,
            stopIncomingRingLoop,
            getActiveCall: () => activeCall,
            isRecording: () => isRecordingClip,
            esc,
        };
    };
})();
