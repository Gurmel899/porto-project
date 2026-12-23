<script>
const menuButton = document.querySelector('#menu');
const drawerPanel = document.querySelector('#drawer');
if (typeof drawerPanel.showModal === 'function') {
    document.documentElement.classList.add('js');
    document.querySelectorAll('[data-open]').forEach(trigger => {
        trigger.hidden = false;
        trigger.onclick = () => {
            document.getElementById(trigger.dataset.open).showModal();
            if (trigger === menuButton) trigger.setAttribute('aria-expanded', 'true');
        };
    });
    document.querySelectorAll('dialog').forEach(panel => {
        panel.onclick = event => {
            const box = panel.getBoundingClientRect();
            if (event.target === panel && (event.clientX < box.left || event.clientX > box.right ||
                event.clientY < box.top || event.clientY > box.bottom)) panel.close();
        };
    });
    drawerPanel.onclose = () => menuButton.setAttribute('aria-expanded', 'false');
    drawerPanel.querySelectorAll('a').forEach(link => link.onclick = () => drawerPanel.close());
    matchMedia('(min-width:851px)').onchange = e => { if (e.matches) drawerPanel.close(); };
}
document.querySelector('#copy-email')?.addEventListener('click', async event => {
    const label = event.currentTarget.querySelector('span');
    const email = document.querySelector('#public-email');
    try {
        await navigator.clipboard.writeText(email.textContent);
        label.textContent = 'Tersalin';
    } catch {
        window.getSelection().selectAllChildren(email);
        label.textContent = 'Salin manual';
    }
    setTimeout(() => label.textContent = 'Salin', 2500);
});
const contactForm = document.querySelector('#message-form');
const submitButton = contactForm.querySelector('button');
contactForm.onsubmit = () => {
    submitButton.disabled = true;
    submitButton.querySelector('span').textContent = 'Mengirim...';
};
window.addEventListener('pageshow', () => {
    submitButton.disabled = false;
    submitButton.querySelector('span').textContent = 'Kirim pesan';
});
contactForm.querySelector('[aria-invalid]')?.focus();
const themeButton = document.querySelector('#theme');
function applyTheme(light) {
    document.documentElement.classList.toggle('light', light);
    themeButton.textContent = light ? '\u263e' : '\u2600';
    themeButton.setAttribute('aria-label', light ? 'Gunakan tema gelap' : 'Gunakan tema terang');
}
themeButton.hidden = false;
applyTheme(localStorage.getItem('portfolio-theme') === 'light');
themeButton.onclick = () => {
    const light = !document.documentElement.classList.contains('light');
    applyTheme(light);
    localStorage.setItem('portfolio-theme', light ? 'light' : 'dark');
};
const sections = [...document.querySelectorAll('main section')];
function highlightSection() {
    const atEnd = window.innerHeight + scrollY >= document.documentElement.scrollHeight - 2;
    const active = atEnd ? sections.at(-1) : sections.filter(section => section.getBoundingClientRect().top <= 155).at(-1) || sections[0];
    document.querySelectorAll('nav a').forEach(link => {
        if (link.hash === '#' + active.id) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    });
}
window.addEventListener('scroll', highlightSection, {passive:true});
highlightSection();
</script>
