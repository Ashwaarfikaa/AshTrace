// Admin helper on the location form: search a place name via Nominatim and fill latitude/longitude.
const box = document.getElementById('geocode-box');
const input = document.getElementById('geocode-query');
const button = document.getElementById('geocode-btn');
const list = document.getElementById('geocode-results');
const status = document.getElementById('geocode-status');

const set = (name, value) => { const f = document.querySelector(`[name="${name}"]`); if (f) f.value = value; };

async function search() {
    status.textContent = 'Searching…';
    list.textContent = '';
    button.disabled = true;
    try {
        const res = await fetch(`${box.dataset.url}?q=${encodeURIComponent(input.value)}`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin',
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
            status.textContent = json.message || 'Geocoding failed. You can still enter coordinates manually.';
            return;
        }
        status.textContent = `${json.data.length} result(s) - click one to use its coordinates:`;
        json.data.forEach((r) => {
            const li = document.createElement('button');
            li.type = 'button';
            li.className = 'block w-full text-left px-3 py-2 text-xs rounded-lg hover:bg-sky-50 border border-slate-200';
            li.textContent = `${r.display_name} (${r.latitude}, ${r.longitude})`;
            li.addEventListener('click', () => {
                set('latitude', r.latitude);
                set('longitude', r.longitude);
                if (r.country_code && !document.querySelector('[name="country_code"]').value) set('country_code', r.country_code);
                status.textContent = 'Coordinates filled in.';
                list.textContent = '';
            });
            list.appendChild(li);
        });
    } catch (e) {
        status.textContent = 'Network error. You can still enter coordinates manually.';
    } finally {
        button.disabled = false;
    }
}

button.addEventListener('click', search);
input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); search(); } });
