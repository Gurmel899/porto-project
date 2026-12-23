@extends('layouts.admin')
@section('title', 'Keahlian')
@section('content')
    <h1>Keahlian</h1>
    <p>Nomor urut terkecil tampil lebih dulu di halaman portofolio.</p>
    <div class="skill-manager">
        <form class="card fields" method="post" enctype="multipart/form-data"
              action="{{ $editing ? route('admin.skills.update', $editing) : route('admin.skills.store') }}">
            @csrf
            @if($editing)
                @method('PATCH')
            @endif
            <h2>{{ $editing ? 'Edit keahlian' : 'Tambah keahlian' }}</h2>
            <label>Nama
                <input name="name" required maxlength="60" value="{{ old('name', $editing?->name) }}">
            </label>
            <label>Urutan
                <input name="position" type="number" min="0" max="99999" required
                       value="{{ old('position', $editing?->position ?? min(99999, $skills->max('position') + 10)) }}">
            </label>
            <label>Ikon opsional
                <input type="file" name="icon" accept="image/jpeg,image/png,image/webp">
                JPG, PNG, atau WebP hingga 1 MB dan 2048 &times; 2048 piksel.
                {{ $editing ? 'Kosongkan untuk mempertahankan ikon lama.' : 'Tanpa ikon, huruf pertama nama akan tampil.' }}
            </label>
            <label>Visibilitas
                <select name="visible">
                    <option value="1" @selected(old('visible', $editing?->visible ?? true))>Tampilkan</option>
                    <option value="0" @selected(!old('visible', $editing?->visible ?? true))>Sembunyikan</option>
                </select>
            </label>
            <button class="primary">{{ $editing ? 'Simpan perubahan' : 'Tambah keahlian' }}</button>
            @if($editing)<a href="{{ route('admin.skills') }}">Batal</a>@endif
        </form>
        <div class="card">
            @foreach([false, true] as $archived)
                <h2>{{ $archived ? 'Arsip' : 'Daftar keahlian' }}</h2>
                @forelse($skills->whereStrict('archived', $archived) as $skill)
                    <div class="skill-item">
                        <x-skill-icon :skill="$skill" />
                        <div>
                            <strong>{{ $skill->name }}</strong>
                            <div>{{ $skill->position }} &middot; {{ $archived ? 'Diarsipkan' : ($skill->visible ? 'Tampil' : 'Tersembunyi') }}</div>
                        </div>
                        <form method="post" action="{{ route($archived ? 'admin.skills.restore' : 'admin.skills.archive', $skill) }}">
                            @csrf
                            @method('PATCH')
                            @unless($archived)<a href="{{ route('admin.skills.edit', $skill) }}">Edit</a>@endunless
                            <button>{{ $archived ? 'Pulihkan' : 'Arsipkan' }}</button>
                        </form>
                    </div>
                @empty
                    <p>{{ $archived ? 'Arsip kosong.' : 'Belum ada keahlian.' }}</p>
                @endforelse
            @endforeach
        </div>
    </div>
@endsection
