<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PortfolioReport
{
    public function build(Carbon $start, Carbon $end): array
    {
        $until = $end->copy()->addDay();
        $events = DB::table('analytics_events')->where('analytics_events.created_at', '>=', $start)->where('analytics_events.created_at', '<', $until);
        $pages = (clone $events)->where('event', 'page');
        $daily = (clone $pages)->selectRaw('date(created_at) as day, count(*) as views, count(distinct visitor) as visitors')
            ->groupByRaw('date(created_at)')->get()->keyBy('day');
        $series = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $day = $date->toDateString();
            $series[] = ['day' => $day, 'views' => (int) ($daily[$day]->views ?? 0), 'visitors' => (int) ($daily[$day]->visitors ?? 0)];
        }
        $groups = [];
        foreach (['Perangkat' => 'device', 'Sumber kunjungan' => 'source'] as $title => $field) {
            $groups[$title] = (clone $pages)->select($field)->selectRaw('count(*) as total')->groupBy($field)
                ->orderByDesc('total')->pluck('total', $field);
        }
        $groups['Proyek populer'] = (clone $events)->where('event', 'project')
            ->leftJoin('projects as p', 'p.id', '=', 'analytics_events.project_id')
            ->selectRaw('coalesce(p.title, target) as label, count(*) as total')
            ->groupByRaw('coalesce(p.title, target)')->orderByDesc('total')->limit(8)->pluck('total', 'label');
        $groups['Media sosial'] = (clone $events)->where('event', 'social')->selectRaw('target, count(*) as total')
            ->groupBy('target')->orderByDesc('total')->limit(8)->pluck('total', 'target');
        $groups['Sertifikat'] = (clone $events)->where('event', 'certificate')
            ->leftJoin('certificates as c', 'c.id', '=', 'analytics_events.certificate_id')
            ->selectRaw('coalesce(c.title, target) as label, count(*) as total')
            ->groupByRaw('coalesce(c.title, target)')->orderByDesc('total')->limit(8)->pluck('total', 'label');

        return [
            'series' => $series,
            'groups' => $groups,
            'active' => DB::table('analytics_events')->where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor'),
            'metrics' => $this->metrics($start, $until),
            'previous' => $this->metrics($start->copy()->subDays(count($series)), $start),
            'conversion' => $this->conversion($start, $until),
            'previousConversion' => $this->conversion($start->copy()->subDays(count($series)), $start),
            'chatMetrics' => $this->chatMetrics($start, $until),
            'stats' => $this->lifetime(),
        ];
    }

    private function conversion(Carbon $start, Carbon $until): array
    {
        $pages = DB::table('analytics_events as page')->where('page.event', 'page')
            ->where('page.created_at', '>=', $start)->where('page.created_at', '<', $until);
        $sessions = (clone $pages)->distinct()->count('page.visitor');
        $converted = $pages->whereExists(function ($query) use ($start, $until) {
            $query->selectRaw('1')->from('analytics_events as contact')
                ->where('contact.event', 'contact')
                ->whereColumn('contact.visitor', 'page.visitor')
                ->where(function ($order) {
                    $order->whereColumn('contact.created_at', '>', 'page.created_at')
                        ->orWhere(function ($sameSecond) {
                            $sameSecond->whereColumn('contact.created_at', '=', 'page.created_at')
                                ->whereColumn('contact.id', '>', 'page.id');
                        });
                })
                ->where('contact.created_at', '>=', $start)->where('contact.created_at', '<', $until);
        })->distinct()->count('page.visitor');

        return [
            'sessions' => $sessions,
            'converted' => $converted,
            'rate' => $sessions > 0 ? round(100 * $converted / $sessions, 1) : null,
        ];
    }

    private function chatMetrics(Carbon $start, Carbon $until): array
    {
        $incoming = ChatMessage::query()->where('from_admin', false)
            ->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $started = DB::table('chat_messages')->where('from_admin', false)
            ->select('conversation_id')->selectRaw('min(created_at) as started_at')
            ->groupBy('conversation_id')
            ->havingRaw('min(created_at) >= ? and min(created_at) < ?', [$start, $until]);
        $firstReplies = DB::query()->fromSub($started, 'started')
            ->leftJoin('chat_messages as replies', function (JoinClause $join) use ($until) {
                $join->on('replies.conversation_id', '=', 'started.conversation_id')
                    ->on('replies.created_at', '>=', 'started.started_at')
                    ->where('replies.from_admin', true)->where('replies.created_at', '<', $until);
            })
            ->select('started.conversation_id', 'started.started_at')->selectRaw('min(replies.created_at) as replied_at')
            ->groupBy('started.conversation_id', 'started.started_at');

        $conversations = $answered = $seconds = 0;
        foreach ($firstReplies->cursor() as $row) {
            $conversations++;
            if ($row->replied_at !== null) {
                $answered++;
                $seconds += Carbon::parse($row->started_at)->diffInSeconds(Carbon::parse($row->replied_at));
            }
        }

        $incomingCounts = $incoming->toBase()->selectRaw('count(*) as total, count(case when read_at is null then 1 end) as unread')->first();

        return [
            'conversations' => $conversations,
            'incoming' => (int) $incomingCounts->total,
            'unread' => (int) $incomingCounts->unread,
            'answered' => $answered,
            'averageSeconds' => $answered > 0 ? (int) round($seconds / $answered) : null,
        ];
    }

    private function lifetime(): array
    {
        $contacts = ContactMessage::query()->toBase()
            ->selectRaw('count(*) as total, count(case when created_at >= ? then 1 end) as recent, count(case when read_at is null then 1 end) as unread', [now()->subDays(7)])
            ->first();
        $conversations = Conversation::query()->toBase()
            ->selectRaw('count(*) as total, count(case when closed = false then 1 end) as active')->first();

        return [
            'Total pesan formulir' => (int) $contacts->total,
            'Pesan formulir 7 hari terakhir' => (int) $contacts->recent,
            'Pesan formulir belum dibaca' => (int) $contacts->unread,
            'Total percakapan chat' => (int) $conversations->total,
            'Percakapan chat aktif' => (int) $conversations->active,
            'Pesan chat belum dibaca' => ChatMessage::where('from_admin', false)->whereNull('read_at')->count(),
            'Akun admin' => User::where('is_admin', true)->count(),
        ];
    }

    private function metrics(Carbon $start, Carbon $until): array
    {
        $events = DB::table('analytics_events')->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $counts = $events->selectRaw(
            'count(distinct case when event = ? then visitor end) as visitors, count(case when event = ? then 1 end) as pages, count(case when event = ? then 1 end) as cv_views, count(case when event = ? then 1 end) as cv_downloads',
            ['page', 'page', 'cv_view', 'cv_download']
        )->first();

        return [
            'Sesi unik' => (int) $counts->visitors,
            'Halaman dibuka' => (int) $counts->pages,
            'Pratinjau CV' => (int) $counts->cv_views,
            'Unduhan CV' => (int) $counts->cv_downloads,
            'Pesan formulir' => ContactMessage::where('created_at', '>=', $start)->where('created_at', '<', $until)->count(),
        ];
    }
}
