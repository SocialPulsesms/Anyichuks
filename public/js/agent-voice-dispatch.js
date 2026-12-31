/**
 * Anyichuks Two-Way SOS Dispatch & 2G Walkie-Talkie Voice Clip Helper (v5)
 * - Ultra-lightweight 2G-friendly voice clip recording & SOS alert tone/vibration.
 */
(function () {
    'use strict';

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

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
            return sharedAudioCtx;
        } catch {
            return null;
        }
    }

    function playTone(type) {
        try {
            const ctx = unlockAudioContext();
            if (ctx) {
                const now = ctx.currentTime;
                const notes = type === 'sos'
                    ? [[880, 0, 0.14], [1175, 0.17, 0.18], [880, 0.38, 0.14]]
                    : [[523, 0, 0.09], [659, 0.11, 0.12]];
                notes.forEach(([freq, delay, dur]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + delay);
                    gain.gain.setValueAtTime(0.001, now + delay);
                    gain.gain.exponentialRampToValueAtTime(0.24, now + delay + 0.02);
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
                navigator.vibrate(type === 'sos' ? [550, 140, 550, 140, 650] : [160, 80, 160]);
            } catch {}
        }
    }

    window.createAgentVoiceEngine = function (opts) {
        const role = opts.role === 'ADMIN' ? 'ADMIN' : 'AGENT';
        const getCsrf = opts.getCsrf || (() => document.querySelector('meta[name="csrf-token"]')?.content || '');

        let mediaRecorder = null;
        let recordStream = null;
        let recordChunks = [];
        let recordStartedAt = 0;
        let isRecordingClip = false;

        function apiHeaders() {
            const h = { Accept: 'application/json', 'X-Dispatch-Role': role };
            const csrf = getCsrf();
            if (csrf) h['X-CSRF-TOKEN'] = csrf;
            return h;
        }

        function notifyUi() {
            if (typeof opts.onRecordingChanged === 'function') {
                opts.onRecordingChanged(isRecordingClip);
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

        async function toggleWalkieClip(targetAgentId, onUploaded) {
            if (isRecordingClip && mediaRecorder) {
                try { mediaRecorder.stop(); } catch {}
                return 'STOPPING';
            }
            unlockAudioContext();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                throw new Error('Microphone recording is not supported on this browser. Use text reply or Phone Call.');
            }

            try {
                recordStream = await navigator.mediaDevices.getUserMedia({
                    audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 },
                    video: false,
                });
            } catch {
                throw new Error('Microphone permission denied. Allow microphone access or send a text reply.');
            }

            recordChunks = [];
            recordStartedAt = Date.now();
            const mimeCandidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            const chosenMime = mimeCandidates.find((m) => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(m)) || '';
            const recOpts = chosenMime ? { mimeType: chosenMime, audioBitsPerSecond: 12000 } : { audioBitsPerSecond: 12000 };

            mediaRecorder = new MediaRecorder(recordStream, recOpts);
            isRecordingClip = true;
            notifyUi();

            mediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) recordChunks.push(e.data);
            };
            mediaRecorder.onstop = async () => {
                isRecordingClip = false;
                if (recordStream) {
                    recordStream.getTracks().forEach((t) => { try { t.stop(); } catch {} });
                    recordStream = null;
                }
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
                    const res = await fetch(url, { method: 'POST', headers: apiHeaders(), body: fd });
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
            toggleWalkieClip,
            playTone,
            isRecording: () => isRecordingClip,
            esc,
        };
    };
})();
