const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const tick = () => new Promise(resolve => setImmediate(resolve));
const hung = () => new Promise(() => {});
const history = () => ({ok:true, json:async () => ({messages:[],closed:false})});
function clock(fetch) {
    const timers = new Map(), intervals = [];
    let id = 0;
    return {
        fetch, AbortController, FormData: class {}, console: {warn() {}},
        setTimeout(fn, delay) { assert.equal(delay, 8000); timers.set(++id, fn); return id; },
        clearTimeout(id) { timers.delete(id); },
        setInterval(fn) { intervals.push(fn); },
        expire() { for(const [id, fn] of [...timers]) {timers.delete(id); fn();} },
        poll() { intervals.forEach(fn => fn()); },
    };
}
function run(file, context) {
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public', file), 'utf8'), context);
}
function chat(fetch) {
    const c = clock(fetch), field = {value:'draft'}, button = {}, status = {};
    const form = {action:'/chat',elements:{body:field,_token:{value:'fixture'}},querySelector:()=>button};
    const panel = {hidden:false,dataset:{chatRole:'admin'}};
    const log = {addEventListener(){},querySelectorAll:()=>[]};
    const elements = {'#live-chat':panel,'#chat-send':form,'#chat-log':log,'#chat-status':status};
    Object.assign(c, {document:{querySelector:key=>elements[key],hidden:false,hasFocus:()=>false,addEventListener(){}},
        window:{addEventListener(){}}});
    run('chat.js',c);
    return {c,field,button,status,send:()=>form.onsubmit({preventDefault(){}})};
}
test('chat recovers from a stalled GET fetch', async () => {
    const requests=[];
    const x=chat((_url,options) => {requests.push(options); return requests.length===1?hung():history();});
    await tick();
    assert.equal(x.button.disabled,true);
    x.c.poll();
    assert.equal(requests.length,1);
    x.c.expire();
    await tick();
    assert.equal(requests[0].signal.aborted,true);
    assert.equal(x.button.disabled,false);
    assert.match(x.status.textContent,/dicoba lagi/);
    x.c.poll();
    await tick();
    assert.equal(requests.length,2);
    assert.match(x.status.textContent,/pesan pertama/);
});
test('chat POST response body timeout retains draft, unlocks controls, and polls without resending', async () => {
    const requests=[];
    const x=chat((_url,options) => {
        requests.push(options);
        return options.method==='POST'?{ok:true,json:hung}:history();
    });
    await tick();
    x.send();
    await tick();
    assert.equal(x.field.readOnly,true);
    x.c.expire();
    await tick();
    assert.equal(requests[1].signal.aborted,true);
    assert.equal(x.field.readOnly,false);
    assert.equal(x.button.disabled,false);
    assert.equal(x.field.value,'draft');
    assert.match(x.status.textContent,/belum terkonfirmasi/);
    x.c.poll();
    await tick();
    assert.deepEqual(requests.map(r=>r.method),['GET','POST','GET']);
    assert.equal(x.field.value,'draft');
    assert.match(x.status.textContent,/Periksa riwayat/);
});
function admin(fetch, withThreads=false) {
    const c=clock(fetch), theme={}, unread={dataset:{url:'/counts'}}, contact={}, threads={
        dataset:{refreshUrl:'/threads'},innerHTML:'old',contains:()=>false,
        replaceChildren(content){this.innerHTML=content;}
    };
    const ids={unread,'contact-count':contact,'chat-alert':{},'contact-alert':{}};
    if(withThreads) ids['inbox-threads']=threads;
    Object.assign(c,{
        localStorage:{getItem:()=>null}, document:{
            documentElement:{classList:{toggle(){}}},hidden:false,
            querySelector:key=>({'#theme':theme,'.workspace':{prepend(){}}})[key],
            getElementById:key=>ids[key],
            addEventListener(){},
            createElement:()=>({set innerHTML(value){this.content=value;this.html=value;},get innerHTML(){return this.html;}})
        },window:{addEventListener(){}}
    });
    run('admin.js',c);
    return {c,unread,contact,threads};
}
const counts=()=>({ok:true,json:async()=>({count:2,waiting:1,unanswered:1,unread_contacts:3})});
test('admin counts recover after a stalled JSON body', async()=>{
    const requests=[];
    const x=admin((_url, options)=>{requests.push(options);return requests.length===1?{ok:true,json:hung}:counts();});
    await tick();
    x.c.expire();
    await tick();
    assert.equal(requests[0].signal.aborted,true);
    assert.equal(x.unread.textContent,'?');
    assert.equal(x.contact.textContent,'?');
    x.c.poll();
    await tick();
    assert.equal(x.unread.textContent,2);
    assert.equal(x.contact.textContent,3);
});
test('admin thread partial body timeout retains old list and permits next poll',async()=>{
    const requests=[];
    let partial=0;
    const x=admin((url,options)=>{
        requests.push({url,options});
        if(url==='/counts') return counts();
        return {ok:true,headers:{get:()=> 'inbox-threads'},text:++partial===1?hung:async()=> 'new'};
    },true);
    await tick();
    assert.equal(x.threads.innerHTML,'old');
    x.c.expire();
    await tick();
    assert.equal(requests[1].options.signal.aborted,true);
    x.c.poll();
    await tick();
    assert.equal(x.threads.innerHTML,'new');
    assert.equal(x.unread.textContent,2);
});
