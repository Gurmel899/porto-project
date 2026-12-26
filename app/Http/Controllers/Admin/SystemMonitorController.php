<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MonitorProbes;
use App\Services\SystemMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SystemMonitorController extends Controller
{
    public function __invoke(Request $request, SystemMonitor $monitor): Response
    {
        $partial = $request->query('partial') === '1';

        return response()->view($partial ? 'admin.monitoring-snapshot' : 'admin.monitoring', $monitor->snapshot())
            ->header('X-Portfolio-Monitor', $partial ? 'snapshot' : 'page')
            ->header('Cache-Control', 'private, no-store');
    }

    public function smtp(MonitorProbes $probes): RedirectResponse
    {
        return to_route('admin.monitoring')->with('success', $probes->checkSmtp()
            ? 'Koneksi SMTP berhasil. Tidak ada email yang dikirim.'
            : 'Koneksi SMTP belum berhasil. Periksa konfigurasi; tidak ada email yang dikirim.');
    }

    public function queue(MonitorProbes $probes): RedirectResponse
    {
        return to_route('admin.monitoring')->with('success', $probes->requestQueue()
            ? 'Job uji aman dimasukkan ke antrean monitoring. Tunggu worker menyelesaikannya.'
            : 'Job uji tidak ditambahkan. Periksa backend/cache atau tuntaskan job uji sebelumnya.');
    }
}
