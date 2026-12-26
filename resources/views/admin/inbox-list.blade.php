@forelse($chats as $chat)
    <a class="thread" href="{{ route('admin.inbox', ['conversation' => $chat->id] + ($filters ?? []) + ($chats->currentPage() > 1 ? ['page' => $chats->currentPage()] : [])) }}" @if($selectedId === $chat->id) aria-current="page" @endif>
        <strong class="thread-title">Pengunjung #{{ $chat->id }}</strong>
        <span>{{ $chat->closed ? 'Selesai' : 'Aktif' }} &middot; {{ $chat->updated_at->copy()->timezone(config('app.display_timezone'))->format('d/m H:i T') }}</span>
        @if($chat->latest_incoming !== null)
            <p class="visitor-preview">{{ \Illuminate\Support\Str::limit($chat->latest_incoming, 120) }}</p>
        @endif
        <div class="thread-labels">
            @if($chat->unread)<b class="thread-unread">{{ $chat->unread }} belum dibaca</b>@endif
            @if(!$chat->closed && $chat->waiting)<b class="thread-waiting">Menunggu balasan</b>@endif
        </div>
    </a>
@empty
    <p>{{ empty($filters) ? 'Belum ada percakapan.' : 'Tidak ada percakapan yang sesuai dengan pencarian atau filter.' }}</p>
@endforelse
@include('admin.pager', ['pages' => $chats])
