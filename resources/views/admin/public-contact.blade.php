@extends('layouts.admin')
@section('title', 'Kontak publik')
@section('content')
    <div class="heading">
        <h1>Kontak publik</h1>
        <a href="{{ route('portfolio.index') }}#contact">Lihat di website &nearr;</a>
    </div>
    <form method="post" class="card fields project-editor" action="{{ route('admin.public-contact.update') }}">
        @csrf
        @method('PATCH')
        <fieldset>
            <legend>Teks bagian kontak</legend>
            <label>Judul<input name="heading" maxlength="100" required value="{{ old('heading', $contact['heading']) }}"></label>
            <label>Deskripsi<textarea name="intro" rows="4" maxlength="600" required>{{ old('intro', $contact['intro']) }}</textarea></label>
        </fieldset>
        <fieldset>
            <legend>Informasi yang tampil di website</legend>
            <p>Isi hanya data yang boleh dilihat semua pengunjung. Kosongkan kolom untuk menyembunyikannya.</p>
            @foreach([
                'email' => ['Email publik', 'email', 'nama@contoh.com'],
                'linkedin' => ['LinkedIn', 'url', 'https://www.linkedin.com/in/nama'],
                'github' => ['GitHub', 'url', 'https://github.com/nama'],
                'city' => ['Kota', 'text', 'Nama kota'],
                'phone' => ['Nomor HP', 'tel', '+62 812 3456 7890'],
            ] as $key => [$label, $type, $placeholder])
                <label>{{ $label }}
                    <input name="{{ $key }}" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="off"
                           value="{{ old($key, $contact[$key] ?? '') }}" @error($key) aria-invalid="true" @enderror>
                </label>
            @endforeach
        </fieldset>
        <button class="primary">Simpan kontak publik</button>
    </form>
@endsection
