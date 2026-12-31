export function setupPicker(signal) {
    const field = document.querySelector('#search');
    const list = document.querySelector('#choices');
    const hint = document.querySelector('#hint');
    const selected = field.form.elements.device_id;
    const submit = field.form.querySelector('button');
    const initial = selected.value;
    let active = -1, timer, request;

    function close() {
        clearTimeout(timer);
        request?.abort();
        field.setAttribute('aria-expanded', 'false');
        field.removeAttribute('aria-activedescendant');
        list.hidden = true;
        list.replaceChildren();
        hint.textContent = '';
        active = -1;
    }

    function choose(option) {
        selected.value = option.dataset.id;
        field.value = option.textContent;
        submit.disabled = false;
        close();
    }

    function search(term) {
        close();
        hint.textContent = 'Mencari…';
        timer = setTimeout(async () => {
            const controller = request = new AbortController();
            try {
                const response = await fetch('/api/devices?' + new URLSearchParams({ q: term }), {
                    headers: { Accept: 'application/json' },
                    signal: AbortSignal.any([controller.signal, AbortSignal.timeout(8000)]),
                });
                if (!response.ok) throw Error();
                const devices = await response.json();
                if (controller.signal.aborted) return;
                list.replaceChildren(...devices.map(({ id, name, code }) => {
                    const item = document.createElement('li');
                    item.setAttribute('role', 'option');
                    item.id = 'plot-' + id;
                    item.dataset.id = id;
                    item.textContent = name + ' · ' + code;
                    return item;
                }));
                list.hidden = !devices.length;
                field.setAttribute('aria-expanded', String(!list.hidden));
                hint.textContent = devices.length ? 'Pilih hasil atau persempit pencarian.' : 'Perangkat tidak ditemukan.';
            } catch {
                if (!controller.signal.aborted) hint.textContent = 'Pencarian gagal. Coba ketik ulang.';
            }
        }, 220);
    }

    signal.addEventListener('abort', close, {once:true});
    field.onfocus = () => { field.select(); search(selected.value ? '' : field.value); };
    field.oninput = () => {
        selected.value = '';
        submit.disabled = true;
        search(field.value);
    };
    field.onblur = close;
    list.onmousedown = e => e.preventDefault();
    list.onclick = e => { if (e.target.dataset.id) choose(e.target); };
    field.onkeydown = e => {
        if (e.key === 'Escape') {
            close();
            field.value = field.defaultValue;
            selected.value = initial;
            submit.disabled = false;
        }
        if (e.key === 'Enter' && active >= 0) {
            e.preventDefault();
            choose(list.children[active]);
        }
        if (!['ArrowUp','ArrowDown'].includes(e.key)) return;
        e.preventDefault();
        if (list.hidden) return search(selected.value ? '' : field.value);
        const n = list.children.length;
        active = e.key === 'ArrowDown' ? (active + 1) % n : (active <= 0 ? n : active) - 1;
        for (const item of list.children) item.setAttribute('aria-selected', String(item === list.children[active]));
        field.setAttribute('aria-activedescendant', list.children[active].id);
        list.children[active].scrollIntoView({ block: 'nearest' });
    };
    field.form.onsubmit = e => { if (!selected.value) e.preventDefault(); };
}
