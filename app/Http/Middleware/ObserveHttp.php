<?php

namespace App\Http\Middleware;

use App\Services\OperationalTelemetry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ObserveHttp
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Str::uuid();
        $request->attributes->set('portfolio_request_id', $id);
        $start = hrtime(true);
        $response = $next($request);
        $response->headers->set('X-Request-ID', $id);

        // Exclude synthetic health probes and dashboard polling from traffic metrics.
        if (! $request->is('up', 'ready', 'admin/monitoring')) {
            app(OperationalTelemetry::class)->request($request, $response->getStatusCode(), (hrtime(true) - $start) / 1000000);
        }

        return $response;
    }
}
