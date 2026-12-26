<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class MediaFile
{
    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public const DOCUMENT_TYPES = ['application/pdf', ...self::IMAGE_TYPES];

    /**
     * Resolve only a named private media namespace, never traversal, symlinks,
     * or arbitrary disk paths. MIME is inspected on the resolved local file.
     *
     * @return array{path: string, mime: string}|null
     */
    public static function local(mixed $path, string $directory, array $types): ?array
    {
        if (! is_string($path) || ! str_starts_with($path, $directory.'/')) {
            return null;
        }

        $root = realpath(Storage::disk('local')->path(''));

        return $root === false ? null : self::resolve($root, $path, $types);
    }

    /**
     * Only explicitly named bundled fallbacks are passed here by the model.
     *
     * @return array{path: string, mime: string}|null
     */
    public static function bundled(string $path, array $types): ?array
    {
        $root = realpath(public_path());

        return $root === false ? null : self::resolve($root, $path, $types);
    }

    private static function resolve(string $root, string $relative, array $types): ?array
    {
        $segments = explode('/', $relative);
        $path = $root;
        foreach ($segments as $segment) {
            if (! preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.-]*\z/D', $segment)) {
                return null;
            }

            $path .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($path)) {
                return null;
            }
        }

        $resolved = realpath($path);
        if ($resolved === false || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)
            || ! is_file($resolved) || ! is_readable($resolved)) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($resolved);

        return in_array($mime, $types, true) ? ['path' => $resolved, 'mime' => $mime] : null;
    }
}
