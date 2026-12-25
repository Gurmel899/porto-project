@extends('layouts.admin')
@section('title', 'Backup & Pemulihan')
@section('content')
    <link rel="stylesheet" href="{{ asset('backup.css') }}">
    <div class="heading">
        <h1>Backup &amp; Pemulihan</h1>
        <a class="dashboard-link" href="{{ route('admin.dashboard') }}">Kembali ke Dashboard</a>
    </div>
    <p>Buat salinan PostgreSQL beserta media portofolio. Arsip mengandung data pribadi, hash kata sandi, dan data keamanan akun; simpan dengan aman.</p>

    <div class="backup-grid">
        <section class="card backup-card">
            <h2>Buat backup baru</h2>
            <small>{{ $supported ? 'PostgreSQL + ZIP siap' : 'Backup belum tersedia' }}</small>
            <p>Backup mencakup data profil, proyek, pesan, pengguna, dan folder media yang dikelola portofolio. Cache, sesi, antrean sementara, file konfigurasi serta kunci aplikasi tidak disertakan.</p>
            <form method="post" action="{{ route('admin.backups.store') }}" class="fields">
                @csrf
                <label>Kata sandi admin saat ini
                    <input type="password" name="current_password" autocomplete="current-password" required maxlength="255" @disabled(!$supported)>
                </label>
                <button class="primary" type="submit" @disabled(!$supported)>Buat backup</button>
            </form>
            <p><small>Sebaiknya lakukan saat aktivitas situs rendah. Salin juga arsip ke penyimpanan lain yang terenkripsi.</small></p>
        </section>

        <section class="card backup-card">
            <h2>Pemulihan aman</h2>
            <p>Database aktif tidak dapat ditimpa lewat dashboard. Pemulihan dilakukan di lingkungan terpisah dan hanya setelah memeriksa arsip.</p>
            <ol class="backup-steps">
                <li>Unduh arsip dari daftar di bawah dan ekstrak di komputer yang dipercaya.</li>
                <li>Periksa <code>manifest.json</code>, SHA-256 <code>database.dump</code> dan jalankan <code>pg_restore --list database.dump</code>.</li>
                <li>Buat database PostgreSQL baru yang kosong, misalnya <code>porto_restore_test</code>. Jangan memilih database aktif.</li>
                <li>Jalankan <code>pg_restore --single-transaction --exit-on-error --no-owner --no-acl --dbname=porto_restore_test database.dump</code> menggunakan koneksi DB yang sesuai.</li>
                <li>Di proyek pemulihan terpisah, salin isi <code>media/</code> ke <code>storage/app/private/</code>. Gunakan konfigurasi serta APP_KEY cadangan yang sesuai untuk data terenkripsi seperti rahasia 2FA. Kunci disimpan terpisah dari ZIP.</li>
                <li>Periksa data, media, login, dan aplikasi sebelum mempertimbangkan pergantian database produksi.</li>
            </ol>
        </section>
    </div>

    <section class="card backup-archives">
        <h2>Arsip backup</h2>
        @unless($available)
            <p>Lokasi penyimpanan backup tidak tersedia.</p>
        @else
            @forelse($archives as $archive)
                <article class="backup-archive">
                    <div>
                        <strong>{{ $archive['name'] }}</strong>
                        <small>{{ \Carbon\Carbon::createFromTimestamp($archive['created'])->setTimezone(config('app.display_timezone'))->format('d M Y H:i T') }} · {{ number_format($archive['bytes'] / 1024 / 1024, 2) }} MB</small>
                    </div>
                    <form method="post" action="{{ route('admin.backups.download', $archive['name']) }}">
                        @csrf
                        <label>
                            <span class="backup-password-label">Konfirmasi kata sandi</span>
                            <input type="password" name="current_password" autocomplete="current-password" required maxlength="255">
                        </label>
                        <button type="submit">Unduh ZIP</button>
                    </form>
                </article>
            @empty
                <p>Belum ada backup. Buat backup pertama untuk melindungi data Anda.</p>
            @endforelse
        @endunless
        <p><small>Arsip hanya dapat diunduh admin dengan konfirmasi kata sandi. File ZIP tidak terenkripsi; jangan bagikan ke publik.</small></p>
    </section>
@endsection
