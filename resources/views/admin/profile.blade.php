@extends('layouts.admin')
@section('title', 'Profil publik')
@section('content')
    <h1>Profil publik</h1>
    <p>Perubahan langsung tampil di <a href="{{ route('portfolio.index') }}"><u>halaman portofolio</u></a>.</p>
    <form class="card fields" enctype="multipart/form-data" action="{{ route('admin.profile.update') }}" method="post">
        @csrf
        @method('PATCH')
        <label>Nama yang ditampilkan
            <input name="name" required maxlength="80" value="{{ old('name', $profile->name) }}">
        </label>
        <label>Profesi (satu per baris, maksimal 10)
            <textarea required name="roles" rows="4">{{ implode("\n", array_filter((array) old('roles', $profile->roles), 'is_string')) }}</textarea>
        </label>
        <label>Tentang saya
            <textarea required name="bio" maxlength="2000" rows="6">{{ old('bio', $profile->bio) }}</textarea>
        </label>
        @if($portrait = $profile->portraitUrl())
            <div class="current-photo">
                <img class="portrait" src="{{ $portrait }}" alt="Foto profil saat ini">
                <button type="button" id="edit-photo" hidden>Potong foto saat ini</button>
            </div>
        @endif
        <label>Foto dalam gerhana (JPG, PNG, WebP)
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </label>
        <div id="photo-error" role="alert" hidden></div>
        <section id="crop" aria-label="Potong foto" hidden>
            <canvas width="900" height="900" tabindex="0" aria-label="Posisi foto" aria-describedby="crop-help"></canvas>
            <p id="crop-help">Geser foto atau gunakan tombol panah. Area lingkaran akan tampil di gerhana.</p>
            <label>Perbesaran <output for="zoom"></output>
                <input id="zoom" type="range" min="100" max="400" value="100">
            </label>
            <div class="crop-actions">
                <button type="button" id="reset-photo">Atur ulang</button>
                <button type="button" id="cancel-photo">Batal potong</button>
            </div>
        </section>
        <label>CV publik (PDF)
            <input type="file" name="cv" accept="application/pdf">
        </label>
        <div>
            <label>Tautan Live Chat untuk CV
                <input readonly id="cv-link" value="{{ rtrim(route('portfolio.index'), '/') }}/#chat">
            </label>
            <button type="button" id="copy-chat">Salin tautan</button>
            <span id="copy-result" role="status"></span>
            <p>Tempel tautan ini di dokumen CV sebelum mengekspor PDF. Gunakan domain publik saat membagikan CV.</p>
            @if(in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]']))
                <strong>Alamat lokal ini hanya untuk pengujian di perangkat Anda.</strong>
            @endif
        </div>
        @if($profile->cvFile())
            <a href="{{ route('cv.show') }}" target="_blank" rel="noopener"><u>Lihat CV saat ini</u></a>
        @endif
        <small>Maksimal 2 MB per file. Kosongkan unggahan untuk mempertahankan file saat ini.</small>
        <button class="primary">Simpan profil</button>
    </form>
    <script defer src="{{ asset('profile-crop.js') }}"></script>
@endsection
