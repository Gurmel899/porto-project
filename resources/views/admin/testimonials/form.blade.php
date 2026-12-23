@extends('layouts.admin')
@section('title', $testimonial->exists ? 'Edit testimoni' : 'Tambah testimoni')
@section('content')
    <div class="heading">
        <h1>@yield('title')</h1>
        <a href="{{ route('admin.testimonials.index') }}">&larr; Semua testimoni</a>
    </div>
    <form class="card fields project-editor" method="post" enctype="multipart/form-data" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}">
        @csrf
        @if($testimonial->exists)
            @method('PATCH')
        @endif
        <fieldset>
            <legend>Identitas klien</legend>
            <label>Nama klien<input required name="name" maxlength="100" value="{{ old('name', $testimonial->name) }}"></label>
            <label>Perusahaan (opsional)<input name="company" maxlength="120" value="{{ old('company', $testimonial->company) }}"></label>
            <label>Foto (JPG, PNG atau WebP, maks. 2 MB dan 4096 × 4096)
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            </label>
            <small>{{ $testimonial->photo_path ? 'Kosongkan untuk mempertahankan foto saat ini.' : 'Jika tanpa foto, inisial nama akan ditampilkan.' }}</small>
            <label>Rating (1–5)<input required name="rating" type="number" min="1" max="5" value="{{ old('rating', $testimonial->rating) }}"></label>
            <label>Ulasan<textarea required name="review" maxlength="500" rows="5">{{ old('review', $testimonial->review) }}</textarea></label>
            <small>Pastikan klien mengizinkan publikasi identitas, foto, dan ulasannya.</small>
        </fieldset>
        <fieldset>
            <legend>Publikasi</legend>
            <label>Urutan<input type="number" name="position" required min="0" max="9999" value="{{ old('position', $testimonial->position ?? 10) }}"></label>
            @foreach(['featured' => 'Jadikan unggulan', 'published' => 'Tampilkan di website'] as $key => $label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="choice"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $testimonial->$key))>{{ $label }}</label>
            @endforeach
            <span>Kosongkan pilihan tampil untuk menyimpan sebagai draf.</span>
        </fieldset>
        <button class="primary">Simpan testimoni</button>
    </form>
@endsection
