const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/chat.js'), 'utf8');

function element(hidden = false) {
    return {
        hidden, dataset: {}, attributes: {}, handlers: {}, children: [],
        setAttribute(name, value) { this.attributes[name] = value; },
        addEventListener(name, fn) { this.handlers[name] = fn; },
        focus() {}, scrollIntoView() {}, querySelectorAll() { return []; },
        click() { (this.handlers.click || this.onclick)?.({preventDefault() {}}); },
    };
}

function setup(hash = '') {
    const panel = element(true);
    panel.dataset.chatRole = 'visitor';
    const toggle = element(), message = element(true), closeChat = element(), closeMessage = element();
    const chatLink = element(), messageLink = element(), switchToMessage = element(), switchToChat = element();
    const form = element(), button = element(), log = element(), status = element(), field = element();
    field.value = '';
    form.elements = {_token: {value:'fixture'}, body: field};
    form.action = '/chat';
    form.querySelector = () => button;
    message.querySelector = () => field;
    panel.contains = candidate => candidate === switchToMessage;
    panel.querySelectorAll = () => [];
    log.querySelector = () => null;
    const elements = {'#live-chat':panel, '#chat-toggle':toggle, '#chat-send':form, '#chat-log':log, '#chat-status':status,
        '#chat-close':closeChat, '.method-message':messageLink};
    const loc = {pathname:'/', search:'', hash};
    const document = {
        hidden: false, hasFocus: () => false,
        querySelector: key => elements[key] || null,
        getElementById: id => ({'message-panel':message, 'message-panel-close':closeMessage, 'chat-close':closeChat})[id],
        querySelectorAll: key => key === '[data-chat-open]' ? [chatLink, switchToChat] : [messageLink, switchToMessage],
        addEventListener() {},
    };
    const context = {
        document, location: loc, history: {replaceState(_a, _b, url) {loc.hash = url.includes('#') ? url.slice(url.indexOf('#')) : '';}},
        window: {addEventListener() {}}, setInterval() {}, setTimeout() { return 1; }, clearTimeout() {}, AbortController,
        fetch: async () => ({ok:true, json:async () => ({messages:[], closed:false})}), console,
    };
    vm.runInNewContext(source, context);
    return {panel,toggle,message,closeChat,closeMessage,chatLink,messageLink,switchToMessage,switchToChat,loc};
}

test('Live Chat and direct message forms are mutually exclusive', () => {
    const x = setup();
    assert.equal(x.panel.hidden, true);
    assert.equal(x.message.hidden, true);
    x.messageLink.click();
    assert.equal(x.message.hidden, false);
    assert.equal(x.panel.hidden, true);
    assert.equal(x.loc.hash, '#message-form');
    x.switchToChat.click();
    assert.equal(x.message.hidden, true);
    assert.equal(x.panel.hidden, false);
    assert.equal(x.loc.hash, '#chat');
    x.switchToMessage.click();
    assert.equal(x.message.hidden, false);
    assert.equal(x.panel.hidden, true);
    assert.equal(x.loc.hash, '#message-form');
    x.closeMessage.click();
    assert.equal(x.panel.hidden, true);
    assert.equal(x.message.hidden, true);
});
test('direct chat and message deep links open only the selected form', () => {
    const chat = setup('#chat');
    assert.equal(chat.panel.hidden, false);
    assert.equal(chat.message.hidden, true);
    const message = setup('#message-form');
    assert.equal(message.panel.hidden, true);
    assert.equal(message.message.hidden, false);
});
