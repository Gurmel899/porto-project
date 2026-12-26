<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\ContactMessage;
use App\Models\Conversation;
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
            'pendingContacts' => ContactMessage::doesntHave('sentReplies')->count(),
            'pendingChats' => Conversation::awaitingReply()->count(),
            'messages' => ContactMessage::select('id', 'name', 'subject', 'created_at', 'read_at')
                ->withExists('sentReplies')->latest()->latest('id')->limit(5)->get(),
        ]);
    }
}
