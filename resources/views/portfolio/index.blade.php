@extends('layouts.app')

@section('content')
<section id="home">
    <div class="headline">
        <h1>Gurmel <br>Singh</h1>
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
        <p>Saya membangun aplikasi web dengan Laravel. Saya senang mengerjakan kedua sisinya, dari merancang struktur data hingga merapikan pengalaman orang yang memakainya.</p>
        @if($hasCv)
            <div class="actions">
                <a class="cta" href="{{ route('cv.show') }}" target="_blank" rel="noopener">Lihat CV</a>
                <a href="{{ route('cv.download') }}" download>Unduh CV</a>
            </div>
        @else
            <small>CV belum tersedia. <a href="#contact"><u>Hubungi saya</u></a></small>
        @endif
    </div>
</section>
<section id="skills">
    <h2>Keahlian</h2>
    <ul class="skills">
        @forelse($skills as $skill)
            <li>
                <span class="skill-icon" aria-hidden="true">
                    @if(!empty($skill['icon']) && is_file(public_path('icons/skills/'.$skill['icon'])))
                        <img src="{{ asset('icons/skills/'.$skill['icon']) }}" width="32" height="32" alt="">
                    @else
                        {{ mb_substr($skill['name'], 0, 1) }}
                    @endif
                </span>
                <span>{{ $skill['name'] }}</span>
            </li>
        @empty
            <li>Belum ada keahlian.</li>
        @endforelse
    </ul>
</section>
<section id="projects">
    <h2>Proyek pilihan</h2>
    @if($projects)
        @if(count($categories) > 1)
            <div id="filters" hidden>
                @foreach(['Semua', ...$categories] as $category)
                    <button data-filter="{{ $loop->first ? '' : $category }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
                @endforeach
            </div>
            <p id="count" aria-live="polite"></p>
        @else
            <p class="category">{{ reset($categories) }}</p>
        @endif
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
    <h2>Sertifikat</h2>
    <div>
        @forelse($certificates as $certificate)
            <a href="{{ $certificate['url'] }}">{{ $certificate['title'] }}</a>
        @empty
            <p>Belum ada sertifikat yang dipublikasikan.</p>
        @endforelse
    </div>
</section>
<section id="contact">
    <h2>Mari bekerja sama</h2>
    <div><x-contact-form /></div>
</section>
@endsection
