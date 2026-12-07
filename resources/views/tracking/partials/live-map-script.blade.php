<style>
    @keyframes cargoPulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(216, 117, 160, 0.65); }
        70% { transform: scale(1.03); box-shadow: 0 0 0 14px rgba(216, 117, 160, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(216, 117, 160, 0); }
    }
    .live-vehicle-pin {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 3px solid #FFFFFF;
        color: #FFFFFF;
        animation: cargoPulse 2s infinite;
        box-shadow: 0 6px 16px rgba(73, 50, 61, 0.28);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof L === 'undefined') return;

    const cfg = {
        mapId: @json($mapId ?? 'tracking-map'),
        shipmentId: @json($liveState['shipment']['id'] ?? null),
        liveUrl: @json(url('/api/shipments/' . ($liveState['shipment']['id'] ?? 0) . '/live-tracking')),
        gpsUrl: @json(url('/api/shipments/' . ($liveState['shipment']['id'] ?? 0) . '/gps')),
        simulateUrl: @json(url('/api/shipments/' . ($liveState['shipment']['id'] ?? 0) . '/simulate')),
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        pollIntervalMs: 5000,
    };

    const mapEl = document.getElementById(cfg.mapId);
    if (!mapEl || !cfg.shipmentId) return;

    const STATUS_COLORS = {
        CREATED: { hex: '#64748B', badge: 'bg-slate-100 text-slate-700 border-slate-300' },
        BOOKED: { hex: '#9333EA', badge: 'bg-purple-100 text-purple-800 border-purple-200' },
        PICKED_UP: { hex: '#D97706', badge: 'bg-amber-100 text-amber-800 border-amber-200' },
        IN_TRANSIT: { hex: '#D875A0', badge: 'bg-[#F8DCE8] text-[#9E3967] border-[#EFA7C4]' },
        DELIVERED: { hex: '#10B981', badge: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
    };

    let currentState = @json($liveState);
    let isPollingEnabled = true;
    let isAutoSimulating = false;
    let countdownSec = 5;
    let hasFittedInitialBounds = false;

    const map = L.map(cfg.mapId).setView([2.0, 100.0], 3);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    const routeLayer = L.layerGroup().addTo(map);
    const checkpointsLayer = L.layerGroup().addTo(map);
    let vehicleMarker = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getVehicleSvg(mode) {
        if (mode === 'AIR') {
            return '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>';
        }
        if (mode === 'LAND' || mode === 'MULTIMODAL') {
            return '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>';
        }
        return '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17l2-7h14l2 7M5 10l2-5h10l2 5M2 19c2 1.2 4 1.2 6 0s4-1.2 6 0 4 1.2 6 0"/></svg>';
    }

    function buildVehicleIcon(status, mode) {
        const color = (STATUS_COLORS[status] || STATUS_COLORS.IN_TRANSIT).hex;
        return L.divIcon({
            className: 'custom-vehicle-marker',
            html: `<div class="live-vehicle-pin" style="background-color:${color};">${getVehicleSvg(mode)}</div>`,
            iconSize: [40, 40],
            iconAnchor: [20, 20],
            popupAnchor: [0, -20],
        });
    }

    function setConnectionStatus(ok, message = '') {
        const pill = document.getElementById('live-status-pill');
        const dot = document.getElementById('live-status-dot');
        const text = document.getElementById('live-status-text');
        const banner = document.getElementById('live-error-banner');
        const bannerMsg = document.getElementById('live-error-message');

        if (pill && dot && text) {
            if (ok) {
                pill.className = 'inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
                dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping';
                text.textContent = isPollingEnabled ? 'LIVE • 5s' : 'LIVE PAUSED';
            } else {
                pill.className = 'inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200';
                dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
                text.textContent = 'CONNECTION ISSUE';
            }
        }

        if (banner && bannerMsg) {
            if (ok) {
                banner.classList.add('hidden');
            } else {
                bannerMsg.textContent = message || 'Unable to reach live tracking API. Retrying automatically in 5 seconds...';
                banner.classList.remove('hidden');
            }
        }
    }

    function renderSourceBadge(source, isSim) {
        const el = document.getElementById('live-source-badge');
        const simNotice = document.getElementById('live-simulation-notice');
        if (el) {
            if (isSim || source === 'SIMULATION') {
                el.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300';
                el.textContent = 'SIMULATION';
            } else if (source === 'GPS_REALTIME') {
                el.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300';
                el.textContent = 'GPS REAL-TIME';
            } else {
                el.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#F8DCE8] text-[#9E3967] border border-[#EFA7C4]';
                el.textContent = String(source || 'CHECKPOINT').replace(/_/g, ' ');
            }
        }
        if (simNotice) {
            simNotice.classList.toggle('hidden', !(isSim || source === 'SIMULATION'));
        }
    }

    function updateDetailFields(state) {
        const s = state.shipment || {};
        const pos = state.current_position || {};
        const origin = state.origin || {};
        const dest = state.destination || {};

        const setField = (name, val) => {
            document.querySelectorAll(`[data-live-field="${name}"]`).forEach(el => {
                el.textContent = val;
            });
        };

        setField('shipment_number', s.shipment_number || '-');
        setField('customer_name', s.customer_name ? (s.customer_company ? `${s.customer_name} (${s.customer_company})` : s.customer_name) : '-');
        setField('carrier', s.carrier_name ? `${s.carrier_name} (${s.carrier_mode || ''})` : '-');
        setField('origin', origin.name ? `${origin.name} (${origin.code})` : '-');
        setField('destination', dest.name ? `${dest.name} (${dest.code})` : '-');
        setField('current_location', pos.location || '-');
        setField('latitude', pos.latitude !== null && pos.latitude !== undefined ? Number(pos.latitude).toFixed(6) : '-');
        setField('longitude', pos.longitude !== null && pos.longitude !== undefined ? Number(pos.longitude).toFixed(6) : '-');
        setField('last_updated', pos.event_time_formatted || '-');
        setField('last_synced', state.server_time_formatted || new Date().toLocaleTimeString());
        setField('speed_kmh', pos.speed_kmh !== null && pos.speed_kmh !== undefined ? `${Number(pos.speed_kmh).toFixed(1)} km/h` : 'N/A');

        const statusStyle = (STATUS_COLORS[s.status] || STATUS_COLORS.CREATED).badge;
        document.querySelectorAll('[data-live-field="current_status"]').forEach(el => {
            el.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${statusStyle}`;
            el.textContent = String(s.status || '').replace(/_/g, ' ');
        });

        renderSourceBadge(pos.tracking_source, pos.is_simulation);
    }

    function updateTimeline(state) {
        const container = document.getElementById('live-timeline-container');
        const countEl = document.getElementById('live-timeline-count');
        if (!container) return;

        const events = state.timeline || [];
        if (countEl) {
            countEl.textContent = `${events.length} Events`;
        }

        if (events.length === 0) {
            container.innerHTML = '<p class="text-xs text-[#8C5B73]">No tracking events recorded yet.</p>';
            return;
        }

        container.innerHTML = [...events].reverse().map(ev => {
            const isExc = ev.event_type === 'EXCEPTION';
            const isSim = ev.is_simulation || ev.tracking_source === 'SIMULATION';
            const isGps = ev.tracking_source === 'GPS_REALTIME';

            let sourcePill = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F8DCE8] text-[#9E3967]">MANUAL</span>';
            if (isSim) {
                sourcePill = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">SIMULATION</span>';
            } else if (isGps) {
                sourcePill = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">GPS REAL-TIME</span>';
            }

            const statusBadge = ev.status
                ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${(STATUS_COLORS[ev.status] || STATUS_COLORS.CREATED).badge}">${escapeHtml(ev.status.replace(/_/g, ' '))}</span>`
                : '';

            const coords = (ev.latitude !== null && ev.longitude !== null)
                ? `<span>Coords: ${Number(ev.latitude).toFixed(4)}, ${Number(ev.longitude).toFixed(4)}</span>`
                : '';

            return `
                <div class="p-3.5 rounded-xl border ${isExc ? 'bg-rose-50/75 border-rose-200' : 'bg-[#FFF7FA] border-[#F3D1DF]'}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-extrabold ${isExc ? 'text-rose-700' : 'text-[#D875A0]'}">${escapeHtml(String(ev.event_type).replace(/_/g, ' '))}</span>
                            ${statusBadge}
                            ${sourcePill}
                        </div>
                        <span class="text-[#8C5B73] text-[11px]">${escapeHtml(ev.event_time_formatted || '')}</span>
                    </div>
                    <div class="text-xs font-bold text-[#49323D]">${escapeHtml(ev.location || ev.location_name)}</div>
                    <p class="text-xs text-[#49323D]/85 mt-0.5">${escapeHtml(ev.description)}</p>
                    <div class="text-[10px] text-[#8C5B73] mt-1.5 flex items-center justify-between">
                        <span>Created by: <strong>${escapeHtml(ev.created_by_name || 'System')}</strong></span>
                        ${coords}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderMapState(state) {
        routeLayer.clearLayers();
        checkpointsLayer.clearLayers();

        const origin = state.origin;
        const dest = state.destination;
        const pos = state.current_position || {};
        const events = state.timeline || [];
        const shipment = state.shipment || {};

        const boundsPoints = [];
        const traveledPath = [];

        if (origin && origin.latitude !== null && origin.longitude !== null) {
            const p = [Number(origin.latitude), Number(origin.longitude)];
            boundsPoints.push(p);
            traveledPath.push(p);
            L.circleMarker(p, {
                radius: 8,
                color: '#49323D',
                fillColor: '#EFA7C4',
                fillOpacity: 1,
                weight: 2.5
            }).addTo(checkpointsLayer)
                .bindPopup(`<strong>ORIGIN: ${escapeHtml(origin.name)}</strong><br>${escapeHtml(origin.city)}, ${escapeHtml(origin.country)}<br>Code: ${escapeHtml(origin.code)}`);
        }

        events.forEach(ev => {
            if (ev.latitude !== null && ev.longitude !== null) {
                const p = [Number(ev.latitude), Number(ev.longitude)];
                boundsPoints.push(p);
                traveledPath.push(p);

                const isExc = ev.event_type === 'EXCEPTION';
                const isSim = ev.is_simulation || ev.tracking_source === 'SIMULATION';
                const isGps = ev.tracking_source === 'GPS_REALTIME';
                const dotColor = isExc ? '#E11D48' : (isGps ? '#10B981' : (isSim ? '#F59E0B' : '#D875A0'));

                L.circleMarker(p, {
                    radius: isExc ? 7 : 5,
                    color: '#FFFFFF',
                    fillColor: dotColor,
                    fillOpacity: 0.95,
                    weight: 2
                }).addTo(checkpointsLayer)
                    .bindPopup(
                        `<strong>${escapeHtml(ev.event_type)}</strong> (${escapeHtml(ev.tracking_source)})<br>` +
                        `Status: <strong>${escapeHtml(ev.status || '-')}</strong><br>` +
                        `Location: ${escapeHtml(ev.location || ev.location_name)}<br>` +
                        `Time: ${escapeHtml(ev.event_time_formatted || '')}<br>` +
                        `${escapeHtml(ev.description)}`
                    );
            }
        });

        if (dest && dest.latitude !== null && dest.longitude !== null) {
            const p = [Number(dest.latitude), Number(dest.longitude)];
            boundsPoints.push(p);
            L.circleMarker(p, {
                radius: 9,
                color: '#065F46',
                fillColor: '#10B981',
                fillOpacity: 1,
                weight: 2.5
            }).addTo(checkpointsLayer)
                .bindPopup(`<strong>DESTINATION: ${escapeHtml(dest.name)}</strong><br>${escapeHtml(dest.city)}, ${escapeHtml(dest.country)}<br>Code: ${escapeHtml(dest.code)}`);
        }

        if (traveledPath.length >= 2) {
            L.polyline(traveledPath, {
                color: '#D875A0',
                weight: 4,
                opacity: 0.92
            }).addTo(routeLayer);
        }

        if (pos.latitude !== null && pos.longitude !== null) {
            const currentLatLng = [Number(pos.latitude), Number(pos.longitude)];
            boundsPoints.push(currentLatLng);

            if (dest && dest.latitude !== null && dest.longitude !== null && shipment.status !== 'DELIVERED') {
                L.polyline([currentLatLng, [Number(dest.latitude), Number(dest.longitude)]], {
                    color: '#C084A1',
                    weight: 2.5,
                    dashArray: '7, 7',
                    opacity: 0.8
                }).addTo(routeLayer);
            }

            const icon = buildVehicleIcon(shipment.status, shipment.carrier_mode);
            const popupHtml = `
                <div style="min-width:190px;">
                    <div style="font-weight:800;color:#49323D;">${escapeHtml(shipment.shipment_number)}</div>
                    <div style="font-size:11px;margin-top:2px;">Status: <strong>${escapeHtml(shipment.status)}</strong></div>
                    <div style="font-size:11px;">Source: <strong>${escapeHtml(pos.tracking_source)}</strong></div>
                    <div style="font-size:11px;">Location: ${escapeHtml(pos.location)}</div>
                    <div style="font-size:11px;">Coords: ${Number(pos.latitude).toFixed(5)}, ${Number(pos.longitude).toFixed(5)}</div>
                    <div style="font-size:10px;color:#8C5B73;margin-top:3px;">Updated: ${escapeHtml(pos.event_time_formatted)}</div>
                </div>
            `;

            if (!vehicleMarker) {
                vehicleMarker = L.marker(currentLatLng, { icon, zIndexOffset: 1000 }).addTo(map);
                vehicleMarker.bindPopup(popupHtml);
            } else {
                vehicleMarker.setLatLng(currentLatLng);
                vehicleMarker.setIcon(icon);
                vehicleMarker.setPopupContent(popupHtml);
            }

            const followCheck = document.getElementById('live-follow-vehicle');
            if (followCheck && followCheck.checked && hasFittedInitialBounds) {
                map.panTo(currentLatLng, { animate: true });
            }
        }

        if (!hasFittedInitialBounds && boundsPoints.length >= 2) {
            map.fitBounds(boundsPoints, { padding: [40, 40] });
            hasFittedInitialBounds = true;
        } else if (!hasFittedInitialBounds && boundsPoints.length === 1) {
            map.setView(boundsPoints[0], 6);
            hasFittedInitialBounds = true;
        }
    }

    function applyState(state) {
        currentState = state;
        renderMapState(state);
        updateDetailFields(state);
        updateTimeline(state);

        if (state.shipment?.status === 'DELIVERED' && isAutoSimulating) {
            toggleAutoSimulate(false);
        }
    }

    async function fetchLiveTracking() {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 4500);

        try {
            const response = await fetch(cfg.liveUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });

            clearTimeout(timeoutId);

            if (!response.ok) {
                throw new Error(`API returned HTTP ${response.status}`);
            }

            const data = await response.json();
            applyState(data);
            setConnectionStatus(true);
        } catch (error) {
            clearTimeout(timeoutId);
            const reason = error.name === 'AbortError'
                ? 'Live tracking request timed out. Retrying every 5 seconds...'
                : `Live tracking API connection failed (${error.message}). Retrying in 5 seconds...`;
            setConnectionStatus(false, reason);
        }
    }

    async function postJsonAction(url, payload, feedbackEl) {
        if (feedbackEl) {
            feedbackEl.textContent = 'Sending update...';
            feedbackEl.className = 'text-xs font-semibold text-[#8C5B73]';
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': cfg.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const json = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstErr = json.errors ? Object.values(json.errors).flat()[0] : (json.message || `HTTP ${response.status}`);
                throw new Error(firstErr);
            }

            if (json.live) {
                applyState(json.live);
            } else {
                await fetchLiveTracking();
            }
            setConnectionStatus(true);

            if (feedbackEl) {
                feedbackEl.textContent = json.message || 'Updated successfully.';
                feedbackEl.className = 'text-xs font-semibold text-emerald-700';
            }
        } catch (err) {
            if (feedbackEl) {
                feedbackEl.textContent = err.message;
                feedbackEl.className = 'text-xs font-semibold text-rose-700';
            }
        }
    }

    // Initial render from server-hydrated state
    if (currentState) {
        applyState(currentState);
        setConnectionStatus(true);
    }

    // 5-second automatic polling loop + countdown ticker
    const countdownEl = document.getElementById('live-countdown');
    setInterval(() => {
        if (!isPollingEnabled) return;
        countdownSec -= 1;
        if (countdownSec <= 0) {
            countdownSec = 5;
            if (isAutoSimulating && currentState?.shipment?.status !== 'DELIVERED') {
                postJsonAction(cfg.simulateUrl, {}, document.getElementById('simulation-feedback'));
            } else {
                fetchLiveTracking();
            }
        }
        if (countdownEl) {
            countdownEl.textContent = `${countdownSec}s`;
        }
    }, 1000);

    // Manual Refresh & Pause/Resume buttons
    document.getElementById('btn-live-refresh')?.addEventListener('click', () => {
        countdownSec = 5;
        if (countdownEl) countdownEl.textContent = '5s';
        fetchLiveTracking();
    });

    const toggleBtn = document.getElementById('btn-live-toggle');
    toggleBtn?.addEventListener('click', () => {
        isPollingEnabled = !isPollingEnabled;
        toggleBtn.textContent = isPollingEnabled ? 'Pause Live' : 'Resume Live';
        setConnectionStatus(true);
    });

    // Mode A: GPS Real-Time Form
    const gpsForm = document.getElementById('gps-live-form');
    const gpsFeedback = document.getElementById('gps-feedback');

    document.getElementById('btn-browser-gps')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            if (gpsFeedback) {
                gpsFeedback.textContent = 'Device browser geolocation is not supported on this browser.';
                gpsFeedback.className = 'text-xs font-semibold text-rose-700';
            }
            return;
        }
        if (gpsFeedback) {
            gpsFeedback.textContent = 'Requesting actual device GPS coordinates...';
            gpsFeedback.className = 'text-xs font-semibold text-[#8C5B73]';
        }
        navigator.geolocation.getCurrentPosition(
            (position) => {
                gpsForm.querySelector('[name="latitude"]').value = position.coords.latitude.toFixed(6);
                gpsForm.querySelector('[name="longitude"]').value = position.coords.longitude.toFixed(6);
                if (position.coords.speed !== null && gpsForm.querySelector('[name="speed_kmh"]')) {
                    gpsForm.querySelector('[name="speed_kmh"]').value = (position.coords.speed * 3.6).toFixed(1);
                }
                if (gpsFeedback) {
                    gpsFeedback.textContent = 'Actual device GPS coordinates captured. Click Send GPS Ping to save.';
                    gpsFeedback.className = 'text-xs font-semibold text-emerald-700';
                }
            },
            (err) => {
                if (gpsFeedback) {
                    gpsFeedback.textContent = `GPS access unavailable (${err.message}). Enter GPS hardware coordinates manually or use Demo Simulation.`;
                    gpsFeedback.className = 'text-xs font-semibold text-amber-700';
                }
            },
            { enableHighAccuracy: true, timeout: 6000 }
        );
    });

    gpsForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(gpsForm);
        const payload = {
            latitude: formData.get('latitude'),
            longitude: formData.get('longitude'),
            location: formData.get('location') || null,
            status: formData.get('status') || null,
            speed_kmh: formData.get('speed_kmh') || null,
            description: formData.get('description') || null,
        };
        postJsonAction(cfg.gpsUrl, payload, gpsFeedback);
    });

    // Mode B: Demo Simulation Controls
    const simFeedback = document.getElementById('simulation-feedback');
    document.getElementById('btn-simulate-step')?.addEventListener('click', () => {
        postJsonAction(cfg.simulateUrl, {}, simFeedback);
    });

    document.getElementById('btn-simulate-deliver')?.addEventListener('click', () => {
        postJsonAction(cfg.simulateUrl, { progress_percent: 100, complete_delivery: true }, simFeedback);
    });

    const autoSimBtn = document.getElementById('btn-auto-simulate');
    function toggleAutoSimulate(forceState = null) {
        isAutoSimulating = forceState !== null ? forceState : !isAutoSimulating;
        if (autoSimBtn) {
            autoSimBtn.textContent = isAutoSimulating ? 'Stop Auto-Play Demo' : 'Auto-Play Demo (5s)';
            autoSimBtn.className = isAutoSimulating
                ? 'px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer transition-colors'
                : 'btn-secondary px-4 py-2 text-xs font-bold cursor-pointer';
        }
    }
    autoSimBtn?.addEventListener('click', () => {
        toggleAutoSimulate();
        if (isAutoSimulating) {
            postJsonAction(cfg.simulateUrl, {}, simFeedback);
        }
    });
});
</script>
