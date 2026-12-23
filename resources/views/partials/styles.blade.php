<style>
*{box-sizing:border-box}
:root{
    color-scheme:dark;--bg:#111315;--fg:#f8f4ed;--soft:#c6c3be;--panel:#1b1e21;
    --accent:#ffad77;--line:#ffffff26;--halo:#d97542;--stone:#25252a;--wash:#472d22;
    --edge:max(6vw, (100vw - 1240px)/2);scroll-padding-top:82px
}
:root.light{
    color-scheme:light;--bg:#faf7f1;--fg:#242323;--soft:#57504d;--panel:#fff;
    --accent:#994013;--line:#34271733;--halo:#e79b60;--stone:#e0d6c9;--wash:#ffdec2
}
body{margin:0;background:var(--bg);color:var(--fg);font:17px/1.6 "Segoe UI",sans-serif;overflow-wrap:anywhere}
header,nav,.actions,.credits{display:flex;align-items:center;gap:clamp(14px,2.5vw,38px)}
header,.credits{justify-content:space-between}
header{position:sticky;top:0;padding:15px var(--edge);background:color-mix(in srgb,var(--bg) 94%,transparent);backdrop-filter:blur(15px);z-index:4;border-bottom:1px solid var(--line)}
nav{font-size:16px;color:var(--soft);flex-wrap:wrap}
a{color:inherit;text-decoration:none}
.brand{font:italic 700 32px Georgia,serif;letter-spacing:-3px}
a:hover,[aria-current],[role=status],.category{color:var(--accent)}
button,.cta{display:inline-flex;justify-content:center;align-items:center;min-height:44px;font:600 16px "Segoe UI",sans-serif;color:inherit;cursor:pointer;background:transparent;padding:12px 22px;border:1px solid var(--line);border-radius:30px}
[hidden],#menu{display:none!important}
.cta,button:hover,[aria-pressed=true]{background:var(--fg);color:var(--bg)}
.cta:hover{background:var(--accent);color:var(--bg)}
#theme{width:44px;padding:0;font-size:24px}
section,footer{padding:clamp(55px,7vw,104px) var(--edge);border-bottom:1px solid var(--line)}
section:not(#home,#projects,#certificates){display:grid;grid-template-columns:40% 1fr;gap:6%;align-items:start}
#home{
    min-height:calc(100svh - 76px);display:grid;grid-template-columns:1fr 1fr;align-items:center;
    background:radial-gradient(ellipse at 76% 48%,var(--wash),transparent 49%),
        linear-gradient(115deg,transparent 12%,var(--line) 12.1%,transparent 33%),
        linear-gradient(115deg,transparent 66%,var(--line) 66.1%,transparent 90%),var(--bg);
    isolation:isolate;overflow:hidden
}
.headline{z-index:1;min-width:0;overflow-wrap:anywhere}#about p{white-space:pre-line;overflow-wrap:anywhere}
h1,h2,h3,p{margin:0}
h1,h2,h3{font-weight:550;letter-spacing:-.045em;line-height:1.08}
h1{font:normal clamp(76px,10.2vw,150px)/.91 Georgia,serif;letter-spacing:-.062em}
h2{font-size:clamp(36px,4.2vw,64px)}
h3{font-size:clamp(26px,2.4vw,36px);margin:26px 0 12px}
p{color:var(--soft);max-width:60ch}
#role{font-size:clamp(22px,2.1vw,32px);margin:28px 0 36px;min-height:1.6em}
.actions{flex-wrap:wrap}
.actions a+a,article button{border:0;border-bottom:1px solid currentColor;border-radius:0;padding:4px 0;font-weight:500}
article button{background:none;color:var(--fg);margin-top:auto}
article button:hover{color:var(--accent)}
.orbit{width:min(75%,56vh);justify-self:center;aspect-ratio:1;position:relative;border-radius:50%;padding:3px;
    background:linear-gradient(132deg,var(--stone) 15%,var(--halo) 57%,#ffebbf 78%,var(--halo));
    box-shadow:14px 15px 38px -8px var(--halo),30px 36px 140px -22px var(--halo)}
.orbit::before,.orbit::after{content:"";position:absolute;border:1px solid var(--line);border-radius:50%;inset:-9%;pointer-events:none}
.orbit::after{inset:-20%;opacity:.5}
.moon{position:relative;overflow:hidden;border-radius:50%;width:100%;height:100%;background:radial-gradient(circle at 83% 85%,var(--halo),var(--stone) 33%,var(--bg) 80%)}
.moon svg,.moon img,.cover img{display:block;width:100%;height:100%;object-fit:cover;object-position:center 35%}
.moon svg{opacity:.48;mix-blend-mode:overlay}
#about p{font-size:clamp(19px,2vw,27px);line-height:1.55}
#about .cta{margin-top:24px}
.skills{display:flex;flex-wrap:wrap;gap:14px;list-style:none;margin:0;padding:0}
.skills li{
    overflow-wrap:anywhere;    display:flex;align-items:center;gap:12px;padding:12px 22px 12px 12px;
    border:1px solid var(--line);border-radius:18px;background:var(--panel);
    max-width:100%;font-weight:600
}
.skill-icon{
    display:grid;place-items:center;flex:none;width:46px;height:46px;
    border-radius:12px;background:#f8f7f3;color:#242323
}
.skill-icon img{object-fit:contain}
@media(max-width:540px){
    .skills{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .skills li{flex-direction:column;text-align:center;padding:16px 6px;gap:8px;font-size:15px}
}
@media(prefers-reduced-motion:no-preference){
    .skills li,.skill-icon{transition:transform .25s ease,border-color .25s ease}
    .skills li:is(:hover,:active){transform:translateY(-4px);border-color:var(--accent)}
    .skills li:is(:hover,:active) .skill-icon{transform:rotate(-6deg) scale(1.06)}
}
.slider-filters,.category{margin:20px 0;font-size:20px}
.card-track{
    --slots:4;--gap:clamp(14px,1.6vw,24px);
    display:flex;gap:var(--gap);overflow-x:auto;scroll-snap-type:x mandatory;
    overscroll-behavior-x:contain;margin-top:20px;padding:4px 0 12px;scrollbar-width:thin;
    scrollbar-color:var(--line) transparent
}
.card-track>article{
    --columns:min(var(--slots),var(--total,4));
    flex:0 0 calc((100% + var(--gap))/var(--columns) - var(--gap));
    min-width:0;scroll-snap-align:start;padding:12px 12px 16px;background:var(--panel);
    border:1px solid var(--line);border-radius:20px;position:relative
}
.card-track>article>.category{position:absolute;top:12px;left:12px;background:var(--bg);padding:6px 12px;font-size:13px;border-radius:0 12px 12px 0}
.card-track>article>h3{margin:20px 6px 10px;font-size:clamp(22px,1.8vw,28px)}
.card-track>article>p{margin-inline:6px;font-size:16px;line-height:1.55;color:var(--soft);display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;overflow:hidden}
.card-track>article>button{margin-inline:6px;color:var(--accent);min-height:44px}
.card-track>article>button::after{content:' ↗'}
.project-controls{display:flex;align-items:center;justify-content:flex-end;gap:8px}
.project-controls button{padding:8px 12px;min-width:44px;font-size:15px}
.project-controls button:not([data-slide=play]){font-size:21px}
.project-position{font-size:14px;font-variant-numeric:tabular-nums;color:var(--soft);margin-right:auto}
@media(max-width:1099px){.card-track{--slots:3}}
@media(max-width:849px){.card-track{--slots:2}}
@media(max-width:559px){.card-track{--slots:1}}
@media(prefers-reduced-motion:no-preference){
    .card-track>article{transition:border-color .25s}
    .card-track>article:is(:hover,:focus-within){border-color:var(--accent)}
}
article{display:flex;flex-direction:column;align-items:start}
article p{margin-bottom:20px}
.cover{width:100%;position:relative;display:grid;place-items:center;overflow:hidden;aspect-ratio:1.65;border-radius:14px;background:linear-gradient(130deg,#d9cbb7,#a49280);container-type:inline-size}
.books{display:flex;transform:rotate(-10deg);filter:drop-shadow(10px 18px 12px #241b1666)}
.books i{font:italic 6cqw Georgia;width:29cqw;height:40cqw;padding:4cqw;color:#f1e7d4;background:linear-gradient(90deg,#0004,transparent 3%,#0003 5%,transparent 7%),#304842;box-shadow:0 1cqw #dfd4c4}
.books i+i{background-color:#963f28;transform:translate(-6%,9%) rotate(18deg)}
.print{width:100%;height:100%;display:grid;place-items:center;background:radial-gradient(circle at 65% 57%,#ffe6bf 0 11%,transparent 11.3%),linear-gradient(160deg,transparent 60%,#783a31 60.3%),linear-gradient(18deg,#4c2425 31%,transparent 31.2%),linear-gradient(#c06b4d,#ffc083)}
.print span{font:italic 8cqw Georgia;color:#401c16;transform:translateY(-13cqw)}
dialog{width:min(92%,560px);padding:28px;border:1px solid var(--line);background:var(--panel);color:var(--fg);border-radius:18px}
dialog h2{font-size:38px;margin:25px 0}
dialog p+p{margin-top:12px}
dialog::backdrop{background:#0009;backdrop-filter:blur(6px)}
body:has(dialog[open]){overflow:hidden}
#drawer{margin:0 0 0 auto;height:100dvh;max-height:none;width:min(85%,330px)}
#drawer nav{flex-direction:column;align-items:start;margin-top:24px;gap:22px}
input,textarea{display:block;width:100%;font:inherit;padding:12px;background:var(--bg);border:1px solid var(--line);border-radius:8px;margin:6px 0 18px}
[role=alert]{color:#ff9999;display:block}.light [role=alert]{color:#ad2233}
footer{
    margin:clamp(10px,1.5vw,26px);padding:0 max(5%,calc((100% - 1260px)/2));
    color:var(--fg);border:1px solid var(--line);border-radius:clamp(18px,2vw,32px);
}
#home ~ section,footer{
    --grid:color-mix(in srgb,var(--fg) 4%,transparent);
    background-color:var(--panel);
    background-image:linear-gradient(var(--grid) 1px,transparent 1px),linear-gradient(90deg,var(--grid) 1px,transparent 1px),
        radial-gradient(ellipse at 15% 125%,var(--wash),transparent 68%);
    background-size:80px 44px,80px 44px,100% 100%;
    background-position:center;
}
.footer-content{display:grid;grid-template-columns:2.3fr repeat(3,minmax(0,1fr));gap:4%;padding:clamp(42px,6vw,90px) 2% 36px}
.signature{min-width:0}
.signature>a{display:inline-block;max-width:100%;font:600 clamp(28px,2.6vw,40px)/1.2 "Segoe UI",sans-serif;letter-spacing:-.045em}
.signature p{font-size:16px;max-width:31ch;margin:16px 0 22px}
.socials{display:flex;flex-wrap:wrap;gap:clamp(10px,1.2vw,16px)}
.socials>*{display:grid;place-items:center;border-radius:50%;background:var(--fg);color:var(--bg);width:44px;height:44px}
.socials svg{width:21px;height:21px}
.socials a:hover{color:var(--bg);background:var(--accent)}
footer nav{display:flex;flex-direction:column;align-items:start;justify-content:start;gap:0;color:var(--fg)}
footer h3{font:500 15px "Segoe UI",sans-serif;letter-spacing:0;margin:6px 0 12px;color:var(--accent)}
footer nav a,footer nav button,.credits a{
    display:flex;align-items:center;background:none;border:0;padding:0;min-height:40px;
    color:var(--fg);font:500 15px/1.4 "Segoe UI",sans-serif;text-align:left;max-width:100%
}
footer nav :is(h3,a,button){display:flex;align-items:center;gap:8px}
footer nav .footer-contact{color:var(--fg)}
:root:not(.light) footer .footer-contact{color:#fff}
footer nav svg{flex-shrink:0}
.footer-contact:is(:hover,:focus-visible){text-decoration:underline;text-underline-offset:4px}
footer nav a:hover,.credits a:hover,footer nav button:hover{background:none;color:var(--accent)}
.to-top{color:var(--accent);display:grid;place-items:center;margin:0 auto 12px;width:48px;height:48px}
.credits{padding:16px 2.5%;background:color-mix(in srgb,var(--bg) 72%,transparent);border:1px solid var(--line);border-bottom:0;border-radius:24px 24px 0 0;color:var(--soft);font-size:14px;flex-wrap:wrap}
@media(prefers-reduced-motion:no-preference){
    .socials>*,.to-top svg,footer nav>*{transition:transform .25s ease,color .25s ease}
    .socials>*:is(:hover,:focus-visible,:active){transform:translateY(-4px) scale(1.05)}
    .socials svg{transition:transform .28s ease}
    .socials>*:is(:hover,:focus-visible,:active) svg{transform:rotate(-8deg)}
    .to-top:is(:hover,:focus-visible) svg{transform:translateY(-5px)}
    footer nav :is(a,button):is(:hover,:focus-visible){transform:translateX(4px)}
}
@media(max-width:960px){
    .footer-content{grid-template-columns:repeat(3,minmax(0,1fr));gap:28px 16px}
    .signature{grid-column:1/-1}
    .signature p{max-width:54ch}
}
@media(max-width:580px){
    .footer-content{grid-template-columns:repeat(2,minmax(0,1fr));padding-bottom:10px}
    .footer-content nav:last-child{grid-column:1/-1;display:flex;flex-direction:row;justify-content:start;gap:0 18px}
    .footer-content nav:last-child h3{width:100%}
    .credits{gap:4px 12px;padding:16px;font-size:13px}
    footer nav a,footer nav button{min-height:44px;font-size:14px}
}
:focus-visible{outline:3px solid var(--accent);outline-offset:4px}
@media(max-width:850px){
.js header nav{display:none}.js #menu{display:inline-flex!important}#theme{margin-left:auto}
header{flex-wrap:wrap}html:not(.js) header{position:static}
section:not(#home,#projects,#certificates){grid-template-columns:minmax(0,1fr);gap:24px}

}
@media(max-width:700px){
#home{grid-template-columns:1fr;justify-items:center;padding-block:52px;gap:44px;text-align:center;background:radial-gradient(ellipse at 55% 24%,var(--wash),transparent 48%),var(--bg)}
.orbit{grid-row:1;width:min(54vw,32svh,280px)}
h1{font-size:clamp(50px,12vw,84px)}
h1 br{display:none}
#role{margin:14px 0 24px}
.actions{justify-content:center;gap:16px;font-size:15px}
.cta{padding:12px 16px;font-size:15px}


}
@media(prefers-reduced-motion:no-preference){
html{scroll-behavior:smooth}
.cover>*,button,a{transition:.3s ease}
article:hover .cover>*{scale:1.04}
}
.project-stack,.project-stack>span{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.project-stack{margin:18px 0;gap:16px}
.case-image{display:block;width:100%;height:auto;margin:16px 0;border-radius:12px}
.case-text{white-space:pre-line}
.card-track article,.card-track dialog,.slider-filters button{overflow-wrap:anywhere;max-width:100%}
.slider-filters{display:flex;flex-wrap:wrap;gap:8px}
#certificate-track>article{--columns:var(--slots)}
#certificate-track>article>h3{font-size:clamp(19px,1.5vw,23px);line-height:1.25;margin:16px 5px 8px}
#certificate-track>article>p{font-size:15px;margin-bottom:12px}
@media(prefers-reduced-motion:no-preference){
    #certificate-track>article{
        animation:certificate-in .4s ease-out backwards;
        transition:translate .25s ease,border-color .25s ease
    }
    #certificate-track>article:nth-child(2){animation-delay:60ms}
    #certificate-track>article:nth-child(3){animation-delay:120ms}
    #certificate-track>article:nth-child(n+4){animation-delay:180ms}
    #certificate-track>article:is(:hover,:focus-within){translate:0 -3px}
    #certificate-track>article:hover .certificate-cover img{scale:1}
    @keyframes certificate-in{from{opacity:0;translate:0 10px}}
}
.certificate-cover{background:linear-gradient(135deg,var(--wash),var(--bg));color:var(--accent);align-content:center;gap:10px}
.certificate-cover svg{width:54px;height:54px}
.certificate-cover img{position:absolute;inset:0;object-fit:contain;object-position:center}
#certificates>p{margin-top:20px}
</style>
