@extends('layouts.admin')
@section('title', $label)
@section('content')
    <div class="heading">
        <h1>{{ $label }}</h1>
        <a class="primary project-action" href="{{ route('admin.timeline.create', $kind) }}">+ Tambah {{ strtolower($label) }}</a>
    </div>
    <p>Urutan terkecil tampil lebih dulu. Jika sama, tanggal mulai terbaru didahulukan.</p>
    <div class="project-list">
        @forelse($entries as $entry)
            <article class="card">
                <small>{{ $entry->archived ? 'Arsip' : ($entry->published ? 'Publik' : 'Draf') }} &middot; Urutan {{ $entry->position }}</small>
                <h2>{{ $entry->title }}</h2>
                <p>{{ $entry->organization }}</p>
                <p><x-timeline-period :entry="$entry" /></p>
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
            <p>Belum ada data {{ strtolower($label) }}. Tambahkan entri pertama Anda.</p>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $entries])
@endsection
