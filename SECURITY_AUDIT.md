# Audit keamanan Portofolio — 26 Desember 2026

**Agent #4 Security Auditor / Agent #5 Bug Fixer.** Cakupan: branch lokal `feat/experience-portfolio`, termasuk modul pengalaman, upload, komunikasi, analitik, SEO, backup dan monitoring. Audit berbasis kode, regresi SQLite in-memory, mail sintetis, dan smoke test localhost; bukan penetration test server produksi.

## Temuan & remediasi

| ID | Risiko / tingkat | File atau endpoint | Akar masalah dan perbaikan | Status |
|---|---|---|---|---|
| SEC-D01 | DoS dependensi (2 medium, 1 low) | `composer.lock` | CommonMark 2.11.0 → 2.11.1; Carbon 3.16.1 → 3.17.0; upgrade terbatas atas persetujuan pengguna. | Fixed: audit ulang 0 advisory |
| SEC-A01 | Sesi lama mengakses media draf (medium) | SessionController, AdminTwoFactor::canPreview | Ikat session password hash segera setelah login/OTP; validasi hash pada preview. | Fixed |
| SEC-A02 | Sesi sebelum aktivasi 2FA dapat kembali valid setelah disable (medium) | TwoFactorController | Ketika disable yang sah dengan password dan OTP, rotasi hash password yang sama dan remember token serta ikat ulang sesi kini. | Fixed |
| SEC-A03 | Percobaan password terdistribusi (medium) | POST /admin/login | Rate limit tambahan per akun (10 kegagalan/5 menit) dengan hash pengenal serta throttle IP. | Fixed |
| SEC-A04 | Preview chat dari sesi admin kedaluwarsa (medium) | ChatController | Wajib sesi admin/password/2FA yang masih valid; tolak preview stale. | Fixed |
| SEC-A05 | Truncation bcrypt (medium) | UpdateAccountRequest, CreateAdmin, SafePasswordLength | Batas 72 **byte**, bukan sekadar jumlah karakter, untuk password baru. | Fixed |
| SEC-M01 | Path traversal, symlink, tipe media tidak aman (medium) | MediaFile, asset controllers, PortfolioProfile, Skill | Validasi containment realpath, tolak symlink / traversal, allowlist MIME aktual untuk dokumen/gambar lama dan baru. | Fixed |
| SEC-M02 | Backup berpotensi berada dalam direktori web/media (medium) | PortfolioBackup, config/filesystems.php | Tolak lokasi overlap web root dan disk data; nonaktifkan generic signed private-disk serving yang tidak digunakan. | Fixed |
| SEC-I01 | Data sensitif dalam log SMTP; exception MIME dapat meninggalkan balasan pending (medium) | ContactResponder | Log kategori exception saja, simpan status gagal; tanpa payload atau alamat. | Fixed |
| SEC-I02 | Canonical/OG dipengaruhi Host (medium) | PublicSiteUrl, SearchEngineController, SEO partial | Gunakan APP_URL tervalidasi secara konsisten untuk canonical, sitemap, robots, social image. | Fixed |
| SEC-I03 | Karakter kontrol/NUL, output tidak tepercaya (medium) | ContactRequest, ContactReplyRequest | Tolak karakter kontrol berbahaya, pertahankan multiline; escaping Blade dan mass assignment diuji. | Fixed |
| SEC-I04 | Privacy GPC dan spam pencatatan CV (low/medium) | AnalyticsRecorder, portfolio-events.js | Hormati Sec-GPC/DNT; batasi pencatatan event CV 30/menit per HMAC IP tanpa memblokir unduhan; sanitasi error analitik. | Fixed |
| SEC-I05 | Formula spreadsheet lokal dan delimiter mailto (low) | ReportRows, contact-info partial | Neutralisasi prefix formula termasuk full-width; encode local part email sebelum membentuk URI. | Fixed |
| SEC-R01 | Clickjacking dan cache konten privat (medium) | SecurityHeaders, bootstrap/app.php | SAMEORIGIN, nosniff, referrer policy, CSP minimum frame-ancestors/base-uri/object-src; no-store/noindex pada admin dan chat. | Fixed |
| SEC-R02 | Host spoofing dan cookie produksi (medium) | bootstrap/app.php, config/session.php | TrustHosts exact APP_URL pada non-local; secure cookie default produksi dan HSTS hanya HTTPS produksi. | Fixed |
| SEC-R03 | SQL/isi pesan kontak dalam exception log (medium) | PortfolioController::store | Log pesan generik dan tipe exception, flash error aman; tidak mencatat binding SQL. | Fixed |

Advisory dependensi: [CommonMark GHSA-3jp3-hwvj-8g9p](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p), [Carbon GHSA-5cvh-686p-h46c](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5cvh-686p-h46c), [Carbon GHSA-3hfg-7jjg-93f8](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-3hfg-7jjg-93f8).

## Bukti verifikasi

- 116 tes Laravel lulus (1.374 assertions), 8 tes JavaScript lulus, Pint 162 file lulus, `git diff --check` bersih.
- `composer audit --locked`: 0 advisories dan 0 paket abandoned pada waktu audit.
- Smoke test Windows → WSL: homepage, login, live chat, sitemap, robots, foto profil, dan CV HTTP 200; guest dashboard/monitoring HTTP 302; dokumen pengalaman tidak ada HTTP 404; POST kontak kosong tanpa CSRF HTTP 419.
- Header keamanan homepage dikonfirmasi melalui HTTP. Trusted Host produksi dan HSTS diuji terisolasi.
- `.env` diabaikan Git, bukan tracked; izin lokal 0600. Pemindaian source untuk nilai APP_KEY dan password SMTP tanpa menampilkan rahasia tidak menemukan kecocokan.
- PHP dan Laravel tidak di-upgrade; tidak mengubah migration, database aktif, akun asli, atau konfigurasi .env. Tidak mengirim email nyata. Tidak deploy, commit, atau push.

## Gate deployment yang masih belum diverifikasi (Agent #6)

- Hosting belum tersedia: TLS dan domain pasti belum diuji. Tetapkan APP_ENV=production, APP_DEBUG=false, APP_URL=https://domain-resmi, SESSION_SECURE_COOKIE=true. TrustHosts menolak host lain; konfigurasi reverse proxy berdasarkan IP tepercaya saja, bukan semua proxy.
- Web root wajib `public/`, bukan root proyek; konfigurasi server untuk menolak dotfile, artefak backup, dan file kode privat. Verifikasi akses negatif dan header pada web server.
- Aktifkan 2FA admin secara manual, simpan recovery code secara privat; pastikan kunci aplikasi, password database, dan SMTP hanya di secret store hosting, akses database least privilege.
- Worker kontinu dan pemantauan uptime dari luar server belum disiapkan; sebelumnya job uji satu kali lulus. Gunakan supervisor/scheduler sesuai platform.
- Backup ZIP berisi data sensitif dan belum terenkripsi; simpan di storage privat/terenkripsi dan verifikasi restore ke database baru yang terisolasi.
- Audit Composer berulang karena advisory berubah. Tidak ada node_modules atau lockfile npm di checkout; frontend utama memakai asset statis. Jika Vite/NPM diperlukan untuk build, generate lockfile dan audit dengan persetujuan terpisah.
- CSP saat ini minimum yang kompatibel dengan asset inline; strict nonce-based CSP dan pengujian browser/hosting menyeluruh merupakan hardening lanjutan.
- Tidak ada jaminan bebas semua kerentanan; hasil ini adalah gate lokal berdasarkan cakupan dan bukti pengujian saat audit.
