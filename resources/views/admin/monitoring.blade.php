@extends('layouts.admin')
@section('title', 'Monitoring sistem')
@section('content')
    <link rel="stylesheet" href="{{ asset('system-monitor.css') }}">
    <div class="system-monitor">
        <div class="heading">
            <h1>Monitoring Sistem</h1>
            <a class="dashboard-link" href="{{ route('admin.dashboard') }}">&larr; Kembali ke Dashboard</a>
        </div>
        <p>Pemeriksaan saat halaman dimuat: {{ $checkedAt->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s T') }}.</p>
        <form method="get" action="{{ route('admin.monitoring') }}">
            <button class="primary">Perbarui status</button>
        </form>
        <div class="monitor-grid">
            @foreach($checks as $label => $check)
                <section class="card monitor-check">
                    <h2>{{ $label }}</h2>
                    <span class="monitor-status monitor-{{ $check['severity'] }}">{{ $check['status'] }}</span>
                    <p>{{ $check['detail'] }}</p>
                </section>
            @endforeach
        </div>
        @if($checks['SMTP']['severity'] === 'warning')
            <section class="card">
                <h2>Aktivasi SMTP Gmail</h2>
                <p>Untuk Gmail, aktifkan Verifikasi 2 Langkah, buat App Password melalui akun Google, lalu simpan secara lokal di konfigurasi <code>MAIL_PASSWORD</code> pada file <code>.env</code>. Jangan menyalin kata sandi ke pesan atau Git.</p>
                <p>Sesudah menyimpan konfigurasi, perbarui cache konfigurasi Laravel bila aktif, lalu muat ulang halaman ini. Status dikonfigurasi bukan bukti email sudah berhasil terkirim.</p>
                <a class="dashboard-link" href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Buka App Password Google &nearr;</a>
            </section>
        @endif
        <section class="card monitor-runtime">
            <h2>Runtime dan konfigurasi</h2>
            <dl>
                @foreach($runtime as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="card monitor-logs">
            <h2>Ringkasan log aplikasi</h2>
            <p>Ringkasan terbatas dari bagian akhir log Laravel (maksimal 256 KiB per file log utama, harian, dan bulanan saat ini). Isi pesan, stack trace, dan kredensial tidak ditampilkan. Ini bukan total seluruh riwayat.</p>
            @if($logs['available'])
                <div class="monitor-log-counts">
                    @foreach($logs['counts'] as $severity => $count)
                        <div><span>{{ $severity }}</span><strong>{{ $count }}</strong></div>
                    @endforeach
                </div>
                @if($logs['recent'])
                    <div class="monitor-scroll">
                        <table>
                            <thead><tr><th>Waktu pada log ({{ config('app.timezone') }})</th><th>Level</th></tr></thead>
                            <tbody>
                                @foreach($logs['recent'] as $entry)
                                    <tr><td>{{ $entry['time'] }}</td><td>{{ $entry['level'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>Belum ditemukan peringatan atau error pada bagian log yang dibaca.</p>
                @endif
            @else
                <p>File log lokal tidak tersedia. Jika menggunakan kanal logging lain, periksa melalui alat monitoring yang sesuai.</p>
            @endif
        </section>
        <p class="monitor-disclaimer">Status ini hanya mencerminkan pemeriksaan dari dalam aplikasi. Bukan pemantauan server eksternal atau bukti bahwa email berhasil dikirim.</p>
    </div>
@endsection
