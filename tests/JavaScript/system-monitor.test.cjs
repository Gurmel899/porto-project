const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function setup(fetcher) {
    const script = fs.readFileSync(path.join(__dirname, '../../public/system-monitor.js'), 'utf8');
    let listener;
    let interval;
    let replacements = 0;
    const control = {checked: true, addEventListener: (_, fn) => { listener = fn; }};
    const message = {textContent: ''};
    const region = {
        dataset: {url: '/admin/monitoring?partial=1'},
        querySelector: () => ({replaceWith: () => { replacements++; }}),
    };
    const document = {
        hidden: false,
        querySelector: selector => ({'[data-monitor-auto]': control, '[data-monitor-refresh-status]': message, '[data-monitor-region]': region})[selector],
    };
    vm.runInNewContext(script, {
        document, fetch: fetcher, AbortController,
        setTimeout, clearTimeout, setInterval: fn => {interval = fn;},
        DOMParser: class { parseFromString(text) { return {querySelector: () => text === 'snapshot' ? {} : null}; } },
    });
    return {control, message, document, listener: () => listener(), tick: () => interval(), replacements: () => replacements};
}

const response = (marker, body = 'snapshot') => ({ok: true, headers: {get: () => marker}, text: async () => body});

test('monitor refresh accepts only a marked snapshot and retains old data on bad response', async () => {
    let n = 0;
    const state = setup(async () => ++n === 1 ? response(null) : response('snapshot'));
    await state.tick();
    assert.equal(state.replacements(), 0);
    assert.match(state.message.textContent, /Pembaruan gagal/);
    await state.tick();
    assert.equal(state.replacements(), 1);
    assert.match(state.message.textContent, /diperbarui otomatis/);
});

test('monitor polling pauses when disabled or document hidden', async () => {
    let n = 0;
    const state = setup(async () => {n++; return response('snapshot');});
    state.control.checked = false;
    state.listener();
    await state.tick();
    state.control.checked = true;
    state.document.hidden = true;
    await state.tick();
    assert.equal(n, 0);
    state.document.hidden = false;
    await state.tick();
    assert.equal(n, 1);
});
