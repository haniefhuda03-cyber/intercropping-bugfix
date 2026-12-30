import { setupTrends } from './trends.js';
import { setupDownloads, setDownloads, cancelDownload } from './downloads.js';

const el = selector => document.querySelector(selector);
const { id, page } = el('#monitor').dataset;
const history = page === 'tabelhistori';
const labels = {
    temperature: ['Suhu', '°C'], humidity: ['Kelembapan', '%'],
    soil_moisture: ['Kelembapan tanah', '%'], ph: ['pH tanah', ''],
    light_intensity: ['Cahaya', 'lx'], gas_level: ['eCO₂', 'ppm'], tvoc: ['TVOC', 'ppb'],
};
const fields = Object.keys(labels);
const format = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'short', timeStyle: 'medium', timeZone: 'Asia/Jakarta',
});
const text = (tag, value) => {
    const node = document.createElement(tag);
    node.textContent = value;
    return node;
};
const timestamp = row => format.format(new Date(row.received_at));
const relay = row => row.relay ? 'ON' : 'OFF';
const numeric = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
// Do not round a reading across a relay threshold.
const lux = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 5 });
const value = (row, key) => (key === 'light_intensity' ? lux : numeric).format(row[key]);
const heading = key => labels[key].join(' ').trim();
const params = new URLSearchParams({ device_id: id });
let current = 1, last = 1, timer, request, retries = 0, trends, readings = [];
const monitor = el('#monitor');
const filters = el('#filters');

const feedback = el('#feedback');
const announcement = el('#announcement');
const headers = { Accept: 'application/json', 'X-Monitor-Context': monitor.dataset.context };
let displayedQuery;

function inform(message, spoken = message) {
    feedback.textContent = message;
    if (announcement.textContent !== spoken) announcement.textContent = spoken;
}

async function stillAllowed(controller) {
    try {
        const response = await fetch('/api/mqtt/status?device_id=' + id, {
            headers, cache: 'no-store',
            signal: AbortSignal.any([controller.signal, AbortSignal.timeout(4000)]),
        });
        return response.ok && !response.redirected && (await response.json()).status != null;
    } catch {
        return false;
    }
}

function lock() {
    if (!history) return;
    el('#prev').disabled = el('#next').disabled = true;
    cancelDownload();
}

function dirty() {
    return [...new FormData(filters)].some(([key, val]) => val !== (params.get(key) ?? (key === 'per_page' ? '30' : '')));
}

function renderTable(result) {
    const rows = result.data.map(row => {
        const tr = document.createElement('tr');
        for (const cell of [timestamp(row), ...fields.map(k => value(row, k)), relay(row)]) tr.append(text('td', cell));
        return tr;
    });
    el('tbody').replaceChildren(...rows);
    last = result.last_page;
    current = result.current_page;
    el('#prev').disabled = current === 1;
    el('#next').disabled = current >= last;
    el('#pages').textContent = 'Halaman ' + current + ' dari ' + last;
    const count = result.total.toLocaleString('id-ID');
    const scope = result.total > 2000 ? 'Excel hanya 2.000 terbaru' : 'Excel semua hasil (maks. 2.000)';
    el('#scope').textContent = scope + ' · CSV semua ' + count + ' bacaan sesuai filter.';
    el('#csv').dataset.large = String(result.total > 10000);
    if (dirty()) {
        lock();
        return 'Terapkan perubahan filter untuk memperbarui hasil.';
    }
    setDownloads(rows.length ? params : null);
    return rows.length ? result.from + '–' + result.to + ' dari ' + count + ' bacaan' : 'Tidak ada bacaan untuk filter ini.';
}

function clearReadings() {
    lock();
    readings = [];
    trends?.update([]);
    displayedQuery = null;
    el('tbody')?.replaceChildren();
    document.querySelectorAll('#metrics strong, #pages, #scope, #measured, #range').forEach(node => node.textContent = '');
    el('#results').hidden = true;
}

function renderLatest(result) {
    const row = readings[0];
    const online = result.status === 'connected';
    const health = online ? 'Worker aktif' : 'Worker terputus';
    const freshness = result.stale ? 'Data terlambat' : ({
        fresh: 'Data terkini', delayed: 'Pengukuran terlambat', future: 'Periksa jam perangkat',
    }[result.measurement_status] ?? 'Waktu ukur tidak tersedia');
    const reliable = online && !result.stale && result.measurement_status === 'fresh';
    feedback.dataset.state = reliable ? 'ok' : 'warn';
    if (!row) return inform(health + ' · Belum ada data.');
    el('#relay-note').textContent = reliable ? 'Laporan terakhir' : 'Belum terkonfirmasi';
    for (const key of [...fields, 'relay']) {
        const target = el('#m-' + key);
        if (!target) continue;
        target.textContent = key === 'relay' ? relay(row) : value(row,key);
        if (labels[key]?.[1]) target.append(text('small', ' ' + labels[key][1]));
    }
    el('#measured').textContent = row.measured_at
        ? 'Waktu ukur perangkat · ' + format.format(new Date(row.measured_at)) + ' WIB'
        : 'Waktu ukur perangkat tidak tersedia.';
    if (el('#range')) el('#range').textContent = readings.length + ' bacaan terakhir · Waktu terima (WIB)';
    const age = result.age_seconds.toLocaleString('id-ID') + ' detik lalu';
    inform([health, 'Diterima ' + timestamp(row) + ' WIB', age, freshness].join(' · '),
        [health, freshness, 'Relay terakhir ' + relay(row)].join('. '));
}

// One SSE notification wakes the next authorized read. The timer stays armed on failure.
async function watch(version, signal) {
    const started = performance.now();
    try {
        const response = await fetch('/api/sensors/events?device_id=' + id, {
            headers: {...headers, Accept: 'text/event-stream', 'X-Monitor-Version': version},
            signal, cache: 'no-store',
        });
        if (response.status !== 200 || !response.headers.get('Content-Type')?.startsWith('text/event-stream')) return;
        if ((await response.text()).trim() !== 'data: refresh' || signal.aborted || document.hidden) return;
        clearTimeout(timer);
        // Coalesce bursts, including multiple queued samples after a database outage.
        timer = setTimeout(refresh, Math.max(0, 1000 - (performance.now() - started)));
    } catch {
        // Aborted tab or unavailable stream. Normal polling handles recovery.
    }
}

async function refresh({accessOnly = false} = {}) {
    clearTimeout(timer);
    request?.abort();
    const controller = request = new AbortController();
    if (!accessOnly) lock();
    if (document.hidden) return;
    const query = new URLSearchParams(params);
    query.set('page', current);
    monitor.setAttribute('aria-busy', 'true');
    if (history) delete el('#feedback').dataset.state;
    if (history && !accessOnly) inform('Memuat data…');
    let stop = false, temporary = true, version;
    try {
        const path = accessOnly ? '/api/mqtt/status' : history ? '/api/sensors' : '/api/sensors/latest';
        const response = await fetch(path + '?' + query, {
            headers, cache: 'no-store',
            signal: AbortSignal.any([controller.signal, AbortSignal.timeout(8000)]),
        });
        if (controller.signal.aborted) return;
        temporary = response.status >= 500 || response.status === 429;
        if (!response.ok) {
            stop = [401,403,422].includes(response.status);
            throw new Error(({401:'Sesi berakhir. Masuk kembali.',403:'Akses perangkat ditolak.',
                422:'Periksa tanggal dan rentang waktu.'})[response.status] || 'Data gagal dimuat.');
        }
        if (accessOnly) return;
        const result = await response.json();
        if (controller.signal.aborted) return;
        if (history && current > result.last_page) {
            current = result.last_page;
            return refresh();
        }
        readings = result.data;
        el('#loading').hidden = true;
        el('#results').hidden = !readings.length;
        if (document.activeElement === el('#retry')) feedback.focus();
        el('#retry').hidden = true;
        displayedQuery = query.toString();
        if (history) inform(renderTable(result));
        else renderLatest(result);
        if (trends) await trends.update(readings);
        retries = 0;
        version = response.headers.get('X-Monitor-Version');
    } catch (error) {
        if (controller.signal.aborted) return;
        const retain = temporary && !accessOnly && readings.length && displayedQuery === query.toString()
            && await stillAllowed(controller);
        if (controller.signal.aborted) return;
        if (!retain) clearReadings();
        else if (!history) el('#relay-note').textContent = 'Belum terkonfirmasi';
        el('#loading').hidden = true;
        el('#retry').hidden = false;
        el('#feedback').dataset.state = 'warn';
        inform(retain ? 'Pembaruan gagal. Bacaan terakhir · ' + timestamp(readings[0]) + ' WIB. Data mungkin sudah berubah.'
            : stop ? error.message : 'Data gagal dimuat. Periksa koneksi.');
        retries++;
    } finally {
        if (request === controller) {
            monitor.setAttribute('aria-busy','false');
            if (!stop && !document.hidden) {
                if (!history) {
                    timer = setTimeout(refresh, Math.min(30000, 5000 * 2 ** retries));
                    if (version) watch(version, controller.signal);
                } else if (readings.length) timer = setTimeout(() => refresh({accessOnly: !retries}), 10000);
            }
        }
    }
}

if (history) {
    for (const title of ['Diterima (WIB)', ...fields.map(heading), 'Relay']) el('#headers').append(text('th', title));
    filters.onsubmit = event => {
        event.preventDefault();
        for (const [key, val] of new FormData(filters)) params.set(key, val);
        current = 1;
        refresh();
    };
    filters.onreset = () => { lock(); setTimeout(() => filters.requestSubmit(), 0); };
    el('#prev').onclick = () => { if (current > 1) { current--; refresh(); } };
    el('#next').onclick = () => { if (current < last) { current++; refresh(); } };
    setupDownloads(refresh, params);
    filters.oninput = () => {
        lock();
        inform('Terapkan perubahan filter untuk memperbarui hasil.');
    };
} else {
    const icons = {
        "temperature": "M9 14V5a3 3 0 0 1 6 0v9a5 5 0 1 1-6 0ZM12 10v8M18 5h2M18 9h2",
        "humidity": "M12 2Q4 11 5 15a7 7 0 0014 0Q20 11 12 2ZM9 14q0 2 2 3",
        "soil_moisture": "M3 16h18M5 20h14M12 16V9M12 12Q4 12 4 5Q12 5 12 12ZM12 9Q12 2 20 2Q20 9 12 9Z",
        "ph": "M8 3h8M10 3v7L4 19q-1 2 2 2h12q3 0 2-2l-6-9V3M8 14h8",
        "light_intensity": "M17 12a5 5 0 11-10 0 5 5 0 0110 0ZM12 2v2M12 20v2M2 12h2M20 12h2M5 5l1 1M18 18l1 1M5 19l1-1M18 6l1-1",
        "gas_level": "M3 8h10a3 3 0 10-3-3M2 12h17a3 3 0 10-2-5M4 16h10a3 3 0 11-3 3",
        "tvoc": "M8 6a3 3 0 11-6 0 3 3 0 016 0ZM22 9a3 3 0 11-6 0 3 3 0 016 0ZM14 18a3 3 0 11-6 0 3 3 0 016 0ZM8 7l8 1M6 9l4 6M13 16l4-5",
        "relay": "M12 2v10M7 6a8 8 0 1 0 10 0"
    };
    for (const key of page === 'dashboard' ? [...fields, 'relay'] : ['relay']) {
        const card = document.createElement('article');
        card.className = 'panel';
        const output = text('strong', '—');
        output.id = 'm-' + key;
        card.append(text('h2', key === 'relay' ? 'Relay penyiraman' : labels[key][0]), output);
        const symbol = document.createElementNS('http://www.w3.org/2000/svg','svg');
        symbol.setAttribute('viewBox','0 0 24 24');
        symbol.setAttribute('aria-hidden','true');
        const path = document.createElementNS(symbol.namespaceURI,'path');
        path.setAttribute('d',icons[key]);
        symbol.append(path);
        card.firstChild.prepend(symbol);
        if (key === 'relay') {
            const note = document.createElement('small');
            note.id = 'relay-note';
            card.append(note);
        }
        el('#metrics').append(card);
    }
    if (page === 'dashboard') trends = setupTrends({ fields, heading, timestamp, value });
}
el('#retry').onclick = refresh;
document.addEventListener('visibilitychange', refresh);
window.addEventListener('online', () => { if (retries) refresh(); });
window.addEventListener('pagehide', () => {
    request?.abort();
    clearTimeout(timer);
    clearReadings();
    inform('Memuat data…');
});
window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
refresh();
