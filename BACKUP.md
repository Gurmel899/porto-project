# Backup dan pemulihan portofolio

Modul admin **Backup & Pemulihan** membuat ZIP privat PostgreSQL + media dengan
nama unik. Pembuatan dan unduhan memerlukan autentikasi admin, kata sandi saat
ini, CSRF, dan batas frekuensi permintaan. Backend memerlukan pg_dump, pg_restore,
PHP ZIP, dan izin tulis folder penyimpanan. Tidak ada layanan berbayar.

Arsip disimpan di storage/app/backups, di luar disk publik dan disk local.
Direktori menggunakan mode 0700; arsip menggunakan mode 0600. Download harus
melalui POST admin. ZIP **tidak dienkripsi**, berisi data pribadi termasuk hash kata sandi akun, data 2FA terenkripsi (jika
aktif), riwayat admin, dan pesan. Jangan commit, unggah ke tempat publik, atau kirim lewat email.
Simpan salinan offsite terenkripsi dan batasi akses OS ke folder backup. Tidak ada
penghapusan arsip otomatis. Pindahkan arsip lama secara manual sesuai kebijakan
retensi dan kapasitas penyimpanan.

Arsip mencakup:
- database.dump, PostgreSQL custom format (schema dan data, tanpa owner/ACL
  spesifik dan tanpa data tabel sesi, reset password, cache, dan antrean)
- media/, salinan folder portfolio, projects, certificates, skills, seo, testimonials, experience (termasuk dokumen pengalaman privat)
  dari disk local
- manifest.json, metadata format, timestamp UTC, SHA-256 database, jumlah file media

Tidak mencakup .env, APP_KEY, log, vendor, backup sebelumnya, atau folder lain.
Simpan APP_KEY dan konfigurasi asli secara terpisah dengan aman (diperlukan untuk
membaca rahasia 2FA atau data terenkripsi). Jangan menyertakan kunci tersebut di
ZIP atau membagikannya dengan arsip. Backup DB adalah snapshot konsisten
PostgreSQL; pengambilan media dan database tidak atomik. Lakukan backup saat
tidak ada perubahan konten, idealnya pada jendela pemeliharaan.

## Pemulihan uji (jangan jalankan pada database aktif)

1. Di komputer yang dipercaya, buat lokasi sementara privat yang baru dan
   ekstrak **arsip milik Anda sendiri**. Jangan menggunakan arsip dari sumber
   tidak dikenal.
2. Periksa manifest.json; cocokkan SHA-256 database.dump menggunakan
   sha256sum database.dump dan cek isi daftar dengan pg_restore --list database.dump.
3. Buat database PostgreSQL baru yang kosong dengan nama berbeda, misalnya
   porto_restore_test (sesuaikan host, port, dan user dengan PostgreSQL lingkungan
   pemulihan). Jangan gunakan database aktif. Otentikasi melalui prompt atau
   pgpass yang aman, bukan memasukkan password di perintah.
4. Jalankan pg_restore --single-transaction --exit-on-error --no-owner --no-acl
   --dbname=porto_restore_test database.dump. Jika perlu, gunakan parameter host,
   port, dan username yang sesuai.
5. Buat salinan proyek terpisah dengan versi kode yang cocok, APP_KEY cadangan
   yang sama, dan DB_DATABASE menuju database baru. Salin isi media/ ke
   storage/app/private/ salinan proyek tersebut. Jalankan aplikasi pemulihan
   dengan konfigurasi email nonaktif; jangan mengubah konfigurasi proyek aktif.
6. Verifikasi profil, gambar, sertifikat, CV, pesan, login/2FA dan fungsi aplikasi.
   Pengalihan produksi hanya dilakukan oleh administrator setelah verifikasi
   dan backup baru database aktif. Jangan menggunakan --clean atau mengganti
   database aktif dalam prosedur uji ini.

Tidak ada tombol restore yang menimpa database aktif; prosedur ini sengaja
memisahkan pemulihan uji dari pengalihan produksi.
