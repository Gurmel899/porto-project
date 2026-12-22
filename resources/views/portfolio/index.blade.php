@extends('layouts.app')

@section('content')
<section id="home">
    <small>PORTOFOLIO / {{ date('Y') }}</small>
    <h1>Full-stack<br><em>Developer.</em></h1>
    <a class="cta" href="#projects">Lihat proyek &darr;</a>
    <a href="#contact">Hubungi saya &nearr;</a>
</section>
<section id="about">
    <small>01 / PROFIL</small>
    <h2>Tentang saya</h2>
    <p>Saya membangun aplikasi web dengan Laravel, dari rancangan basis data hingga antarmuka yang nyaman digunakan.</p>
</section>
<section id="skills">
    <small>02 / KEAHLIAN</small>
    <h2>Teknologi</h2>
    @foreach($skills as $skill)<span class="tag">{{ $skill }}</span>@endforeach
</section>
<section id="projects">
    <small>03 / PROYEK</small>
    <h2>Proyek pilihan</h2>
    @if($projects)
        <div id="filters" hidden>
            @foreach(['Semua', ...$categories] as $category)
                <button data-filter="{{ $loop->first ? '' : $category }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
            @endforeach
        </div>
        <p id="count" aria-live="polite"></p>
        <div class="grid">
            @foreach($projects as $project)
                <x-project-card :project="$project" :number="$loop->iteration" />
            @endforeach
        </div>
    @else
        <p>Belum ada proyek.</p>
    @endif
</section>
<section id="certificates">
    <small>04 / SERTIFIKAT</small>
    <h2>Sertifikat</h2>
    @forelse($certificates as $certificate)
        <a href="{{ $certificate['url'] }}">{{ $certificate['title'] }}</a>
    @empty
        <p>Belum ada sertifikat yang dipublikasikan.</p>
    @endforelse
</section>
<section id="contact">
    <small>05 / KONTAK</small>
    <h2>Mari bekerja sama.</h2>
    <x-contact-form />
</section>
@endsection
