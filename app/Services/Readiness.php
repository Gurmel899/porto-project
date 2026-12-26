<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class Readiness
{
    public function isReady(): bool
    {
        try {
            if (app()->isDownForMaintenance()) {
                return false;
            }

            // Read-only probe; no session, email, queue, or user data is accessed.
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
