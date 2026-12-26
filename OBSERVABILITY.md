# Agent #7 — Observability & SRE

## Sinyal dan batas pengukuran

* /up adalah liveness Laravel; /ready menguji SELECT 1 (tanpa sesi, email, antrean atau informasi sensitif). 200 siap, 503 tidak siap. Maintenance atau kegagalan bootstrap juga dapat menghasilkan 503. Readiness bukan bukti seluruh skema, file, dan worker sehat.
* X-Request-ID dibuat server untuk korelasi; ID dari klien tidak dipercaya. Log JSON harian observability-YYYY-MM-DD.log mencatat http.request (waktu, ID, nama rute tetap, metode, status, durasi ms) serta app.exception (kategori tetap, lokasi relatif dalam app bila ada, ID). Tidak menyimpan URL mentah, parameter, IP, cookie, header, email, isi form, SQL, exception message atau stack trace. Di production exception yang dapat dilaporkan menggunakan ringkasan aman ketimbang log exception mentah Laravel. Log aplikasi eksplisit dan error web server tetap perlu izin privat dan review.
* Dashboard admin menampilkan sampel 15 menit terakhir pada maksimum 512 KiB per file (hari ini dan kemarin), p95 nearest-rank, HTTP 4xx dan 5xx. /up, /ready dan GET monitoring tidak dihitung. Permintaan gagal sebelum Laravel tidak tercatat; tidak ada klaim uptime eksternal. Kurang dari 20 request atau hasil terpotong tidak dianggap sehat tanpa syarat.
* Ambang indikatif: 5xx tunggal = perhatian; minimal 3 respons 5xx atau 5% dari ≥20 request = tindakan; p95 ≥1000 ms dari ≥20 request = perhatian. Target produksi awal 99,5% ketersediaan bulanan (bukan status saat ini) dan p95 <1000 ms; ukur dari luar host setelah deploy. Jangan menyimpulkan SLA dari satu pemeriksaan.
* Log observability memakai rotasi harian 14 hari, izin 0600. Log pengujian tidak mencemari log layanan. Cadangkan secara privat bila diperlukan sebelum rotasi. Jangan unggah log ke repo.

## Runbook

1. Periksa dari luar host: curl --max-time 5 --fail https://DOMAIN/up, lalu /ready. Jika /up gagal: cek Nginx/PHP-FPM, HTTPS, DNS, deployment. Jika hanya /ready gagal: cek PostgreSQL, jaringan, kapasitas dan migration status; jangan jalankan migration/restore secara otomatis.
2. HTTP 5xx: catat waktu dan X-Request-ID, cek JSON observability (kategori/source) dan log Nginx/FPM privat; korelasikan dengan deploy. Reproduksi di staging; rollback ke release terakhir hanya dengan persetujuan dan tidak rollback data otomatis.
3. Worker: periksa heartbeat dan umur job di /admin/monitoring. Cek supervisor/systemd, koneksi cache/queue; restart unit spesifik setelah verifikasi. Jangan retry seluruh failed jobs tanpa review.
4. SMTP: jalankan Uji SMTP, tanpa email. Periksa persetujuan server dan riwayat balasan; jangan menyimpulkan inbox terkirim dari autentikasi saja.
5. Storage: cek filesystem, backup, izin. Jangan menghapus file pengunjung ataupun log mentah tanpa arsip/review.
6. Setelah pemulihan, ulangi probe dan tes jalur yang gagal. Catat waktu awal/akhir, dampak, penyebab, tindakan, dan pencegahan. Jangan menuliskan PII/secret.

## Hosting

Monitor eksternal belum dikonfigurasi karena domain/host belum ditentukan. Setelah deploy, aktifkan probe HTTPS tiap 1–5 menit pada URL publik dengan timeout 5 detik dan alert setelah 2 kegagalan berturut-turut (recovery 2 keberhasilan). Gunakan notifikasi yang disetujui; konfigurasi aplikasi tidak mengirim data ke pihak ketiga. CLI php artisan portfolio:readiness mengembalikan exit 0/1.
