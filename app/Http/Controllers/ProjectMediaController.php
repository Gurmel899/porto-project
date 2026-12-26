<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AdminTwoFactor;
use App\Services\MediaFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectMediaController
{
    public function __invoke(Project $project, string $slot): BinaryFileResponse
    {
        abort_unless(($project->published && ! $project->archived) || app(AdminTwoFactor::class)->canPreview(request()), 404);
        $path = $slot === 'cover' ? $project->thumbnail : ($project->gallery[$slot] ?? null);
        $media = MediaFile::local($path, 'projects', MediaFile::IMAGE_TYPES);
        abort_if($media === null, 404);

        return response()->file($media['path'], ['Content-Type' => $media['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
