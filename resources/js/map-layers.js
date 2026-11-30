import L from 'leaflet';

// Mirrors the autumn palette defined in resources/css/app.css.
export const COLORS = {
    route: '#bd5220',
    routeCasing: '#ffffff',
    remaining: '#8f7a58',
    highlight: '#e4814a',
    point: '#e8a46f',
    exception: '#b4332f',
    origin: '#6b7f2a',
    destination: '#b4332f',
    status: {
        CREATED: '#7a6548',
        BOOKED: '#3f8f82',
        PICKED_UP: '#94597f',
        IN_TRANSIT: '#bd5220',
        DELIVERED: '#6b7f2a',
        CANCELLED: '#a39a8c',
    },
    delay: { HIGH: '#b4332f', MEDIUM: '#d89418', LOW: '#cfae1c' },
};

export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const OSM = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const ESRI = 'Tiles &copy; Esri';
const STORAGE_KEY = 'cargotrace.basemap.v4';
const DEFAULT_BASE = 'Detailed (Esri Topo)';
const FALLBACK_BASE = 'Standard (OpenStreetMap)';

/**
 * Base maps that work without an API key: colourful topo / streets / OpenStreetMap / terrain / satellite,
 * plus a sea-marks overlay, a layer switcher and a scale bar.
 * Esri World Topo is the default for richer terrain & ocean detail; if it fails to load, it falls back to OpenStreetMap.
 *
 * @param {L.Map} map
 * @param {{scalePosition?: string}} options
 */
export function addBaseLayers(map, options = {}) {
    const base = {
        'Detailed (Esri Topo)': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: `${ESRI} &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, iPC, USGS, FAO, NPS, NRCAN, GeoBase, and the GIS User Community`,
        }),
        'Standard (OpenStreetMap)': L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: OSM,
        }),
        'Streets (Esri)': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: `${ESRI} &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, TomTom`,
        }),
        'Terrain (OpenTopoMap)': L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
            subdomains: 'abc',
            maxZoom: 17,
            attribution: `${OSM}, SRTM | &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)`,
        }),
        'Satellite (Esri)': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            attribution: `${ESRI} &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community`,
        }),
    };

    const overlays = {
        'Sea marks (OpenSeaMap)': L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: 'Map data: &copy; <a href="https://www.openseamap.org">OpenSeaMap</a> contributors',
        }),
    };

    let chosen = DEFAULT_BASE;
    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved && base[saved]) chosen = saved;
    } catch (e) {
        // storage unavailable: use the default
    }

    const active = base[chosen];
    active.addTo(map);

    // Safety net: if tiles keep failing, switch to OpenStreetMap once.
    let errors = 0;
    let switched = false;
    active.on('tileerror', () => {
        errors += 1;
        if (!switched && errors >= 6 && map.hasLayer(active) && active !== base[FALLBACK_BASE]) {
            switched = true;
            map.removeLayer(active);
            base[FALLBACK_BASE].addTo(map);
        }
    });

    L.control.layers(base, overlays, { collapsed: true, position: 'topright' }).addTo(map);
    L.control.scale({ imperial: false, position: options.scalePosition ?? 'bottomleft' }).addTo(map);

    map.on('baselayerchange', (event) => {
        try {
            window.localStorage.setItem(STORAGE_KEY, event.name);
        } catch (e) {
            // ignore
        }
    });
}

const PARCEL_SVG = `
<svg viewBox="0 0 120 120" width="44" height="44" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <rect x="20" y="44" width="80" height="62" rx="13" fill="#e8b97c"/>
  <rect x="14" y="32" width="92" height="22" rx="10" fill="#d09353"/>
  <rect x="52" y="32" width="16" height="22" fill="#f7e6c1" opacity="0.85"/>
  <path d="M60 32C56 20 66 12 78 15C78 25 71 32 60 32Z" fill="#7f9132"/>
  <g class="kawaii-blink">
    <ellipse cx="44" cy="76" rx="4.6" ry="5.6" fill="#3a2a1c"/>
    <ellipse cx="76" cy="76" rx="4.6" ry="5.6" fill="#3a2a1c"/>
    <circle cx="45.8" cy="74" r="1.7" fill="#fff"/>
    <circle cx="77.8" cy="74" r="1.7" fill="#fff"/>
  </g>
  <ellipse cx="35" cy="86" rx="6.5" ry="3.8" fill="#ee8b7d" opacity="0.75"/>
  <ellipse cx="85" cy="86" rx="6.5" ry="3.8" fill="#ee8b7d" opacity="0.75"/>
  <path d="M54 84Q60 91 66 84" fill="none" stroke="#3a2a1c" stroke-width="2.6" stroke-linecap="round"/>
</svg>`;

/** The cute parcel that "sits" on the current position of a shipment. */
export function parcelIcon() {
    return L.divIcon({
        className: 'parcel-marker',
        html: `<div class="parcel-bob">${PARCEL_SVG}</div>`,
        iconSize: [44, 44],
        iconAnchor: [22, 40],
        popupAnchor: [0, -36],
    });
}

export function pulseIcon() {
    return L.divIcon({
        className: 'pulse-marker',
        html: '<span class="pulse-ring"></span>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

export function scrollIntoViewIfNeeded(element) {
    const rect = element.getBoundingClientRect();
    if (rect.top < 60 || rect.bottom > window.innerHeight) {
        element.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'center' });
    }
}
