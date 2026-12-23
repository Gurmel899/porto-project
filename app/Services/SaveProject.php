<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveProject
{
    public function handle(Project $project, array $data): void
    {
        abort_if($project->archived, 409);
        $project->fill(array_intersect_key($data, array_flip($project->getFillable())));
        if ($data['remove_cover'] ?? false) {
            $project->thumbnail = null;
        }
        if (isset($data['cover'])) {
            $project->thumbnail = $this->store($data['cover']);
        }
        $gallery = array_diff_key($project->gallery ?? [], array_flip($data['remove'] ?? []));
        foreach ($data['images'] ?? [] as $image) {
            $gallery[] = $this->store($image);
        }
        $project->gallery = array_values($gallery);
        DB::transaction(function () use ($project, $data) {
            $project->save();
            $project->skills()->sync($data['skills'] ?? []);
        });
    }

    private function store(UploadedFile $image): string
    {
        return $image->store('projects', 'local') ?: throw ValidationException::withMessages(['images' => 'Gagal menyimpan gambar.']);
    }
}
