@extends('layouts.admin')
@section('title', 'Live Chat')
@section('content')
    <h1>Live Chat</h1>
    <div class="inbox">
        <div class="card">
            <h2>Percakapan</h2>
            @forelse($chats as $chat)
                <a class="thread" href="{{ route('admin.inbox', $chat) }}" @if($conversation?->is($chat)) aria-current="page" @endif>
                    Pengunjung #{{ $chat->id }}
                    <span>{{ $chat->closed ? 'Selesai' : 'Aktif' }} &middot; {{ $chat->updated_at->format('d/m H:i') }}</span>
                    @if($chat->unread)<b>{{ $chat->unread }} belum dibaca</b>@endif
                </a>
            @empty
                <p>Belum ada percakapan.</p>
            @endforelse
            @include('admin.pager', ['pages' => $chats])
        </div>
        @if($conversation)
            @include('partials.chat')
        @else
            <div class="card">Pilih percakapan untuk membalas.</div>
        @endif
    </div>
@endsection
