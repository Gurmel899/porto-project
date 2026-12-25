const theme = document.querySelector('#theme');
function paint(light) {
    document.documentElement.classList.toggle('light', light);
    theme.textContent = light ? 'Mode gelap' : 'Mode terang';
}
theme.hidden = false;
try {
    paint(localStorage.getItem('portfolio-theme') === 'light');
} catch {
    paint(false);
}
theme.onclick = () => {
    const light = !document.documentElement.classList.contains('light');
    paint(light);
    try {
        localStorage.setItem('portfolio-theme', light ? 'light' : 'dark');
    } catch {
        // Tema tetap berfungsi walaupun penyimpanan browser diblokir.
    }
};

const menu = document.querySelector('#menu');
if (menu) {
    const sidebar = document.querySelector('#sidebar');
    const mobile = matchMedia('(max-width:850px)');
    const drawer = document.querySelector('#drawer');
    function syncMenu() {
        if (drawer.open) drawer.close();
        if (mobile.matches) drawer.append(sidebar);
        else drawer.before(sidebar);
        menu.setAttribute('aria-expanded', String(!mobile.matches && !document.body.classList.contains('closed')));
    }
    syncMenu();
    mobile.addEventListener('change', syncMenu);
    menu.onclick = () => {
        if (mobile.matches) {
            drawer.showModal();
            menu.setAttribute('aria-expanded', 'true');
        } else {
            menu.setAttribute('aria-expanded', String(!document.body.classList.toggle('closed')));
        }
    };
    drawer.onclick = event => {
        if (event.target === drawer || event.target.closest('#closeMenu, a')) drawer.close();
    };
    drawer.onclose = () => {
        if (mobile.matches) menu.setAttribute('aria-expanded', 'false');
    };
}
const period = document.querySelector('.period select');
if (period) {
    const dates = document.getElementById('dates');
    period.onchange = () => {
        dates.hidden = period.value !== 'custom';
        dates.querySelectorAll('input').forEach(input => input.disabled = dates.hidden);
    };
    period.onchange();
    const filter = document.getElementById('filter');
    const rows = [...document.querySelectorAll('#messages .row')];
    filter.hidden = !rows.length;
    filter.oninput = () => {
        rows.forEach(row => row.hidden = !row.textContent.toLowerCase().includes(filter.value.trim().toLowerCase()));
        document.getElementById('no-match').hidden = rows.some(row => !row.hidden);
    };
    const bars = document.getElementById('bars');
    const measure = document.getElementById('measure');
    if (bars) {
        const hint = document.getElementById('chart-hint');
        new ResizeObserver(() => {
            hint.hidden = bars.scrollWidth <= bars.clientWidth;
        }).observe(bars);
        const series = JSON.parse(bars.dataset.series);
        measure.onchange = () => {
            const key = measure.value;
            const peak = Math.max(1, ...series.map(day => day[key]));
            bars.replaceChildren();
            series.forEach((day, index) => {
                const bar = document.createElement('button');
                const text = day.day + ' / ' + measure.selectedOptions[0].text + ' = ' + day[key];
                bar.tabIndex = index === series.length - 1 ? 0 : -1;
                bar.onkeydown = event => {
                    const next = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: series.length - 1 }[event.key];
                    if (bars.children[next]) {
                        event.preventDefault();
                        bars.children[next].focus();
                    }
                };
                bar.title = text;
                bar.setAttribute('aria-label', text);
                bar.style.setProperty('--height', Math.max(1, day[key] * 100 / peak) + '%');
                bar.onfocus = () => {
                    bars.querySelector('[tabindex="0"]').tabIndex = -1;
                    bar.tabIndex = 0;
                    bar.onclick();
                };
                bar.onpointerenter = bar.onclick = () => document.getElementById('point').textContent = text;
                bars.append(bar);
            });
            bars.lastElementChild?.onclick();
            bars.scrollLeft = bars.scrollWidth;
        };
        measure.onchange();
    } else measure.hidden = true;
}

const unread = document.getElementById('unread');
if (unread) {
    const alertLink = document.getElementById('chat-alert');
    document.querySelector('.workspace').prepend(alertLink);
    const contactAlert = document.getElementById('contact-alert');
    document.querySelector('.workspace').prepend(contactAlert);
    const threads = document.getElementById('inbox-threads');
    let checkingInbox = false;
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

    async function refreshThreads() {
        if (!threads) return;
        const html = await boundedRequest(threads.dataset.refreshUrl, {headers:{Accept:'text/html'}, cache:'no-store'}, async response => {
            if (!response.ok || response.redirected || response.headers.get('X-Portfolio-Partial') !== 'inbox-threads') {
                throw new Error('Invalid inbox partial');
            }
            return response.text();
        });
        const template = document.createElement('template');
        template.innerHTML = html;
        if (!threads.contains(document.activeElement) && threads.innerHTML.trim() !== template.innerHTML.trim()) {
            threads.replaceChildren(template.content);
        }
    }
    async function checkInbox() {
        if (document.hidden || checkingInbox) return;
        checkingInbox = true;
        try {
            const {count, waiting, unanswered, unread_contacts} = await boundedRequest(
                unread.dataset.url, {headers:{Accept:'application/json'}}, async response => {
                    if (!response.ok) throw new Error('Inbox counts unavailable');
                    return response.json();
                }
            );
            document.getElementById('contact-count').textContent = unread_contacts || '';
            contactAlert.hidden = !unanswered && !unread_contacts;
            const label = 'Pesan kontak: ' + unread_contacts + ' belum dibaca / ' + unanswered + ' belum dibalas';
            if (contactAlert.textContent !== label) contactAlert.textContent = label;
            unread.textContent = count || '';
            alertLink.hidden = !count && !waiting;
            const chatLabel = 'Live Chat: ' + count + ' pesan belum dibaca / ' + waiting + ' percakapan menunggu balasan';
            if (alertLink.textContent !== chatLabel) alertLink.textContent = chatLabel;
            try { await refreshThreads(); } catch (error) {
                // Daftar lama tetap tersedia bila pembaruan gagal dan dicoba lagi pada polling berikutnya.
                console.warn('Pembaruan daftar percakapan gagal.', error);
            }
        } catch {
            unread.textContent = '?';
            document.getElementById('contact-count').textContent = '?';
        } finally {
            checkingInbox = false;
        }
    }
    const readForm = document.getElementById('contact-read');
    async function markContact() {
        if (document.hidden || !document.hasFocus() || !readForm?.isConnected || readForm.dataset.busy) return;
        readForm.dataset.busy = 'true';
        try {
            await boundedRequest(readForm.action, {
                method:'POST', headers:{Accept:'application/json'}, body:new FormData(readForm)
            }, async response => {
                if (!response.ok || !(await response.json()).ok) throw new Error('Contact read receipt rejected');
            });
            const label = document.createElement('small');
            label.textContent = 'Sudah dibaca';
            readForm.replaceWith(label);
        } catch (error) {
            // The standard POST button remains available for a manual retry.
            console.warn('Status baca pesan kontak belum tersimpan.', error);
        } finally {
            delete readForm.dataset.busy;
            checkInbox();
        }
    }
    if (readForm) {
        window.addEventListener('focus', markContact);
        document.addEventListener('visibilitychange', markContact);
        markContact();
    }
    if (!readForm?.dataset.busy) checkInbox();
    document.addEventListener('visibilitychange', checkInbox);
    setInterval(checkInbox, threads ? 5000 : 10000);
}
if (document.querySelector('#traffic')) {
    const links = document.querySelectorAll('#sidebar details:first-child a');
    function markSection() {
        links.forEach(link => link.removeAttribute('aria-current'));
        const active = [...links].find(link => link.hash === location.hash) || links[0];
        active.setAttribute('aria-current', 'location');
    }
    window.addEventListener('hashchange', markSection);
    markSection();
}

document.getElementById('copy-chat')?.addEventListener('click', async () => {
    const link = document.getElementById('cv-link');
    const result = document.getElementById('copy-result');
    try {
        await navigator.clipboard.writeText(link.value);
        result.textContent = 'Tautan disalin.';
    } catch {
        link.select();
        result.textContent = 'Salin teks yang dipilih.';
    }
});
