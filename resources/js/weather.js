// Loads the weather at the shipment's last known position from our own endpoint (which calls Open-Meteo).
// The widget degrades gracefully: any failure becomes a short message, never a broken page.
const box = document.getElementById('weather-widget');
const body = document.getElementById('weather-body');

const say = (text) => { body.textContent = text; };

fetch(box.dataset.url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(async (res) => ({ ok: res.ok, json: await res.json().catch(() => ({})) }))
    .then(({ ok, json }) => {
        if (!ok || !json.success) {
            return say(json.message || 'Weather is currently unavailable.');
        }
        const d = json.data;
        body.textContent = '';
        const rows = [
            [d.condition, `${d.temperature_c.toFixed(1)} °C`],
            ['Wind', `${d.wind_kmh.toFixed(0)} km/h`],
            ['Precipitation', `${d.precipitation_mm.toFixed(1)} mm`],
            ['Near', d.location],
        ];
        rows.forEach(([k, v]) => {
            const row = document.createElement('div');
            row.className = 'flex justify-between gap-3';
            const a = document.createElement('span'); a.className = 'text-slate-500'; a.textContent = k;
            const b = document.createElement('span'); b.className = 'font-semibold text-slate-800 text-right'; b.textContent = v;
            row.append(a, b);
            body.appendChild(row);
        });
    })
    .catch(() => say('Weather is currently unavailable.'));
