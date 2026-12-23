<script>
(() => {
    const roles = {{ Js::from($roles) }};
    const role = document.getElementById('role');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0, timer;
    function schedule() {
        clearInterval(timer);
        if (document.hidden || reduced.matches || roles.length < 2) return;
        timer = setInterval(() => {
            index = (index + 1) % roles.length;
            role.textContent = roles[index];
            role.animate?.([{opacity:0, transform:'translateY(5px)'}, {opacity:1, transform:'none'}], 400);
        }, 3500);
    }
    reduced.addEventListener('change', schedule);
    document.addEventListener('visibilitychange', schedule);
    schedule();

    const skills = document.querySelector('.skills');
    if (skills && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            observer.disconnect();
            if (reduced.matches) return;
            skills.querySelectorAll('li').forEach((item, i) => {
                item.animate?.([
                    {opacity: 0, transform: 'translateY(14px)'},
                    {opacity: 1, transform: 'translateY(0)'}
                ], {duration: 420, delay: Math.min(i, 6) * 75, easing: 'ease-out', fill: 'backwards'});
            });
        });
        observer.observe(skills);
    }
    const footer = document.getElementById('footer');
    if (footer && 'IntersectionObserver' in window) {
        const reveal = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            reveal.disconnect();
            if (reduced.matches) return;
            footer.querySelectorAll('.signature > a, .signature p, .socials > *, .footer-content nav, .to-top, .credits').forEach((el, index) => {
                const icon = el.parentElement.classList.contains('socials');
                el.animate?.([
                    {opacity: 0, transform: icon ? 'translateY(8px) scale(.75) rotate(-12deg)' : 'translateY(12px)'},
                    {opacity: 1, transform: 'none'}
                ], {duration: 480, delay: Math.min(index, 8) * 80, easing: 'ease-out', fill: 'backwards'});
            });
        }, {threshold: 0.12});
        reveal.observe(footer);
    }
})();
</script>
