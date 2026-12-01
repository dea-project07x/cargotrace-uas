import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import Chart from 'chart.js/auto';
import { COLORS, addBaseLayers, prefersReducedMotion } from './map-layers';

const INK = '#5e4c36';
const GRID = '#ecdcc0';
const GREY = '#a39a8c';
const MUSTARD = '#cfae1c';

const BADGE = 'inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset ';
const LEVEL_COLORS = { LOW: '#6b7f2a', MEDIUM: '#d89418', HIGH: '#b4332f' };
const LEVEL_CLASSES = {
    LOW: 'bg-green-50 text-green-700 ring-green-600/20',
    MEDIUM: 'bg-orange-50 text-orange-700 ring-orange-600/20',
    HIGH: 'bg-red-50 text-red-700 ring-red-600/20',
};

const TAB_ON = ['bg-sky-600', 'text-white'];
const TAB_OFF = ['bg-slate-100', 'text-slate-700', 'hover:bg-slate-200'];

const WORLD = L.latLngBounds([-85, -180], [85, 180]);
const WEATHER_REFRESH_MS = 10 * 60 * 1000;

// All user-supplied text is inserted with textContent, never innerHTML.
function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;
    return node;
}

const root = document.getElementById('dashboard');

if (root) {
    init(root);
}

function init(root) {
    const $ = (id) => document.getElementById(id);
    const reduceMotion = prefersReducedMotion();
    const stats = JSON.parse(root.dataset.stats);
    const weatherUrl = root.dataset.weatherUrl;
    const ports = stats.ports;
    const portsById = new Map(ports.map((p) => [p.id, p]));

    countUp(root, reduceMotion);
    drawCharts(stats.charts, reduceMotion, $);

    // ------------------------------------------------------------------ map
    const map = L.map($('dash-map'), {
        zoomControl: false,
        zoomSnap: 0.25,
        zoomDelta: 0.5,
        wheelPxPerZoomLevel: 90,
        scrollWheelZoom: false, // the page scrolls; use the zoom buttons or double-click
        maxBoundsViscosity: 1.0,
    });

    addBaseLayers(map);
    L.control.zoom({ position: 'topright' }).addTo(map);
    map.setMaxBounds(WORLD);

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

    const markers = L.layerGroup().addTo(map);

    let tab = 'status';
    let weatherState = { available: true, loading: true, items: [] };
    let weatherById = new Map();

    function popup(title, lines = [], link = null) {
        const box = el('div');
        box.appendChild(el('strong', '', title));
        lines.filter(Boolean).forEach((line) => box.appendChild(el('div', '', line)));
        if (link) {
            const a = el('a', 'font-bold underline', link.text);
            a.href = link.href;
            a.style.color = '#9a421a';
            box.appendChild(a);
        }
        return box;
    }

    const dot = (latlng, color, radius, content, tip) => {
        const marker = L.circleMarker(latlng, { radius, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 0.95 });
        if (content) marker.bindPopup(content);
        if (tip) marker.bindTooltip(el('span', '', tip));
        return marker.addTo(markers);
    };

    const weatherLines = (item) => [
        item.condition,
        `Temperature: ${item.temperature ?? '-'} \u00b0C`,
        `Wind: ${item.wind_kmh} km/h`,
        `Rain: ${item.precipitation_mm} mm`,
        `Weather severity: ${item.level_label} (${item.severity}/100)`,
    ];

    const levelBadge = (item) => el('span', BADGE + LEVEL_CLASSES[item.level], `${item.level_label} ${item.severity}`);

    function renderShipments(kind) {
        stats.positions.forEach((s) => {
            let color;
            if (kind === 'delay') {
                if (s.status === 'CANCELLED') color = GREY;
                else color = s.is_delayed ? COLORS.delay[s.delay_severity] || MUSTARD : COLORS.origin;
            } else {
                color = COLORS.status[s.status] || GREY;
            }

            const lines = [`Status: ${s.status.replace(/_/g, ' ')}`, `${s.origin} \u2192 ${s.destination}`, `Last position: ${s.time}`];
            if (s.is_delayed) lines.push(`Delayed (${s.delay_severity})`);

            dot([s.lat, s.lng], color, 8, popup(s.number, lines, { text: 'Open details', href: s.url }), `${s.number} \u00b7 ${s.status.replace(/_/g, ' ')}`);
        });
    }

    function renderPorts() {
        ports.forEach((p) => {
            const radius = 6 + Math.min(16, Math.sqrt(p.total) * 4);
            dot([p.lat, p.lng], p.total > 0 ? COLORS.route : GREY, radius,
                popup(p.name, [`${p.city}, ${p.country_code}`, `${p.active} active / ${p.total} total shipments`]),
                p.name);
        });
    }

    function renderWeather() {
        ports.forEach((p) => {
            const item = weatherById.get(p.id);
            const color = item ? LEVEL_COLORS[item.level] : GREY;
            const lines = item ? [`${p.city}, ${p.country_code}`, ...weatherLines(item)] : [`${p.city}, ${p.country_code}`, 'No weather data yet'];
            dot([p.lat, p.lng], color, item ? 6 + item.severity / 12 : 6, popup(p.name, lines), p.name);
        });
    }

    function renderLegend() {
        const legend = $('map-legend');
        legend.replaceChildren();

        let entries;
        if (tab === 'status') {
            entries = [['Created', COLORS.status.CREATED], ['Booked', COLORS.status.BOOKED], ['Picked up', COLORS.status.PICKED_UP], ['In transit', COLORS.status.IN_TRANSIT], ['Delivered', COLORS.status.DELIVERED]];
        } else if (tab === 'delay') {
            entries = [['On time', COLORS.origin], ['Low delay', COLORS.delay.LOW], ['Medium delay', COLORS.delay.MEDIUM], ['High delay', COLORS.delay.HIGH]];
        } else if (tab === 'weather') {
            entries = [['Calm', LEVEL_COLORS.LOW], ['Moderate', LEVEL_COLORS.MEDIUM], ['Severe', LEVEL_COLORS.HIGH], ['No data', GREY]];
        } else {
            entries = [['Port (bigger = more shipments)', COLORS.route], ['No shipments', GREY]];
        }

        entries.forEach(([text, color]) => {
            const item = el('span', 'inline-flex items-center gap-1.5');
            const swatch = el('span', 'h-2.5 w-2.5 rounded-full');
            swatch.style.background = color;
            item.append(swatch, document.createTextNode(text));
            legend.appendChild(item);
        });
    }

    function renderMap() {
        markers.clearLayers();

        if (tab === 'status' || tab === 'delay') renderShipments(tab);
        else if (tab === 'ports') renderPorts();
        else renderWeather();

        renderLegend();
        $('weather-note').classList.toggle('hidden', tab !== 'weather');
    }

    function setTab(next) {
        tab = next;
        document.querySelectorAll('#map-tabs [data-tab]').forEach((button) => {
            const on = button.dataset.tab === tab;
            TAB_ON.forEach((c) => button.classList.toggle(c, on));
            TAB_OFF.forEach((c) => button.classList.toggle(c, !on));
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        renderMap();
    }

    document.querySelectorAll('#map-tabs [data-tab]').forEach((button) => {
        button.addEventListener('click', () => setTab(button.dataset.tab));
    });
    $('map-world').addEventListener('click', () => showWorld(!reduceMotion));

    // ------------------------------------------------------------------ port search list
    const portList = $('port-list');
    const portSearch = $('port-search');

    function focusPort(p) {
        const item = weatherById.get(p.id);
        const lines = [`${p.city}, ${p.country_code}`, `${p.active} active / ${p.total} total shipments`];
        if (item) lines.push(...weatherLines(item));

        map.flyTo([p.lat, p.lng], Math.max(map.getZoom(), 4), { animate: !reduceMotion, duration: 1.2 });
        L.popup({ offset: [0, -4] }).setLatLng([p.lat, p.lng]).setContent(popup(p.name, lines)).openOn(map);
        $('dash-map').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest' });
    }

    function renderPortList() {
        const q = portSearch.value.trim().toLowerCase();
        const visible = ports.filter((p) => !q || [p.name, p.code, p.city, p.country_code].join(' ').toLowerCase().includes(q));

        $('port-count').textContent = `${visible.length} of ${ports.length} ports`;
        portList.replaceChildren();

        if (visible.length === 0) {
            portList.appendChild(el('li', 'px-3 py-6 text-center text-sm text-slate-500', 'No ports match your search.'));
            return;
        }

        visible.forEach((p) => {
            const li = el('li');
            const button = el('button', 'block w-full px-3 py-2 text-left text-sm hover:bg-slate-50');
            button.type = 'button';

            const top = el('div', 'flex items-center justify-between gap-2');
            top.appendChild(el('span', 'truncate font-bold text-slate-800', p.name));
            top.appendChild(el('span', 'shrink-0 text-xs font-bold text-slate-500', p.code));

            const bottom = el('div', 'mt-1 flex items-center justify-between gap-2');
            bottom.appendChild(el('span', 'truncate text-xs text-slate-500', `${p.city}, ${p.country_code} \u00b7 ${p.active} active`));
            const item = weatherById.get(p.id);
            if (item) bottom.appendChild(levelBadge(item));

            button.append(top, bottom);
            button.addEventListener('click', () => focusPort(p));
            li.appendChild(button);
            portList.appendChild(li);
        });
    }

    portSearch.addEventListener('input', renderPortList);

    // ------------------------------------------------------------------ weather (external API, loaded separately)
    function renderTop(listEl, rows, emptyText) {
        listEl.replaceChildren();

        if (rows.length === 0) {
            listEl.appendChild(el('li', 'rounded-xl bg-slate-100 px-3 py-6 text-center text-sm text-slate-500', emptyText));
            return;
        }

        rows.forEach(({ port, item }, index) => {
            const li = el('li');
            const button = el('button', 'flex w-full items-center gap-3 rounded-xl border-2 border-slate-100 bg-slate-50 px-3 py-2 text-left hover:border-sky-200');
            button.type = 'button';

            button.appendChild(el('span', 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-slate-600', String(index + 1)));

            const body = el('div', 'min-w-0 flex-1');
            body.appendChild(el('p', 'truncate text-sm font-bold text-slate-800', port.name));
            body.appendChild(el('p', 'truncate text-xs text-slate-500', `${port.city}, ${port.country_code} \u00b7 ${item.condition}`));

            const track = el('div', 'mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-200');
            const fill = el('div', 'h-full rounded-full');
            fill.style.width = `${Math.max(4, item.severity)}%`;
            fill.style.background = LEVEL_COLORS[item.level];
            track.appendChild(fill);
            body.appendChild(track);

            const side = el('div', 'shrink-0 text-right');
            side.appendChild(levelBadge(item));
            side.appendChild(el('p', 'mt-1 text-xs text-slate-500', `${item.temperature ?? '-'} \u00b0C \u00b7 ${item.wind_kmh} km/h`));

            button.append(body, side);
            button.addEventListener('click', () => focusPort(port));
            li.appendChild(button);
            listEl.appendChild(li);
        });
    }

    function renderTops() {
        const rows = weatherState.items
            .map((item) => ({ item, port: portsById.get(item.location_id) }))
            .filter((row) => row.port);

        const empty = weatherState.available ? 'No weather data for your ports yet.' : 'Weather is unavailable right now.';
        const rough = [...rows].sort((a, b) => b.item.severity - a.item.severity || b.item.wind_kmh - a.item.wind_kmh).slice(0, 12);
        const calm = [...rows].sort((a, b) => a.item.severity - b.item.severity || a.item.wind_kmh - b.item.wind_kmh).slice(0, 12);

        renderTop($('top-rough'), rough, empty);
        renderTop($('top-calm'), calm, empty);
    }

    function updateWeatherUi() {
        const s = weatherState;
        const pill = $('weather-status');
        let text;
        let classes;

        if (s.loading) {
            text = 'Weather: loading...';
            classes = 'bg-slate-100 text-slate-600 ring-slate-500/20';
        } else if (!s.available) {
            text = 'Weather: offline';
            classes = LEVEL_CLASSES.HIGH;
        } else if (s.source === 'stale') {
            text = 'Weather: last known data';
            classes = LEVEL_CLASSES.MEDIUM;
        } else if (s.source === 'cache') {
            text = 'Weather: cached';
            classes = LEVEL_CLASSES.LOW;
        } else {
            text = 'Weather: live';
            classes = LEVEL_CLASSES.LOW;
        }

        pill.className = BADGE + classes;
        pill.textContent = text;

        const note = $('weather-error');
        if (s.error) {
            note.textContent = s.error;
            note.classList.remove('hidden');
        } else {
            note.classList.add('hidden');
        }

        if (!s.loading) renderTops();
        renderPortList();
        if (tab === 'weather') renderMap();
    }

    async function loadWeather() {
        try {
            const response = await fetch(weatherUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const payload = await response.json();
            weatherState = { ...payload, loading: false };
            weatherById = new Map(payload.items.map((item) => [item.location_id, item]));
        } catch (error) {
            weatherState = { available: false, loading: false, source: 'none', error: 'Could not reach the server for weather data.', items: [] };
            weatherById = new Map();
        }

        updateWeatherUi();
    }

    const weatherRefreshBtn = $('weather-refresh');
    const weatherRefreshLabel = weatherRefreshBtn.textContent;

    weatherRefreshBtn.addEventListener('click', async () => {
        weatherRefreshBtn.disabled = true;
        weatherRefreshBtn.classList.add('opacity-60', 'cursor-wait');
        weatherRefreshBtn.textContent = 'Refreshing...';
        weatherState = { ...weatherState, loading: true };
        updateWeatherUi();

        try {
            await loadWeather();
        } finally {
            weatherRefreshBtn.disabled = false;
            weatherRefreshBtn.classList.remove('opacity-60', 'cursor-wait');
            weatherRefreshBtn.textContent = weatherRefreshLabel;
        }
    });

    setTab('status');
    renderPortList();
    loadWeather();
    setInterval(loadWeather, WEATHER_REFRESH_MS);
}

// ---------------------------------------------------------------------- KPI count-up
function countUp(root, reduceMotion) {
    if (reduceMotion) return;

    root.querySelectorAll('[data-count-to]').forEach((node) => {
        const target = Number(node.dataset.countTo);
        const decimals = Number(node.dataset.decimals || 0);
        const suffix = node.dataset.suffix || '';
        if (!Number.isFinite(target)) return;

        const format = (value) => value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
        const duration = 900;
        const start = performance.now();

        const step = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            node.textContent = format(target * eased);
            if (t < 1) requestAnimationFrame(step);
            else node.textContent = format(target);
        };

        requestAnimationFrame(step);
    });
}

// ---------------------------------------------------------------------- charts
function drawCharts(charts, reduceMotion, $) {
    Chart.defaults.font.family = "'Nunito', ui-rounded, system-ui, sans-serif";
    Chart.defaults.color = INK;
    Chart.defaults.animation = reduceMotion ? false : { duration: 900, easing: 'easeOutQuart' };
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    const make = (id, hasData, config) => {
        const canvas = $(id);
        const empty = $(`${id}-empty`);

        if (!hasData) {
            canvas.classList.add('hidden');
            empty.classList.remove('hidden');
            empty.classList.add('flex');
            return null;
        }

        return new Chart(canvas, config);
    };

    const integerAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID } };
    const quietAxis = { grid: { display: false } };
    const bars = { borderRadius: 8, borderSkipped: false };

    // Shipments by status
    make('chart-status', charts.status.some((s) => s.count > 0), {
        type: 'doughnut',
        data: {
            labels: charts.status.map((s) => s.label),
            datasets: [{
                data: charts.status.map((s) => s.count),
                backgroundColor: charts.status.map((s) => COLORS.status[s.key] || GREY),
                borderColor: '#fdf8ee',
                borderWidth: 3,
            }],
        },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
    });

    // Delay status
    const delayColors = [COLORS.origin, COLORS.delay.LOW, COLORS.delay.MEDIUM, COLORS.delay.HIGH];
    make('chart-delay', charts.delay.some((d) => d.count > 0), {
        type: 'bar',
        data: {
            labels: charts.delay.map((d) => d.label),
            datasets: [{ data: charts.delay.map((d) => d.count), backgroundColor: delayColors, ...bars }],
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: quietAxis, y: integerAxis } },
    });

    // Shipments by carrier (stacked)
    make('chart-carriers', charts.carriers.length > 0, {
        type: 'bar',
        data: {
            labels: charts.carriers.map((c) => c.label),
            datasets: [
                { label: 'On time', data: charts.carriers.map((c) => c.on_time), backgroundColor: COLORS.origin, ...bars },
                { label: 'Delayed', data: charts.carriers.map((c) => c.delayed), backgroundColor: COLORS.delay.HIGH, ...bars },
            ],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { x: { ...quietAxis, stacked: true }, y: { ...integerAxis, stacked: true } },
        },
    });

    // Expected arrivals per day
    make('chart-arrivals', charts.arrivals.values.some((v) => v > 0), {
        type: 'line',
        data: {
            labels: charts.arrivals.labels,
            datasets: [{
                label: 'Shipments due',
                data: charts.arrivals.values,
                borderColor: COLORS.route,
                backgroundColor: 'rgba(189, 82, 32, 0.15)',
                fill: true,
                tension: 0.35,
                pointRadius: 3,
                pointBackgroundColor: COLORS.route,
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { ...quietAxis, ticks: { maxTicksLimit: 8 } }, y: integerAxis },
        },
    });

    // Exceptions by type (open vs resolved)
    make('chart-exceptions', charts.exceptions.length > 0, {
        type: 'bar',
        data: {
            labels: charts.exceptions.map((e) => e.label),
            datasets: [
                { label: 'Open', data: charts.exceptions.map((e) => e.open), backgroundColor: COLORS.exception, ...bars },
                { label: 'Resolved', data: charts.exceptions.map((e) => e.resolved), backgroundColor: COLORS.origin, ...bars },
            ],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { x: { ...integerAxis, stacked: true }, y: { ...quietAxis, stacked: true } },
        },
    });
}
