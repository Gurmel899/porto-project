@extends('layouts.admin')
@section('title', $service->exists ? 'Edit layanan' : 'Tambah layanan')
@section('content')
    <div class="heading">
        <h1>@yield('title')</h1>
        <a href="{{ route('admin.services.index') }}">&larr; Semua layanan</a>
    </div>
    <form class="card fields project-editor" method="post" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}">
        @csrf
        @if($service->exists)
            @method('PATCH')
        @endif
        <fieldset>
            <legend>Informasi layanan</legend>
            <label>Nama layanan
                <input name="title" required maxlength="100" value="{{ old('title', $service->title) }}" placeholder="Pengembangan aplikasi web">
            </label>
            <div class="choices">
                @foreach($icons as $key => $label)
                    <label class="choice">
                        <input type="radio" name="icon" required value="{{ $key }}" @checked(old('icon', $service->icon ?? 'skills') === $key)>
                        <x-footer-icon :name="$key" /> {{ $label }}
                    </label>
                @endforeach
            </div>
            <label>Deskripsi
                <textarea name="description" required maxlength="500" rows="4" placeholder="Jelaskan manfaat layanan untuk klien.">{{ old('description', $service->description) }}</textarea>
            </label>
            <label>Cakupan pekerjaan (opsional, maksimal 8 baris)
                <textarea name="scope" rows="5" placeholder="Satu poin per baris">{{ old('scope', $service->scope) }}</textarea>
            </label>
            <label>Harga (opsional)<input name="price" maxlength="80" value="{{ old('price', $service->price) }}" placeholder="Mulai Rp2.000.000"></label>
            <label>Estimasi waktu (opsional)<input name="duration" maxlength="60" value="{{ old('duration', $service->duration) }}" placeholder="2-4 minggu"></label>
        </fieldset>
        <fieldset>
            <legend>Publikasi</legend>
            <label>Urutan<input type="number" name="position" required min="0" max="9999" value="{{ old('position', $service->position ?? 10) }}"></label>
            @foreach(['featured' => 'Jadikan unggulan', 'published' => 'Tampilkan di website'] as $key => $label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="choice"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $service->$key))>{{ $label }}</label>
            @endforeach
            <span>Kosongkan pilihan tampil untuk menyimpan sebagai draf.</span>
        </fieldset>
        <button class="primary">Simpan layanan</button>
    </form>
@endsection
