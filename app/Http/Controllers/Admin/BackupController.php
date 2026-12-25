<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\BackupRequest;
use App\Services\PortfolioBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController
{
    public function index(PortfolioBackup $backup): Response
    {
        try {
            $supported = $backup->supported();
            $archives = $backup->archives();
            $available = true;
        } catch (Throwable) {
            $supported = $available = false;
            $archives = [];
        }

        return response()->view('admin.backups', compact('archives', 'supported', 'available'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(BackupRequest $request, PortfolioBackup $backup): RedirectResponse
    {
        try {
            $backup->create();
        } catch (Throwable) {
            // Never include process output, database configuration or credentials.
            Log::warning('Pembuatan backup portofolio gagal.');

            return to_route('admin.backups.index')->withErrors(['backup' => 'Backup gagal. Periksa PostgreSQL, pg_dump, ekstensi ZIP, dan izin penyimpanan.']);
        }

        return to_route('admin.backups.index')->with('success', 'Backup database dan media berhasil dibuat.');
    }

    public function download(BackupRequest $request, PortfolioBackup $backup, string $archive): BinaryFileResponse
    {
        $file = $backup->file($archive);
        abort_if($file === null, 404);

        return response()->download($file, $archive, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
