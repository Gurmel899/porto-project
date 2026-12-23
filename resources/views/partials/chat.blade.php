<link rel="stylesheet" href="{{ asset('chat.css') }}">
@unless(isset($conversation))
    <button id="chat-toggle" aria-label="Buka Live Chat" aria-controls="live-chat" aria-expanded="false"><x-footer-icon name="chat" /></button>
@endunless
<div id="live-chat" @if(!isset($conversation)) hidden @endif>
    <div class="chat-top">
        @isset($conversation)
            <strong>Pengunjung #{{ $conversation->id }}</strong>
            <form method="post" action="{{ route('admin.close', $conversation) }}">
                @csrf
                <button>Selesaikan</button>
            </form>
        @else
            <strong>Chat dengan pemilik situs</strong>
            <button type="button" aria-label="Tutup chat" id="chat-close">&times;</button>
        @endisset
    </div>
    <div id="chat-log" role="log" aria-label="Pesan"></div>
    <div id="chat-status" role="status"></div>
    <form id="chat-send" method="post" action="{{ isset($conversation) ? route('admin.chat', $conversation) : route('chat') }}">
        @csrf
        <textarea name="body" required maxlength="1500" rows="2" aria-label="Pesan chat" placeholder="Tulis pesan..."></textarea>
        <button>Kirim</button>
    </form>
</div>
<script defer src="{{ asset('chat.js') }}"></script>
