<div class="monitor-snapshot" data-monitor-snapshot>
    <div class="monitor-snapshot-heading">
        <div>
            <strong>Snapshot sistem</strong>
            <p>Diperiksa {{ $checkedAt->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s T') }} &middot; {{ $durationMs }} ms</p>
        </div>
        <span class="monitor-status monitor-{{ $totals['danger'] ? 'danger' : ($totals['warning'] ? 'warning' : ($totals['neutral'] ? 'neutral' : 'ok')) }}">
            {{ $totals['danger'] ? 'Perlu tindakan' : ($totals['warning'] ? 'Perlu perhatian' : ($totals['neutral'] ? 'Sebagian belum terverifikasi' : 'Semua pemeriksaan lulus')) }}
        </span>
    </div>
    <div class="monitor-summary">
        @foreach(['ok' => 'Lulus', 'warning' => 'Perlu perhatian', 'danger' => 'Gagal', 'neutral' => 'Belum terverifikasi'] as $key => $label)
            <div class="card monitor-summary-card"><strong class="monitor-{{ $key }}">{{ $totals[$key] }}</strong><span>{{ $label }}</span></div>
        @endforeach
    </div>
    <div class="monitor-grid">
        @foreach($checks as $label => $check)
            <section class="card monitor-check">
                <h2>{{ $label }}</h2>
                <span class="monitor-status monitor-{{ $check['severity'] }}">{{ $check['status'] }}</span>
                <p>{{ $check['detail'] }}</p>
            </section>
        @endforeach
    </div>
    @if($checks['SMTP']['status'] === 'Belum dikonfigurasi')
        <section class="card">
            <h2>Aktivasi SMTP Gmail</h2>
            <p>Untuk Gmail, aktifkan Verifikasi 2 Langkah, buat App Password melalui akun Google, lalu simpan secara lokal di konfigurasi <code>MAIL_PASSWORD</code> pada file <code>.env</code>. Jangan menyalin kata sandi ke pesan atau Git.</p>
            <p>Sesudah menyimpan konfigurasi, perbarui cache konfigurasi Laravel bila aktif, lalu uji koneksi SMTP.</p>
            <a class="dashboard-link" href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Buka App Password Google &nearr;</a>
        </section>
    @endif
    @include('admin.monitoring-telemetry')
    <section class="card monitor-runtime">
        <h2>Runtime dan konfigurasi</h2>
        <dl>
            @foreach($runtime as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="card monitor-logs">
        <div class="heading"><h2>Ringkasan log aplikasi</h2><span class="monitor-status monitor-{{ !$logs['available'] ? 'neutral' : (array_sum($logs['recent_counts']) ? 'warning' : 'ok') }}">{{ !$logs['available'] ? 'Log belum tersedia' : (array_sum($logs['recent_counts']) ? 'Ada kejadian dalam 24 jam' : 'Tidak ditemukan pada sampel 24 jam') }}</span></div>
        <p>Log lokal: {{ $logs['files'] }} berkas dibaca, maksimal 256 KiB per berkas. {{ $logs['truncated'] ? 'Sebagian riwayat dipotong oleh batas pembacaan.' : 'Hanya berkas utama dan rotasi tanggal/bulan saat ini serta kemarin yang diperiksa.' }} Arsip historis tidak dihitung. Hitungan bukan jumlah insiden unik atau status gangguan aktif. Pesan mentah, stack trace, dan kredensial tidak ditampilkan.</p>
        @if($logs['available'])
            <div class="monitor-log-counts">
                @foreach($logs['recent_counts'] as $severity => $count)
                    <div><span>{{ $severity }}</span><strong>{{ $count }}</strong><small>24 jam &middot; {{ $logs['counts'][$severity] }} pada sampel log</small></div>
                @endforeach
            </div>
            @if($logs['recent'])
                <div class="monitor-scroll">
                    <table>
                        <caption>10 kejadian terakhir pada sampel log (termasuk riwayat lama)</caption>
                        <thead><tr><th>Waktu pada log ({{ config('app.timezone') }})</th><th>Level</th><th>Diagnosis aman</th></tr></thead>
                        <tbody>
                            @foreach($logs['recent'] as $index => $entry)
                                <tr><td>{{ $entry['time'] }}</td><td>{{ $entry['level'] }}</td><td>
                                    @if(isset($logs['details'][$index]))
                                        <details class="monitor-log-detail"><summary>{{ $logs['details'][$index]['category'] }} &middot; Lihat detail</summary>
                                            @if($logs['details'][$index]['source'])<p>Lokasi terdeteksi: <code>{{ $logs['details'][$index]['source'] }}</code></p>@endif
                                            <p>{{ $logs['details'][$index]['recommendation'] }}</p><small>Kategori indikatif dari log, bukan diagnosis pasti.</small>
                                        </details>
                                    @endif
                                </td></tr>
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
</div>
