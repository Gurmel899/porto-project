(() => {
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
                ], {duration: 450, delay: Math.min(index++, 4) * 75, easing: 'ease-out', fill: 'backwards'});
            }
        }
    }, {threshold: 0.05});
    document.querySelectorAll('.timeline-group li').forEach(item => observer.observe(item));
})();
