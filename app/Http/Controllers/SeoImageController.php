<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SeoImageController
{
    public function __invoke(string $image): BinaryFileResponse
    {
        $path = PortfolioProfile::current()->seo[$image] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'seo/') && $disk->exists($path), 404);

        return response()->file($disk->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=3600']);
    }
}
