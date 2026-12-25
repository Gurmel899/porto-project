<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Small, dependency-free PDF 1.4 renderer for a text-only aggregate report.
 * The report uses built-in Courier and Helvetica, ASCII transliteration, and bounded pages.
 */
class ReportPdf
{
    public function render(array $rows): string
    {
        $pages = [];
        $chunks = [];
        $lines = [];
        $lastGroup = null;

        foreach ($rows as [$group, $label, $value, $previous]) {
            $line = $this->text((string) $label);
            if ($value !== null) {
                $line .= ': '.$this->text((string) $value);
            } elseif ($group !== 'Catatan') {
                $line .= ': -';
            }
            if ($previous !== null) {
                $line .= ' (sebelumnya: '.$this->text((string) $previous).')';
            }
            $parts = explode("\n", wordwrap($line, 80, "\n", true));
            $heading = $group !== $lastGroup;
            if ($lines && count($lines) + count($parts) + (int) $heading > 43) {
                $chunks[] = $lines;
                $lines = [];
                $heading = true;
            }
            if ($heading) {
                $lines[] = ['section', $this->text((string) $group).($group === $lastGroup ? ' (lanjutan)' : '')];
                $lastGroup = $group;
            }
            foreach ($parts as $part) {
                if (count($lines) === 43) {
                    $chunks[] = $lines;
                    $lines = [['section', $this->text((string) $group).' (lanjutan)']];
                }
                $lines[] = ['body', $part];
            }
        }
        if ($lines || ! $chunks) {
            $chunks[] = $lines;
        }

        $count = count($chunks);
        foreach ($chunks as $index => $chunk) {
            $stream = "0.12 0.18 0.25 rg\n".$this->line('Laporan Analitik Portofolio', 40, 800, 20, 'F2');
            $stream .= "0.30 0.36 0.42 rg\n".$this->line('Ringkasan agregat | Halaman '.($index + 1).' / '.$count, 40, 778, 10, 'F1');
            $stream .= "0.84 0.88 0.91 RG\n40 767 m 555 767 l S\n";
            $y = 744;
            foreach ($chunk as [$kind, $line]) {
                $section = $kind === 'section';
                $stream .= ($section ? '0.10 0.32 0.46 rg' : '0.12 0.18 0.25 rg')."\n";
                $stream .= $this->line($line, $section ? 40 : 52, $y, $section ? 12 : 10, $section ? 'F2' : 'F1');
                $y -= 16;
            }

            $pages[] = $stream;
        }

        return $this->document($pages);
    }

    private function text(string $value): string
    {
        return trim(preg_replace('/[^\x20-\x7E]+/', ' ', Str::ascii($value)) ?? '');
    }

    private function line(string $text, int $x, int $y, int $size, string $font): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return "BT /{$font} {$size} Tf 1 0 0 1 {$x} {$y} Tm ({$escaped}) Tj ET\n";
    }

    private function document(array $streams): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        foreach ($streams as $index => $stream) {
            $page = 5 + $index * 2;
            $contents = $page + 1;
            $kids[] = "{$page} 0 R";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contents} 0 R >>";
            $objects[$contents] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ', $kids).'] >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $number => $content) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$content}\nendobj\n";
        }

        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
