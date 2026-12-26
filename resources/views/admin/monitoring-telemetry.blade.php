<section class="card monitor-logs">
    <div class="heading">
        <h2>Observability · 15 menit terakhir</h2>
        <span class="monitor-status monitor-{{ $telemetry['alert'] }}">
            {{ ['danger' => 'Perlu tindakan', 'warning' => 'Perlu perhatian', 'ok' => 'Di bawah ambang', 'neutral' => 'Sampel belum cukup'][$telemetry['alert']] }}
        </span>
    </div>
    <p>Respons HTTP Laravel (tidak termasuk probe kesehatan dan polling monitoring). Bukan uptime eksternal atau jumlah pengunjung unik.</p>
    <div class="monitor-log-counts">
        <div><span>Request</span><strong>{{ $telemetry['total'] }}</strong></div>
        <div><span>HTTP 5xx</span><strong>{{ $telemetry['errors'] }}</strong><small>{{ $telemetry['rate'] === null ? 'Belum diukur' : $telemetry['rate'].'%' }}</small></div>
        <div><span>HTTP 4xx</span><strong>{{ $telemetry['clients'] }}</strong></div>
        <div><span>Latensi p95</span><strong>{{ $telemetry['p95'] === null ? '—' : round($telemetry['p95']).' ms' }}</strong></div>
    </div>
    <p>{{ $telemetry['truncated'] ? 'Pembacaan dibatasi 512 KiB per file; angka hanya sampel.' : 'Ambang: minimal 20 request untuk evaluasi p95 (≥1 detik); ≥3 respons 5xx atau ≥5% dengan minimal 20 request memerlukan tindakan.' }}</p>
    <p>Health publik: <a href="{{ url('/up') }}" target="_blank" rel="noopener noreferrer">/up</a> (proses aplikasi), <a href="{{ route('health.ready') }}" target="_blank" rel="noopener noreferrer">/ready</a> (koneksi database). HTTP 503 berarti belum siap.</p>
    @if($telemetry['exceptions'])
        <div class="monitor-scroll"><table>
            <caption>Exception terakhir (metadata aman, bukan pesan mentah)</caption>
            <thead><tr><th>Waktu</th><th>Kategori</th><th>Lokasi</th><th>Request ID</th></tr></thead>
            <tbody>@foreach($telemetry['exceptions'] as $event)
                <tr><td>{{ now()->setTimestamp($event['at'])->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s T') }}</td><td>{{ $event['category'] }}</td><td>{{ $event['source'] ?? 'Tidak tersedia' }}</td><td><code>{{ $event['id'] ?? 'CLI / tidak tersedia' }}</code></td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</section>
