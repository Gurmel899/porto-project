<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsRecorder
{
    public function record(Request $request, string $event, ?string $target = null, ?string $source = null): void
    {
        $agent = strtolower($request->userAgent() ?? '');
        if ($request->user()?->is_admin || $request->header('DNT') === '1' || preg_match('/bot|spider|crawler|preview/', $agent)) {
            return;
        }

        $device = match (true) {
            str_contains($agent, 'ipad'), str_contains($agent, 'tablet'), str_contains($agent, 'android') && ! str_contains($agent, 'mobile') => 'Tablet',
            str_contains($agent, 'mobile'), str_contains($agent, 'iphone') => 'Ponsel',
            default => 'Desktop',
        };

        try {
            DB::table('analytics_events')->insert([
                'visitor' => hash_hmac('sha256', $request->session()->getId(), config('app.key')),
                'created_at' => now(),
                'event' => $event,
                'certificate_id' => $event === 'certificate' ? Certificate::published()->where('title', $target)->value('id') : null,
                'project_id' => $event === 'project' ? Project::published()->where('title', $target)->value('id') : null,
                'target' => $target,
                'source' => $event === 'page' ? ($source ?? 'Langsung') : null,
                'device' => $event === 'page' ? $device : null,
            ]);
        } catch (QueryException $exception) {
            report($exception);
        }
    }
}
