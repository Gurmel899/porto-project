@extends('layouts.admin')
@section('title', 'Ringkasan')
@section('content')
    <link rel="stylesheet" href="{{ asset('report.css') }}">
    <div class="heading">
        <h1>Analitik portofolio</h1>
        <span class="live">{{ $active }} sesi aktif &middot; 5 menit sebelum dimuat ({{ now()->timezone(config('app.display_timezone'))->format('H:i T') }})</span>
    </div>
    <div class="report-quicklinks" aria-label="Akses cepat admin">
        <a href="{{ route('admin.inbox.visitors') }}">Daftar chat pengunjung &rarr;</a>
        <a href="{{ route('admin.monitoring') }}">Monitoring sistem &rarr;</a>
        <a href="{{ route('admin.security') }}">Keamanan &rarr;</a>
        <a href="{{ route('admin.backups.index') }}">Backup &rarr;</a>
    </div>
    <section class="dashboard-task-queue" aria-labelledby="queue-heading">
        <div class="heading"><h2 id="queue-heading">Prioritas komunikasi</h2><span class="queue-note">Status saat ini · semua periode</span></div>
        <div class="dashboard-queue-grid">
            @foreach([
                ['Pesan kontak belum dibaca', $stats['Pesan formulir belum dibaca'], route('admin.contacts', ['read' => 'unread']), 'mail'],
                ['Pesan kontak belum dibalas', $pendingContacts, route('admin.contacts', ['reply' => 'unanswered']), 'mail'],
                ['Pesan chat belum dibaca', $stats['Pesan chat belum dibaca'], route('admin.inbox', ['read' => 'unread']), 'chat'],
                ['Chat menunggu balasan', $pendingChats, route('admin.inbox', ['status' => 'waiting']), 'chat'],
            ] as [$label, $count, $url, $icon])
                <a class="card queue-link" href="{{ $url }}">
                    <span class="queue-icon"><x-footer-icon :name="$icon" /></span>
                    <strong>{{ $count }}</strong>
                    <span>{{ $label }}</span>
                    <span class="queue-arrow" aria-hidden="true">&rarr;</span>
                </a>
            @endforeach
        </div>
    </section>
    <form class="period" method="get" action="{{ route('admin.dashboard') }}">
        <select name="period" aria-label="Periode">
            @foreach([1 => 'Hari ini', 7 => '7 hari', 30 => '30 hari', 90 => '90 hari', 'custom' => 'Pilih tanggal'] as $value => $label)
                <option value="{{ $value }}" @selected((string) request('period','30') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div id="dates">
            <input aria-label="Dari tanggal" name="start" type="date" value="{{ $start->toDateString() }}" max="{{ today()->toDateString() }}">
            <input aria-label="Sampai tanggal" name="end" type="date" value="{{ $end->toDateString() }}" max="{{ today()->toDateString() }}">
        </div>
        <button class="primary">Terapkan</button>
        <span>{{ $start->format('d/m/Y') }} &ndash; {{ $end->format('d/m/Y') }} ({{ config('app.timezone') }})</span>
    </form>
    <div class="report-actions">
        <span>Ringkasan periode terpilih &middot; tanpa data pribadi</span>
        <a class="report-export" href="{{ route('admin.report.csv', ['period' => 'custom', 'start' => $start->toDateString(), 'end' => $end->toDateString()]) }}">Unduh CSV</a>
        <a class="report-export" href="{{ route('admin.report.pdf', ['period' => 'custom', 'start' => $start->toDateString(), 'end' => $end->toDateString()]) }}">Unduh PDF</a>
    </div>
    <div class="stats metrics">
        @foreach($metrics as $label => $count)
            <div class="card">{{ $label }}<strong>{{ $count }}</strong>
                <span title="Periode sebelumnya">
                    @if($previous[$label])
                        {{ sprintf('%+.1f%%', 100 * ($count - $previous[$label]) / $previous[$label]) }} dari {{ $previous[$label] }}
                    @else
                        Sebelumnya 0
                    @endif
                </span>
            </div>
        @endforeach
    </div>
    <div class="report-insights">
        <section class="card report-insight" id="conversion">
            <h2>Konversi kunjungan ke formulir</h2>
            <strong class="report-value">{{ $conversion['rate'] === null ? '—' : $conversion['rate'].'%' }}</strong>
            <p>{{ $conversion['converted'] }} dari {{ $conversion['sessions'] }} sesi tercatat mengirim formulir setelah membuka halaman pada periode yang sama.</p>
            <small>Periode sebelumnya: {{ $previousConversion['rate'] === null ? 'tidak ada sesi' : $previousConversion['rate'].'%' }}. Kontak lama sebelum fitur ini, pengunjung DNT/GPC, bot, dan sesi admin tidak dilacak pada konversi.</small>
        </section>
        <section class="card report-insight" id="chat-metrics">
            <h2>Statistik Live Chat · periode terpilih</h2>
            <dl class="report-facts">
                <dt>Percakapan baru</dt><dd>{{ $chatMetrics['conversations'] }}</dd>
                <dt>Pesan pengunjung masuk</dt><dd>{{ $chatMetrics['incoming'] }}</dd>
                <dt>Belum dibaca saat ini</dt><dd>{{ $chatMetrics['unread'] }}</dd>
                <dt>Percakapan baru terbalas</dt><dd>{{ $chatMetrics['answered'] }}</dd>
                <dt>Rata-rata respons pertama</dt><dd>{{ $chatMetrics['averageSeconds'] === null ? '—' : number_format($chatMetrics['averageSeconds'] / 60, 1, ',', '.').' menit' }}</dd>
            </dl>
            <small>Respons pertama untuk percakapan baru yang mendapat balasan sampai akhir periode. Pesan yang sudah dihapus tidak dihitung.</small>
        </section>
    </div>
    <section class="card trend" id="traffic">
        <div class="heading">
            <h2>Tren kunjungan</h2>
            <select id="measure" aria-label="Metrik grafik">
                <option value="views">Halaman dibuka</option>
                <option value="visitors">Sesi unik</option>
            </select>
        </div>
        <p>Satu sesi dapat membuka beberapa halaman. Kunjungan admin yang sudah login dikecualikan.</p>
        @if($metrics['Halaman dibuka'])
            <output id="point"></output>
            <div id="bars" data-series="{{ json_encode($series) }}"></div>
            <small id="chart-hint" hidden>Geser grafik atau gunakan tombol panah untuk melihat tanggal lain.</small>
        @else
            <p>Belum ada kunjungan yang tercatat pada periode ini.</p>
        @endif
    </section>
    <div class="breakdown" id="activity">
        @foreach($groups as $title => $items)
            <section class="card">
                <h2>{{ $title }}</h2>
                @forelse($items as $label => $amount)
                    <div class="heading"><span>{{ $label }}</span><b>{{ $amount }}</b></div>
                    <progress aria-label="{{ $label }}" max="{{ $items->sum() }}" value="{{ $amount }}"></progress>
                @empty
                    <p>Belum ada data.</p>
                @endforelse
            </section>
        @endforeach
        <section class="card">
            <h2>Ringkasan keseluruhan · saat ini</h2>
            @foreach($stats as $label => $count)
                <div class="heading"><span>{{ $label }}</span><b>{{ $count }}</b></div>
            @endforeach
        </section>
    </div>
    <section class="card" id="messages">
        <div class="heading">
            <h2>Pesan terbaru · semua periode</h2>
            <a class="dashboard-link" href="{{ route('admin.contacts') }}">Lihat semua pesan &rarr;</a>
        </div>
        <input id="filter" type="search" aria-label="Cari pesan terbaru" placeholder="Cari nama atau subjek dalam 5 pesan terbaru">
        @forelse($messages as $message)
            <div class="row">
                <b>{{ $message->name }}</b>
                <div class="dashboard-recent-message"><a class="dashboard-link" href="{{ route('admin.contact', $message) }}" aria-label="Buka pesan: {{ $message->subject }}">{{ $message->subject }}</a>
                    <span @class(['recent-status', 'is-pending' => ! $message->sent_replies_exists])>{{ $message->read_at ? 'Sudah dibaca' : 'Belum dibaca' }} · {{ $message->sent_replies_exists ? 'Sudah dibalas' : 'Belum dibalas' }}</span></div>
                <time datetime="{{ $message->created_at?->toAtomString() }}">{{ $message->created_at?->copy()->timezone(config('app.display_timezone'))->locale('id')->translatedFormat('d M Y H:i T') }}</time>
            </div>
        @empty
            <p>Belum ada pesan dari formulir kontak.</p>
        @endforelse
        <p id="no-match" hidden>Tidak ada pesan yang cocok.</p>
    </section>
@endsection
