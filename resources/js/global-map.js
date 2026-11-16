import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { unwrap, greatCircle } from './geo.js';

/**
 * World overview of all active shipments on the dashboard.
 * Each shipment: solid curved line origin -> current position (coloured by delay severity),
 * dashed line to the destination, and a marker at the current position.
 */
const el = document.getElementById('global-map');
const note = document.getElementById('global-map-note');
const shipments = JSON.parse(el.dataset.shipments || '[]');
el.textContent = '';

const COLORS = { NONE: '#10b981', LOW: '#eab308', MEDIUM: '#f97316', HIGH: '#ef4444' };

const map = L.map(el, { scrollWheelZoom: false, minZoom: 2, worldCopyJump: true }).setView([15, 80], 2);
const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

let tileErrors = 0;
tiles.on('tileerror', () => {
    if (++tileErrors === 3 && note) {
        note.textContent = 'Map tiles could not be loaded right now; shipment lines are still drawn.';
        note.classList.remove('hidden');
    }
});

const popup = (s) => {
    const box = document.createElement('div');
    const a = document.createElement('a');
    a.href = s.url;
    a.textContent = s.number;
    a.style.fontWeight = '700';
    box.appendChild(a);
    [`${s.status_label}${s.delay_hours > 0 ? ` · +${s.delay_hours}h ${s.severity}` : ' · on schedule'}`, s.current ? s.current.name : s.origin.name, `${s.origin.name} → ${s.destination.name}`]
        .forEach((t) => { const d = document.createElement('div'); d.textContent = t; box.appendChild(d); });
    return box;
};

const bounds = [];
shipments.forEach((s) => {
    const color = COLORS[s.severity] || COLORS.NONE;
    const chain = unwrap([
        [s.origin.lat, s.origin.lng],
        ...(s.current ? [[s.current.lat, s.current.lng]] : []),
        [s.destination.lat, s.destination.lng],
    ]);
    const hasCurrent = !!s.current;

    if (hasCurrent) {
        L.polyline(greatCircle(chain[0], chain[1]), { color, weight: 2.5, opacity: 0.85 }).addTo(map);
        L.polyline(greatCircle(chain[1], chain[2]), { color: '#7dd3fc', weight: 2, dashArray: '2 7', opacity: 0.9 }).addTo(map);
        L.circleMarker(chain[1], { radius: 7, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 }).bindPopup(popup(s)).addTo(map);
    } else {
        L.polyline(greatCircle(chain[0], chain[1]), { color: '#94a3b8', weight: 1.5, dashArray: '2 7', opacity: 0.7 }).addTo(map);
    }
    L.circleMarker(chain[0], { radius: 3, color: '#0369a1', weight: 1, fillColor: '#38bdf8', fillOpacity: 1 }).addTo(map);
    L.circleMarker(chain[chain.length - 1], { radius: 3, color: '#be123c', weight: 1, fillColor: '#fb7185', fillOpacity: 1 }).addTo(map);
    chain.forEach((p) => bounds.push(p));
});

if (shipments.length === 0 && note) {
    note.textContent = 'No active shipments with coordinates to show yet.';
    note.classList.remove('hidden');
} else if (bounds.length) {
    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 4 });
}
