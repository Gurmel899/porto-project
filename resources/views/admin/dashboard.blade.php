@extends('layouts.admin')
@section('title', 'Ringkasan')
@section('content')
    <div class="heading">
        <h1>Analitik portofolio</h1>
        <span class="live">{{ $active }} sesi aktif &middot; 5 menit terakhir</span>
    </div>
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
            <h2>Ringkasan sistem</h2>
            @foreach($stats as $label => $count)
                <div class="heading"><span>{{ $label }}</span><b>{{ $count }}</b></div>
            @endforeach
        </section>
    </div>
    <section class="card" id="messages">
        <h2>Pesan terbaru</h2>
        <input id="filter" type="search" aria-label="Cari pesan terbaru" placeholder="Cari nama atau subjek dalam 5 pesan terbaru">
        @forelse($messages as $message)
            <div class="row">
                <b>{{ $message->name }}</b>
                <span>{{ $message->subject }}</span>
                <time datetime="{{ $message->created_at?->toAtomString() }}">{{ $message->created_at?->locale('id')->translatedFormat('d M Y') }}</time>
            </div>
        @empty
            <p>Belum ada pesan dari formulir kontak.</p>
        @endforelse
        <p id="no-match" hidden>Tidak ada pesan yang cocok.</p>
    </section>
@endsection
