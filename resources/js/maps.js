function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function vehicleSvg(mode) {
    switch (mode) {
        case 'air':
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>';
        case 'land':
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V5H2v12h3"/><path d="M14 9h4l4 4v4h-3"/><circle cx="7.5" cy="17.5" r="2"/><circle cx="17.5" cy="17.5" r="2"/></svg>';
        case 'multimodal':
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="7" width="10" height="10"/><path d="M3 12h4m10 0h4M12 3v4m0 10v4"/></svg>';
        default:
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20c.8.6 1.8 1 3 1 2 0 2.5-1.5 4.5-1.5S12 21 14 21s2.5-1.5 4.5-1.5c1.2 0 2.2.4 3 1"/><path d="M19 18a11 11 0 0 0 1.5-5L12 9l-8.5 4c0 2 .5 3.6 1.5 5"/><path d="M12 9V4"/></svg>';
    }
}

function vehicleMarkerIcon(mode, color) {
    return L.divIcon({
        className: 'ct-vehicle-marker',
        html:
            '<div style="width:26px;height:26px;border-radius:9999px;background:' +
            color +
            ';border:2px solid #ffffff;box-shadow:0 1px 4px rgba(15,23,42,0.35);display:flex;align-items:center;justify-content:center;">' +
            vehicleSvg(mode) +
            '</div>',
        iconSize: [26, 26],
        iconAnchor: [13, 13],
        popupAnchor: [0, -12],
    });
}

function colorForShipment(s) {
    if (s.status === 'DELIVERED') return '#059669';
    if (s.is_delayed) return '#dc2626';
    if (s.is_detoured) return '#d97706';
    return '#0369a1';
}

function t(key, fallback) {
    return (window.CargoTraceI18n && window.CargoTraceI18n[key]) || fallback;
}

function buildPopupHtml(s) {
    const vehicle = s.vehicle_name
        ? escapeHtml(s.vehicle_name) + (s.voyage_number ? ' (' + escapeHtml(s.voyage_number) + ')' : '')
        : escapeHtml(s.carrier_name || '');

    const corridor = s.active_corridor ? escapeHtml(s.active_corridor.name) : escapeHtml(t('directRoute', 'Direct route'));
    const laneNote =
        s.lane_count > 1
            ? ' · ' + escapeHtml(t('laneOf', 'Lane :idx of :count').replace(':idx', s.lane_index).replace(':count', s.lane_count))
            : '';
    const detourNote = s.corridor_advisory
        ? '<div style="margin-top:4px;color:#b45309;font-size:11px;">' + escapeHtml(s.corridor_advisory) + '</div>'
        : '';

    return (
        '<div style="min-width:200px;font-size:12px;line-height:1.45;">' +
        '<div style="font-weight:700;"><a href="' + escapeHtml(s.url) + '" style="color:#0369a1;text-decoration:underline;">' +
        escapeHtml(s.shipment_number) +
        '</a> · ' +
        escapeHtml(s.transport_label) +
        '</div>' +
        '<div style="color:#334155;">' + escapeHtml(s.route_label) + '</div>' +
        (vehicle ? '<div style="color:#475569;">' + vehicle + '</div>' : '') +
        '<div style="color:#64748b;font-size:11px;">' + escapeHtml(s.status_label) + ' · ' + corridor + laneNote + '</div>' +
        detourNote +
        '</div>'
    );
}

export function initGlobalMap(elementId, payload, filterSelector) {
    const el = document.getElementById(elementId);
    if (!el || typeof L === 'undefined') return;

    const map = L.map(el, { worldCopyJump: true });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const layer = L.layerGroup().addTo(map);
    const items = Array.isArray(payload?.shipments) ? payload.shipments : [];

    function render(filter) {
        layer.clearLayers();
        const bounds = [];

        const visible = items.filter((s) => {
            if (filter === 'all') return true;
            if (filter === 'delayed') return Boolean(s.is_delayed || s.is_detoured);
            return s.transport_mode === filter;
        });

        visible.forEach((s) => {
            const color = colorForShipment(s);
            const coords = Array.isArray(s.coordinates) ? s.coordinates : [];
            const popupHtml = buildPopupHtml(s);

            if (coords.length >= 2) {
                const isDashed = s.transport_mode === 'air' || s.is_detoured || s.status === 'BOOKED';
                const line = L.polyline(coords, {
                    color: color,
                    weight: s.status === 'DELIVERED' ? 2 : 2.8,
                    opacity: s.status === 'DELIVERED' ? 0.55 : 0.85,
                    dashArray: isDashed ? '6, 5' : null,
                }).addTo(layer);

                line.bindPopup(popupHtml);
                line.on('mouseover', () => line.setStyle({ weight: 4.5, opacity: 1 }));
                line.on('mouseout', () => line.setStyle({ weight: s.status === 'DELIVERED' ? 2 : 2.8, opacity: s.status === 'DELIVERED' ? 0.55 : 0.85 }));

                coords.forEach((pt) => bounds.push(pt));
            }

            if (s.origin) {
                L.circleMarker([s.origin.lat, s.origin.lng], {
                    color: '#475569',
                    fillColor: '#ffffff',
                    fillOpacity: 1,
                    weight: 1.5,
                    radius: 3.5,
                }).addTo(layer);
            }
            if (s.destination) {
                L.circleMarker([s.destination.lat, s.destination.lng], {
                    color: '#475569',
                    fillColor: '#475569',
                    fillOpacity: 1,
                    weight: 1.5,
                    radius: 3.5,
                }).addTo(layer);
            }

            if (s.current_lat !== null && s.current_lng !== null) {
                const marker = L.marker([s.current_lat, s.current_lng], {
                    icon: vehicleMarkerIcon(s.transport_mode, color),
                }).addTo(layer);
                marker.bindPopup(popupHtml);
                bounds.push([s.current_lat, s.current_lng]);
            }
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [28, 28], maxZoom: 6 });
        } else {
            map.setView([15, 70], 3);
        }
    }

    render('all');

    if (filterSelector) {
        const buttons = document.querySelectorAll(filterSelector + ' [data-mode-filter]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const selected = btn.getAttribute('data-mode-filter') || 'all';
                buttons.forEach((other) => {
                    const active = other === btn;
                    other.classList.toggle('bg-sky-700', active);
                    other.classList.toggle('hover:bg-sky-800', active);
                    other.classList.toggle('text-white', active);
                    other.classList.toggle('border-sky-700', active);
                    other.classList.toggle('bg-white', !active);
                    other.classList.toggle('hover:bg-slate-50', !active);
                    other.classList.toggle('border-slate-300', !active);
                    other.classList.toggle('text-slate-600', !active);
                });
                render(selected);
            });
        });
    }
}

export function initShipmentMap(elementId, mapData) {
    const el = document.getElementById(elementId);
    if (!el || typeof L === 'undefined') return;

    const map = L.map(el, { worldCopyJump: true });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];

    if (Array.isArray(mapData.blocked_coordinates) && mapData.blocked_coordinates.length >= 2) {
        const blockedLine = L.polyline(mapData.blocked_coordinates, {
            color: '#dc2626',
            weight: 2.5,
            opacity: 0.6,
            dashArray: '6, 6',
        }).addTo(map);
        const blockedName = mapData.assigned_corridor ? escapeHtml(mapData.assigned_corridor.name) : escapeHtml(t('blockedCorridor', 'Blocked corridor'));
        blockedLine.bindPopup('<strong>' + escapeHtml(t('blockedCorridor', 'Blocked corridor')) + '</strong><br>' + blockedName);
        mapData.blocked_coordinates.forEach((pt) => bounds.push(pt));
    }

    if (Array.isArray(mapData.coordinates) && mapData.coordinates.length >= 2) {
        const plannedColor = mapData.is_detoured ? '#d97706' : '#0284c7';
        const plannedLine = L.polyline(mapData.coordinates, {
            color: plannedColor,
            weight: 2.8,
            opacity: 0.55,
            dashArray: mapData.is_detoured || mapData.transport_mode === 'air' ? '6, 5' : null,
        }).addTo(map);
        if (mapData.active_corridor) {
            plannedLine.bindPopup('<strong>' + escapeHtml(mapData.active_corridor.name) + '</strong>');
        }
        mapData.coordinates.forEach((pt) => bounds.push(pt));
    }

    function addCircle(lat, lng, color, radius, html) {
        const marker = L.circleMarker([lat, lng], {
            color: color,
            fillColor: color,
            fillOpacity: 0.9,
            radius: radius,
        }).addTo(map);
        marker.bindPopup(html);
        bounds.push([lat, lng]);
    }

    if (mapData.origin) {
        addCircle(mapData.origin.lat, mapData.origin.lng, '#059669', 8, '<strong>' + escapeHtml(t('origin', 'Origin')) + '</strong><br>' + escapeHtml(mapData.origin.name));
    }
    if (mapData.destination) {
        addCircle(mapData.destination.lat, mapData.destination.lng, '#dc2626', 8, '<strong>' + escapeHtml(t('destination', 'Destination')) + '</strong><br>' + escapeHtml(mapData.destination.name));
    }

    const trail = [];
    (mapData.points || []).forEach((p) => {
        trail.push([p.lat, p.lng]);
        const place = p.location ? escapeHtml(p.location) + '<br>' : '';
        const note = p.description ? '<br>' + escapeHtml(p.description) : '';
        addCircle(
            p.lat,
            p.lng,
            '#0284c7',
            5,
            '<strong>' + escapeHtml(p.status || t('update', 'Update')) + '</strong><br>' + escapeHtml(p.time) + '<br>' + place + note
        );
    });

    if (trail.length > 1) {
        L.polyline(trail, { color: '#0369a1', weight: 3.2, opacity: 0.9 }).addTo(map);
    }

    if (mapData.current_lat !== null && mapData.current_lng !== null) {
        const currentColor = colorForShipment(mapData);
        const vehicleHtml =
            '<strong>' +
            escapeHtml(mapData.shipment_number || '') +
            '</strong><br>' +
            escapeHtml(mapData.vehicle_name || mapData.transport_label || '');
        L.marker([mapData.current_lat, mapData.current_lng], {
            icon: vehicleMarkerIcon(mapData.transport_mode, currentColor),
        })
            .addTo(map)
            .bindPopup(vehicleHtml);
        bounds.push([mapData.current_lat, mapData.current_lng]);
    }

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }
}
