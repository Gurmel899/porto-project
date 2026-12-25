@unless(isset($conversation))
    <link rel="stylesheet" href="{{ asset('chat.css') }}">
@endunless
@if(!isset($conversation) && !($standaloneChat ?? false))
    <button id="chat-toggle" aria-label="Buka Live Chat" aria-controls="live-chat" aria-expanded="false"><x-footer-icon name="chat" /><span>Live Chat</span></button>
@endif
<div id="live-chat" data-chat-role="{{ isset($conversation) ? 'admin' : 'visitor' }}" @if(!isset($conversation) && !($standaloneChat ?? false)) hidden @endif>
    <div class="chat-top">
        @isset($conversation)
            <strong>Pengunjung #{{ $conversation->id }}</strong>
            <div class="chat-actions">
                <form method="post" action="{{ route('admin.close', $conversation) }}">
                    @csrf
                    <button type="submit">Selesaikan</button>
                </form>
                <details class="chat-delete">
                    <summary>Hapus chat</summary>
                    <form method="post" action="{{ route('admin.inbox.destroy', $conversation) }}">
                        @csrf
                        @method('DELETE')
                        <label><input type="checkbox" name="confirm_delete" value="1" required> Hapus seluruh pesan secara permanen.</label>
                        <button type="submit" class="chat-danger">Konfirmasi hapus</button>
                    </form>
                </details>
            </div>
        @else
            <strong>Live Chat &middot; Pemilik situs</strong>
            @unless($standaloneChat ?? false)
                <div class="chat-visitor-actions">
                    <a href="#message-form" data-message-open aria-controls="message-panel" aria-expanded="false" class="chat-switch">Kirim pesan</a>
                    <button type="button" aria-label="Tutup chat" id="chat-close">&times;</button>
                </div>
            @endunless
        @endisset
    </div>
    <div id="chat-log" role="log" aria-label="Pesan"></div>
    <div id="chat-status" role="status"></div>
    <form id="chat-send" method="post" action="{{ isset($conversation) ? route('admin.chat', $conversation) : route('chat') }}">
        @csrf
        <textarea name="body" required maxlength="1500" rows="2" aria-label="Pesan chat" placeholder="Tulis pesan..."></textarea>
        <button>Kirim chat</button>
    </form>
</div>
<script defer src="{{ asset('chat.js') }}"></script>
