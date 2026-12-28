# Starter deploy Render Free + PostgreSQL eksternal

**Belum deploy.** Template ini adalah demonstrasi Laravel dengan data teks
persisten; fitur upload, backup lokal dan email nyata sengaja dibatasi karena
Render Free menggunakan disk sementara, memblokir SMTP, dan tidak menyediakan
worker kontinu. Jangan impor data/media asli sampai penyimpanan privat,
backup, dan email API benar-benar teruji. Tidak ada layanan berbayar di Blueprint.

## Persiapan
1. Review Agent #8, tes dan Docker build. Build dari commit yang bersih
   (Git archive, bukan workspace berisi .env dan unggahan lokal).
2. Buat proyek PostgreSQL baru di Neon atau Supabase pada Free plan. Untuk Neon
   pilih koneksi direct; untuk Supabase gunakan session pooler IPv4 port 5432
   jika direct IPv6 tidak dapat dicapai. Gunakan akun DB khusus aplikasi;
   jangan mengimpor database lokal tanpa persetujuan. SSL verify-full wajib.
3. Dari Render Dashboard buat Web Service Docker dari GitHub repo yang
   diizinkan, pilih Free, main, region dekat database; atau New Blueprint
   memakai render.yaml. Pastikan estimasi biaya nol dan tidak ada disk/worker
   berbayar. Auto deploy awal dimatikan sampai smoke test lulus.
4. Masukkan environment variables melalui Render Dashboard, bukan Git:

| Key | Nilai |
|---|---|
| APP_KEY | Buat satu kali melalui `php artisan key:generate --show` di terminal privat; jangan bagikan. Pertahankan key pada redeploy. |
| DB_URL | URI PostgreSQL privat yang diberikan provider, dengan query `?sslmode=verify-full` saja; hindari credential di command/log/chat. URI encoding password sesuai provider. |
| PORTFOLIO_RUN_MIGRATIONS | `true` hanya setelah owner setuju untuk DB/schema baru yang tepat; ubah ke `false` setelah inisialisasi. |
| APP_URL | Opsional: runtime memakai RENDER_EXTERNAL_URL secara default; bila custom domain, masukkan HTTPS host resmi. |
| DB_SEARCH_PATH | `portfolio_app` untuk schema aplikasi khusus Supabase; default lokal tetap public. |
| PORT | `10000` |
| APP_DEBUG | `false` |
| APP_ENV | `production` |

Render memberikan URL HTTPS pada layanan, bukan selalu nama yang diminta.
Laravel repo menggunakan DB_URL, bukan DATABASE_URL. Root CA sistem digunakan kecuali host Supabase yang memakai CA resmi 2021
(https://supabase-downloads.s3-ap-southeast-1.amazonaws.com/prod/ssl/prod-ca-2021.crt).
Sertifikat publik dibundel khusus koneksi Supabase; verifikasi hostname tetap wajib.
Fingerprint SHA-256: 80:70:25:AD:50:D4:ED:21:9D:2C:9C:7D:29:9C:00:4F:82:4E:B0:0C:F7:F6:5A:FE:F6:07:D0:7B:72:E6:CA:FA.
Bila provider tidak dapat diverifikasi, hentikan dan periksa konfigurasi CA,
jangan menurunkan keamanan SSL. Render build tidak membaca .env runtime.

## Admin dan verifikasi
- Buat akun melalui `php artisan admin:create` pada salinan checkout privat
  yang dikonfigurasi **hanya untuk DB hosted** (jangan menimpa .env lokal);
  Artisan meminta password secara tersembunyi. Free web service tidak memiliki
  shell interaktif. Jangan gunakan seeder atau akun default.
- Uji /up, /ready, /, /admin/login, /admin/dashboard, /sitemap.xml dan /robots.txt.
  Pastikan akses admin tanpa login ditolak; cek cookie Secure, HTTPS/HSTS,
  canonical dan tautan tidak mixed content, document root public/, .env 403/404.
  Jangan mengklaim rate limiting per client benar sebelum verifikasi sumber
  forwarded header dan proxy tepercaya. Konfigurasi ingress tidak mempercayai
  X-Forwarded-For sewenang-wenang.
- Status monitoring storage sementara tidak membuktikan persistensi. File
  upload dan backup creation di mode demo diblokir, SMTP menggunakan array
  (tidak mengirim), worker tidak dijalankan. Jangan memalsukan heartbeat.
- Untuk melengkapi fitur: refactor private-media abstraction ke object storage
  privat (misalnya Supabase), signed/authorized streaming, backup remote media,
  dan email API HTTPS; uji restart/redeploy tanpa kehilangan file. Worker
  kontinu tetap tidak tersedia di Free sehingga perlu desain yang jujur.
- Jangan publish isi test, pesan, dokumen privat, data admin atau secret.
- Render Free dapat tidur setelah 15 menit; data disk sementara hilang.
  Supabase Free dapat pause bila tidak aktif seminggu; Neon Free memiliki
  kuota compute/storage. Pantau masing-masing dashboard.

Dokumentasi resmi:
- https://render.com/docs/deploy-php-laravel-docker
- https://render.com/docs/free
- https://render.com/docs/blueprint-spec
- https://neon.com/docs/introduction/plans
- https://supabase.com/pricing

## Bukti build lokal (2026-12-28)
- Image `portfolio-render:agent08-local` berhasil dibuat dari snapshot kode
  tanpa .env, media privat, storage backup atau data database. PHP 8.4.29,
  Apache 2.4.72, Composer lock install dan platform requirements lulus.
- Smoke test container non-root dan tanpa akses jaringan eksternal menggunakan
  SQLite sintetis di container sementara: 21 migration, config/route/view
  cache, schema gate, dan readiness berhasil. Ini bukan PostgreSQL hosted.
- /up, /ready, homepage, /admin/login, /live-chat, /sitemap.xml, /robots.txt
  masing-masing HTTP 200; /admin/dashboard tanpa login 302; /.env 403;
  /composer.json 404. HSTS dengan proxy HTTPS sintetis lulus.
- Container menolak startup jika APP_KEY, APP_URL dan DB_URL privat belum
  dikonfigurasi. Driver pdo_pgsql tersedia; TLS ke provider dan PostgreSQL
  migration belum diuji. Render/Supabase/Neon belum diprovision.
