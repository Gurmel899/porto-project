# Portofolio | Laravel

Website portofolio profesional dengan panel admin untuk mengelola profil, pengalaman kerja, pendidikan, keahlian, proyek, layanan, sertifikat, testimoni, SEO, pesan kontak, dan live chat.

Dashboard menyediakan analitik, ekspor laporan PDF/CSV, keamanan admin (2FA dan audit aktivitas), backup PostgreSQL, serta monitoring sistem dengan heartbeat worker dan diagnosis log yang sudah disanitasi.

## Stack

- Laravel 13, PHP 8.4 yang telah diuji di WSL Ubuntu; Composer 2.
- PostgreSQL untuk lingkungan utama; SQLite in-memory hanya untuk pengujian.
- Blade, CSS, JavaScript statis pada `public/`. Halaman portofolio dan admin tidak memerlukan bundling Vite atau instalasi node_modules. Node 22 untuk tes JavaScript.
- Ekstensi PHP: pdo_pgsql, pdo_sqlite (tes), mbstring, fileinfo, openssl, dom, gd, zip, curl, intl; pg_dump/pg_restore yang kompatibel dengan server untuk backup.

## Instalasi checkout baru (development)

1. Clone repository, masuk ke direktori proyek, verifikasi PHP dan Composer.
2. Untuk checkout **baru tanpa .env**, jalankan `composer setup`. Perintah ini menginstal dependensi Composer dari lockfile, membuat .env dari template, dan menghasilkan APP_KEY sekali. Perintah menolak jika .env sudah tersedia. Tidak menginstal NPM atau menjalankan migration secara otomatis.
3. Konfigurasi `.env` secara lokal untuk database PostgreSQL yang telah disediakan. Jangan menyimpan password atau APP_KEY di Git. Jika proyek sudah mempunyai .env, **jangan** menjalankan ulang key generation atau menimpa file tersebut.
4. Periksa `php artisan migrate:status`, buat backup pada database yang sudah berisi data, lalu jalankan `php artisan migrate` hanya setelah menyetujui perubahan skema.
5. Untuk database baru dan jika belum ada admin, jalankan `php artisan admin:create`; masukkan password yang kuat melalui prompt. Aktifkan 2FA pada menu keamanan admin.
6. Jalankan server development:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Buka http://127.0.0.1:8000/ dan http://127.0.0.1:8000/admin/login.

> SMTP belum otomatis aktif hanya dengan konfigurasi aplikasi. Gunakan akun/konfigurasi SMTP resmi milik Anda dan uji koneksi melalui Monitoring Sistem. Simpan kredensial hanya secara lokal.

## Quality gate

Jalankan dari WSL atau Linux:

```bash
bash scripts/verify.sh
```

Skrip menggunakan database SQLite in-memory, mail array, kunci pengujian, serta cache terisolasi. Tidak menginstal dependensi, tidak menyentuh database utama, tidak mengirim email, dan tidak menjalankan deploy. Ia memverifikasi platform, Composer audit, tes Laravel, Laravel Pint, asset statis, dan tes JavaScript.

Untuk pengujian langsung, `composer test` menjalankan suite Laravel dengan pengamanan environment test. GitHub Actions menjalankan quality gate dari lockfile saat push atau pull request. Pipeline ini **tidak melakukan deploy** atau menggunakan secret produksi.

## Monitoring worker

Worker khusus monitoring dapat dijalankan lokal:

```bash
php artisan queue:work --queue=portfolio-monitoring --sleep=3 --tries=1 --timeout=15
```

Worker ini memproses job diagnostik saja; bukan antrean bisnis atau email. Lihat [MONITORING.md](MONITORING.md) untuk heartbeat, arsip log, dan batas verifikasi; [OBSERVABILITY.md](OBSERVABILITY.md) untuk readiness, log JSON, metrik, dan runbook insiden.

## Deployment dan keamanan

- [DEPLOYMENT.md](DEPLOYMENT.md): urutan rilis, konfigurasi hosting, pre-deploy gate, smoke test, dan rollback.
- [BACKUP.md](BACKUP.md): backup privat dan pemulihan terisolasi.
- [SECURITY_AUDIT.md](SECURITY_AUDIT.md): temuan dan perbaikan keamanan yang telah diuji.
- [AGENTS.md](AGENTS.md): kontrak alur delapan agent pengembangan.

Jangan jalankan `php artisan key:generate` di atas APP_KEY instalasi lama: kunci tersebut melindungi data terenkripsi termasuk secret 2FA. Hosting memerlukan HTTPS, web root `public/`, APP_DEBUG=false, domain APP_URL yang benar, backup eksternal privat dan worker tersupervisi. Deployment aktual memerlukan konfirmasi terpisah.
