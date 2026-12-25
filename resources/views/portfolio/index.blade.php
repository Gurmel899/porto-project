@extends('layouts.app')

@section('content')
<section id="home">
    <div class="headline">
        <h1>@foreach(explode(' ', $profile->name, 2) as $part)@unless($loop->first) <br>@endunless{{ $part }}@endforeach</h1>
        <p id="role">{{ $roles[0] }}</p>
        <div class="actions">
            <a class="cta" href="#projects">Lihat proyek</a>
        </div>
    </div>
    @include('partials.eclipse')
</section>
<section id="about">
    <h2>Tentang saya</h2>
    <div>
        <p>{{ $profile->bio }}</p>
        @if($hasCv)
            <div class="actions">
                <a class="cta" href="{{ route('cv.download') }}" download>Unduh CV</a>
            </div>
        @else
            <small>CV belum tersedia. <a href="#contact"><u>Hubungi saya</u></a></small>
        @endif
    </div>
</section>
@include('partials.timeline')
<section id="skills">
    <h2>Keahlian</h2>
    <ul class="skills">
        @forelse($skills as $skill)
            <li>
                <x-skill-icon :skill="$skill" />
                <span>{{ $skill->name }}</span>
            </li>
        @empty
            <li>Belum ada keahlian.</li>
        @endforelse
    </ul>
</section>
@include('partials.services')
<section id="projects">
    <h2 id="projects-title">Proyek pilihan</h2>
    @if($projects)
        <x-card-slider track="project-track" label="Proyek" :categories="$categories" heading="projects-title">
            @foreach($projects as $project)
                <x-project-card :project="$project" :number="$loop->iteration" />
            @endforeach
        </x-card-slider>
    @else
        <p>Belum ada proyek.</p>
    @endif
</section>
<section id="certificates">
    <h2 id="certificates-title">Sertifikat</h2>
    @if($certificates->isNotEmpty())
        <x-card-slider track="certificate-track" label="Sertifikat" heading="certificates-title"
                       :categories="$certificates->pluck('category')->unique()->values()->all()">
            @foreach($certificates as $certificate)
                <x-certificate-card :certificate="$certificate" />
            @endforeach
        </x-card-slider>
    @else
        <p>Belum ada sertifikat yang dipublikasikan.</p>
    @endif
</section>
<script defer src="{{ asset('project-slider.js') }}"></script>
@include('partials.testimonials')
<section id="contact">
    @include('partials.contact-info')
    <div class="contact-communication">
        <div class="contact-methods" aria-label="Pilih cara menghubungi saya">
            <a id="chat" class="contact-method method-chat" href="#chat" data-chat-open>
                <span class="contact-method-icon"><x-footer-icon name="chat" /></span>
                <span>
                    <small>CHAT WEBSITE</small>
                    <strong>Live Chat</strong>
                    <span>Tanya jawab singkat langsung melalui website.</span>
                    <b>Mulai chat &rarr;</b>
                </span>
            </a>
            <a class="contact-method method-message" href="#message-form" data-message-open aria-controls="message-panel" aria-expanded="false">
                <span class="contact-method-icon"><x-footer-icon name="mail" /></span>
                <span><small>FORMULIR KONTAK</small><strong>Kirim Pesan Langsung</strong><span>Untuk penawaran, interview, dan kebutuhan proyek yang lebih detail.</span><b>Isi formulir &darr;</b></span>
            </a>
        </div>
        <div id="message-panel" class="contact-panel" @if(!session('contact_success') && !session('contact_error') && !$errors->any()) hidden @endif>
            <div class="message-panel-heading">
                <h3><x-footer-icon name="mail" /> Kirim Pesan Langsung</h3>
                <button type="button" id="message-panel-close" aria-label="Tutup formulir pesan">&times;</button>
            </div>
            <p class="contact-panel-note">Cantumkan alamat email yang aktif agar saya dapat menghubungi Anda kembali.</p>
            <x-contact-form />
            <div class="message-panel-switch"><a href="#chat" data-chat-open><x-footer-icon name="chat" /> Beralih ke Live Chat</a></div>
        </div>
    </div>
</section>
@endsection
