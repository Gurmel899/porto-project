<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateFileController
{
    public function __invoke(Certificate $certificate): StreamedResponse
    {
        abort_unless(($certificate->published && ! $certificate->archived) || auth()->user()?->can('access-admin'), 404);
        $disk = Storage::disk('local');
        abort_unless(str_starts_with($certificate->path, 'certificates/') && $disk->exists($certificate->path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        if (request()->routeIs('certificates.image')) {
            abort_unless(in_array($disk->mimeType($certificate->path), ['image/png', 'image/jpeg', 'image/webp'], true), 404);

            return $disk->response($certificate->path, null, $headers);
        }

        $name = (Str::slug($certificate->title) ?: 'sertifikat').'.'.$certificate->extension;

        return $disk->download($certificate->path, $name, $headers);
    }
}
