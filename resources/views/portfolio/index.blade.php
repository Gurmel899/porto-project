@extends('layouts.app')

@section('content')
<section id="home">
    <div class="headline">
        <h1>@foreach(explode(' ', $profile->name, 2) as $part)@unless($loop->first) <br>@endunless{{ $part }}@endforeach</h1>
        <p id="role">{{ $roles[0] }}</p>
        <div class="actions">
            <a class="cta" href="#projects">Lihat proyek</a>
            <a href="#contact">Hubungi saya</a>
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
    <div class="contact-panel">
        <h3><x-footer-icon name="chat" /> Kirim Pesan Langsung</h3>
        <x-contact-form />
    </div>
</section>
@endsection
