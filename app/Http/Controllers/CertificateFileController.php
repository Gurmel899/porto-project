<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\AdminTwoFactor;
use App\Services\MediaFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateFileController
{
    public function __invoke(Certificate $certificate): BinaryFileResponse
    {
        abort_unless(($certificate->published && ! $certificate->archived) || app(AdminTwoFactor::class)->canPreview(request()), 404);
        $media = MediaFile::local($certificate->path, 'certificates', MediaFile::DOCUMENT_TYPES);
        abort_if($media === null, 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        if (request()->routeIs('certificates.image')) {
            abort_unless(in_array($media['mime'], MediaFile::IMAGE_TYPES, true), 404);

            return response()->file($media['path'], ['Content-Type' => $media['mime']] + $headers);
        }

        $extension = match ($media['mime']) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        };
        $name = (Str::slug($certificate->title) ?: 'sertifikat').'.'.$extension;

        return response()->download($media['path'], $name, ['Content-Type' => 'application/octet-stream'] + $headers);
    }
}
