<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemMonitor;
use Illuminate\Http\Response;

class SystemMonitorController extends Controller
{
    public function __invoke(SystemMonitor $monitor): Response
    {
        return response()->view('admin.monitoring', $monitor->snapshot())
            ->header('Cache-Control', 'private, no-store');
    }
}
