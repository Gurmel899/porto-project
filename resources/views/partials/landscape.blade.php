<svg class="scene" viewBox="0 0 900 400" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
    <defs>
        <linearGradient id="sky" x2="0" y2="1">
            <stop stop-color="#101d40"/><stop offset=".42" stop-color="#336287"/>
            <stop offset=".74" stop-color="#9ce9d3"/><stop offset="1" stop-color="#ffe4ac"/>
        </linearGradient>
        <path id="fir" d="M0 0l-8 21 4-1-9 17 6-2-10 20 14-3v10h6V52l14 3L7 35l6 2-9-17 4 1z"/>
        <pattern id="stars" width="154" height="97" patternUnits="userSpaceOnUse">
            <path stroke="#dcfffb" d="M52 22h6m-3-3v6M17 74h2m101-20h2m-50 28h1m68-73h1"/>
        </pattern>
    </defs>
    <path fill="url(#sky)" d="M0 0h900v400H0z"/>
    <path fill="url(#stars)" d="M0 0h900v160H0z"/>
    <circle cx="695" cy="142" r="90" fill="#b9fff6" opacity=".09"/>
    <circle cx="695" cy="142" r="75" fill="#b9fff6" opacity=".12"/>
    <circle cx="695" cy="142" r="60" fill="#e2fff2"/>
    <path fill="#548fa0" d="M220 340L460 165l92 64 69-44 81 41 98-96 110 72v210H220z"/>
    <path fill="#b0ded9" d="M734 195l66-65 67 44-63-23-7 19-8-12z"/>
    <path fill="#326580" d="M110 380l420-197 75 54 52 8 79 44 170-116v240H110z"/>
    <path fill="#1c425d" d="M300 200l122-12 80 46 102 27 68 52 122-60 110-14v165H300z"/>
    <path fill="#102944" d="M330 235l290 105 130-47 160-75v182H330z"/>
    <g fill="#091b32">
        @for($i=0;$i<32;$i++)
            <use href="#fir" transform="translate({{ 460+$i*15 }} {{ 315-abs(13-$i)*5-($i*17)%36 }}) scale({{ 1+($i%5)/4 }})"/>
        @endfor
        <path d="M300 330l295 6 307-52v120H300z"/>
        <use href="#fir" transform="translate(862 108) scale(4)"/>
        <use href="#fir" transform="translate(799 197) scale(2.5)"/>
    </g>
    <path fill="#061326" d="M646 321v-41h-9l43-32 45 32h-9v41z"/>
    <path fill="#ffda91" d="M662 285h10v14h-10zm14 0h10v14h-10zm22 0h7v14h-7z"/>
</svg>
