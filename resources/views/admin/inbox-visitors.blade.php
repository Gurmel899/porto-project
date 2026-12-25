@extends('layouts.admin')
@section('title', 'Daftar Chat Pengunjung')
@section('content')
    <link rel="stylesheet" href="{{ asset('chat.css') }}">
    <link rel="stylesheet" href="{{ asset('communication.css') }}">
    <div class="heading">
        <h1>Daftar Chat Pengunjung</h1>
        <a class="dashboard-link" href="{{ route('admin.dashboard') }}">&larr; Kembali ke Dashboard</a>
    </div>
    <p>Pilih percakapan untuk membaca pesan lengkap dan membalas. Daftar diperbarui otomatis setiap sekitar 5 detik.</p>
    @include('admin.communication-filters', ['action' => route('admin.inbox.visitors'), 'kind' => 'chat'])
    <section class="card visitor-inbox">
        <div class="heading">
            <h2>Chat masuk</h2>
            <span class="live">Pembaruan otomatis</span>
        </div>
        <div id="inbox-threads" data-refresh-url="{{ route('admin.inbox.threads', ['view' => 'visitors', 'page' => $chats->currentPage()] + $filters) }}">
            @include('admin.inbox-list', ['selectedId' => null, 'visitorList' => true])
        </div>
    </section>
@endsection
