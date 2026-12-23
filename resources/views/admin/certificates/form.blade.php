@extends('layouts.admin')
@section('title', $certificate->exists ? 'Edit sertifikat' : 'Tambah sertifikat')
@section('content')
    <div class="heading">
        <h1>@yield('title')</h1>
        <a href="{{ route('admin.certificates.index') }}">Semua sertifikat</a>
    </div>
    <form class="card fields project-editor" enctype="multipart/form-data" method="post"
          action="{{ $certificate->exists ? route('admin.certificates.update', $certificate) : route('admin.certificates.store') }}">
        @csrf
        @if($certificate->exists)
            @method('PATCH')
        @endif
        <fieldset>
            <legend>Informasi sertifikat</legend>
            <label>Nama sertifikat<input required maxlength="150" name="title" value="{{ old('title', $certificate->title) }}"></label>
            <label>Penerbit<input required maxlength="150" name="issuer" value="{{ old('issuer', $certificate->issuer) }}"></label>
            <label>Kategori<input required maxlength="50" list="categories" name="category" value="{{ old('category', $certificate->category) }}"></label>
            <datalist id="categories">
                @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
            </datalist>
            <label>Tanggal terbit<input required type="date" name="issued_on" value="{{ old('issued_on', $certificate->issued_on?->toDateString()) }}"></label>
            <label>Kedaluwarsa (opsional)<input type="date" name="expires_on" value="{{ old('expires_on', $certificate->expires_on?->toDateString()) }}"></label>
        </fieldset>
        <fieldset>
            <legend>Dokumen dan verifikasi</legend>
            <label>ID kredensial (opsional)<input maxlength="150" name="credential" value="{{ old('credential', $certificate->credential) }}"></label>
            <label>Tautan verifikasi (opsional)<input type="url" name="verification_url" placeholder="https://" maxlength="1000" value="{{ old('verification_url', $certificate->verification_url) }}"></label>
            @if($certificate->exists)
                <a href="{{ route('certificates.download', $certificate) }}"><u>Unduh berkas saat ini</u></a>
            @endif
            <label>Berkas PDF, JPG, PNG atau WebP hingga 2 MB
                <input name="document" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" @required(!$certificate->exists)>
            </label>
            @if($certificate->exists)<span>Kosongkan untuk mempertahankan berkas lama.</span>@endif
        </fieldset>
        <label>Urutan<input required type="number" min="0" max="99999" name="position" value="{{ old('position', $certificate->position ?? 10) }}"></label>
        <input type="hidden" name="published" value="0">
        <label class="choice"><input type="checkbox" name="published" value="1" @checked(old('published', $certificate->published))>Publikasikan sertifikat</label>
        <span>Jika dipublikasikan, pengunjung dapat melihat ID kredensial dan mengunduh berkas. Kosongkan pilihan untuk menyimpan draf.</span>
        <button class="primary">Simpan sertifikat</button>
    </form>
@endsection
