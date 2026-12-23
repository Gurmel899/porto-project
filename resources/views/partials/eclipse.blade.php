<div class="orbit">
    <div class="moon">
        @if($portraitUrl)
            <img src="{{ $portraitUrl }}" alt="{{ $profile->name }}" fetchpriority="high">
        @else
            <svg viewBox="0 0 400 400" aria-hidden="true">
                <filter id="stone">
                    <feTurbulence type="fractalNoise" baseFrequency=".022" numOctaves="7" seed="42"/>
                    <feColorMatrix type="saturate" values="0"/>
                </filter>
                <rect width="400" height="400" filter="url(#stone)"/>
            </svg>
        @endif
    </div>
</div>
