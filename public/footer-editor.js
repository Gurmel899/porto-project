(() => {
    const accounts = document.getElementById('footer-accounts');
    const add = document.getElementById('add-social');
    const template = document.getElementById('social-template');
    add.hidden = accounts.childElementCount >= 20;
    add.onclick = () => {
        const index = accounts.childElementCount;
        if (index >= 20) return;
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('legend').textContent = 'Akun ' + (index + 1);
        row.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace('[0]', '[' + index + ']');
        });
        row.querySelector('[type=number]').value = (index + 1) * 10;
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.textContent = 'Batalkan tambahan';
        cancel.onclick = () => {
            row.remove();
            add.hidden = false;
            accounts.querySelectorAll('fieldset').forEach((item, i) => {
                item.querySelector('legend').textContent = 'Akun ' + (i + 1);
                item.querySelectorAll('[name]').forEach(field => {
                    field.name = field.name.replace(/\[\d+\]/, '[' + i + ']');
                });
            });
        };
        row.append(cancel);
        accounts.append(row);
        row.querySelector('input').focus();
        add.hidden = accounts.childElementCount >= 20;
    };
})();
