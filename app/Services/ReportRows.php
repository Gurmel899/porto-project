<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class ReportRows
{
    public function build(array $report, Carbon $start, Carbon $end): array
    {
        $rows = [
            ['Periode', 'Mulai', $start->toDateString(), null],
            ['Periode', 'Sampai', $end->toDateString(), null],
            ['Periode', 'Zona waktu', config('app.timezone'), null],
        ];

        foreach ($report['metrics'] as $label => $value) {
            $rows[] = ['Metrik periode', $label, $value, $report['previous'][$label]];
        }

        $conversion = $report['conversion'];
        $previous = $report['previousConversion'];
        $rows[] = ['Konversi terlacak', 'Sesi unik yang membuka halaman', $conversion['sessions'], $previous['sessions']];
        $rows[] = ['Konversi terlacak', 'Sesi yang mengirim formulir setelah membuka halaman', $conversion['converted'], $previous['converted']];
        $rows[] = ['Konversi terlacak', 'Konversi (%)', $conversion['rate'], $previous['rate']];
        $rows[] = ['Catatan', 'Kontak sebelum pelacakan konversi, DNT/GPC, bot, dan admin tidak tercatat.', null, null];

        $chat = $report['chatMetrics'];
        $rows[] = ['Chat periode', 'Percakapan baru', $chat['conversations'], null];
        $rows[] = ['Chat periode', 'Pesan pengunjung masuk', $chat['incoming'], null];
        $rows[] = ['Chat periode', 'Pesan belum dibaca saat ini', $chat['unread'], null];
        $rows[] = ['Chat periode', 'Percakapan baru terbalas sampai akhir periode', $chat['answered'], null];
        $rows[] = ['Chat periode', 'Rata-rata respons pertama (detik)', $chat['averageSeconds'], null];
        $rows[] = ['Catatan', 'Respons pertama hanya percakapan baru terbalas sampai akhir periode.', null, null];
        $rows[] = ['Catatan', 'Percakapan dan pesan yang sudah dihapus tidak dihitung.', null, null];

        foreach ($report['stats'] as $label => $value) {
            $rows[] = ['Keseluruhan saat ini', $label, $value, null];
        }

        foreach ($report['groups'] as $group => $values) {
            foreach ($values as $label => $value) {
                $rows[] = [$group, $label, $value, null];
            }
        }

        foreach ($report['series'] as $day) {
            $rows[] = ['Tren harian', $day['day'].' - Halaman dibuka', $day['views'], null];
            $rows[] = ['Tren harian', $day['day'].' - Sesi unik', $day['visitors'], null];
        }

        return $rows;
    }

    public function csvCell(mixed $value): mixed
    {
        // Prefix formula-like text with an apostrophe; numeric metric values stay numeric.
        if (is_string($value) && preg_match('/^(?:[\p{Z}\p{C}]*[=+@＝＋＠－-]|[\t\r\n])/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
