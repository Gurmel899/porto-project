<form method="get" action="{{ $action }}" class="communication-filters card" role="search" aria-label="Cari dan filter pesan">
    <label class="communication-query">Cari
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" placeholder="{{ $kind === 'chat' ? 'Nomor pengunjung atau isi pesan' : 'Nama, email, subjek atau isi pesan' }}">
    </label>
    @if($kind === 'chat')
        <label>Status percakapan
            <select name="status">
                @foreach(['all' => 'Semua status', 'active' => 'Aktif', 'closed' => 'Selesai', 'waiting' => 'Menunggu balasan'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <label>Status baca
        <select name="read">
            @foreach(['all' => 'Semua pesan', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['read'] ?? 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @if($kind === 'contact')
        <label>Status balasan
            <select name="reply">
                @foreach(['all' => 'Semua balasan', 'unanswered' => 'Belum dibalas', 'replied' => 'Sudah dibalas'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['reply'] ?? 'all') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="communication-actions">
        <button type="submit" class="primary">Terapkan filter</button>
        <a class="dashboard-link" href="{{ $action }}">Reset</a>
    </div>
</form>
