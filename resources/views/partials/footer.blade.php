<footer id="footer">
    <div class="footer-content">
        <div class="signature">
            <a href="#home">{{ $footer['name'] }}</a>
            <p>{{ $footer['description'] }}</p>
            <div class="socials">
                @foreach($footer['socials'] as $social)
                    @continue(!($social['visible'] ?? true))
                    @php
                        $label = $social['label'];
                        $url = $social['url'] ?? null;
                    @endphp
                    @if($url)
                        <a href="{{ $url }}" aria-label="{{ $label }}">
                    @else
                        <span role="img" aria-label="{{ $label }} belum tersedia" title="{{ $label }} - Belum tersedia">
                    @endif
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
                            @switch($social['icon'] ?? $label)
                                @case('LinkedIn')
                                    <circle cx="4" cy="4" r="2.2"/>
                                    <path d="M2 8h4v14H2zm7 0h4v2c3-4 9-3 9 3v9h-4v-8c0-4-5-4-5 0v8H9z"/>
                                    @break
                                @case('GitHub')
                                    <path d="M12 1a11 11 0 0 0-3.5 21.43c.55.1.75-.24.75-.53v-2.1c-3.05.66-3.7-1.3-3.7-1.3-.5-1.27-1.22-1.6-1.22-1.6-1-.68.08-.67.08-.67 1.1.08 1.68 1.13 1.68 1.13.98 1.68 2.58 1.2 3.2.92.1-.71.38-1.2.7-1.47-2.44-.28-5-1.22-5-5.44 0-1.2.43-2.19 1.13-2.96-.11-.28-.49-1.4.11-2.92 0 0 .93-.3 3.03 1.13a10.6 10.6 0 0 1 5.5 0c2.1-1.43 3.02-1.13 3.02-1.13.6 1.52.22 2.64.11 2.92.7.77 1.13 1.76 1.13 2.96 0 4.23-2.57 5.16-5.02 5.43.4.34.75 1.01.75 2.04v3.06c0 .3.2.64.76.53A11 11 0 0 0 12 1Z"/>
                                    @break
                                @case('Instagram')
                                    <g stroke="currentColor" fill="none" stroke-width="2.2">
                                        <rect x="2" y="2" width="20" height="20" rx="6"/>
                                        <circle cx="12" cy="12" r="4.6"/>
                                    </g>
                                    <circle cx="18" cy="6" r="1.3"/>
                                    @break
                                @default
                                    <path d="M5 3h16v16h-3V8L5 21l-2-2L16 6H5z"/>
                            @endswitch
                        </svg>
                    @if($url)</a>@else</span>@endif
                @endforeach
            </div>
        </div>
        <nav aria-label="Profil dan keahlian">
            <h3><x-footer-icon name="profile" /> Profil</h3>
            <a href="#about"><x-footer-icon name="about" /> Tentang saya</a>
            <a href="#skills"><x-footer-icon name="skills" /> Keahlian</a>
            <a href="#certificates"><x-footer-icon name="certificate" /> Sertifikat</a>
        </nav>
        <nav aria-label="Karya">
            <h3><x-footer-icon name="portfolio" /> Portofolio</h3>
            <a href="#projects"><x-footer-icon name="grid" /> Semua proyek</a>
            @foreach(array_slice($projects, 0, 3) as $project)
                <button hidden data-open="project-{{ $loop->iteration }}"><x-footer-icon name="folder" /> {{ $project['title'] }}</button>
            @endforeach
        </nav>
        <nav aria-label="Komunikasi">
            <h3>Kontak</h3>
            <a class="footer-contact" href="#contact">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="3"/>
                    <path d="m3 6 9 7 9-7"/>
                </svg>
                Hubungi saya
            </a>
            @if(is_file(public_path('cv.pdf')))
                <a href="{{ asset('cv.pdf') }}" download>Unduh CV</a>
            @endif
        </nav>
    </div>
    <a class="to-top" href="#home" aria-label="Kembali ke atas">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m4 16 8-8 8 8"/></svg>
    </a>
    <div class="credits">
        <span>&copy; {{ date('Y') }} {{ $footer['name'] }}. Hak cipta dilindungi.</span>
        <a href="#home">Beranda</a>
    </div>
</footer>
