<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Services\PortfolioReport;
use App\Services\ReportPdf;
use App\Services\ReportRows;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function csv(ReportRequest $request, PortfolioReport $report, ReportRows $formatter): StreamedResponse
    {
        [$start, $end] = $request->range();
        $rows = $formatter->build($report->build($start, $end), $start, $end);

        return response()->streamDownload(function () use ($rows, $formatter) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Bagian', 'Metrik', 'Nilai', 'Periode sebelumnya'], ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($output, array_map($formatter->csvCell(...), $row), ',', '"', '');
            }
            fclose($output);
        }, "laporan-portofolio-{$start->toDateString()}_{$end->toDateString()}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function pdf(ReportRequest $request, PortfolioReport $report, ReportRows $formatter, ReportPdf $pdf): Response
    {
        [$start, $end] = $request->range();
        $rows = $formatter->build($report->build($start, $end), $start, $end);

        return response($pdf->render($rows), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-portofolio-'.$start->toDateString().'_'.$end->toDateString().'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
