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
const filters = document.querySelector('#filters');
if (filters) {
    filters.hidden = false;
    const buttons = filters.querySelectorAll('button');
    buttons.forEach(button => button.onclick = () => {
        buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        let total = 0;
        document.querySelectorAll('[data-category]').forEach(card => {
            card.hidden = !!button.dataset.filter && card.dataset.category !== button.dataset.filter;
            if (!card.hidden) total++;
        });
        document.querySelector('#count').textContent = total + ' proyek';
    });
    buttons[0].click();
}
const contactForm = document.querySelector('#message-form');
const submitButton = contactForm.querySelector('button');
contactForm.onsubmit = () => {
    submitButton.disabled = true;
    submitButton.textContent = 'Mengirim...';
};
window.addEventListener('pageshow', () => {
    submitButton.disabled = false;
    submitButton.textContent = 'Kirim pesan';
});
contactForm.querySelector('[aria-invalid]')?.focus();
</script>
