<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectMediaController
{
    public function __invoke(Project $project, string $slot): BinaryFileResponse
    {
        abort_unless(($project->published && ! $project->archived) || auth()->user()?->can('access-admin'), 404);
        $path = $slot === 'cover' ? $project->thumbnail : ($project->gallery[$slot] ?? null);
        $disk = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'projects/') && $disk->exists($path), 404);

        return response()->file($disk->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
