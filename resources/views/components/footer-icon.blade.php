@props(['name'])
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    @switch($name)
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
