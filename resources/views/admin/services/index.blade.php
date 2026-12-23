@extends('layouts.admin')
@section('title', 'Layanan Profesional')
@section('content')
    <div class="heading">
        <h1>Layanan Profesional</h1>
        <a class="primary project-action" href="{{ route('admin.services.create') }}">+ Tambah layanan</a>
    </div>
    <p>Layanan unggulan tampil lebih dulu, kemudian diurutkan dari nomor terkecil.</p>
    <div class="project-list">
        @forelse($services as $service)
            <article class="card">
                <div class="heading">
                    <x-footer-icon :name="$service->icon" />
                    <small>{{ $service->archived ? 'Arsip' : ($service->published ? 'Publik' : 'Draf') }}</small>
                </div>
                <h2>{{ $service->title }}</h2>
                <p>{{ $service->description }}</p>
                <p>Urutan {{ $service->position }} @if($service->featured) &middot; Unggulan @endif</p>
                <form class="heading" method="post" action="{{ route($service->archived ? 'admin.services.restore' : 'admin.services.archive', $service) }}">
                    @csrf
                    @method('PATCH')
                    @unless($service->archived)
                        <a class="primary project-action" href="{{ route('admin.services.edit', $service) }}">Edit</a>
                    @endunless
                    <button>{{ $service->archived ? 'Pulihkan ke draf' : 'Arsipkan' }}</button>
                </form>
            </article>
        @empty
            <div class="card">
                <h2>Belum ada layanan</h2>
                <p>Tambahkan layanan pertama dan pilih Tampilkan di website untuk menerbitkannya.</p>
            </div>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $services])
@endsection
