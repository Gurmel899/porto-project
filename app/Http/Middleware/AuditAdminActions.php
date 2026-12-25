<?php

namespace App\Http\Middleware;

use App\Services\AdminAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditAdminActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        $route = $request->route()?->getName();
        $response = $next($request);

        // Log only the administrative action and outcome, not any submitted content.
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) || str_starts_with((string) $route, 'admin.backups.download')) {
            app(AdminAudit::class)->record('admin.'.strtolower($request->method()), $userId, $route, $response->getStatusCode());
        }

        return $response;
    }
}
