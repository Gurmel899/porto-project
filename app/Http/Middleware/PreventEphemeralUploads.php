<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventEphemeralUploads
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('deployment.ephemeral_demo') && ($request->allFiles() !== [] || $request->routeIs('admin.backups.store'))) {
            abort(503, 'Upload dan backup belum tersedia pada penyimpanan sementara.');
        }

        return $next($request);
    }
}
