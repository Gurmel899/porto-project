(() => {
    const crop = document.querySelector('#crop');
    const form = crop.closest('form');
    const input = form.elements.photo;
    const edit = form.querySelector('#edit-photo');
    const error = form.querySelector('#photo-error');
    const canvas = crop.querySelector('canvas');
    const context = canvas.getContext('2d');
    const zoom = crop.querySelector('#zoom');
    const size = canvas.width;
    const submit = form.querySelector('.primary');
    let image, scale, x, y, drag;
    let revision = 0;

    function draw() {
        x = Math.min(0, Math.max(size - image.naturalWidth * scale, x));
        y = Math.min(0, Math.max(size - image.naturalHeight * scale, y));
        context.clearRect(0, 0, size, size);
        context.drawImage(image, x, y, image.naturalWidth * scale, image.naturalHeight * scale);
        crop.querySelector('output').value = zoom.value + '%';
    }

    function reset() {
        zoom.value = 100;
        scale = size / Math.min(image.naturalWidth, image.naturalHeight);
        x = (size - image.naturalWidth * scale) / 2;
        y = (size - image.naturalHeight * scale) * 0.35;
        draw();
    }

    function cancel(message = '') {
        revision++;
        image = drag = null;
        input.value = '';
        crop.hidden = true;
        submit.disabled = false;
        error.textContent = message;
        error.hidden = !message;
    }

    async function load(file) {
        const current = ++revision;
        error.hidden = crop.hidden = true;
        submit.disabled = true;
        const url = file ? URL.createObjectURL(file) : form.querySelector('.portrait').src;
        try {
            const source = new Image();
            source.src = url;
            await source.decode();
            if (current !== revision) return;
            image = source;
            reset();
            crop.hidden = false;
            submit.disabled = false;
            canvas.focus();
        } catch {
            if (current === revision) cancel('Foto tidak dapat dibaca. Pilih gambar lain.');
        } finally {
            if (file) URL.revokeObjectURL(url);
        }
    }

    input.onchange = () => {
        const file = input.files[0];
        if (!file) return cancel();
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2097152) {
            return cancel('Pilih JPG, PNG, atau WebP maksimal 2 MB.');
        }
        load(file);
    };
    if (edit) {
        edit.hidden = false;
        edit.onclick = () => {
            input.value = '';
            load();
        };
    }

    crop.querySelector('#reset-photo').onclick = reset;
    crop.querySelector('#cancel-photo').onclick = () => {
        cancel();
        input.focus();
    };
    zoom.oninput = () => {
        const next = size / Math.min(image.naturalWidth, image.naturalHeight) * zoom.value / 100;
        x = size / 2 + (x - size / 2) * next / scale;
        y = size / 2 + (y - size / 2) * next / scale;
        scale = next;
        draw();
    };
    canvas.onpointerdown = event => {
        if (!event.isPrimary) return;
        canvas.setPointerCapture(event.pointerId);
        drag = event;
    };
    canvas.onlostpointercapture = () => drag = null;
    canvas.onpointermove = event => {
        if (drag?.pointerId !== event.pointerId) return;
        const ratio = size / canvas.getBoundingClientRect().width;
        x += (event.clientX - drag.clientX) * ratio;
        y += (event.clientY - drag.clientY) * ratio;
        drag = event;
        draw();
    };
    canvas.onkeydown = event => {
        const delta = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]}[event.key];
        if (!delta) return;
        event.preventDefault();
        x += delta[0] * 12;
        y += delta[1] * 12;
        draw();
    };

    // Replace only the photo in the multipart request, keeping the CV and CSRF token.
    form.addEventListener('formdata', event => {
        if (!image || crop.hidden) return;
        const [header, encoded] = canvas.toDataURL('image/webp', 0.92).split(',');
        const type = header.slice(5, header.indexOf(';'));
        const bytes = Uint8Array.from(atob(encoded), char => char.charCodeAt(0));
        event.formData.set('photo', new Blob([bytes], {type}), 'portrait.' + type.split('/')[1]);
    });
})();
