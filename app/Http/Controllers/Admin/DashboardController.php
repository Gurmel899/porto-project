<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\PortfolioReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportRequest $request, PortfolioReport $report): View
    {
        [$start, $end] = $request->range();

        return view('admin.dashboard', [
            ...$report->build($start, $end),
            'start' => $start,
            'end' => $end,
            'stats' => [
                'Total pesan' => ContactMessage::count(),
                'Pesan 7 hari terakhir' => ContactMessage::where('created_at', '>=', now()->subDays(7))->count(),
                'Akun admin' => User::where('is_admin', true)->count(),
            ],
            'messages' => ContactMessage::latest()->latest('id')->limit(5)
                ->get(['name', 'subject', 'created_at']),
        ]);
    }
}
