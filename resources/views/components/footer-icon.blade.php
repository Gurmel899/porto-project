@props(['name'])
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    @switch($name)
        @case('send')
            <path d="M21 3 3 10l8 3 3 8 7-18ZM11 13 21 3"/>
            @break
        @case('tag')
            <path d="M3 3h9l10 10-9 9L3 12z"/><circle cx="8" cy="8" r="1"/>
            @break
        @case('copy')
            <rect x="8" y="8" width="13" height="13" rx="2"/><path d="M15 5V3H3v12h2"/>
            @break
        @case('phone')
            <path d="M6 3H4a2 2 0 0 0-2 2c1 9 8 16 17 17a2 2 0 0 0 2-2v-3l-5-2-2 2a16 16 0 0 1-7-7l2-2-2-5Z"/>
            @break
        @case('pin')
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
            @break
        @case('mail')
            <path d="M3 5h18v14H3zM3 6l9 7 9-7"/>
            @break
        @case('settings')
            <path d="M4 7h4m4 0h8M4 17h8m4 0h4M8 5h4v4H8zM12 15h4v4h-4z"/>
            @break
        @case('chat')
            <path d="M3 4h18v13H9l-6 4zM7 9h10M7 13h6"/>
            @break
        @case('pulse')
            <path d="M2 12h5l3-9 4 18 3-9h5"/>
            @break
        @case('trend')
            <path d="M3 3v18h18M6 15l5-6 4 3 6-8m-6 0h6v6"/>
            @break
        @case('profile')
            <circle cx="12" cy="7" r="4"/>
            <path d="M4 21v-2a8 6 0 0 1 16 0v2"/>
            @break
        @case('about')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v6m0-10v.5"/>
            @break
        @case('skills')
            <path d="m7 7-5 5 5 5m10-10 5 5-5 5M14 4l-4 16"/>
            @break
        @case('certificate')
            <circle cx="12" cy="9" r="6"/>
            <path d="m8 14-1 8 5-3 5 3-1-8"/>
            @break
        @case('education')
            <path d="M2 9l10-5 10 5-10 5L2 9zm4 2v6q6 5 12 0v-6m4-2v7"/>
            @break
        @case('portfolio')
            <rect x="2" y="7" width="20" height="14" rx="3"/>
            <path d="M8 7V4h8v3M2 13h20m-10-1v3"/>
            @break
        @case('grid')
            <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
            @break
        @default
            <path d="M3 7V5a2 2 0 0 1 2-2h5l3 4h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7h10"/>
    @endswitch
</svg>
