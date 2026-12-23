@extends('layouts.admin')
@section('title', 'Footer dan media sosial')
@section('content')
    <div class="heading">
        <h1>Footer dan media sosial</h1>
        <a href="{{ route('portfolio.index') }}#footer" target="_blank" rel="noopener">Lihat di website &nearr;</a>
    </div>
    <form method="post" action="{{ route('admin.footer.update') }}" class="card fields project-editor">
        @csrf
        @method('PATCH')
        <fieldset>
            <legend>Identitas footer</legend>
            <label>Nama tampilan
                <input name="name" maxlength="80" placeholder="{{ $profile->name }}" value="{{ old('name', $profile->footer['name'] ?? '') }}">
            </label>
            <span>Kosongkan nama agar mengikuti Profil publik.</span>
            <label>Deskripsi
                <textarea required name="description" rows="3" maxlength="500">{{ old('description', $footer['description']) }}</textarea>
            </label>
            <label>Teks setelah tahun dan nama
                <input required name="copyright" maxlength="160" value="{{ old('copyright', $footer['copyright']) }}">
            </label>
            <input type="hidden" name="show_cv" value="0">
            <label class="choice"><input type="checkbox" name="show_cv" value="1" @checked(old('show_cv', $footer['show_cv']))>Tampilkan tautan CV di footer jika tersedia</label>
        </fieldset>
        <h2>Media sosial</h2>
        <p>Gunakan URL HTTPS. Akun tanpa tautan atau yang dinonaktifkan tidak tampil. Nomor urut terkecil tampil lebih dulu.</p>
        <div id="footer-accounts">
            @foreach((array) old('socials', $footer['socials']) as $index => $social)
                @include('admin.social-row', ['index' => $loop->index, 'social' => (array) $social])
            @endforeach
        </div>
        <template id="social-template">
            @include('admin.social-row', ['index' => 0, 'social' => ['icon' => 'Tautan']])
        </template>
        <button type="button" id="add-social" hidden>+ Tambah media sosial</button>
        <button class="primary">Simpan footer</button>
    </form>
    <script src="{{ asset('footer-editor.js') }}" defer></script>
@endsection
