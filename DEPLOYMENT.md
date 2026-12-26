# Release & deployment produksi

Agent #6 — Release & DevOps. Ini **panduan, bukan deployment yang sudah dilakukan**.
Domain, provider, akses SSH, TLS, kapasitas, dan PostgreSQL hosting belum diketahui.
Semua contoh `deploy/` berisi placeholder, bukan konfigurasi aktif.

## 1. Persiapan

| Kebutuhan | Rekomendasi |
|---|---|
| Runtime | Linux VPS/PHP hosting dengan PHP CLI dan FPM 8.4 (8.4.29 diuji lokal), Composer 2, OpenSSL, PDO PostgreSQL, fileinfo, mbstring, DOM/XML, tokenizer, ZIP, GD, cURL; CLI pcntl untuk worker. |
| Database | PostgreSQL terkelola/privat, akun khusus basis data aplikasi (bukan superuser), izin DDL secukupnya untuk migrasi. Batasi akses jaringan. Gunakan TLS verify-full dan CA provider untuk DB remote bila tersedia. |
| Web | DNS/domain final, HTTPS valid, document root **public/**. Jangan deploy pada hosting yang tidak dapat membatasi akses publik ke public/. |
| Backup | Ruang privat untuk DB/media/arsip ZIP, pg_dump/pg_restore kompatibel dengan server, dan uji restore DB baru. |
| Worker | Process manager systemd **atau** Supervisor; worker terpisah dari antrean bisnis. Bila provider tidak menyediakan worker kontinu, status worker harus tetap belum terverifikasi. |

Periksa versi CLI/FPM, `composer check-platform-reqs --no-dev`, kuota disk,
pg_dump/pg_restore, izin storage, koneksi DB dan outbound SMTP/TLS. File upload
saat ini maksimal 2 MB atau kurang (sesuai jenis); galeri total maksimum 7 MB.
Contoh FPM/Nginx memakai batas POST 9 MB untuk overhead multipart.

## 2. Konfigurasi dan aset

- Pin commit/tag rilis, simpan ID rilis, hasil CI, dan catatan kompatibilitas
  migration. Tes terisolasi SQLite in-memory, mail array, dan log testing,
  tidak pernah menggunakan PostgreSQL aktif.
- Gunakan `deploy/production.env.example` sebagai referensi saja. Isi secret
  melalui fasilitas privat hosting; simpan .env di luar Git dan web root,
  hanya terbaca oleh akun deployment/runtime yang berwenang. APP_ENV=production,
  APP_DEBUG=false, APP_URL=https://domain-resmi, SESSION_SECURE_COOKIE=true,
  SESSION_HTTP_ONLY=true. APP_URL harus persis host resmi; TrustHosts tidak
  menerima domain lain. Pertahankan APP_KEY existing untuk data terenkripsi
  (termasuk 2FA). Buat key sekali hanya untuk instalasi benar-benar baru tanpa
  data, **jangan key:generate pada upgrade/restore**. Pada upgrade, pertahankan pula
  identitas SESSION_COOKIE/CACHE_PREFIX dan target DB kecuali perubahan tersebut
  sengaja dijadwalkan (dapat mereset sesi/cache/heartbeat).
- Setelah persetujuan pemasangan paket, gunakan
  `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`
  dari composer.lock. Jangan composer update di server atau composer setup
  (setup hanya untuk checkout baru; menolak .env existing, membuat key sekali, dan tidak menjalankan migrasi/NPM). Periksa
  `composer audit --locked` dan `composer check-platform-reqs --no-dev`.
- Entry point portofolio/admin memakai aset statis dari public/. Welcome Blade
  yang tidak dirutekan masih berisi @vite; belum ada lockfile NPM. **Vite/NPM
  tidak diperlukan untuk entry point aktif.** Jika suatu fitur nanti memakai
  @vite, siapkan lockfile NPM dan audit dalam perubahan terpisah yang disetujui,
  kemudian npm ci dan npm run build di CI; distribusikan public/build, bukan
  menjalankan dev server Vite pada hosting.
- Awali mailer array untuk smoke test tanpa pengiriman. Setelah konfigurasi
  SMTP disetujui, uji SMTP melalui admin monitoring (tanpa email). Jangan
  memasukkan App Password di source/URL/log; handshake bukan bukti email masuk inbox.

### Contoh rilis berversi di VPS

```text
/srv/portfolio/
  releases/<release-id>/      kode, vendor, public, bootstrap/cache per rilis
  shared/
    .env                      konfigurasi privat yang dipertahankan
    storage/                  app/private, app/backups, logs, framework
  current -> releases/<release-id>
```

Siapkan tautan release/.env dan release/storage menuju shared/.env dan
shared/storage pada **rilis baru**, tidak menghapus storage aktif. Data existing
dipindahkan hanya setelah backup/copy terverifikasi. Pertahankan folder Laravel
app/private, app/public, framework/cache/data, sessions, views, logs. Maintenance
file tersimpan di storage bersama; cache konfigurasi/rute per rilis.
Akun runtime (mis. portfolio) hanya dapat menulis storage dan bootstrap/cache,
tidak source/vendor. Nginx hanya perlu akses baca/traverse public/. .env mode
0600 atau 0640 dengan grup aplikasi terbatas. Cache konfigurasi mungkin memuat
credential; tidak boleh dipublikasikan sebagai artifact. Backup folder 0700,
arsip 0600, terpisah dari disk media/web root. Jangan mengekspos app/private
melalui symlink publik. Hindari chmod -R 777.

- Nginx dan FPM: `deploy/nginx/portfolio.conf.example` dan
  `deploy/php-fpm/portfolio.conf.example`; sesuaikan domain, akun, PHP/socket,
  release path, sertifikat. Provision sertifikat valid terlebih dahulu
  menggunakan mekanisme resmi provider (contoh DNS challenge). Jalankan
  nginx -t dan php-fpm8.4 -t pada host sebelum meminta izin reload. Sesuaikan kapasitas
  FPM sesuai RAM. Backup admin berjalan sinkron dan pg_dump dapat berlangsung
  hingga 120 detik ditambah validasi/ZIP; jika batas waktu provider lebih pendek,
  jangan mengklaim backup dashboard berfungsi sebelum diuji. Gunakan backup privat
  dari mekanisme resmi hosting bila diperlukan.
- PHP hosting/Apache: panel document root ke public/, rewrite Laravel
  public/.htaccess, PHP 8.4 dan HTTPS. Jangan menyalin root proyek/.env ke
  public_html. Jika provider tidak memungkinkan public/ sebagai satu-satunya
  web root, jangan deploy.
- Proxy/CDN: contoh VPS terminasi TLS langsung. Jika hosting memakai reverse
  proxy, batasi origin ke proxy tepercaya dan konfigurasi trusted proxies
  pada Laravel berdasarkan IP provider (bukan wildcard). Pastikan Laravel
  mengenali HTTPS, cookie secure, host/canonical benar. Infrastruktur/proxy
  perlu persetujuan perubahan.

## 3. Urutan rilis manual

**Gate**: jangan deploy, instal/upgrade paket, ubah .env/infra, mulai/hentikan
layanan atau migrate produksi sebelum pemilik menyetujui target dan ruang lingkup.
Perintah hanya referensi, bukan script deployment otomatis.

1. **Pre-deploy**: CI hijau, review migration additive/backward-compatible,
   uji versi baru pada PostgreSQL staging terpisah, catat release-id lama,
   status worker, kuota. Verifikasi izin DB, PHP CLI/FPM serta TLS.
2. **Backup/recovery**: buat backup PostgreSQL + media melalui prosedur
   [BACKUP.md](BACKUP.md) dengan otorisasi. Quiesce penulisan/maintenance agar
   media dan DB konsisten. ZIP berisi data privat dan belum terenkripsi;
   simpan di penyimpanan privat/terenkripsi. Simpan APP_KEY terpisah.
   Verifikasi checksum dan restore ke DB **baru**; jika backup/restore gagal,
   jangan lanjutkan rilis berisiko.
3. **Siapkan rilis baru**: checkout/build commit di luar document root aktif,
   tautkan storage/.env yang tepat, verifikasi hak akses; gunakan staging
   untuk tes. Jangan jalankan test suite terhadap DB produksi.
4. **Jendela rilis**: bila downtime disetujui, aktifkan maintenance rilis aktif
   via php artisan down. Hentikan worker secara graceful melalui process
   manager setelah job selesai, bukan kill -9/purge queue. Periksa
   php artisan migrate:status. Hanya untuk schema yang telah disetujui
   dan backup terverifikasi, jalankan php artisan migrate --force pada rilis
   baru dan DB yang benar. Tanpa persetujuan migrasi, tahan rilis.
5. **Cache**: .env final dan schema benar, jalankan php artisan config:cache,
   php artisan route:cache, php artisan view:cache. Jika gagal, jangan alihkan
   rilis. Setelah perubahan .env, bangun ulang cache config. Hindari
   cache:clear/optimize:clear produksi tanpa menilai dampak ke lock/rate limit,
   heartbeat, dan cache operasional.
6. **Alih release**: proses release manager/provider mengganti symlink current
   secara atomik dan mencatat target sebelumnya. Validasi Nginx/FPM sebelum
   reload; reload PHP-FPM sesuai provider/OPcache, restart worker agar membaca
   kode/config baru. php artisan queue:restart juga meminta exit graceful via
   cache, tetapi membutuhkan process manager aktif yang akan restart.
7. **Smoke test**: pastikan aplikasi boot, lalu php artisan up jika maintenance
   sebelumnya disetujui. Periksa HTTPS eksternal, jalankan smoke test di bawah,
   rollback terkontrol bila gagal. Catat commit, status migration/heartbeat,
   error log terbaru, waktu downtime. Jangan hapus rilis lama/backup sampai
   verifikasi dan kebijakan retensi disetujui.

| Smoke test pada domain final | Ekspektasi |
|---|---|
| Homepage dan aset statis/media yang memang publik | 200, HTTPS, tampilan responsif. |
| /up | 200 bila Laravel boot, bukan bukti DB/SMTP/worker sehat. |
| /ready | 200 bila kueri database read-only berhasil; 503 bila belum siap. |
| /admin/login, /live-chat, /sitemap.xml, /robots.txt | 200; sitemap/canonical host resmi. |
| /admin/dashboard, /admin/monitoring tanpa login | Redirect ke login; tidak ada data admin. |
| /.env, /composer.json, /storage/app/private/, /storage/app/backups/, file .php selain front controller | Ditolak 403/404 atau koneksi ditolak. Cek status, jangan unduh isi file. |
| Media draf dan dokumen pengalaman privat | Guest/non-admin tidak bisa mengakses tanpa publikasi yang sah. |
| POST web tanpa CSRF | 419, ditolak. |
| Admin | Login/2FA, cookie secure, tanpa stack trace/debug. |
| Monitoring | DB, schema, cache, storage, log, heartbeat aktual; SMTP manual tanpa kirim email. |

Jangan mengirim mail/pesan nyata, membuat akun, mengubah data pengguna, atau
restore DB hanya demi smoke test tanpa persetujuan terpisah. Instalasi baru
memerlukan akun admin yang dibuat privat melalui php artisan admin:create
setelah disetujui, tanpa credential default; aktifkan 2FA secara manual.

## 4. Worker dan log

- Gunakan **systemd atau Supervisor**, bukan keduanya untuk antrean yang sama.
  Contoh unit systemd: `deploy/systemd/portfolio-monitoring.service.example`
  dan `deploy/systemd/portfolio-default.service.example`. Sesuaikan path/user,
  validasi file unit aktual dengan systemd-analyze verify pada server, lalu
  minta persetujuan daemon-reload/start/enable.
- Alternatif Supervisor: `deploy/supervisor/portfolio.conf.example`; buat
  folder log privat, sesuaikan akun/path dan periksa sebelum apply. Worker
  khusus portfolio-monitoring memakai sleep 3, timeout 15 detik, tries 1;
  worker default bisnis opsional bila dibutuhkan. Retry_after harus melebihi
  timeout job (90 > 60 > 15).
- Verifikasi heartbeat monitoring baru (maksimal 45 detik) dan job uji lulus.
  Worker background WSL tidak otomatis berjalan di hosting. Cron satu menit
  tidak menjamin heartbeat 45 detik; jangan memalsukan indikator. Pilih
  fasilitas worker provider atau laporkan keterbatasannya. Belum ada scheduled
  task proyek yang butuh cron; bila ditambahkan, konfigurasi scheduler terpisah.
- Laravel LOG_CHANNEL=daily, LOG_LEVEL=warning, LOG_DAILY_DAYS=14 (sesuaikan
  retensi yang disetujui). Ini rotasi otomatis Laravel, jangan menambahkan
  logrotate terhadap file yang sama. Nginx template mencatat metode/path tanpa
  query string, IP, header. Jaga log Nginx/PHP privat; distro sering sudah
  merotasi /var/log/nginx/*.log, jangan definisikan dua aturan untuk file sama.
  Systemd output melalui journal, Supervisor membatasi log worker dengan rotasi
  internal. Log test terpisah. Jangan menghapus arsip lama tanpa izin retensi.
- Tambahkan pemantauan uptime eksternal HTTPS /up dan situs publik tanpa
  credential admin. Pantau error rate, latency, disk, antrean, backup;
  monitoring internal tidak membuktikan uptime eksternal.

## 5. Rollback

1. Jika migration belum berjalan, pertahankan/alihkan kembali release-id
   lama. Jika rilis baru aktif, koordinasikan maintenance, hentikan worker
   graceful, kembalikan symlink/version provider secara atomik; pertahankan
   storage/.env/APP_KEY yang sama. Bangun ulang config/route/view cache rilis
   lama, reload aplikasi dan restart worker, lalu smoke test.
2. Jika migration berhasil dijalankan, rollback **kode saja** hanya jika
   schema baru backward-compatible dan versi lama telah teruji di staging
   dengan schema itu. Jika tidak kompatibel, tahan traffic dan pertimbangkan
   perbaikan maju yang aman, atau prosedur recovery dengan approval.
3. Jangan migration rollback/fresh/refresh, drop DB, restore menimpa DB aktif,
   atau menghapus media untuk rollback rutin. Restore DB melalui
   [BACKUP.md](BACKUP.md) ke DB baru terisolasi dengan key asli dan mail nonaktif,
   verifikasi data/rilis; catat perubahan data sejak snapshot supaya tidak
   hilang. Pengalihan koneksi DB produksi wajib disetujui eksplisit.
4. Dokumentasikan alasan gagal, release-id akhir, status DB/migration, downtime,
   hasil smoke test, dan perbaikan. Pertahankan rilis lama dan backup sampai
   retensi disetujui.

## Gate akhir

Agent #6 menyiapkan panduan/konfigurasi contoh. Simulasi release pada salinan sementara tanpa .env/data asli lulus migration 21 file pada SQLite terisolasi, config:cache, route:cache, view:cache dan smoke HTTP production-like (termasuk penolakan host asing, CSRF dan akses .env). SQLite staging bukan pengganti verifikasi PostgreSQL hosting. Quality gate lokal 118 Laravel (1.385 assertions), 8 JavaScript, 19 referensi aset, Pint 162 file dan Composer audit 0 advisory lulus. Workflow GitHub belum dijalankan karena perubahan belum dipush.

Deployment nyata tetap **belum dilakukan dan belum terverifikasi** sampai domain, TLS, server, DB, recovery teruji, dan approval tersedia. Periksa sintaks pada host dengan binary, akun, dan lokasi yang sebenarnya sebelum memasang konfigurasi.
