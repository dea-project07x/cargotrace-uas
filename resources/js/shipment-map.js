import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { COLORS, addBaseLayers, parcelIcon, pulseIcon, prefersReducedMotion, scrollIntoViewIfNeeded } from './map-layers';

const container = document.getElementById('shipment-map');

if (container) {
    const data = JSON.parse(container.dataset.map);
    const reduceMotion = prefersReducedMotion();

    const map = L.map(container, { scrollWheelZoom: false });
    addBaseLayers(map);

    const routeLayer = L.layerGroup().addTo(map);
    const focusLayer = L.layerGroup().addTo(map);

    // Popups are built with DOM nodes + textContent so user-supplied text can never inject HTML.
    const popup = (title, lines) => {
        const el = document.createElement('div');
        const strong = document.createElement('strong');
        strong.textContent = title;
        el.appendChild(strong);
        lines.filter(Boolean).forEach((line) => {
            const row = document.createElement('div');
            row.textContent = line;
            el.appendChild(row);
        });
        return el;
    };

    const dot = (latlng, color, radius, content) =>
        L.circleMarker(latlng, { radius, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindPopup(content)
            .addTo(routeLayer);

    const origin = [data.origin.lat, data.origin.lng];
    const destination = [data.destination.lat, data.destination.lng];
    const positions = data.points.map((p) => [p.lat, p.lng]);
    const path = [origin, ...positions];
    const bounds = L.latLngBounds([origin, destination]);
    positions.forEach((p) => bounds.extend(p));

    // Travelled route (white casing keeps it readable on colourful maps)
    if (path.length > 1) {
        L.polyline(path, { color: COLORS.routeCasing, weight: 8, opacity: 0.9 }).addTo(routeLayer);
        L.polyline(path, { color: COLORS.route, weight: 4, lineCap: 'round', lineJoin: 'round' }).addTo(routeLayer);
    }

    // Remaining route: animated dashes
    if (!data.delivered) {
        L.polyline([path[path.length - 1], destination], {
            color: COLORS.remaining,
            weight: 3,
            dashArray: '8 10',
            className: 'route-remaining',
        }).addTo(routeLayer);
    }

    const pointMarkers = new Map();
    data.points.forEach((p) => {
        pointMarkers.set(
            p.id,
            dot([p.lat, p.lng], p.exception ? COLORS.exception : COLORS.point, 6, popup(p.title, [p.description, p.location, p.time]))
        );
    });

    dot(origin, COLORS.origin, 8, popup('Origin', [data.origin.name]));
    const destinationMarker = dot(destination, COLORS.destination, 8, popup('Destination', [data.destination.name]));

    if (data.current) {
        L.marker([data.current.lat, data.current.lng], { icon: parcelIcon(), zIndexOffset: 1000 })
            .bindPopup(popup('Current location', [data.current.time]))
            .addTo(map);
    }

    map.fitBounds(bounds, { padding: [40, 40], maxZoom: 10 });

    // ------------------------------------------------------------ click a timeline step -> map goes there
    const fly = (latlng, zoom = 6) => {
        map.flyTo(latlng, Math.max(map.getZoom(), zoom), { animate: !reduceMotion, duration: 1.2 });
    };

    const openLater = (marker) => {
        window.setTimeout(() => marker.openPopup(), reduceMotion ? 0 : 1300);
    };

    const highlightSegment = (from, to, dashed = false) => {
        focusLayer.clearLayers();
        if (from[0] !== to[0] || from[1] !== to[1]) {
            L.polyline([from, to], { color: '#ffffff', weight: 11, opacity: 0.9 }).addTo(focusLayer);
            L.polyline([from, to], {
                color: COLORS.highlight,
                weight: 6,
                lineCap: 'round',
                dashArray: dashed ? '2 10' : null,
            }).addTo(focusLayer);
        }
        L.marker(to, { icon: pulseIcon(), interactive: false }).addTo(focusLayer);
    };

    const focusPoint = (id) => {
        const index = data.points.findIndex((p) => p.id === id);
        if (index === -1) return;

        const p = data.points[index];
        const to = [p.lat, p.lng];
        const from = index > 0 ? [data.points[index - 1].lat, data.points[index - 1].lng] : origin;

        highlightSegment(from, to);
        scrollIntoViewIfNeeded(container);
        fly(to);
        openLater(pointMarkers.get(id));
    };

    const focusDestination = () => {
        const last = path[path.length - 1];
        highlightSegment(last, destination, true);
        scrollIntoViewIfNeeded(container);
        fly(destination, 5);
        openLater(destinationMarker);
    };

    const resetView = () => {
        focusLayer.clearLayers();
        map.closePopup();
        scrollIntoViewIfNeeded(container);
        map.flyToBounds(bounds, { padding: [40, 40], maxZoom: 10, animate: !reduceMotion, duration: 1.2 });
    };

    const clearActive = () => {
        document.querySelectorAll('[data-map-focus]').forEach((el) => el.removeAttribute('aria-current'));
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-map-reset]')) {
            clearActive();
            resetView();
            return;
        }

        const trigger = event.target.closest('[data-map-focus]');
        if (!trigger) return;

        clearActive();
        trigger.setAttribute('aria-current', 'true');

        if (trigger.dataset.mapFocus === 'destination') {
            focusDestination();
        } else {
            focusPoint(Number(trigger.dataset.eventId));
        }
    });
}
