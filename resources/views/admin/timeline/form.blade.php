@extends('layouts.admin')
@section('title', ($entry->exists ? 'Edit ' : 'Tambah ').strtolower($label))
@section('content')
    <div class="heading">
        <h1>@yield('title')</h1>
        <a href="{{ route('admin.timeline.index', $kind) }}">&larr; {{ $label }}</a>
    </div>
    <form method="post" class="card fields project-editor" action="{{ $entry->exists ? route('admin.timeline.update', [$kind, $entry]) : route('admin.timeline.store', $kind) }}">
        @csrf
        @if($entry->exists)
            @method('PATCH')
        @endif
        <fieldset>
            <legend>{{ $label }}</legend>
            <label>{{ $kind === 'work' ? 'Jabatan' : 'Gelar atau program studi' }}
                <input name="title" maxlength="150" required value="{{ old('title', $entry->title) }}">
            </label>
            <label>{{ $kind === 'work' ? 'Perusahaan atau organisasi' : 'Sekolah atau universitas' }}
                <input name="organization" maxlength="150" required value="{{ old('organization', $entry->organization) }}">
            </label>
            <label>Lokasi (opsional)<input name="location" maxlength="100" value="{{ old('location', $entry->location) }}"></label>
            <label>Bulan mulai<input type="month" name="started_at" placeholder="2024-01" required value="{{ old('started_at', $entry->started_at?->format('Y-m')) }}"></label>
            <label>Bulan selesai<input type="month" name="ended_at" placeholder="2025-12" aria-describedby="period-help" value="{{ old('ended_at', $entry->ended_at?->format('Y-m')) }}"></label>
            <span id="period-help">Kosongkan bulan selesai jika masih berlangsung. Gunakan format YYYY-MM bila tidak ada pemilih bulan.</span>
            <label>{{ $kind === 'work' ? 'Tanggung jawab dan pencapaian' : 'Fokus studi dan prestasi' }} (opsional)
                <textarea rows="5" name="description" maxlength="2000">{{ old('description', $entry->description) }}</textarea>
            </label>
        </fieldset>
        <label>Urutan<input type="number" name="position" required min="0" max="9999" value="{{ old('position', $entry->position ?? 10) }}"></label>
        <input type="hidden" name="published" value="0">
        <label class="choice"><input type="checkbox" name="published" value="1" @checked(old('published', $entry->published))>Tampilkan di website</label>
        <button class="primary">Simpan {{ strtolower($label) }}</button>
    </form>
@endsection
