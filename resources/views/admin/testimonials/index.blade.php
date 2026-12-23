@extends('layouts.admin')
@section('title', 'Testimoni Klien')
@section('content')
    <div class="heading">
        <h1>Testimoni Klien</h1>
        <a class="primary project-action" href="{{ route('admin.testimonials.create') }}">+ Tambah testimoni</a>
    </div>
    <p>Testimoni unggulan tampil lebih dulu, kemudian diurutkan dari nomor terkecil.</p>
    <div class="project-list">
        @forelse($testimonials as $testimonial)
            <article class="card">
                <div class="heading">
                    <strong>{{ $testimonial->rating }} / 5 ★</strong>
                    <small>{{ $testimonial->archived ? 'Arsip' : ($testimonial->published ? 'Publik' : 'Draf') }}</small>
                </div>
                <h2>{{ $testimonial->name }}</h2>
                @if($testimonial->company)<small>{{ $testimonial->company }}</small>@endif
                <p>{{ $testimonial->review }}</p>
                <p>Urutan {{ $testimonial->position }} @if($testimonial->featured) &middot; Unggulan @endif</p>
                <form class="heading" method="post" action="{{ route($testimonial->archived ? 'admin.testimonials.restore' : 'admin.testimonials.archive', $testimonial) }}">
                    @csrf
                    @method('PATCH')
                    @unless($testimonial->archived)
                        <a class="primary project-action" href="{{ route('admin.testimonials.edit', $testimonial) }}">Edit</a>
                    @endunless
                    <button>{{ $testimonial->archived ? 'Pulihkan ke draf' : 'Arsipkan' }}</button>
                </form>
            </article>
        @empty
            <div class="card">
                <h2>Belum ada testimoni</h2>
                <p>Tambahkan testimoni pertama dan pilih Tampilkan di website untuk menerbitkannya.</p>
            </div>
        @endforelse
    </div>
    @include('admin.pager', ['pages' => $testimonials])
@endsection
