/* In-Dashboard Live Turn-by-Turn Road Navigation, Moving Signal Radar & Auto-Follow Engine (OSRM + Leaflet) */
(function () {
    const ABAKALIKI_HQ = { lat: 6.3249, lng: 8.1137, label: 'Abakaliki Command HQ' };

    // Inject animated marching signal & radar wave CSS once
    (function injectSignalStyles() {
        if (document.getElementById('agent-nav-signal-styles')) return;
        const style = document.createElement('style');
        style.id = 'agent-nav-signal-styles';
        style.textContent = `
            @keyframes navSignalMarch {
                from { stroke-dashoffset: 68; }
                to   { stroke-dashoffset: 0; }
            }
            @keyframes navRadarPulse {
                0%   { transform: scale(0.65); opacity: 0.92; }
                75%  { transform: scale(2.25); opacity: 0.12; }
                100% { transform: scale(2.5);  opacity: 0; }
            }
            .nav-signal-flow {
                stroke-dasharray: 12 22;
                animation: navSignalMarch 1.15s linear infinite;
            }
            .nav-radar-wave {
                position: absolute;
                inset: 0;
                border-radius: 9999px;
                animation: navRadarPulse 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;
                pointer-events: none;
            }
        `;
        document.head.appendChild(style);
    })();

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function bearingDeg(lat1, lng1, lat2, lng2) {
        const toRad = (d) => (d * Math.PI) / 180;
        const toDeg = (r) => (r * 180) / Math.PI;
        const dLng = toRad(lng2 - lng1);
        const y = Math.sin(dLng) * Math.cos(toRad(lat2));
        const x = Math.cos(toRad(lat1)) * Math.sin(toRad(lat2)) -
            Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(dLng);
        return (toDeg(Math.atan2(y, x)) + 360) % 360;
    }

    function cardinalFromDeg(deg) {
        if (!Number.isFinite(deg)) return '';
        const dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
        return dirs[Math.round(deg / 45) % 8];
    }

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const toRad = (d) => (d * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function fmtDist(meters) {
        if (!Number.isFinite(meters) || meters < 0) return '--';
        return meters >= 1000 ? (meters / 1000).toFixed(1) + ' km' : Math.round(meters) + ' m';
    }

    function fmtDuration(seconds) {
        if (!Number.isFinite(seconds) || seconds < 0) return '--';
        const mins = Math.max(1, Math.round(seconds / 60));
        if (mins < 60) return mins + ' min' + (mins === 1 ? '' : 's');
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        return h + ' hr ' + (m > 0 ? m + ' min' : '');
    }

    function maneuverIcon(type, modifier) {
        const m = String(modifier || '').toLowerCase();
        if (type === 'arrive') return '🏁';
        if (type === 'roundabout' || type === 'rotary') return '🔄';
        if (m.includes('uturn')) return '↩️';
        if (m.includes('left')) return '↰';
        if (m.includes('right')) return '↱';
        return '⬆️';
    }

    function formatStepInstruction(step) {
        const m = step.maneuver || {};
        const type = m.type || 'continue';
        const mod = (m.modifier || '').replace(/_/g, ' ');
        const road = step.name ? ` onto ${step.name}` : '';
        if (type === 'depart') return `Head ${mod || 'forward'}${road}`;
        if (type === 'arrive') return 'Arrive at Agent Location';
        if (type === 'roundabout' || type === 'rotary') return `Enter roundabout${road}`;
        if (type === 'merge') return `Merge ${mod}${road}`;
        if (type === 'fork') return `Keep ${mod || 'straight'} at fork${road}`;
        if (type === 'turn' || type === 'end of road') return `Turn ${mod || 'ahead'}${road}`;
        return `Continue ${mod || 'straight'}${road}`.replace(/\s+/g, ' ').trim();
    }

    // Crisp Web Audio sonar chime for "Agent On The Move / Signal Acquired" (zero audio file dependencies)
    let sharedAudioCtx = null;
    window.playMovementSonarChime = function (isUrgent) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!sharedAudioCtx) sharedAudioCtx = new Ctx();
            if (sharedAudioCtx.state === 'suspended') {
                sharedAudioCtx.resume().catch(() => {});
            }
            const now = sharedAudioCtx.currentTime;
            const freqs = isUrgent ? [880, 1174.66, 1396.91] : [740, 1046.5];
            freqs.forEach((f, idx) => {
                const osc = sharedAudioCtx.createOscillator();
                const gain = sharedAudioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(f, now + idx * 0.11);
                gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                gain.gain.exponentialRampToValueAtTime(0.09, now + idx * 0.11 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.24);
                osc.connect(gain);
                gain.connect(sharedAudioCtx.destination);
                osc.start(now + idx * 0.11);
                osc.stop(now + idx * 0.11 + 0.26);
            });
        } catch {}
    };

    // Animated Directional Radar Marker for Moving Agents (usable by both Live & Offline dashboards)
    window.createMovingAgentIcon = function (opts) {
        if (typeof L === 'undefined') return null;
        const heading = Number.isFinite(Number(opts.headingDeg)) ? Math.round(Number(opts.headingDeg)) : 0;
        const ringColor = opts.isSos ? 'rgba(244,63,94,0.65)' : (opts.isMoving ? 'rgba(56,189,248,0.65)' : 'rgba(34,229,122,0.55)');
        const fill = opts.isSos ? '#F43F5E' : (opts.isMoving ? '#0EA5E9' : '#22E57A');
        const size = opts.isFocused ? 34 : 28;
        const half = Math.round(size / 2);

        return L.divIcon({
            className: 'nav-moving-agent-icon',
            html: `<div style="position:relative;width:${size}px;height:${size}px;display:flex;align-items:center;justify-content:center;">
                <div class="nav-radar-wave" style="background:${ringColor};"></div>
                <div style="transform:rotate(${heading}deg);width:${size - 6}px;height:${size - 6}px;border-radius:9999px;background:${fill};border:2.5px solid #FFFFFF;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,0.85);">
                    <svg width="${Math.round(size * 0.45)}" height="${Math.round(size * 0.45)}" viewBox="0 0 24 24" fill="#FFFFFF">
                        <path d="M12 2L20 20L12 16L4 20L12 2Z"/>
                    </svg>
                </div>
            </div>`,
            iconSize: [size, size],
            iconAnchor: [half, half],
        });
    };

    window.agentNavMath = { haversineMeters, bearingDeg, cardinalFromDeg };

    window.createAgentNavigator = function (opts) {
        const getMap = opts.getMap;
        const panelId = opts.panelId || 'nav-guidance-panel';
        const accentHex = opts.accentHex || '#0EA5E9';
        const onTargetMoved = typeof opts.onTargetMoved === 'function' ? opts.onTargetMoved : null;

        let navLayer = null;
        let activeTarget = null;
        let watchId = null;
        let originCoords = null;
        let voiceEnabled = false;
        let autoFollowEnabled = true;
        let lastSpokenText = '';
        let lastRouteFetchAt = 0;
        let lastRouteInfo = null;
        let routeSeq = 0;
        let activeAbortCtrl = null;

        function ensureLayer() {
            const map = getMap();
            if (!map || typeof L === 'undefined') return null;
            if (!navLayer) {
                navLayer = L.layerGroup().addTo(map);
            }
            return navLayer;
        }

        function speakText(text) {
            if (!voiceEnabled || !text || text === lastSpokenText) return;
            lastSpokenText = text;
            try {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance(text);
                    u.lang = 'en-NG';
                    u.rate = 1.0;
                    window.speechSynthesis.speak(u);
                }
            } catch {}
        }

        function drawRouteWithArrows(coordsLatLng, isRoadRoute) {
            const layer = ensureLayer();
            const map = getMap();
            if (!layer || !map || !coordsLatLng.length) return;
            layer.clearLayers();

            // 1. Outer high-contrast casing
            L.polyline(coordsLatLng, {
                color: '#04120B',
                weight: 9,
                opacity: 0.78,
            }).addTo(layer);

            // 2. Inner glowing Google-Maps-style route line
            L.polyline(coordsLatLng, {
                color: isRoadRoute ? accentHex : '#FBBF24',
                weight: 5,
                opacity: 0.94,
                dashArray: isRoadRoute ? null : '10 8',
            }).addTo(layer);

            // 3. Animated marching signal pulse line flowing along the route straight to the phone!
            L.polyline(coordsLatLng, {
                color: '#FFFFFF',
                weight: 3,
                opacity: 0.88,
                className: 'nav-signal-flow',
                interactive: false,
            }).addTo(layer);

            // 4. Directional arrow markers (➤) spaced along the route pointing toward the phone
            let distSinceArrow = 0;
            let totalLen = 0;
            for (let i = 1; i < coordsLatLng.length; i++) {
                totalLen += haversineMeters(coordsLatLng[i - 1][0], coordsLatLng[i - 1][1], coordsLatLng[i][0], coordsLatLng[i][1]);
            }
            const arrowSpacing = Math.max(220, Math.min(2400, totalLen / 10));

            for (let i = 1; i < coordsLatLng.length; i++) {
                const p1 = coordsLatLng[i - 1];
                const p2 = coordsLatLng[i];
                const seg = haversineMeters(p1[0], p1[1], p2[0], p2[1]);
                distSinceArrow += seg;
                if (distSinceArrow >= arrowSpacing || (coordsLatLng.length === 2 && i === 1)) {
                    distSinceArrow = 0;
                    const midLat = (p1[0] + p2[0]) / 2;
                    const midLng = (p1[1] + p2[1]) / 2;
                    const angle = bearingDeg(p1[0], p1[1], p2[0], p2[1]);
                    const icon = L.divIcon({
                        className: 'nav-arrow-icon',
                        html: `<div style="transform:rotate(${Math.round(angle)}deg);width:22px;height:22px;display:flex;align-items:center;justify-content:center;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.85));">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="${isRoadRoute ? '#38BDF8' : '#FBBF24'}" stroke="#04120B" stroke-width="1.6">
                                <path d="M12 2L19 21L12 17L5 21L12 2Z"/>
                            </svg>
                        </div>`,
                        iconSize: [22, 22],
                        iconAnchor: [11, 11],
                    });
                    L.marker([midLat, midLng], { icon, interactive: false }).addTo(layer);
                }
            }

            // 5. Origin Blue Dot (Your Live Position / Command HQ)
            const start = coordsLatLng[0];
            const startAngle = coordsLatLng.length > 1
                ? bearingDeg(start[0], start[1], coordsLatLng[1][0], coordsLatLng[1][1])
                : 0;
            const originIcon = L.divIcon({
                className: 'nav-origin-icon',
                html: `<div style="position:relative;width:28px;height:28px;display:flex;align-items:center;justify-content:center;">
                    <div class="nav-radar-wave" style="background:rgba(56,189,248,0.45);"></div>
                    <div style="transform:rotate(${Math.round(startAngle)}deg);width:22px;height:22px;border-radius:9999px;background:#0284C7;border:2.5px solid #fff;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.7);">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="#fff"><path d="M12 2L20 20L12 16L4 20L12 2Z"/></svg>
                    </div>
                </div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
            });
            L.marker(start, { icon: originIcon })
                .bindPopup(`<strong>🔵 ${escHtml(originCoords?.label || 'Your Location')}</strong><br>Navigation Start Point`)
                .addTo(layer);

            // 6. Destination Animated Radar Lock-On Signal Ring
            const dest = coordsLatLng[coordsLatLng.length - 1];
            const destPulseColor = activeTarget?.isMoving
                ? 'rgba(56,189,248,0.7)'
                : (activeTarget?.isOnline ? 'rgba(34,229,122,0.65)' : 'rgba(244,63,94,0.65)');
            const destRingIcon = L.divIcon({
                className: 'nav-dest-radar-icon',
                html: `<div style="position:relative;width:38px;height:38px;display:flex;align-items:center;justify-content:center;">
                    <div class="nav-radar-wave" style="background:${destPulseColor};"></div>
                    <div style="width:18px;height:18px;border-radius:9999px;border:3px solid ${activeTarget?.isMoving ? '#38BDF8' : (activeTarget?.isOnline ? '#22E57A' : '#FB7185')};background:rgba(4,18,11,0.35);"></div>
                </div>`,
                iconSize: [38, 38],
                iconAnchor: [19, 19],
            });
            L.marker(dest, { icon: destRingIcon, interactive: false }).addTo(layer);
        }

        function renderPanel(routeInfo) {
            const panel = document.getElementById(panelId);
            if (!panel || !activeTarget) return;
            panel.classList.remove('hidden');

            const steps = routeInfo.steps || [];
            const firstStep = steps[0] || { icon: '🧭', text: `Head toward ${activeTarget.name}`, dist: routeInfo.distText };
            const compassAngle = originCoords
                ? Math.round(bearingDeg(originCoords.lat, originCoords.lng, activeTarget.lat, activeTarget.lng))
                : 0;

            const movingBadge = activeTarget.isMoving
                ? `<span class="px-2 py-0.5 rounded-full bg-cyan-500/25 border border-cyan-300/60 text-[10px] font-black uppercase tracking-wider text-cyan-200 animate-pulse">📡 TARGET ON THE MOVE${activeTarget.speedKmh > 0 ? ' • ' + activeTarget.speedKmh + ' km/h' : ''}${activeTarget.headingCardinal ? ' ' + escHtml(activeTarget.headingCardinal) : ''} • AUTO-TRACKING</span>`
                : (activeTarget.wokeUpFromOffline
                    ? `<span class="px-2 py-0.5 rounded-full bg-[#22E57A]/25 border border-[#22E57A]/60 text-[10px] font-black uppercase tracking-wider text-[#22E57A] animate-pulse">🟢 DEAD/OFFLINE PHONE JUST RECONNECTED!</span>`
                    : '');

            const stepsHtml = steps.slice(0, 12).map((s, idx) => `
                <div class="flex items-center justify-between gap-2 py-1.5 px-2.5 rounded-lg ${idx === 0 ? 'bg-sky-500/20 border border-sky-400/40 text-white font-bold' : 'bg-white/[0.03] text-zinc-300'} text-[11px]">
                    <span class="truncate"><span class="mr-1.5">${s.icon}</span>${escHtml(s.text)}</span>
                    <span class="font-mono-num text-[10px] text-sky-300 shrink-0">${escHtml(s.dist)}</span>
                </div>
            `).join('');

            panel.innerHTML = `
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/20 border border-sky-400/50 flex items-center justify-center shrink-0 relative">
                            <div style="transform:rotate(${compassAngle}deg);" title="Compass bearing ${compassAngle}°">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="#38BDF8" stroke="#04120B" stroke-width="1.2">
                                    <path d="M12 2L19 21L12 17L5 21L12 2Z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full bg-sky-500/25 border border-sky-400/50 text-[10px] font-black uppercase tracking-wider text-sky-200">🧭 LIVE SIGNAL ROUTE TO ${escHtml(activeTarget.isOnline ? 'ONLINE PHONE' : 'OFFLINE / LAST PIN')}</span>
                                ${movingBadge}
                                <span class="text-xs font-mono-num font-black text-[#22E57A]">🚗 ${escHtml(routeInfo.distText)} • ${escHtml(routeInfo.etaText)}</span>
                            </div>
                            <div class="text-sm sm:text-base font-black text-white truncate mt-0.5">
                                ${firstStep.icon} ${escHtml(firstStep.text)}
                            </div>
                            <div class="text-[11px] text-zinc-300 truncate">
                                From <strong>${escHtml(originCoords?.label || 'Your GPS')}</strong> → <strong>${escHtml(activeTarget.name)}</strong> (${escHtml(activeTarget.code || '')})
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                        <button type="button" onclick="window.__agentNavToggleFollow && window.__agentNavToggleFollow()"
                            class="px-2.5 py-1.5 rounded-xl ${autoFollowEnabled ? 'bg-cyan-400 text-[#04120B]' : 'bg-white/10 text-white'} text-[11px] font-black cursor-pointer">
                            ${autoFollowEnabled ? '🎯 Auto-Follow ON' : '🎯 Auto-Follow OFF'}
                        </button>
                        <button type="button" onclick="window.__agentNavToggleVoice && window.__agentNavToggleVoice()"
                            class="px-2.5 py-1.5 rounded-xl ${voiceEnabled ? 'bg-[#22E57A] text-[#04120B]' : 'bg-white/10 text-white'} text-[11px] font-extrabold cursor-pointer">
                            ${voiceEnabled ? '🔊 Voice ON' : '🔇 Voice OFF'}
                        </button>
                        <button type="button" onclick="window.__agentNavUseMyGps && window.__agentNavUseMyGps()"
                            class="px-2.5 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/35 border border-sky-400/45 text-sky-200 text-[11px] font-extrabold cursor-pointer">
                            📍 Refresh My GPS
                        </button>
                        <button type="button" onclick="window.setMapMode && window.setMapMode('satellite')"
                            class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold cursor-pointer">
                            🛰️ Satellite
                        </button>
                        <button type="button" onclick="window.__agentNavStop && window.__agentNavStop()"
                            class="px-2.5 py-1.5 rounded-xl bg-rose-500/25 hover:bg-rose-500/40 border border-rose-500/45 text-rose-200 text-[11px] font-extrabold cursor-pointer">
                            ✕ Stop Route
                        </button>
                    </div>
                </div>
                ${steps.length > 1 ? `
                    <details class="mt-2.5 border-t border-white/10 pt-2">
                        <summary class="text-[11px] font-extrabold text-sky-300 cursor-pointer select-none">📋 Show All ${steps.length} Turn-by-Turn Road Directions</summary>
                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-1.5 max-h-44 overflow-y-auto pr-1">${stepsHtml}</div>
                    </details>
                ` : ''}
            `;

            speakText(`${firstStep.text}. Total distance ${routeInfo.distText}, about ${routeInfo.etaText}.`);
        }

        async function computeAndDrawRoute(fitBounds = true) {
            if (!activeTarget || !originCoords) return;
            const now = Date.now();
            if (!fitBounds && (now - lastRouteFetchAt) < 10000) return;
            lastRouteFetchAt = now;

            const seq = ++routeSeq;
            if (activeAbortCtrl) {
                try { activeAbortCtrl.abort(); } catch {}
            }
            const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
            activeAbortCtrl = ctrl;
            const timeoutId = ctrl ? setTimeout(() => { try { ctrl.abort(); } catch {} }, 7500) : null;

            const map = getMap();
            const oLat = originCoords.lat, oLng = originCoords.lng;
            const dLat = activeTarget.lat, dLng = activeTarget.lng;

            try {
                const url = `https://router.project-osrm.org/route/v1/driving/${oLng},${oLat};${dLng},${dLat}?overview=full&geometries=geojson&steps=true`;
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: ctrl ? ctrl.signal : undefined,
                });
                const data = await res.json();
                if (timeoutId) clearTimeout(timeoutId);
                if (seq !== routeSeq || !activeTarget) return;

                if (data && data.code === 'Ok' && data.routes && data.routes[0]) {
                    const route = data.routes[0];
                    const coordsLatLng = route.geometry.coordinates.map((c) => [c[1], c[0]]);
                    drawRouteWithArrows(coordsLatLng, true);
                    if (fitBounds && map && coordsLatLng.length > 1) {
                        map.fitBounds(L.latLngBounds(coordsLatLng).pad(0.18), { maxZoom: 16 });
                    }
                    const leg = (route.legs && route.legs[0]) || {};
                    const steps = (leg.steps || []).map((st) => ({
                        icon: maneuverIcon(st.maneuver?.type, st.maneuver?.modifier),
                        text: formatStepInstruction(st),
                        dist: fmtDist(st.distance),
                    }));
                    lastRouteInfo = {
                        distText: fmtDist(route.distance),
                        etaText: fmtDuration(route.duration),
                        steps,
                    };
                    renderPanel(lastRouteInfo);
                    return;
                }
            } catch {
                if (timeoutId) clearTimeout(timeoutId);
                if (seq !== routeSeq || !activeTarget) return;
            }

            if (seq !== routeSeq || !activeTarget) return;

            const directDist = haversineMeters(oLat, oLng, dLat, dLng);
            const fallbackCoords = [[oLat, oLng], [dLat, dLng]];
            drawRouteWithArrows(fallbackCoords, false);
            if (fitBounds && map) {
                map.fitBounds(L.latLngBounds(fallbackCoords).pad(0.25), { maxZoom: 15 });
            }
            lastRouteInfo = {
                distText: fmtDist(directDist) + ' direct',
                etaText: fmtDuration(directDist / 9.5),
                steps: [{ icon: '🧭', text: `Follow compass arrow straight toward ${activeTarget.name}`, dist: fmtDist(directDist) }],
            };
            renderPanel(lastRouteInfo);
        }

        function requestOriginAndRoute(forceFit) {
            if (!activeTarget) return;
            const reqSeq = ++routeSeq;
            const map = getMap();
            try { map?.closePopup(); } catch {}

            const panel = document.getElementById(panelId);
            if (panel) {
                panel.classList.remove('hidden');
                panel.innerHTML = `<div class="text-xs font-bold text-sky-200 flex items-center gap-2">🧭 Calculating live road route &amp; moving signal arrows to <strong class="text-white">${escHtml(activeTarget?.name || 'Agent')}</strong>...</div>`;
                try { panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch {}
            }

            if (!navigator.geolocation) {
                originCoords = { ...ABAKALIKI_HQ };
                computeAndDrawRoute(forceFit);
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (reqSeq !== routeSeq || !activeTarget) return;
                    originCoords = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        label: 'Your Live GPS',
                    };
                    computeAndDrawRoute(forceFit);
                    if (watchId === null) {
                        watchId = navigator.geolocation.watchPosition(
                            (p) => {
                                if (!activeTarget) return;
                                originCoords = { lat: p.coords.latitude, lng: p.coords.longitude, label: 'Your Live GPS' };
                                computeAndDrawRoute(false);
                            },
                            () => {},
                            { enableHighAccuracy: true, maximumAge: 10000, timeout: 15000 }
                        );
                    }
                },
                () => {
                    if (reqSeq !== routeSeq || !activeTarget) return;
                    originCoords = { ...ABAKALIKI_HQ };
                    computeAndDrawRoute(forceFit);
                },
                { enableHighAccuracy: true, timeout: 5500, maximumAge: 30000 }
            );
        }

        function stop() {
            routeSeq++;
            activeTarget = null;
            lastRouteInfo = null;
            lastSpokenText = '';
            if (activeAbortCtrl) {
                try { activeAbortCtrl.abort(); } catch {}
                activeAbortCtrl = null;
            }
            if (watchId !== null && navigator.geolocation) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            if (navLayer) navLayer.clearLayers();
            document.getElementById(panelId)?.classList.add('hidden');
            try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch {}
        }

        window.addEventListener('beforeunload', () => {
            if (watchId !== null && navigator.geolocation) {
                try { navigator.geolocation.clearWatch(watchId); } catch {}
            }
            try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch {}
        });

        window.__agentNavStop = stop;
        window.__agentNavUseMyGps = () => requestOriginAndRoute(true);
        window.__agentNavToggleFollow = () => {
            autoFollowEnabled = !autoFollowEnabled;
            if (activeTarget && lastRouteInfo) renderPanel(lastRouteInfo);
        };
        window.__agentNavToggleVoice = () => {
            voiceEnabled = !voiceEnabled;
            lastSpokenText = '';
            if (!voiceEnabled) {
                try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch {}
            }
            if (activeTarget && lastRouteInfo) {
                renderPanel(lastRouteInfo);
            } else if (activeTarget) {
                computeAndDrawRoute(false);
            }
        };

        return {
            navigateTo(target) {
                if (!target || !Number.isFinite(Number(target.lat)) || !Number.isFinite(Number(target.lng))) return;
                activeTarget = {
                    id: target.id,
                    name: target.name || 'Field Agent',
                    code: target.code || '',
                    lat: Number(target.lat),
                    lng: Number(target.lng),
                    isOnline: Boolean(target.isOnline),
                    isMoving: Boolean(target.isMoving),
                    speedKmh: Number(target.speedKmh || 0),
                    headingCardinal: target.headingCardinal || '',
                    wokeUpFromOffline: false,
                };
                lastSpokenText = '';
                requestOriginAndRoute(true);
            },
            updateTargetIfActive(agentList) {
                if (!activeTarget || !Array.isArray(agentList)) return;
                const found = agentList.find((a) => Number(a.id) === Number(activeTarget.id));
                if (!found || found.lat == null || found.lng == null) return;

                const newLat = Number(found.lat);
                const newLng = Number(found.lng);
                const moved = haversineMeters(activeTarget.lat, activeTarget.lng, newLat, newLng);
                const wasOffline = !activeTarget.isOnline;
                const nowOnline = Boolean(found.is_online);
                const prevMoving = activeTarget.isMoving;
                const prevSpeed = activeTarget.speedKmh;

                if (wasOffline && nowOnline) {
                    activeTarget.wokeUpFromOffline = true;
                }
                activeTarget.isOnline = nowOnline;
                activeTarget.isMoving = Boolean(found.is_moving) || moved >= 15;
                activeTarget.speedKmh = Number(found.speed_kmh || 0);
                activeTarget.headingCardinal = found.heading_cardinal || (moved >= 15 ? cardinalFromDeg(bearingDeg(activeTarget.lat, activeTarget.lng, newLat, newLng)) : activeTarget.headingCardinal);

                if (moved >= 15) {
                    activeTarget.lat = newLat;
                    activeTarget.lng = newLng;
                    const map = getMap();
                    if (autoFollowEnabled && map) {
                        try { map.panTo([newLat, newLng], { animate: true, duration: 0.7 }); } catch {}
                    }
                    if (onTargetMoved) onTargetMoved(found, Math.round(moved));
                    computeAndDrawRoute(false);
                } else if (wasOffline && nowOnline && lastRouteInfo) {
                    if (onTargetMoved) onTargetMoved(found, 0);
                    renderPanel(lastRouteInfo);
                } else if ((prevMoving !== activeTarget.isMoving || (activeTarget.isMoving && prevSpeed !== activeTarget.speedKmh)) && lastRouteInfo) {
                    renderPanel(lastRouteInfo);
                }
            },
            getActiveTargetId() {
                return activeTarget ? activeTarget.id : null;
            },
            stop,
        };
    };
})();
