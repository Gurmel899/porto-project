document.querySelectorAll('[data-slider]').forEach(slider => {
    const track = slider.querySelector('.card-track');
    const controls = slider.querySelector('.project-controls');
    const play = controls.querySelector('[data-slide=play]');
    const position = controls.querySelector('.project-position');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let cards = [], slots = 1, timer, inView = false, hovering = false, touching = false;
    let paused = reduced.matches;

    function current() {
        if (cards.length < 2) return 0;
        const step = cards[1].offsetLeft - cards[0].offsetLeft;
        return Math.round(track.scrollLeft / step);
    }

    function showPosition() {
        const first = current() + 1;
        position.textContent = (slots === 1 ? first : first + '–' + (first + slots - 1)) + ' / ' + cards.length;
    }

    function schedule() {
        clearInterval(timer);
        play.textContent = paused ? 'Putar' : 'Jeda';
        if (paused || !inView || controls.hidden || document.hidden || hovering || touching || track.matches(':focus-within')) return;
        timer = setInterval(() => {
            if (!document.querySelector('dialog[open]')) move(1);
        }, 5000);
    }

    function move(direction) {
        const steps = cards.length - slots + 1;
        if (steps <= 1) return;
        const next = (current() + direction + steps) % steps;
        track.scrollTo({left: cards[next].offsetLeft - cards[0].offsetLeft, behavior: reduced.matches ? 'instant' : 'smooth'});
    }

    function layout() {
        cards = [...track.querySelectorAll('article:not([hidden])')];
        slots = Number(getComputedStyle(track).getPropertyValue('--slots'));
        track.style.setProperty('--total', Math.max(1, cards.length));
        controls.hidden = cards.length <= slots;
        track.scrollLeft = 0;
        showPosition();
        schedule();
    }

    controls.querySelector('[data-slide=prev]').onclick = () => { move(-1); schedule(); };
    controls.querySelector('[data-slide=next]').onclick = () => { move(1); schedule(); };
    play.onclick = () => { paused = !paused; schedule(); };
    track.addEventListener('scroll', showPosition, {passive:true});
    track.onpointerenter = event => { hovering = event.pointerType === 'mouse'; schedule(); };
    track.onpointerleave = () => { hovering = false; schedule(); };
    track.ontouchstart = () => { touching = true; schedule(); };
    track.ontouchend = track.ontouchcancel = () => { touching = false; schedule(); };
    track.onfocusin = schedule;
    track.onfocusout = () => requestAnimationFrame(schedule);
    document.addEventListener('visibilitychange', schedule);
    reduced.onchange = () => { paused = reduced.matches; schedule(); };
    const filters = slider.querySelector('.slider-filters');
    if (filters) {
        filters.hidden = false;
        const buttons = filters.querySelectorAll('button');
        buttons.forEach(button => button.onclick = () => {
            buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            track.querySelectorAll('[data-category]').forEach(card => {
                card.hidden = !!button.dataset.filter && card.dataset.category !== button.dataset.filter;
            });
            layout();
            slider.querySelector('.slider-count').textContent = cards.length + ' ' + slider.dataset.slider;
        });
        buttons[0].click();
    }
    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        schedule();
    }).observe(track);
    let width = track.clientWidth;
    new ResizeObserver(() => {
        if (width === track.clientWidth) return;
        width = track.clientWidth;
        layout();
    }).observe(track);
    layout();
});
