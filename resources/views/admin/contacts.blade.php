@extends('layouts.admin')
@section('title', 'Pesan kontak')
@section('content')
    <h1>Pesan kontak</h1>
    <div class="contact-thread">
    @forelse($contacts as $contact)
        <article class="card">
            <small>{{ $contact->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</small> &middot;
            <small>{{ $contact->sent_replies_exists ? 'Sudah dibalas' : 'Belum dibalas' }}</small>
            <h2>{{ $contact->subject }}</h2>
            <time>{{ $contact->created_at->format('d/m/Y H:i') }}</time>
            <p>{{ $contact->message }}</p>
            {{ $contact->name }} &middot; <a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
            <p><a class="primary" href="{{ route('admin.contact', $contact) }}">Detail &amp; balas</a></p>
        </article>
    @empty
        <p>Belum ada pesan kontak.</p>
    @endforelse
    @include('admin.pager', ['pages' => $contacts])
    </div>
@endsection
