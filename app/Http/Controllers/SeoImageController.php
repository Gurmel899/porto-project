<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use App\Services\MediaFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SeoImageController
{
    public function __invoke(string $image): BinaryFileResponse
    {
        $path = PortfolioProfile::current()->seo[$image] ?? null;
        $media = MediaFile::local($path, 'seo', $image === 'favicon' ? ['image/png'] : ['image/jpeg', 'image/png']);
        abort_if($media === null, 404);

        return response()->file($media['path'], ['Content-Type' => $media['mime'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=3600']);
    }
}
