(() => {
    const panel = document.querySelector('#live-chat');
    const toggle = document.querySelector('#chat-toggle');
    const form = document.querySelector('#chat-send');
    const log = document.querySelector('#chat-log');
    const status = document.querySelector('#chat-status');
    const headers = {'Accept':'application/json', 'X-CSRF-TOKEN':form.elements._token.value};
    let last = 0, busy = false;

    let reading = false;
    async function acknowledge() {
        if (reading || panel.hidden || document.hidden || !document.hasFocus()) return;
        const incoming = [...log.querySelectorAll('[data-unread]')];
        const latest = incoming.at(-1);
        if (!latest) return;
        const box = latest.getBoundingClientRect();
        const area = log.getBoundingClientRect();
        if (box.top >= Math.min(area.bottom, innerHeight) || box.bottom <= Math.max(0, area.top)) return;
        reading = true;
        try {
            const response = await fetch(form.action + '/read/' + latest.dataset.unread, {method:'POST', headers});
            if (!response.ok) throw new Error();
            incoming.forEach(line => delete line.dataset.unread);
            if (!toggle) document.querySelector('.thread[aria-current] b')?.remove();
        } catch {
            status.textContent = 'Status baca belum tersimpan. Akan dicoba lagi.';
        } finally {
            reading = false;
        }
    }
    log.addEventListener('scroll', acknowledge, {passive:true});
    window.addEventListener('focus', acknowledge);

    async function sync(send = false) {
        if (busy || panel.hidden || document.hidden) return;
        busy = true;
        const field = form.elements.body;
        const button = form.querySelector('button');
        button.disabled = true;
        if (send) field.readOnly = true;
        try {
            const response = await fetch(form.action, {headers, method:send ? 'POST' : 'GET', body:send ? new FormData(form) : null});
            if (!response.ok) throw new Error();
            const {messages, closed} = await response.json();
            if (send) field.value = '';
            const latest = messages.at(-1)?.id || 0;
            if (last !== latest) {
                const bottom = log.scrollHeight - log.scrollTop - log.clientHeight < 50;
                log.replaceChildren();
                for (const item of messages) {
                    const line = document.createElement('p');
                    line.classList.toggle('own', item.from_admin === !toggle);
                    line.textContent = item.body;
                    const time = document.createElement('time');
                    time.textContent = (item.from_admin ? 'Admin' : 'Pengunjung') + ' - ' + new Date(item.created_at).toLocaleString('id-ID');
                    if (line.classList.contains('own')) {
                        const receipt = document.createElement('span');
                        receipt.dataset.receipt = item.id;
                        time.append(receipt);
                    } else if (!item.read_at) {
                        line.dataset.unread = item.id;
                    }
                    line.append(time);
                    log.append(line);
                }
                if (bottom || send || !last) log.scrollTop = log.scrollHeight;
                last = latest;
            }
            for (const item of messages) {
                const receipt = log.querySelector('[data-receipt="' + item.id + '"]');
                if (!receipt) continue;
                const label = item.read_at ? ' | Dibaca' : ' | Terkirim';
                if (receipt.textContent !== label) receipt.textContent = label;
            }
            acknowledge();
            status.textContent = closed ? 'Selesai. Kirim pesan untuk membuka kembali.' :
                latest ? 'Menampilkan hingga 100 pesan terakhir.' : 'Kirim pesan pertama Anda.';
        } catch {
            status.textContent = 'Chat gagal diperbarui. Periksa koneksi atau muat ulang halaman.';
        } finally {
            busy = field.readOnly = button.disabled = false;
        }
    }

    form.onsubmit = event => {
        event.preventDefault();
        if (form.elements.body.value.trim()) sync(true);
    };
    if (toggle) {
        toggle.onclick = () => {
            panel.hidden = false;
            toggle.hidden = true;
            toggle.setAttribute('aria-expanded','true');
            form.elements.body.focus();
            sync();
        };
        document.querySelector('#chat-close').onclick = () => {
            panel.hidden = true;
            toggle.hidden = false;
            toggle.setAttribute('aria-expanded','false');
            toggle.focus();
        };
        panel.onkeydown = event => {
            if (event.key === 'Escape') document.querySelector('#chat-close').click();
        };
        function openFromLink() {
            if (location.hash === '#chat' && panel.hidden) toggle.click();
        }
        window.addEventListener('hashchange', openFromLink);
        openFromLink();
    } else sync();
    setInterval(() => sync(), 5000);
})();
