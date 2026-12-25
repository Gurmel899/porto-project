@extends('layouts.admin')
@section('title', 'Pesan kontak')
@section('content')
    <link rel="stylesheet" href="{{ asset('communication.css') }}">
    <div class="heading"><h1>Pesan kontak</h1><a class="dashboard-link" href="{{ route('admin.dashboard') }}">&larr; Kembali ke Dashboard</a></div>
    @include('admin.communication-filters', ['action' => route('admin.contacts'), 'kind' => 'contact'])
    <div class="contact-thread">
    @forelse($contacts as $contact)
        <article class="card">
            <small>{{ $contact->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</small> &middot;
            <small>{{ $contact->sent_replies_exists ? 'Sudah dibalas' : 'Belum dibalas' }}</small>
            <h2>{{ $contact->subject }}</h2>
            <time>{{ $contact->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i T') }}</time>
            <p>{{ $contact->message }}</p>
            {{ $contact->name }} &middot; <a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
            <p><a class="primary" href="{{ route('admin.contact', $contact) }}">Detail &amp; balas</a></p>
        </article>
    @empty
        <p>{{ empty($filters) ? 'Belum ada pesan kontak.' : 'Tidak ada pesan yang sesuai dengan pencarian atau filter.' }}</p>
    @endforelse
    @include('admin.pager', ['pages' => $contacts])
    </div>
@endsection
