(() => {
    const subject = document.querySelector('#message-form [name="subject"]');
    let suggested = '';
    document.querySelectorAll('[data-service]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !subject) return;
            if (!subject.value.trim() || subject.value === suggested) {
                suggested = 'Diskusi layanan: ' + link.dataset.service;
                subject.value = suggested;
            }
        });
    });

    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    if (reduced.matches || !('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(entries => {
        let index = 0;
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            if (!reduced.matches) {
                entry.target.animate?.([
                    {opacity: 0, transform: 'translateY(16px)'},
                    {opacity: 1, transform: 'translateY(0)'}
                ], {duration: 420, delay: Math.min(index++, 3) * 80, easing: 'ease-out', fill: 'backwards'});
            }
        }
    });
    document.querySelectorAll('.service-card').forEach(card => observer.observe(card));
})();
