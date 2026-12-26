@extends('layouts.admin')
@section('title', $label)
@section('content')
    <div class="heading">
        <h1>{{ $label }}</h1>
        <a class="primary project-action" href="{{ route('admin.timeline.create', $kind) }}">+ Tambah {{ strtolower($label) }}</a>
    </div>
    <p>Urutan terkecil tampil lebih dulu. Jika sama, tanggal mulai terbaru didahulukan.</p>
    <div class="project-list" aria-label="Ringkasan status">
        @foreach(['Semua' => $counts->total, 'Publik' => $counts->public_count, 'Draf' => $counts->draft_count, 'Arsip' => $counts->archive_count] as $name => $count)
            <div class="card"><small>{{ $name }}</small><h2>{{ number_format($count) }}</h2></div>
        @endforeach
    </div>
    @include('admin.catalog-filters', ['action' => route('admin.timeline.index', $kind), 'label' => 'Cari '.strtolower($label), 'placeholder' => 'Jabatan, organisasi, lokasi'])
    <div class="project-list">
        @forelse($entries as $entry)
            <article class="card">
                <small>{{ $entry->archived ? 'Arsip' : ($entry->published ? 'Publik' : 'Draf') }} &middot; Urutan {{ $entry->position }}</small>
                <h2>{{ $entry->title }}</h2>
                <p>{{ $entry->organization }}</p>
                <p><x-timeline-period :entry="$entry" />@if($entry->location) &middot; {{ $entry->location }}@endif</p>
                @if($entry->hasDocument())
                    <p><a href="{{ route('admin.timeline.document', $entry) }}">Dokumen pendukung &darr;</a> &middot; {{ $entry->document_public && $entry->published && !$entry->archived ? 'Publik' : 'Privat' }}</p>
                @elseif($kind === 'work')
                    <p><small>Belum ada dokumen</small></p>
                @endif
                <form class="heading" method="post" action="{{ route($entry->archived ? 'admin.timeline.restore' : 'admin.timeline.archive', [$kind, $entry]) }}">
                    @csrf
                    @method('PATCH')
                    @unless($entry->archived)
                        <a class="primary project-action" href="{{ route('admin.timeline.edit', [$kind, $entry]) }}">Edit</a>
                    @endunless
                    <button>{{ $entry->archived ? 'Pulihkan ke draf' : 'Arsipkan' }}</button>
                </form>
            </article>
        @empty
            <p>{{ $filters ? 'Tidak ada entri yang cocok dengan filter.' : 'Belum ada data '.strtolower($label).'. Tambahkan entri pertama Anda.' }}</p>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $entries])
@endsection
