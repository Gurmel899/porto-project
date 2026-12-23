<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use App\Services\AnalyticsRecorder;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class CvController extends Controller
{
    public const PATH = 'portfolio/cv.pdf';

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
        $profile = PortfolioProfile::current();
        $path = $profile->cvFile();
        abort_if($path === null, 404);

        if (! request()->isMethod('HEAD') && ! request()->hasHeader('Range')) {
            app(AnalyticsRecorder::class)->record(request(), $disposition === 'inline' ? 'cv_view' : 'cv_download');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition($disposition, 'CV-'.(preg_replace('/[^a-zA-Z0-9]+/', '-', Str::ascii($profile->name)) ?: 'Profil').'.pdf');
    }
}
