(() => {
    const control = document.querySelector('[data-monitor-auto]');
    const message = document.querySelector('[data-monitor-refresh-status]');
    const region = document.querySelector('[data-monitor-region]');
    if (!control || !message || !region) return;

    let busy = false;
    async function refresh() {
        if (busy || !control.checked || document.hidden) return;
        busy = true;
        const abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 10000);
        try {
            const response = await fetch(region.dataset.url, {
                credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                headers: {'X-Requested-With': 'XMLHttpRequest'}, signal: abort.signal,
            });
            if (!response.ok || response.headers.get('X-Portfolio-Monitor') !== 'snapshot') throw new Error('Invalid snapshot');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = parsed.querySelector('[data-monitor-snapshot]');
            const old = region.querySelector('[data-monitor-snapshot]');
            if (!next || !old) throw new Error('Missing snapshot');
            old.replaceWith(next);
            message.textContent = 'Status diperbarui otomatis.';
        } catch {
            message.textContent = 'Pembaruan gagal. Data terakhir tetap ditampilkan. Muat ulang jika sesi berakhir.';
        } finally {
            clearTimeout(timeout);
            busy = false;
        }
    }
    control.addEventListener('change', () => {
        if (control.checked) refresh();
        else message.textContent = 'Pembaruan otomatis dijeda.';
    });
    setInterval(refresh, 30000);
})();
