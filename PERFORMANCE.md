# Agent #8 — Performance Optimizer

## Bottleneck dan perubahan
Laporan periode dashboard dan ekspor menjalankan agregasi terpisah untuk empat
identitas data: hitungan event dan visitor, hitungan pesan chat per status,
kontak lifetime dan percakapan lifetime. Pada PostgreSQL terkelola, setiap
round trip query tambahan berpotensi meningkatkan latensi.

- Gunakan agregasi kondisional COUNT(CASE WHEN ...) yang kompatibel dengan
  SQLite dan PostgreSQL. Pertahankan tipe integer, batas periode, status unread,
  definisi visitor unik, serta algoritme konversi dan respons pertama.
- Jangan cache laporan yang memuat status komunikasi; hasil tetap langsung dari
  database. Tidak ada migration atau perubahan indeks.
- Public assets hanya sekitar 156 KiB volume filesystem lokal; tidak ada Vite
  pada halaman aktif sehingga belum perlu penambahan build dependency.

## Benchmark terukur
Fixture sintetis: SQLite in-memory melalui Tests/Feature/ReportPerformanceTest.php,
query log dibatasi pada PortfolioReport::build(), periode satu hari dengan
event halaman berulang, CV, kontak, chat, serta admin.

| Metrik | Sebelum | Sesudah |
|---|---:|---:|
| Query report | 27 | 21 |
| Pengurangan round trip | — | 6 (22,2%) |

Baseline dua tes lulus; setelah optimasi sembilan tes terkait report/dashboard
lulus (95 assertion). Pengukuran adalah jumlah query, bukan klaim latensi
produksi. Verifikasi PostgreSQL staging dan p95 HTTP hosting masih diperlukan.
