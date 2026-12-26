(() => {
    const panel = document.querySelector('#live-chat');
    const toggle = document.querySelector('#chat-toggle');
    const form = document.querySelector('#chat-send');
    const log = document.querySelector('#chat-log');
    const status = document.querySelector('#chat-status');
    const headers = {'Accept':'application/json', 'X-CSRF-TOKEN':form.elements._token.value};
    const isAdmin = panel.dataset.chatRole === 'admin';
    let last = 0, busy = false, missing = false, uncertainSend = false;
    const uncertainMessage = 'Pengiriman belum terkonfirmasi. Periksa riwayat sebelum mengirim ulang. Draf tetap ada di kolom pesan.';

    async function boundedRequest(url, options, consume) {
        const controller = new AbortController();
        let timer;
        try {
            return await Promise.race([
                (async () => consume(await fetch(url, {...options, signal:controller.signal})))(),
                new Promise((_, reject) => {
                    timer = setTimeout(() => {
                        controller.abort();
                        reject(new Error('Request timed out'));
                    }, 8000);
                }),
            ]);
        } finally {
            clearTimeout(timer);
        }
    }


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
            await boundedRequest(form.action + '/read/' + latest.dataset.unread, {method:'POST', headers}, async response => {
                if (!response.ok || !(await response.json()).ok) throw new Error('Read receipt rejected');
            });
            incoming.forEach(line => delete line.dataset.unread);
            if (isAdmin) document.querySelector('.thread[aria-current] .thread-unread')?.remove();
        } catch {
            status.textContent = uncertainSend ? uncertainMessage : 'Status baca belum tersimpan. Akan dicoba lagi.';
        } finally {
            reading = false;
        }
    }
    log.addEventListener('scroll', acknowledge, {passive:true});
    window.addEventListener('focus', acknowledge);

    async function sync(send = false) {
        if (missing || panel.hidden || document.hidden) return;
        if (busy) {
            if (send) status.textContent = uncertainSend ? uncertainMessage : 'Sedang memperbarui chat. Coba kirim lagi sebentar.';
            return;
        }
        busy = true;
        const field = form.elements.body;
        const button = form.querySelector('button');
        button.disabled = true;
        if (send) field.readOnly = true;
        try {
            const result = await boundedRequest(form.action, {
                headers, method:send ? 'POST' : 'GET', body:send ? new FormData(form) : null
            }, async response => {
                if (response.status === 404 && isAdmin) return null;
                if (!response.ok) throw new Error('Chat request rejected: ' + response.status);
                const data = await response.json();
                if (!Array.isArray(data.messages)) throw new Error('Invalid chat response');
                return data;
            });
            if (result === null) {
                missing = true;
                status.textContent = 'Percakapan tidak tersedia atau sudah dihapus. Pilih percakapan lain.';
                return;
            }
            const {messages, closed} = result;
            if (send) {
                field.value = '';
                uncertainSend = false;
            }
            const latest = messages.at(-1)?.id || 0;
            if (last !== latest) {
                const bottom = log.scrollHeight - log.scrollTop - log.clientHeight < 50;
                log.replaceChildren();
                for (const item of messages) {
                    const line = document.createElement('p');
                    line.classList.toggle('own', item.from_admin === isAdmin);
                    line.textContent = item.body;
                    const time = document.createElement('time');
                    time.textContent = (item.from_admin ? 'Admin' : 'Pengunjung') + ' - ' + new Date(item.created_at).toLocaleString('id-ID', isAdmin ? {timeZone:'Asia/Jakarta', timeZoneName:'short'} : {});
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
            status.textContent = uncertainSend ? uncertainMessage : closed ? 'Selesai. Kirim pesan untuk membuka kembali.' :
                latest ? 'Menampilkan hingga 100 pesan terakhir.' : 'Kirim pesan pertama Anda.';
        } catch {
            if (send) uncertainSend = true;
            status.textContent = uncertainSend ? uncertainMessage : 'Chat gagal diperbarui. Akan dicoba lagi.';
        } finally {
            busy = field.readOnly = false;
            button.disabled = missing;
        }
    }

    form.onsubmit = event => {
        event.preventDefault();
        if (form.elements.body.value.trim()) sync(true);
    };
    if (toggle) {
        const messagePanel = document.getElementById('message-panel');
        const chatLinks = [...document.querySelectorAll('[data-chat-open]')];
        const messageLinks = [...document.querySelectorAll('[data-message-open]')];
        const chatClose = document.getElementById('chat-close');
        const messageClose = document.getElementById('message-panel-close');

        function setExpanded(links, expanded) {
            links.forEach(link => link.setAttribute('aria-expanded', String(expanded)));
        }
        function replaceHash(hash) {
            if (location.hash !== hash) history.replaceState(null, '', location.pathname + location.search + hash);
        }
        function hideMessage(restoreFocus = false) {
            if (!messagePanel) return;
            messagePanel.hidden = true;
            setExpanded(messageLinks, false);
            if (restoreFocus) {
                if (location.hash === '#message-form') replaceHash('');
                (document.querySelector('.method-message') || messageLinks.find(link => !panel.contains(link)))?.focus();
            }
        }
        function hideChat(restoreFocus = false) {
            panel.hidden = true;
            toggle.hidden = false;
            toggle.setAttribute('aria-expanded', 'false');
            setExpanded(chatLinks, false);
            if (restoreFocus) {
                if (location.hash === '#chat') replaceHash('');
                toggle.focus();
            }
        }
        function openChat(updateHash = true) {
            hideMessage();
            panel.hidden = false;
            toggle.hidden = true;
            toggle.setAttribute('aria-expanded', 'true');
            setExpanded(chatLinks, true);
            if (updateHash) replaceHash('#chat');
            form.elements.body.focus({preventScroll:true});
            sync();
        }
        function openMessage(updateHash = true) {
            if (!messagePanel) return;
            hideChat();
            messagePanel.hidden = false;
            setExpanded(messageLinks, true);
            if (updateHash) replaceHash('#message-form');
            messagePanel.scrollIntoView({block:'start', behavior:'auto'});
            const input = messagePanel.querySelector('[aria-invalid="true"]') || messagePanel.querySelector('input:not([type="hidden"])');
            input?.focus({preventScroll:true});
        }
        toggle.onclick = () => openChat();
        chatClose.onclick = () => hideChat(true);
        panel.onkeydown = event => {
            if (event.key === 'Escape') hideChat(true);
        };
        messageClose?.addEventListener('click', () => hideMessage(true));
        chatLinks.forEach(link => {
            link.setAttribute('aria-controls', 'live-chat');
            link.addEventListener('click', event => {
                event.preventDefault();
                openChat();
            });
        });
        messageLinks.forEach(link => link.addEventListener('click', event => {
            if (!messagePanel) return;
            event.preventDefault();
            openMessage();
        }));
        function openFromLink() {
            if (location.hash === '#chat') openChat(false);
            else if (location.hash === '#message-form') openMessage(false);
        }
        setExpanded(chatLinks, false);
        setExpanded(messageLinks, !!messagePanel && !messagePanel.hidden);
        window.addEventListener('hashchange', openFromLink);
        openFromLink();
    } else sync();
    document.addEventListener('visibilitychange', () => { if (!document.hidden) sync(); });
    window.addEventListener('focus', () => sync());
    setInterval(() => sync(), 5000);
})();
