@extends('layouts.admin')
@section('title', 'Proyek')
@section('content')
    <div class="heading">
        <h1>Proyek</h1>
        <a class="primary project-action" href="{{ route('admin.projects.create') }}">+ Tambah proyek</a>
    </div>
    <p>Statistik menghitung pembukaan detail dan sesi unik sejak pencatatan dimulai.</p>
    @include('admin.catalog-filters', ['action' => route('admin.projects.index'), 'label' => 'Cari proyek', 'placeholder' => 'Nama, kategori, atau status proyek'])
    <div class="project-list">
        @forelse($projects as $project)
            <article class="card">
                @if($project->thumbnail)
                    <img class="project-thumb" src="{{ route('project.media', [$project, 'cover']) }}" alt="">
                @endif
                <small>{{ $project->archived ? 'Arsip' : ($project->published ? 'Publik' : 'Draf') }}</small>
                <h2>{{ $project->title }}</h2>
                <p>{{ $project->category }} &middot; {{ $project->status }} @if($project->featured) &middot; Unggulan @endif</p>
                <p>{{ $project->views ?? 0 }} kali dibuka &middot; {{ $project->visitors ?? 0 }} sesi unik</p>
                <form class="heading" method="post" action="{{ route($project->archived ? 'admin.projects.restore' : 'admin.projects.archive', $project) }}">
                    @csrf
                    @method('PATCH')
                    @unless($project->archived)
                        <a class="primary project-action" href="{{ route('admin.projects.edit', $project) }}">Edit</a>
                    @endunless
                    <button>{{ $project->archived ? 'Pulihkan ke draf' : 'Arsipkan' }}</button>
                </form>
            </article>
        @empty
            <article class="card"><h2>{{ $filters ? 'Tidak ada proyek yang cocok' : 'Belum ada proyek' }}</h2>
                <p>{{ $filters ? 'Ubah kata pencarian atau status publikasi.' : 'Tambahkan proyek pertama Anda.' }}</p>
                <a href="{{ $filters ? route('admin.projects.index') : route('admin.projects.create') }}">{{ $filters ? 'Reset filter' : '+ Tambah proyek' }}</a>
            </article>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $projects])
@endsection
