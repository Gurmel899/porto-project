@extends('layouts.admin')
@section('title', 'Live Chat')
@section('content')
    <link rel="stylesheet" href="{{ asset('chat.css') }}">
    <link rel="stylesheet" href="{{ asset('communication.css') }}">
    <div class="heading">
        <h1>Live Chat</h1>
        <a class="dashboard-link" href="{{ route('admin.inbox.visitors') }}" target="_blank" rel="noopener">Daftar chat pengunjung &nearr;</a>
    </div>
    <p>Daftar dan pesan diperbarui otomatis setiap sekitar 5 detik. Tautan pengunjung membuka daftar chat masuk di tab baru.</p>
    @include('admin.communication-filters', ['action' => route('admin.inbox', ['conversation' => $conversation?->id]), 'kind' => 'chat'])
    <div class="inbox">
        <div class="card inbox-thread-panel">
            <div class="heading"><h2>Percakapan</h2><span class="live">Pembaruan otomatis</span></div>
            <div id="inbox-threads" data-refresh-url="{{ route('admin.inbox.threads', ['selected' => $conversation?->id, 'page' => $chats->currentPage()] + $filters) }}">
                @include('admin.inbox-list', ['selectedId' => $conversation?->id])
            </div>
        </div>
        @if($conversation)
            <section class="inbox-chat-panel" aria-label="Percakapan aktif">
                <a class="dashboard-link inbox-mobile-back" href="#inbox-threads">&larr; Daftar percakapan</a>
                @include('partials.chat')
            </section>
        @else
            <section class="card inbox-empty">
                <h2>Pilih percakapan untuk membalas</h2>
                <p>Percakapan baru akan muncul otomatis setelah pengunjung mengirim pesan pertama. Formulir kontak email dan Live Chat adalah dua saluran terpisah.</p>
            </section>
        @endif
    </div>
@endsection
