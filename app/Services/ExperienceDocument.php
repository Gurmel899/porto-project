<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ExperienceDocument
{
    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function validPath(?string $path): bool
    {
        return is_string($path) && preg_match('#\Aexperience/[a-f0-9]{40}\.(pdf|jpg|png|webp)\z#D', $path) === 1;
    }

    public function store(UploadedFile $file): string
    {
        $extension = self::MIME_EXTENSIONS[$file->getMimeType()] ?? null;
        if ($extension === null) {
            throw ValidationException::withMessages(['document' => 'Format dokumen tidak didukung.']);
        }
        $name = bin2hex(random_bytes(20)).'.'.$extension;
        $path = Storage::disk('local')->putFileAs('experience', $file, $name, ['visibility' => 'private']);
        if (! $path) {
            throw ValidationException::withMessages(['document' => 'Berkas gagal disimpan. Silakan coba kembali.']);
        }

        return $path;
    }

    public function exists(?string $path): bool
    {
        if (! self::validPath($path)) {
            return false;
        }
        $disk = Storage::disk('local');
        $folder = $disk->path('experience');
        $file = $disk->path($path);
        $root = realpath($disk->path(''));
        $resolved = realpath($file);

        return $root !== false && $resolved !== false
            && ! is_link($folder) && ! is_link($file)
            && str_starts_with($resolved, $root.DIRECTORY_SEPARATOR.'experience'.DIRECTORY_SEPARATOR)
            && is_file($resolved);
    }

    public function delete(?string $path): void
    {
        try {
            if ($this->exists($path) && ! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Gagal membersihkan dokumen pengalaman lama.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
