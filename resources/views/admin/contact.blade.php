@extends('layouts.admin')
@section('title', 'Balas pesan')
@section('content')
    <link rel="stylesheet" href="{{ asset('communication.css') }}">
    <a class="dashboard-link" href="{{ route('admin.contacts') }}">&larr; Semua pesan kontak</a>
    <div class="contact-thread contact-detail">
        <article class="card">
            <h1>{{ $contact->subject }}</h1>
            <p class="contact-sender">{{ $contact->name }} &middot; {{ $contact->email }}</p>
            <time>{{ $contact->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i T') }}</time>
            <p class="message-body">{{ $contact->message }}</p>
            @if($contact->read_at)
                <small>Sudah dibaca</small>
            @else
                <form id="contact-read" method="post" action="{{ route('admin.contact.read', $contact) }}">
                    @csrf
                    <button>Tandai sudah dibaca</button>
                </form>
            @endif
        </article>
        <form class="card fields" method="post" action="{{ route('admin.contact.reply', $contact) }}">
            @csrf
            <input type="hidden" name="submission" value="{{ Illuminate\Support\Str::uuid() }}">
            <h2>Tulis balasan email</h2>
            <label>Balasan untuk {{ $contact->email }}
                <textarea name="body" rows="6" maxlength="5000" required>{{ old('body') }}</textarea>
            </label>
            @if($enabled)
                <p role="status">SMTP dikonfigurasi. Status pengiriman akan muncul di riwayat balasan.</p>
            @else
                <p role="status">SMTP belum aktif. Pengiriman email dinonaktifkan.</p>
                <p>Lengkapi konfigurasi SMTP dan kredensial di file <code>.env</code> lokal. Jangan memasukkan password biasa atau App Password di dashboard publik.</p>
            @endif
            <div class="contact-submit"><button type="submit" class="primary" @disabled(!$enabled)>Kirim balasan</button></div>
        </form>
        <h2>Riwayat balasan</h2>
        @forelse($replies as $reply)
            <article class="card">
                <strong>{{ match($reply->status) {
                    'sent' => 'Diterima server SMTP',
                    'failed' => 'Gagal dikirim',
                    default => 'Belum terkonfirmasi',
                } }}</strong>
                <time>{{ $reply->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i T') }}</time>
                <p class="message-body">{{ $reply->body }}</p>
            </article>
        @empty
            <p>Belum ada balasan.</p>
        @endforelse
        @include('admin.pager', ['pages' => $replies])
    </div>
@endsection
