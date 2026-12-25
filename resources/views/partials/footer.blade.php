<footer id="footer">
    <div class="footer-content">
        <div class="signature">
            <a href="#home">{{ $footer['name'] }}</a>
            <p>{{ $footer['description'] }}</p>
            <div class="socials">
                @foreach($footer['socials'] as $social)
                    @continue(empty($social['url']) || !($social['visible'] ?? true))
                    <a data-event="social" data-target="{{ $social['label'] }}" href="{{ $social['url'] }}"
                       aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}" target="_blank" rel="noopener noreferrer">
                        <x-social-icon :social="$social" />
                    </a>
                @endforeach
            </div>
        </div>
        <nav aria-label="Profil dan keahlian">
            <h3><x-footer-icon name="profile" /> Profil</h3>
            <a href="#about"><x-footer-icon name="about" /> Tentang saya</a>
            @if($timeline->isNotEmpty())
                <a href="#timeline"><x-footer-icon name="education" /> Perjalanan</a>
            @endif
            <a href="#skills"><x-footer-icon name="skills" /> Keahlian</a>
            <a href="#certificates"><x-footer-icon name="certificate" /> Sertifikat</a>
        </nav>
        <nav aria-label="Karya">
            <h3><x-footer-icon name="portfolio" /> Portofolio</h3>
            @if($services->isNotEmpty())
                <a href="#services"><x-footer-icon name="settings" /> Layanan</a>
            @endif
            <a href="#projects"><x-footer-icon name="grid" /> Semua proyek</a>
            @foreach(array_slice($projects, 0, 3) as $project)
                <button hidden data-open="project-{{ $loop->iteration }}"><x-footer-icon name="folder" /> {{ $project['title'] }}</button>
            @endforeach
        </nav>
        <nav aria-label="Komunikasi">
            <h3>Kontak</h3>
            <a class="footer-contact" href="#message-form" data-message-open aria-controls="message-panel" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="3"/>
                    <path d="m3 6 9 7 9-7"/>
                </svg>
                Kirim pesan
            </a>
            <a href="#chat" data-chat-open><x-footer-icon name="chat" /> Live Chat</a>
            @if($hasCv && $footer['show_cv'])
                <a href="{{ route('cv.download') }}" download>Unduh CV</a>
            @endif
        </nav>
    </div>
    <a class="to-top" href="#home" aria-label="Kembali ke atas">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m4 16 8-8 8 8"/></svg>
    </a>
    <div class="credits">
        <span>&copy; {{ date('Y') }} {{ $footer['name'] }}. {{ $footer['copyright'] }}</span>
        <a href="#home">Beranda</a>
    </div>
</footer>
