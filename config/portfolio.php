<?php

// Sample content until the portfolio has a persistent data source.
$projects = [
    ['title' => 'Ruang Baca', 'category' => 'Web', 'description' => 'Katalog buku dengan pencarian judul, daftar bacaan dan riwayat pinjaman.', 'stack' => 'Laravel / MySQL'],
    ['title' => 'Langkah', 'published' => false, 'category' => 'Mobile', 'description' => 'Jurnal perjalanan untuk mencatat rute, foto dan lokasi favorit.', 'stack' => 'Flutter / SQLite'],
    ['title' => 'Studio Senja', 'category' => 'Web', 'description' => 'Kalender reservasi studio dengan pilihan paket dan jadwal yang tersedia.', 'stack' => 'Laravel / Tailwind'],
];

$projects = array_values(array_filter($projects, fn (array $project): bool => $project['published'] ?? true));

return ['projects' => $projects, 'certificates' => []];
