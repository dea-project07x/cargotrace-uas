import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { COLORS, addBaseLayers, parcelIcon, prefersReducedMotion, scrollIntoViewIfNeeded } from './map-layers';

const BADGE = 'inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset ';

const STATUS_CLASSES = {
    CREATED: 'bg-slate-100 text-slate-700 ring-slate-500/20',
    BOOKED: 'bg-blue-50 text-blue-700 ring-blue-600/20',
    PICKED_UP: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    IN_TRANSIT: 'bg-sky-50 text-sky-700 ring-sky-600/20',
    DELIVERED: 'bg-green-50 text-green-700 ring-green-600/20',
    CANCELLED: 'bg-gray-100 text-gray-600 ring-gray-500/20',
};

const DELAY_CLASSES = {
    HIGH: 'bg-red-50 text-red-700 ring-red-600/20',
    MEDIUM: 'bg-orange-50 text-orange-700 ring-orange-600/20',
    LOW: 'bg-yellow-50 text-yellow-800 ring-yellow-600/20',
};

const FINISHED = ['DELIVERED', 'CANCELLED'];
const REFRESH_MS = 60000;
const WORLD = L.latLngBounds([-85, -180], [85, 180]);

// All user-supplied text is inserted with textContent, never innerHTML.
function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;
    return node;
}

const colorFor = (s) => (s.is_delayed && COLORS.delay[s.delay_severity]) || COLORS.status[s.status] || COLORS.status.CREATED;

const statusBadge = (s) => el('span', BADGE + (STATUS_CLASSES[s.status] ?? STATUS_CLASSES.CREATED), s.status.replace(/_/g, ' '));

function delayBadge(s) {
    if (s.status === 'CANCELLED') return el('span', 'text-xs text-slate-400', 'N/A');
    if (s.is_delayed) return el('span', BADGE + (DELAY_CLASSES[s.delay_severity] ?? ''), `Delayed \u00b7 ${s.delay_severity}`);
    return el('span', BADGE + 'bg-green-50 text-green-700 ring-green-600/20', 'On time');
}

const app = document.getElementById('tracking-app');

if (app) {
    init(app);
}

function init(app) {
    const $ = (id) => document.getElementById(id);

    const dataUrl = app.dataset.url;
    const reduceMotion = prefersReducedMotion();
    const mapEl = $('tracking-map');
    const panelEl = $('track-panel');
    const sideEl = $('track-side');
    const listEl = $('track-list');
    const searchEl = $('track-search');
    const statusEl = $('track-status');
    const countEl = $('track-count');
    const updatedEl = $('track-updated');
    const errorEl = $('track-error');
    const detailEl = $('track-detail');
    const stepsEl = $('d-steps');
    const replayWrap = $('replay');
    const slider = $('replay-slider');
    const playBtn = $('replay-play');
    const replayInfo = $('replay-info');

    // ---------------------------------------------------------------- the whole world, edge to edge
    const map = L.map(mapEl, {
        zoomControl: false,
        zoomSnap: 0.25,
        zoomDelta: 0.5,
        wheelPxPerZoomLevel: 90,
        maxBoundsViscosity: 1.0,
    });

    addBaseLayers(map, { scalePosition: 'bottomright' });
    L.control.zoom({ position: 'topright' }).addTo(map);
    map.setMaxBounds(WORLD);

    // Lowest zoom at which the map still fills the screen with the world (no blank area, no repeats).
    const updateMinZoom = () => {
        map.setMinZoom(0);
        map.setMinZoom(map.getBoundsZoom(WORLD, true));
    };

    const showWorld = (animate = false) => {
        updateMinZoom();
        map.setView([18, 10], map.getMinZoom(), { animate });
    };

    showWorld();
    map.on('resize', updateMinZoom);

    const fleetLayer = L.layerGroup().addTo(map);
    const routeLayer = L.layerGroup().addTo(map);

    let shipments = [];
    let selectedId = null;
    let replayMarker = null;
    let timer = null;

    const selected = () => shipments.find((s) => s.id === selectedId) ?? null;
    const fly = (latlng, zoom = 6) => map.flyTo(latlng, Math.max(map.getZoom(), zoom), { animate: !reduceMotion, duration: 1.2 });

    // The list and the details are columns next to the map, so the whole map area is usable.
    const fitOptions = () => ({ padding: [40, 40], maxZoom: 8 });

    // ---------------------------------------------------------------- filtering
    function matches(s) {
        const q = searchEl.value.trim().toLowerCase();

        if (q) {
            const haystack = [s.number, s.customer, s.carrier, s.origin.city, s.destination.city]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!haystack.includes(q)) return false;
        }

        const f = statusEl.value;
        if (f === 'ACTIVE') return !FINISHED.includes(s.status);
        if (f === 'DELAYED') return s.is_delayed;
        if (f) return s.status === f;
        return true;
    }

    // ---------------------------------------------------------------- rendering
    function render() {
        const visible = shipments.filter(matches);
        countEl.textContent = `${visible.length} of ${shipments.length} shipments`;
        renderList(visible);
        renderMarkers(visible);
    }

    function renderList(visible) {
        listEl.replaceChildren();

        if (visible.length === 0) {
            listEl.appendChild(el('li', 'px-3 py-8 text-center text-sm text-slate-500', 'No shipments match your filters.'));
            return;
        }

        visible.forEach((s) => {
            const li = el('li');
            const isSelected = s.id === selectedId;
            const button = el('button', 'hover-lift block w-full px-3 py-3 text-left hover:bg-slate-50' + (isSelected ? ' bg-sky-50' : ''));
            button.type = 'button';
            if (isSelected) button.dataset.selected = 'true';

            const top = el('div', 'flex items-center justify-between gap-2');
            top.appendChild(el('span', 'font-bold text-sky-700', s.number));
            top.appendChild(statusBadge(s));

            const route = el('div', 'mt-1 text-xs text-slate-500', `${s.origin.city} \u2192 ${s.destination.city}`);

            const bottom = el('div', 'mt-2 flex items-center justify-between gap-2');
            bottom.appendChild(delayBadge(s));
            bottom.appendChild(el('span', 'text-xs text-slate-400', s.current ? `Last: ${s.current.time}` : 'No position yet'));

            button.append(top, route, bottom);
            button.addEventListener('click', () => select(s.id, true));
            li.appendChild(button);
            listEl.appendChild(li);
        });

        const current = listEl.querySelector('[data-selected]');
        if (current) current.scrollIntoView({ block: 'nearest' });
    }

    function renderMarkers(visible) {
        fleetLayer.clearLayers();

        visible.forEach((s) => {
            if (!s.current) return;

            L.circleMarker([s.current.lat, s.current.lng], {
                radius: s.id === selectedId ? 12 : 8,
                color: '#ffffff',
                weight: 2,
                fillColor: colorFor(s),
                fillOpacity: 1,
            })
                .bindTooltip(el('span', '', `${s.number} \u00b7 ${s.status.replace(/_/g, ' ')}`))
                .on('click', () => select(s.id, true))
                .addTo(fleetLayer);
        });
    }

    // ---------------------------------------------------------------- selection
    function select(id, fit = true) {
        selectedId = id;
        const s = selected();
        const visible = shipments.filter(matches);

        renderList(visible);
        renderMarkers(visible);

        if (!s) {
            clearSelection();
            return;
        }

        openSide();
        drawRoute(s, fit);
        showDetail(s);
    }

    function openSide() {
        if (sideEl.classList.contains('hidden')) {
            sideEl.classList.remove('hidden');
            map.invalidateSize({ pan: false });
        }
    }

    function clearSelection() {
        selectedId = null;
        stopReplay();
        routeLayer.clearLayers();
        replayMarker = null;
        detailEl.classList.add('hidden');
        sideEl.classList.add('hidden');
        map.invalidateSize({ pan: false });
        render();
    }

    function dot(latlng, color, radius, tip) {
        return L.circleMarker(latlng, { radius, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindTooltip(el('span', '', tip));
    }

    function drawRoute(s, fit) {
        routeLayer.clearLayers();
        replayMarker = null;

        const origin = [s.origin.lat, s.origin.lng];
        const destination = [s.destination.lat, s.destination.lng];
        const positions = s.points.map((p) => [p.lat, p.lng]);
        const path = [origin, ...positions];
        const bounds = L.latLngBounds([origin, destination]);
        positions.forEach((p) => bounds.extend(p));

        if (path.length > 1) {
            L.polyline(path, { color: COLORS.routeCasing, weight: 8, opacity: 0.9 }).addTo(routeLayer);
            L.polyline(path, { color: COLORS.route, weight: 4, lineCap: 'round', lineJoin: 'round' }).addTo(routeLayer);
        }

        if (!FINISHED.includes(s.status)) {
            L.polyline([path[path.length - 1], destination], {
                color: COLORS.remaining,
                weight: 3,
                dashArray: '8 10',
                className: 'route-remaining',
            }).addTo(routeLayer);
        }

        s.points.forEach((p) => {
            dot([p.lat, p.lng], p.exception ? COLORS.exception : COLORS.point, 5, `${p.title} \u00b7 ${p.time}`).addTo(routeLayer);
        });

        dot(origin, COLORS.origin, 8, `Origin: ${s.origin.name}`).addTo(routeLayer);
        dot(destination, COLORS.destination, 8, `Destination: ${s.destination.name}`).addTo(routeLayer);

        if (s.current) {
            L.marker([s.current.lat, s.current.lng], { icon: parcelIcon(), zIndexOffset: 1000 })
                .bindTooltip(el('span', '', `${s.number} \u00b7 current position`))
                .addTo(routeLayer);
        }

        if (fit) map.fitBounds(bounds, fitOptions());
    }

    function showDetail(s) {
        detailEl.classList.remove('hidden');

        const number = $('d-number');
        number.textContent = s.number;
        number.href = s.url;
        $('d-link').href = s.url;

        $('d-badges').replaceChildren(statusBadge(s), delayBadge(s));

        const delay = $('d-delay');
        if (s.is_delayed && s.delay_reason) {
            delay.textContent = s.delay_reason;
            delay.classList.remove('hidden');
        } else {
            delay.classList.add('hidden');
        }

        $('d-route').textContent = `${s.origin.name} \u2192 ${s.destination.name}`;
        $('d-carrier').textContent = s.carrier;
        $('d-cargo').textContent = s.cargo;
        $('d-eta').textContent = s.eta === s.expected ? s.eta : `${s.eta} (expected ${s.expected})`;
        $('d-last').textContent = s.current ? s.current.time : '-';

        const customerRow = $('d-customer-row');
        if (s.customer) {
            $('d-customer').textContent = s.customer;
            customerRow.classList.remove('hidden');
        } else {
            customerRow.classList.add('hidden');
        }

        renderSteps(s);
        setupReplay(s);
    }

    // ---------------------------------------------------------------- journey steps (click -> map flies there)
    function renderSteps(s) {
        stepsEl.replaceChildren();

        if (s.points.length === 0) {
            stepsEl.appendChild(el('li', 'px-3 py-2 text-sm text-slate-500', 'No recorded positions yet.'));
            return;
        }

        for (let i = s.points.length - 1; i >= 0; i--) {
            const p = s.points[i];
            const li = el('li');
            const button = el('button', 'block w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-slate-100');
            button.type = 'button';
            button.dataset.step = String(i);

            button.appendChild(el('span', 'block font-semibold text-slate-800', p.title));
            if (p.description) button.appendChild(el('span', 'block text-slate-600', p.description));
            button.appendChild(el('span', 'block text-xs text-slate-400', [p.time, p.location].filter(Boolean).join(' \u00b7 ')));

            button.addEventListener('click', () => focusStep(s.id, i));
            li.appendChild(button);
            stepsEl.appendChild(li);
        }
    }

    function markStep(index) {
        stepsEl.querySelectorAll('[data-step]').forEach((b) => b.removeAttribute('aria-current'));
        const button = stepsEl.querySelector(`[data-step="${index}"]`);
        if (button) button.setAttribute('aria-current', 'true');
    }

    function focusStep(id, index) {
        const s = selected();
        if (!s || s.id !== id) return;

        stopReplay();
        slider.value = index;
        showReplayPoint(s, index);

        const p = s.points[index];
        scrollIntoViewIfNeeded(mapEl);
        fly([p.lat, p.lng]);
    }

    // ---------------------------------------------------------------- replay
    function setupReplay(s) {
        stopReplay();

        if (s.points.length === 0) {
            replayWrap.classList.add('hidden');
            return;
        }

        replayWrap.classList.remove('hidden');
        slider.min = 0;
        slider.max = s.points.length - 1;
        slider.value = s.points.length - 1;
        showReplayPoint(s, s.points.length - 1);
    }

    function showReplayPoint(s, index) {
        const p = s.points[index];
        if (!p) return;

        if (replayMarker) {
            replayMarker.setLatLng([p.lat, p.lng]);
        } else {
            replayMarker = L.circleMarker([p.lat, p.lng], {
                radius: 13,
                color: '#271e15',
                weight: 3,
                fillColor: '#ffffff',
                fillOpacity: 0.9,
            }).addTo(routeLayer);
        }

        let text = [`${index + 1}/${s.points.length}`, p.time, p.title].join(' \u00b7 ');
        if (p.description) text += `: ${p.description}`;
        if (p.location) text += ` (${p.location})`;
        replayInfo.textContent = text;

        markStep(index);
    }

    function stopReplay() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        playBtn.textContent = 'Play';
    }

    slider.addEventListener('input', () => {
        const s = selected();
        if (!s) return;
        stopReplay();
        showReplayPoint(s, Number(slider.value));
    });

    playBtn.addEventListener('click', () => {
        if (timer) {
            stopReplay();
            return;
        }

        const s = selected();
        if (!s || s.points.length === 0) return;

        let index = Number(slider.value);
        if (index >= s.points.length - 1) index = -1;

        playBtn.textContent = 'Pause';
        timer = setInterval(() => {
            index += 1;
            if (index > s.points.length - 1) {
                stopReplay();
                return;
            }
            slider.value = index;
            showReplayPoint(s, index);
        }, 700);
    });

    // ---------------------------------------------------------------- data loading
    async function load({ reselect = false } = {}) {
        try {
            const response = await fetch(dataUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const payload = await response.json();
            shipments = payload.data;

            errorEl.classList.add('hidden');
            updatedEl.textContent = `Updated ${new Date().toLocaleTimeString()}`;

            if (selectedId !== null && !selected()) {
                clearSelection(); // the selected shipment disappeared
                return;
            }

            render();

            if (selectedId !== null && reselect && !timer) {
                select(selectedId, false);
            }
        } catch (error) {
            errorEl.textContent = 'Could not load tracking data. Check your connection; the map will retry automatically.';
            errorEl.classList.remove('hidden');
        }
    }

    searchEl.addEventListener('input', render);
    statusEl.addEventListener('change', render);
    const trackRefreshBtn = $('track-refresh');
    const trackRefreshLabel = trackRefreshBtn.textContent;

    trackRefreshBtn.addEventListener('click', async () => {
        trackRefreshBtn.disabled = true;
        trackRefreshBtn.classList.add('opacity-60', 'cursor-wait');
        trackRefreshBtn.textContent = 'Refreshing...';

        try {
            await load({ reselect: true });
        } finally {
            trackRefreshBtn.disabled = false;
            trackRefreshBtn.classList.remove('opacity-60', 'cursor-wait');
            trackRefreshBtn.textContent = trackRefreshLabel;
        }
    });
    $('track-world').addEventListener('click', () => {
        showWorld(!reduceMotion);
    });
    $('track-close').addEventListener('click', () => {
        clearSelection();
        showWorld(!reduceMotion);
    });

    const dockToggle = $('dock-toggle');
    dockToggle.addEventListener('click', () => {
        const hide = !panelEl.classList.contains('lg:hidden');
        panelEl.classList.toggle('lg:hidden', hide);
        panelEl.classList.toggle('lg:flex', !hide);
        dockToggle.textContent = hide ? 'Show list' : 'Hide list';
        dockToggle.setAttribute('aria-expanded', hide ? 'false' : 'true');
        map.invalidateSize({ pan: false });
    });

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(mapEl);
    }

    load();
    setInterval(() => load({ reselect: true }), REFRESH_MS);
}
