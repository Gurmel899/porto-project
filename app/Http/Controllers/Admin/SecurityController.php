<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminTwoFactor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SecurityController
{
    public function index(Request $request, AdminTwoFactor $factor): Response
    {
        $available = $factor->available();
        $pending = $request->session()->get(AdminTwoFactor::SETUP);
        $secret = null;
        if ($available && ! $request->user()->two_factor_secret && is_array($pending) && $pending['expires'] > now()->timestamp && hash_equals($factor->marker($request->user()), $pending['marker'])) {
            $secret = Crypt::decryptString($pending['secret']);
        } else {
            $request->session()->forget(AdminTwoFactor::SETUP);
        }

        $encryptedCodes = $request->session()->pull('admin.two_factor.new_codes');
        $codes = is_string($encryptedCodes) ? json_decode(Crypt::decryptString($encryptedCodes), true) : [];
        $history = Schema::hasTable('admin_audit_logs')
            ? DB::table('admin_audit_logs as log')
                ->leftJoin('users', 'users.id', '=', 'log.user_id')
                ->select('log.event', 'log.route_name', 'log.http_status', 'log.created_at', 'users.name as actor')
                ->latest('log.id')->simplePaginate(20)
            : null;

        return response()->view('admin.security', compact('available', 'secret', 'codes', 'history'))
            ->header('Cache-Control', 'private, no-store');
    }
}
