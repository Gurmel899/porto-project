<?php

namespace App\Services;

use App\Models\ContactMessage;
use Carbon\CarbonPeriod;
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
        ];
    }

    private function metrics(Carbon $start, Carbon $until): array
    {
        $events = DB::table('analytics_events')->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $counts = (clone $events)->selectRaw('event, count(*) as total')->groupBy('event')->pluck('total', 'event');

        return [
            'Sesi unik' => $events->where('event', 'page')->distinct()->count('visitor'),
            'Halaman dibuka' => $counts['page'] ?? 0,
            'Pratinjau CV' => $counts['cv_view'] ?? 0,
            'Unduhan CV' => $counts['cv_download'] ?? 0,
            'Pesan masuk' => ContactMessage::where('created_at', '>=', $start)->where('created_at', '<', $until)->count(),
        ];
    }
}
