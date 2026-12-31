/* In-Dashboard Live Turn-by-Turn Road Navigation & Directional Arrow Engine (OSRM + Leaflet) */
(function () {
    const ABAKALIKI_HQ = { lat: 6.3249, lng: 8.1137, label: 'Abakaliki Command HQ' };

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

    window.createAgentNavigator = function (opts) {
        const getMap = opts.getMap;
        const panelId = opts.panelId || 'nav-guidance-panel';
        const accentHex = opts.accentHex || '#0EA5E9';

        let navLayer = null;
        let activeTarget = null;
        let watchId = null;
        let originCoords = null;
        let voiceEnabled = false;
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
                opacity: 0.75,
            }).addTo(layer);

            // 2. Inner glowing Google-Maps-style route line
            L.polyline(coordsLatLng, {
                color: isRoadRoute ? accentHex : '#FBBF24',
                weight: 5,
                opacity: 0.96,
                dashArray: isRoadRoute ? null : '10 8',
            }).addTo(layer);

            // 3. Place directional arrow markers (➤) along the route pointing straight toward the phone!
            let distSinceArrow = 0;
            let totalLen = 0;
            for (let i = 1; i < coordsLatLng.length; i++) {
                totalLen += haversineMeters(coordsLatLng[i - 1][0], coordsLatLng[i - 1][1], coordsLatLng[i][0], coordsLatLng[i][1]);
            }
            const arrowSpacing = Math.max(250, Math.min(2500, totalLen / 10));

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

            // 4. Origin Blue Dot (Your Live Position / Command HQ)
            const start = coordsLatLng[0];
            const startAngle = coordsLatLng.length > 1
                ? bearingDeg(start[0], start[1], coordsLatLng[1][0], coordsLatLng[1][1])
                : 0;
            const originIcon = L.divIcon({
                className: 'nav-origin-icon',
                html: `<div style="position:relative;width:28px;height:28px;display:flex;align-items:center;justify-content:center;">
                    <div style="position:absolute;inset:0;border-radius:9999px;background:rgba(56,189,248,0.35);animation:ping 1.5s cubic-bezier(0,0,0.2,1) infinite;"></div>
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

            // 5. Destination Target Ring
            const dest = coordsLatLng[coordsLatLng.length - 1];
            L.circleMarker(dest, {
                radius: 15,
                color: '#22E57A',
                weight: 3,
                fillColor: '#22E57A',
                fillOpacity: 0.22,
            }).addTo(layer);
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

            const stepsHtml = steps.slice(0, 12).map((s, idx) => `
                <div class="flex items-center justify-between gap-2 py-1.5 px-2.5 rounded-lg ${idx === 0 ? 'bg-sky-500/20 border border-sky-400/40 text-white font-bold' : 'bg-white/[0.03] text-zinc-300'} text-[11px]">
                    <span class="truncate"><span class="mr-1.5">${s.icon}</span>${escHtml(s.text)}</span>
                    <span class="font-mono-num text-[10px] text-sky-300 shrink-0">${escHtml(s.dist)}</span>
                </div>
            `).join('');

            panel.innerHTML = `
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/20 border border-sky-400/50 flex items-center justify-center shrink-0">
                            <div style="transform:rotate(${compassAngle}deg);" title="Compass bearing ${compassAngle}°">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="#38BDF8" stroke="#04120B" stroke-width="1.2">
                                    <path d="M12 2L19 21L12 17L5 21L12 2Z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full bg-sky-500/25 border border-sky-400/50 text-[10px] font-black uppercase tracking-wider text-sky-200">🧭 LIVE ROUTE TO ${escHtml(activeTarget.isOnline ? 'ONLINE PHONE' : 'OFFLINE / LAST PIN')}</span>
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
            if (!fitBounds && (now - lastRouteFetchAt) < 12000) return;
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

            // Fallback direct bearing arrow if off-road / OSRM unreachable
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
                panel.innerHTML = `<div class="text-xs font-bold text-sky-200 flex items-center gap-2">🧭 Calculating live road route &amp; direction arrows to <strong class="text-white">${escHtml(activeTarget?.name || 'Agent')}</strong>...</div>`;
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
                };
                lastSpokenText = '';
                requestOriginAndRoute(true);
            },
            updateTargetIfActive(agentList) {
                if (!activeTarget || !Array.isArray(agentList)) return;
                const found = agentList.find((a) => Number(a.id) === Number(activeTarget.id));
                if (!found || found.lat == null || found.lng == null) return;
                const moved = haversineMeters(activeTarget.lat, activeTarget.lng, Number(found.lat), Number(found.lng));
                activeTarget.isOnline = Boolean(found.is_online);
                if (moved >= 25) {
                    activeTarget.lat = Number(found.lat);
                    activeTarget.lng = Number(found.lng);
                    computeAndDrawRoute(false);
                }
            },
            stop,
        };
    };
})();
