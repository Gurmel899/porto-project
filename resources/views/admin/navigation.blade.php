@php
    $dashboard = route('admin.dashboard');
    $groups = [
        ['Ringkasan', 'grid', 'admin.dashboard', [
            ['Ikhtisar', 'grid', $dashboard],
            ['Tren kunjungan', 'trend', $dashboard.'#traffic'],
            ['Aktivitas', 'pulse', $dashboard.'#activity'],
            ['Pesan terbaru', 'mail', $dashboard.'#messages'],
        ]],
        ['Portofolio', 'portfolio', 'admin.profile', [
            ['Profil publik', 'profile', route('admin.profile')],
            ['Pengalaman Kerja', 'portfolio', route('admin.timeline.index', 'work'), 'work'],
            ['Pendidikan', 'education', route('admin.timeline.index', 'education'), 'education'],
            ['Keahlian', 'skills', route('admin.skills')],
            ['Layanan Profesional', 'settings', route('admin.services.index')],
            ['Proyek', 'portfolio', route('admin.projects.index')],
            ['Sertifikat', 'certificate', route('admin.certificates.index')],
            ['Testimoni Klien', 'chat', route('admin.testimonials.index')],
            ['Kontak publik', 'mail', route('admin.public-contact')],
            ['Footer', 'grid', route('admin.footer')],
        ]],
        ['Komunikasi', 'chat', 'admin.inbox', [
            ['Live Chat', 'chat', route('admin.inbox')],
            ['Pesan kontak', 'mail', route('admin.contacts')],
        ]],
        ['Pengaturan', 'settings', 'admin.account', [
            ['SEO & Website', 'settings', route('admin.seo')],
            ['Akun admin', 'profile', route('admin.account')],
            ['Keamanan & aktivitas', 'settings', route('admin.security')],
            ['Monitoring sistem', 'pulse', route('admin.monitoring')],
            ['Backup & pemulihan', 'portfolio', route('admin.backups.index')],
        ]],
    ];
@endphp
<nav aria-label="Menu admin">
    @foreach($groups as [$title, $icon, $route, $links])
        <details @if(request()->routeIs($route) || ($route === 'admin.account' && request()->routeIs('admin.seo','admin.security*','admin.monitoring','admin.backups.*')) || ($route === 'admin.profile' && request()->routeIs('admin.timeline.*','admin.services.*','admin.testimonials.*','admin.skills*','admin.projects.*','admin.certificates.*','admin.public-contact','admin.footer')) || ($route === 'admin.inbox' && request()->routeIs('admin.contact*','admin.chat','admin.inbox.visitors'))) open @endif>
            <summary><x-footer-icon :name="$icon" />{{ $title }}</summary>
            @foreach($links as $link)
                <a href="{{ $link[2] }}"
                   @if(url()->current() === $link[2] || ($link[2] === route('admin.testimonials.index') && request()->routeIs('admin.testimonials.*')) || ($link[2] === route('admin.services.index') && request()->routeIs('admin.services.*')) || (isset($link[3]) && request()->route('kind') === $link[3]) || ($link[1] === 'certificate' && request()->routeIs('admin.certificates.*')) || ($link[2] === route('admin.projects.index') && request()->routeIs('admin.projects.*')) || ($link[1] === 'skills' && request()->routeIs('admin.skills*')) || ($link[2] === route('admin.inbox') && request()->routeIs('admin.inbox','admin.chat','admin.inbox.visitors')) || ($link[2] === route('admin.contacts') && request()->routeIs('admin.contact*'))) aria-current="page" @endif>
                    <x-footer-icon :name="$link[1]" />{{ $link[0] }}
                    @if($link[2] === route('admin.inbox'))<b id="unread" data-url="{{ route('admin.unread') }}"  aria-live="polite"></b>@endif
                    @if($link[2] === route('admin.contacts'))<b id="contact-count"></b>@endif
                </a>
            @endforeach
        </details>
    @endforeach
    <a href="{{ route('portfolio.index') }}" target="_blank" rel="noopener">Lihat website &nearr;</a>
</nav>
<a hidden id="chat-alert" href="{{ route('admin.inbox') }}" role="status">Pesan baru &middot; Buka Live Chat</a>
<a hidden id="contact-alert" href="{{ route('admin.contacts') }}" role="status"></a>
