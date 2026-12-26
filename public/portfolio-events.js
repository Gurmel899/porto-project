(() => {
    const script = document.currentScript;
    if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true) return;
    function send(event, target, source) {
        fetch(script.dataset.endpoint, {
            method: 'POST', keepalive: true,
            headers: {'X-CSRF-TOKEN': script.dataset.token, 'Content-Type': 'application/json', Accept: 'application/json'},
            body: JSON.stringify({event, target, source})
        }).catch(() => {}); // Optional metrics must never interrupt navigation.
    }
    const host = document.referrer ? new URL(document.referrer).hostname : '';
    const sources = {'google.com':'Google','google.co.id':'Google','linkedin.com':'LinkedIn','github.com':'GitHub','instagram.com':'Instagram'};
    const domain = Object.keys(sources).find(name => host === name || host.endsWith('.' + name));
    send('page', null, !host || host === location.hostname ? 'Langsung' : sources[domain] || 'Lainnya');
    document.querySelectorAll('dialog[data-project]').forEach(dialog => {
        new MutationObserver(() => {
            if (dialog.open) send('project', dialog.dataset.project);
        }).observe(dialog, {attributes:true, attributeFilter:['open']});
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-event],button[data-event]');
        if (link) send(link.dataset.event, link.dataset.target);
    });
})();
