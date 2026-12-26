@extends('layouts.admin')
@section('title', 'Monitoring sistem')
@section('content')
    <link rel="stylesheet" href="{{ asset('system-monitor.css') }}">
    <script src="{{ asset('system-monitor.js') }}" defer></script>
    <div class="system-monitor">
        <div class="heading">
            <div>
                <p class="monitor-eyebrow">OPERASIONAL &middot; KESEHATAN APLIKASI</p>
                <h1>Monitoring Sistem</h1>
            </div>
            <a class="dashboard-link" href="{{ route('admin.dashboard') }}">&larr; Kembali ke Dashboard</a>
        </div>
        <div class="card monitor-controls">
            <div>
                <h2>Pemeriksaan layanan</h2>
                <p>Database, disk, cache, dan antrean diperiksa langsung. SMTP dan pemrosesan worker diuji secara terpisah.</p>
            </div>
            <div class="monitor-actions">
                <form method="get" action="{{ route('admin.monitoring') }}"><button class="primary">Perbarui status</button></form>
                <form method="post" action="{{ route('admin.monitoring.smtp') }}">@csrf<button>Uji SMTP (tanpa email)</button></form>
                <form method="post" action="{{ route('admin.monitoring.queue') }}">@csrf<button>Uji antrean</button></form>
            </div>
            <label class="monitor-auto"><input type="checkbox" data-monitor-auto checked> Perbarui otomatis setiap 30 detik</label>
            <small data-monitor-refresh-status role="status">Pemeriksaan dilakukan saat halaman dimuat.</small>
        </div>
        <div data-monitor-region data-url="{{ route('admin.monitoring', ['partial' => 1]) }}">
            @include('admin.monitoring-snapshot')
        </div>
        <section class="card monitor-howto">
            <h2>Uji worker secara aman</h2>
            <p>Worker khusus <code>portfolio-monitoring</code> tidak mengirim email atau memproses data pengguna. Selama worker berjalan, heartbeat diperbarui setiap 10 detik dan job uji dijalankan otomatis setiap 5 menit. Jalankan dari folder proyek jika worker berhenti:</p>
            <code class="monitor-command">php artisan queue:work --queue=portfolio-monitoring --sleep=3 --tries=1 --timeout=15</code>
            <p>Tekan Ctrl+C untuk menghentikan worker di terminal. Status worker kedaluwarsa setelah 45 detik tanpa heartbeat. Worker produksi untuk antrean bisnis harus dikonfigurasi terpisah.</p>
        </section>
        <p class="monitor-disclaimer">Status ini mencerminkan pemeriksaan dari dalam aplikasi dan bukan uptime eksternal. Hasil uji SMTP bukan bukti email masuk ke inbox.</p>
    </div>
@endsection
