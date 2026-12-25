<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdminAudit
{
    public function record(string $event, ?int $userId = null, ?string $route = null, ?int $status = null): void
    {
        try {
            if (! Schema::hasTable('admin_audit_logs')) {
                return;
            }

            // Deliberately omit request payload, URL parameters, IP addresses, credentials and headers.
            DB::table('admin_audit_logs')->insert([
                'user_id' => $userId,
                'event' => $event,
                'route_name' => $route !== null && preg_match('/^admin\.[a-z0-9_.-]{1,100}$/D', $route) ? $route : null,
                'http_status' => $status,
                'created_at' => now(),
            ]);
        } catch (QueryException) {
            Log::warning('Unable to write administrative audit event.');
        }
    }
}
