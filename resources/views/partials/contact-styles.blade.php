<style>
#home ~ #contact{
    --glass:color-mix(in srgb,var(--panel) 80%,transparent);
    --tint:color-mix(in srgb,var(--fg) 6%,transparent);
    grid-template-columns:minmax(0,1fr) minmax(0,1.04fr);gap:clamp(32px,6vw,96px);
    align-items:center;background-color:var(--bg);
    background-image:linear-gradient(var(--grid) 1px,transparent 1px),linear-gradient(90deg,var(--grid) 1px,transparent 1px),
        radial-gradient(ellipse at 92% 12%,var(--wash),transparent 42%),radial-gradient(ellipse at 6% 98%,var(--wash),transparent 38%);
    background-size:64px 64px,64px 64px,100% 100%,100% 100%
}
.contact-badge,.contact-link,.contact-panel h3,#message-form button,#copy-email{display:flex;align-items:center;gap:10px}
.contact-badge{
    width:fit-content;border-radius:30px;font-size:14px;padding:6px 15px;
    border:1px solid color-mix(in srgb,#37bd7c 40%,var(--line));
    background:linear-gradient(105deg,#1fbc6d22,#ff93231a)
}
.contact-badge::before{content:'';width:9px;height:9px;border-radius:50%;background:#36c982;box-shadow:0 0 12px #36c98280}
.contact-info h2{
    font-size:clamp(36px,4vw,62px);margin:25px 0 18px;line-height:1.12;
    background:linear-gradient(110deg,var(--fg) 20%,var(--accent) 110%);background-clip:text;color:transparent
}
.contact-info>p{white-space:pre-line;max-width:46ch;color:var(--soft);font-size:clamp(16px,1.35vw,19px)}
.contact-links:empty{display:none}
.contact-links{display:grid;gap:13px;margin-top:32px;max-width:410px;grid-template-columns:minmax(0,1fr)}
.contact-link,.contact-panel{
    background:linear-gradient(115deg,var(--tint),transparent 65%),var(--glass);
    border:1px solid var(--line);box-shadow:inset 0 1px 0 var(--tint),0 10px 28px #0001;
    backdrop-filter:blur(14px)
}
#contact .contact-link{
    width:100%;justify-content:flex-start;padding:13px 15px;gap:14px;
    border-radius:14px;text-align:left;font:600 16px/1.45 "Segoe UI",sans-serif;color:var(--fg)
}
.contact-link small{display:block;font-size:14px;font-weight:400;color:var(--soft)}
.contact-link>span,.contact-link>a{min-width:0}
.contact-icon{display:grid;place-items:center;flex:none;width:42px;height:42px;border-radius:10px;background:var(--tint);border:1px solid var(--line)}
.contact-icon svg{width:21px;height:21px}
#copy-email{margin-left:auto;background:var(--tint);gap:5px;padding:8px 10px;font-size:14px;border-radius:9px}
#copy-email:hover{color:var(--accent)}
.contact-panel{border-radius:22px;padding:clamp(18px,2.25vw,34px);box-shadow:0 16px 50px #0002,0 0 28px #ff731414}
.contact-communication{display:grid;gap:18px;min-width:0}
.contact-methods{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.contact-method{display:grid;grid-template-columns:auto minmax(0,1fr);align-items:start;gap:11px;min-width:0;padding:15px;border:1px solid var(--line);border-radius:16px;background:var(--glass);color:var(--fg)}
.contact-method:hover,.contact-method:focus-visible{border-color:var(--accent);color:var(--fg)}
.contact-method>span:last-child{display:grid;gap:6px}
.contact-method small{font-size:10px;letter-spacing:.08em;font-weight:650;color:var(--soft)}
.contact-method strong{font-size:17px;line-height:1.2;color:var(--fg)}
.contact-method>span:last-child>span{font-size:13px;line-height:1.45;color:var(--soft)}
.contact-method b{font-size:13px;line-height:1.4;color:var(--accent)}
.contact-method-icon{display:grid;place-items:center;border-radius:10px;width:36px;height:36px;background:var(--tint);border:1px solid var(--line)}
.contact-method-icon svg{width:20px;height:20px}
.method-chat .contact-method-icon{background:color-mix(in srgb,#37bd7c 13%,var(--panel));color:#36c982}
:root.light .method-chat .contact-method-icon{color:#13764b}
.method-message .contact-method-icon{background:color-mix(in srgb,var(--accent) 14%,var(--panel));color:var(--accent)}
.contact-panel-note{font-size:15px;line-height:1.5;margin:0 0 10px}
 #message-form,#message-panel{scroll-margin-top:100px}
.message-panel-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.message-panel-heading h3{flex:1;min-width:0}
#message-panel-close{width:40px;min-width:40px;min-height:40px;padding:0;font-size:22px}
.message-panel-switch{margin-top:18px;text-align:center}
.message-panel-switch a{display:inline-flex;align-items:center;gap:6px;color:var(--accent);font-size:14px}
.contact-method[aria-expanded=true]{border-color:var(--accent);box-shadow:0 0 12px color-mix(in srgb,var(--accent) 18%,transparent)}
@media(max-width:540px){.contact-methods{grid-template-columns:minmax(0,1fr)}.contact-method{padding:14px}}
.contact-panel h3{font-size:clamp(21px,1.65vw,26px);margin:0 0 12px;letter-spacing:-.025em;padding-bottom:14px;border-bottom:1px solid var(--line)}
.contact-panel h3 svg{color:var(--accent);width:23px;height:23px}
#message-form label{display:block;margin:17px 0 6px;font-size:15px;font-weight:500}
.contact-field{position:relative}
.contact-field svg{position:absolute;left:14px;top:15px;color:var(--soft);pointer-events:none}
.contact-field :is(input,textarea){
    font:16px/1.5 "Segoe UI",sans-serif;color:var(--fg);padding:11px 12px 11px 42px;
    background:var(--tint);margin:0;border-radius:10px
}
.contact-field textarea{resize:vertical;min-height:120px}
.contact-field ::placeholder{color:var(--soft);opacity:.8}
.contact-field :is(input,textarea):focus{outline:1px solid var(--accent);box-shadow:0 0 14px #ff821f35}
.contact-field:focus-within svg{color:var(--accent)}
#message-form .cta{
    width:100%;min-height:48px;margin-top:24px;border-radius:10px;background:linear-gradient(105deg,#ff6936,#ff9d16);
    color:#241408;box-shadow:0 4px 20px #ff761930
}
#message-form .cta:disabled{opacity:.65;cursor:wait}
@media(max-width:850px){
    #home ~ #contact{grid-template-columns:minmax(0,1fr);gap:32px}
    .contact-links{max-width:none}
    .contact-info>p{max-width:none}
}
@media(max-width:440px){
    #contact .contact-link{flex-wrap:wrap;gap:9px;padding:11px}
    #copy-email{min-height:40px}
}
@media(prefers-reduced-motion:no-preference){
    #contact .contact-link,#message-form .cta,.contact-field :is(input,textarea){transition:transform .2s,border-color .2s,box-shadow .2s}
    #contact :is(a,button).contact-link:is(:hover,:focus-visible),#message-form .cta:hover{transform:translateY(-2px);border-color:var(--accent)}
    #message-form .cta:hover{box-shadow:0 6px 24px #ff761955}
}
@media(forced-colors:active){.contact-info h2{color:CanvasText}}
</style>
