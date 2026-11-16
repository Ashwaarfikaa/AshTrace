import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { unwrap, routeArc, greatCircle } from './geo.js';

/**
 * Shipment route map (Leaflet + OpenStreetMap tiles) with globe-style great-circle arcs.
 * Data comes from the server as JSON in data-map. Popups are built with DOM nodes + textContent
 * (never innerHTML) so event descriptions typed by operators cannot inject HTML/JS (XSS).
 */
const el = document.getElementById('shipment-map');
const fallback = document.getElementById('map-fallback');
const data = JSON.parse(el.dataset.map || '{}');
el.textContent = ''; // remove the "Loading map..." placeholder

const showFallback = (msg) => {
    if (fallback) {
        fallback.textContent = msg;
        fallback.classList.remove('hidden');
    }
};

const popup = (title, lines) => {
    const box = document.createElement('div');
    const h = document.createElement('strong');
    h.textContent = title;
    box.appendChild(h);
    lines.filter(Boolean).forEach((t) => {
        const p = document.createElement('div');
        p.textContent = t;
        box.appendChild(p);
    });
    return box;
};

// Ordered stops: origin -> tracking points -> destination
const stops = [];
if (data.origin) stops.push({ ...data.origin, kind: 'origin' });
(data.points || []).forEach((p) => stops.push({ ...p, kind: 'point' }));
if (data.destination) stops.push({ ...data.destination, kind: 'destination' });

if (stops.length === 0) {
    showFallback('No coordinates are available for this shipment yet.');
} else {
    const coords = unwrap(stops.map((s) => [s.lat, s.lng]));
    stops.forEach((s, i) => { s.lat = coords[i][0]; s.lng = coords[i][1]; });

    const map = L.map(el, { scrollWheelZoom: false, minZoom: 2, worldCopyJump: true });

    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    // Tile provider unreachable: tell the user instead of showing a blank grey box.
    let tileErrors = 0;
    tiles.on('tileerror', () => {
        if (++tileErrors === 3) {
            showFallback('Map tiles could not be loaded. Markers and the route are still listed in the timeline below.');
        }
    });

    const dot = (s, color, radius, title, lines) =>
        L.circleMarker([s.lat, s.lng], { radius, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindPopup(popup(title, lines))
            .addTo(map);

    const origin = stops.find((s) => s.kind === 'origin');
    const destination = stops.find((s) => s.kind === 'destination');
    const points = stops.filter((s) => s.kind === 'point');

    // Remaining leg first (underneath): last known position -> destination, dashed
    const last = points.length ? points[points.length - 1] : origin;
    if (destination && last) {
        L.polyline(greatCircle([last.lat, last.lng], [destination.lat, destination.lng]), {
            color: '#7dd3fc', weight: 3, dashArray: '2 8', lineCap: 'round',
        }).addTo(map);
    }

    // Travelled path: origin -> every tracking point, solid, curved like a globe route
    const travelled = [origin, ...points].filter(Boolean).map((s) => [s.lat, s.lng]);
    if (travelled.length > 1) {
        L.polyline(routeArc(travelled), { color: '#0ea5e9', weight: 4, opacity: 0.9, lineCap: 'round' }).addTo(map);
    }

    if (origin) dot(origin, '#34d399', 9, 'Origin', [origin.name, origin.code]);
    if (destination) dot(destination, '#fb7185', 9, 'Destination', [destination.name, destination.code]);
    points.forEach((p) =>
        dot(p, p.is_exception ? '#fbbf24' : '#38bdf8', 6, p.status_label + (p.is_exception ? ' (exception)' : ''), [p.time, p.location, p.description])
    );

    // Current position: vehicle icon with a pulsing halo
    if (data.current && points.length) {
        const cur = points[points.length - 1];
        const icon = L.divIcon({
            className: '',
            iconSize: [40, 40],
            iconAnchor: [20, 20],
            html: `<div style="width:40px;height:40px;border-radius:9999px;background:rgba(14,165,233,.18);display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 6px rgba(14,165,233,.12);font-size:20px">${data.mode === 'AIR' ? '✈️' : (data.mode === 'ROAD' ? '🚚' : '🚢')}</div>`,
        });
        L.marker([cur.lat, cur.lng], { icon })
            .bindPopup(popup('Current location', [data.current.location, data.current.time, data.current.status_label]))
            .addTo(map);
    }

    map.fitBounds(coords.length > 1 ? coords : [coords[0], coords[0]], { padding: [40, 40], maxZoom: 5 });
}
