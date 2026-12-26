@extends('layouts.admin')
@section('title', 'Sertifikat')
@section('content')
    <div class="heading">
        <h1>Sertifikat</h1>
        <a class="primary project-action" href="{{ route('admin.certificates.create') }}">+ Tambah sertifikat</a>
    </div>
    <p>Statistik mencatat pembukaan detail dan sesi unik di halaman publik.</p>
    @include('admin.catalog-filters', ['action' => route('admin.certificates.index'), 'label' => 'Cari sertifikat', 'placeholder' => 'Nama, penerbit, atau kategori'])
    <div class="project-list">
        @forelse($certificates as $certificate)
            <article class="card">
                <small>{{ $certificate->archived ? 'Arsip' : ($certificate->published ? 'Publik' : 'Draf') }}</small>
                <h2>{{ $certificate->title }}</h2>
                <p>{{ $certificate->issuer }} &middot; {{ $certificate->category }}</p>
                <p>{{ $certificate->issued_on->format('d/m/Y') }}
                    @if($certificate->expired()) &middot; Kedaluwarsa @endif
                </p>
                <p>{{ $certificate->views ?? 0 }} kali dibuka &middot; {{ $certificate->visitors ?? 0 }} sesi unik</p>
                <form class="heading" method="post" action="{{ route($certificate->archived ? 'admin.certificates.restore' : 'admin.certificates.archive', $certificate) }}">
                    @csrf
                    @method('PATCH')
                    @unless($certificate->archived)
                        <a class="primary project-action" href="{{ route('admin.certificates.edit', $certificate) }}">Edit</a>
                    @endunless
                    <button>{{ $certificate->archived ? 'Pulihkan ke draf' : 'Arsipkan' }}</button>
                </form>
            </article>
        @empty
            <article class="card"><h2>{{ $filters ? 'Tidak ada sertifikat yang cocok' : 'Belum ada sertifikat' }}</h2>
                <p>{{ $filters ? 'Ubah kata pencarian atau status publikasi.' : 'Tambahkan sertifikat pertama Anda.' }}</p>
                <a href="{{ $filters ? route('admin.certificates.index') : route('admin.certificates.create') }}">{{ $filters ? 'Reset filter' : '+ Tambah sertifikat' }}</a>
            </article>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $certificates])
@endsection
