@extends('layouts.admin')
@section('title', 'Pesan kontak')
@section('content')
    <link rel="stylesheet" href="{{ asset('communication.css') }}">
    <div class="heading"><h1>Pesan kontak</h1><a class="dashboard-link" href="{{ route('admin.dashboard') }}">&larr; Kembali ke Dashboard</a></div>
    @include('admin.communication-filters', ['action' => route('admin.contacts'), 'kind' => 'contact'])
    <div class="contact-thread contact-list">
    @forelse($contacts as $contact)
        <article @class(['card', 'contact-summary', 'contact-unread' => ! $contact->read_at])>
            <div class="contact-meta">
                <div class="contact-statuses">
                    <span @class(['contact-status', 'status-pending' => ! $contact->read_at])>{{ $contact->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                    <span @class(['contact-status', 'status-pending' => ! $contact->sent_replies_exists])>{{ $contact->sent_replies_exists ? 'Sudah dibalas' : 'Belum dibalas' }}</span>
                </div>
                <time datetime="{{ $contact->created_at->toAtomString() }}">{{ $contact->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i T') }}</time>
            </div>
            <h2><a href="{{ route('admin.contact', $contact) }}">{{ $contact->subject }}</a></h2>
            <div class="contact-sender">{{ $contact->name }} <span>·</span> {{ $contact->email }}</div>
            <p class="contact-excerpt">{{ \Illuminate\Support\Str::limit($contact->message, 220) }}</p>
            <a class="contact-open" href="{{ route('admin.contact', $contact) }}" aria-label="Detail dan balas: {{ $contact->subject }}">Detail &amp; balas &rarr;</a>
        </article>
    @empty
        <p>{{ empty($filters) ? 'Belum ada pesan kontak.' : 'Tidak ada pesan yang sesuai dengan pencarian atau filter.' }}</p>
    @endforelse
    @include('admin.pager', ['pages' => $contacts])
    </div>
@endsection
