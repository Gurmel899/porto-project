# Monitoring sistem lokal

## Periksa dashboard

Buka `/admin/monitoring` sebagai admin. Auto-refresh 30 detik hanya membaca snapshot dan menjalankan pemeriksaan lokal. SMTP diuji manual tanpa mengirim email; hasil dianggap baru selama 15 menit. Laporan error menampilkan kategori dan saran indikatif, bukan pesan exception mentah.

## Worker khusus monitoring

Jalankan dari folder proyek:

```bash
php artisan queue:work --queue=portfolio-monitoring --sleep=3 --tries=1 --timeout=15
```

Worker ini tidak memproses antrean bisnis lain. Ia merekam heartbeat sekitar 10 detik sekali serta membuat job uji aman bila hasil sebelumnya lebih dari 5 menit. Dashboard hanya menganggap worker aktif jika heartbeat masih baru (maksimal 45 detik) dan job uji berhasil. Tidak ada email atau data pengguna yang dikirim oleh job uji.

Untuk menghentikan proses foreground gunakan Ctrl+C. Worker background yang sudah dijalankan di WSL dapat ditemukan dengan `pgrep -af 'artisan queue:work.*--queue=portfolio-monitoring'`; verifikasi perintah dan PID sebelum menghentikan proses yang tepat. Worker background lokal tidak otomatis hidup setelah WSL dimatikan. Produksi memerlukan supervisor atau service manager sesuai hosting dan worker untuk antrean bisnis yang dibutuhkan.

## Arsip log

Log aktif Laravel ada di `storage/logs/laravel.log` (atau file rotasi sesuai driver). Arsip manual berada di `storage/logs/archive/` dengan izin privat; tidak masuk hitungan dashboard. Jangan hapus log aktif secara paksa atau memublikasikan arsip, karena log historis mungkin memuat data sensitif. Log pengujian terpisah di `storage/logs/testing.log`. Riwayat audit admin pada database tidak diubah oleh rotasi file log.

Tidak ada klaim uptime eksternal. Status job uji tidak membuktikan seluruh antrean bisnis berjalan; konfigurasi ini harus diverifikasi ulang pada hosting.
