<style>
*{box-sizing:border-box}
:root{color-scheme:dark;--mint:#93f4cc;--line:#303941;scroll-padding-top:85px}
body{margin:0;background:#0c1116;color:#f4f6fa;font:16px/1.6 system-ui}
header,footer,section{padding:70px max(6vw, (100vw - 1100px)/2);border-bottom:1px solid var(--line)}
header,footer,nav{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
header,footer{justify-content:space-between;padding-block:18px}
header{position:sticky;top:0;background:#0c1116f5;z-index:2}
a{color:inherit;text-decoration:none}
a:hover,small,strong,em,[role=status]{color:var(--mint)}
small{font:600 13px monospace;letter-spacing:.12em}
#home{background:radial-gradient(ellipse at 85% 50%,#23423e,transparent 54%)}
h1,h2,h3{line-height:1.05;letter-spacing:-.05em;margin:24px 0}
h1{font-size:clamp(40px,10vw,120px);margin-bottom:48px}
em{font-style:normal}
h2{font-size:clamp(32px,5vw,56px)}
h3{font-size:26px}
p,footer{color:#bec8d1;max-width:65ch}
footer{max-width:none}
button,.cta,.tag{font:inherit;border:1px solid #52606c;border-radius:30px;background:transparent;color:inherit;padding:10px 18px;cursor:pointer}
.tag,.cta,#filters button{display:inline-block;margin:4px 8px 4px 0}
.tag{cursor:default}
.cta,[aria-pressed=true],button:hover,.cta:hover{background:var(--mint);color:#10211d}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,275px),1fr));gap:20px}
article,dialog{padding:24px;border:1px solid var(--line);border-radius:20px;background:#151c23}
.cover{padding:24px;margin-bottom:22px;font:bold 65px monospace;color:#111827;border-radius:12px;background:repeating-radial-gradient(circle at 100% 100%,#97ead0 0 18px,#75ceb5 19px 34px)}
article:nth-child(2) .cover{filter:hue-rotate(100deg)}
article:nth-child(3) .cover{filter:hue-rotate(220deg)}
dialog{width:min(92%,600px)}
dialog::backdrop{background:#000b}
body:has(dialog[open]){overflow:hidden}
#drawer{margin:0 0 0 auto;height:100dvh;max-height:none;width:min(85%,340px)}
#drawer nav{flex-direction:column;align-items:start;margin-top:30px}
#menu{display:none}
#message-form{max-width:680px}
input,textarea{display:block;width:100%;font:inherit;background:#161e25;padding:12px;border:1px solid #65727d;border-radius:10px;margin:6px 0 14px}
[role=alert]{color:#ffaaa5}
:focus-visible{outline:3px solid var(--mint);outline-offset:3px}
@media(max-width:850px){.js header nav{display:none}.js #menu{display:block}html:not(.js) header{position:static}}
@media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
</style>
