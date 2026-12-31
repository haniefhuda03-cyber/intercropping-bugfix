export function setupDownloads(refresh, params) {
    const links = [...document.querySelectorAll('.actions a')];
    const status = document.querySelector('#download');
    let download;

    function setDownloads(params) {
        for (const link of links) {
            link.setAttribute('aria-disabled', String(!params));
            if (params) link.href = '/export-histori/' + (link.id === 'csv' ? 'all' : '2000') + '?' + params;
            else link.removeAttribute('href');
        }
    }

    function cancelDownload() {
        setDownloads(null);
        download?.abort();
        download = null;
        status.removeAttribute('data-pending');
        status.textContent = '';
    }

    async function save(e) {
        const link = e.currentTarget;
        if (!link.hasAttribute('href')) return e.preventDefault();
        // Stream unbounded CSV directly to the browser's download manager.
        if (link.id === 'csv' && link.dataset.large === 'true') {
            status.textContent = 'CSV besar diminta. Periksa progres dan galat di daftar unduhan browser.';
            return;
        }
        e.preventDefault();
        const url = link.href;
        const controller = download = new AbortController();
        setDownloads(null);
        status.setAttribute('data-pending', '');
        status.textContent = 'Menyiapkan berkas…';
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Monitor-Context': document.querySelector('#monitor').dataset.context },
                signal: AbortSignal.any([controller.signal, AbortSignal.timeout(45000)]),
            });
            if (controller.signal.aborted) return;
            if (response.status === 429) {
                status.textContent = 'Batas unduhan tercapai. Coba lagi dalam satu menit.';
                return;
            }
            if ([401,403].includes(response.status)) return refresh();
            if (!response.ok || !response.headers.get('Content-Disposition')?.includes('attachment')) throw Error();
            const blob = await response.blob();
            if (!blob.size || controller.signal.aborted) throw Error();
            const file = document.createElement('a');
            file.href = URL.createObjectURL(blob);
            file.download = 'histori.' + link.id;
            file.click();
            setTimeout(() => URL.revokeObjectURL(file.href), 30000);
            status.textContent = 'Berkas dikirim ke browser. Periksa daftar unduhan.';
        } catch {
            if (!controller.signal.aborted) status.textContent = 'Unduhan gagal. Coba lagi.';
        } finally {
            if (download === controller) {
                status.removeAttribute('data-pending');
                download = null;
                setDownloads(params);
            }
        }
    }

    for (const link of links) link.onclick = save;
    return {setDownloads, cancelDownload};
}
