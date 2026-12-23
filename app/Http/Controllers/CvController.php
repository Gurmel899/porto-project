<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class CvController extends Controller
{
    public const PATH = 'portfolio/cv.pdf';

    public static function path(): ?string
    {
        $path = Storage::disk('local')->path(self::PATH);

        if (is_file($path)) {
            return $path;
        }

        return is_file(public_path('cv.pdf')) ? public_path('cv.pdf') : null;
    }

    public function show(): BinaryFileResponse
    {
        return $this->pdf(ResponseHeaderBag::DISPOSITION_INLINE);
    }

    public function download(): BinaryFileResponse
    {
        return $this->pdf(ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    private function pdf(string $disposition): BinaryFileResponse
    {
        $path = self::path();
        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition($disposition, 'CV-Gurmel-Singh.pdf');
    }
}
