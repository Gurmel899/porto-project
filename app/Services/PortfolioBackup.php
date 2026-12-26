<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class PortfolioBackup
{
    private const MEDIA_DIRECTORIES = ['portfolio', 'projects', 'certificates', 'skills', 'seo', 'testimonials', 'experience'];

    public function __construct(private PostgresBackupDumper $dumper) {}

    public function supported(): bool
    {
        return class_exists(ZipArchive::class) && $this->dumper->supported();
    }

    public function create(): string
    {
        if (! $this->supported()) {
            throw new RuntimeException('Backup memerlukan PostgreSQL dan ekstensi ZIP.');
        }

        $directory = $this->directory(true);
        $lockPath = $directory.DIRECTORY_SEPARATOR.'.backup.lock';
        if (is_link($lockPath)) {
            throw new RuntimeException('Lokasi backup tidak aman.');
        }

        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('Backup belum dapat dimulai.');
        }

        $work = null;
        try {
            if (! chmod($lockPath, 0600) || ! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Backup lain sedang dijalankan.');
            }

            $token = bin2hex(random_bytes(6));
            $name = 'portfolio-'.gmdate('Ymd\THis\Z').'-'.$token.'.zip';
            $candidate = $directory.DIRECTORY_SEPARATOR.'.work-'.$token;
            if (! mkdir($candidate, 0700)) {
                throw new RuntimeException('Tidak dapat menyiapkan folder backup.');
            }
            $work = $candidate;

            $dump = $work.DIRECTORY_SEPARATOR.'database.dump';
            $archive = $work.DIRECTORY_SEPARATOR.$name;
            $this->dumper->dump($dump);
            $this->makeArchive($archive, $dump);
            if (! chmod($archive, 0600)) {
                throw new RuntimeException('Tidak dapat mengamankan arsip backup.');
            }

            $target = $directory.DIRECTORY_SEPARATOR.$name;
            if (file_exists($target) || ! rename($archive, $target)) {
                throw new RuntimeException('Tidak dapat menyimpan backup.');
            }

            return $name;
        } finally {
            // Only this job's, explicitly named temporary files may be removed.
            if ($work !== null && is_dir($work) && ! is_link($work)) {
                foreach (['database.dump', 'pgpass', $name] as $file) {
                    $path = $work.DIRECTORY_SEPARATOR.$file;
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
                rmdir($work);
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function archives(): array
    {
        $directory = $this->directory();
        if (! is_dir($directory)) {
            return [];
        }

        $archives = [];
        foreach (scandir($directory, SCANDIR_SORT_DESCENDING) ?: [] as $name) {
            $path = $this->file($name);
            if ($path !== null) {
                $archives[] = ['name' => $name, 'bytes' => filesize($path), 'created' => filemtime($path)];
            }
        }

        return $archives;
    }

    public function file(string $name): ?string
    {
        if (! preg_match('/\Aportfolio-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{12}\.zip\z/', $name)) {
            return null;
        }

        $directory = $this->directory();
        $path = $directory.DIRECTORY_SEPARATOR.$name;
        if (is_link($path) || ! is_file($path)) {
            return null;
        }

        $resolved = realpath($path);

        return $resolved && dirname($resolved) === realpath($directory) ? $resolved : null;
    }

    private function directory(bool $create = false): string
    {
        // Outside both the public and Laravel's local (signed-file-serving) disks.
        $directory = (string) config('backup.path', storage_path('app/backups'));
        $canonical = $this->canonicalPath($directory);
        if ($canonical === null || is_link($directory)) {
            throw new RuntimeException('Lokasi backup tidak tersedia.');
        }
        foreach ([public_path(), Storage::disk('local')->path(''), Storage::disk('public')->path('')] as $diskPath) {
            $diskRoot = $this->canonicalPath($diskPath);
            if ($diskRoot === null || $this->overlap($canonical, $diskRoot)) {
                throw new RuntimeException('Lokasi backup harus terpisah dari disk media dan web root.');
            }
        }
        $directory = $canonical;
        if ($create && ! is_dir($directory) && ! mkdir($directory, 0700)) {
            throw new RuntimeException('Lokasi backup tidak tersedia.');
        }
        if ($create && ! chmod($directory, 0700)) {
            throw new RuntimeException('Lokasi backup tidak dapat diamankan.');
        }

        return $directory;
    }

    private function canonicalPath(string $path): ?string
    {
        $resolved = realpath($path);
        if ($resolved !== false) {
            return $resolved;
        }
        $parent = dirname($path);
        if ($parent === $path || $path === '' || in_array(basename($path), ['.', '..', ''], true)) {
            return null;
        }
        $root = $this->canonicalPath($parent);

        return $root === null ? null : rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.basename($path);
    }

    private function overlap(string $left, string $right): bool
    {
        return $left === $right || str_starts_with($left, rtrim($right, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
            || str_starts_with($right, rtrim($left, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
    }

    private function makeArchive(string $archive, string $dump): void
    {
        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Tidak dapat membuka ZIP backup.');
        }

        try {
            if (! $zip->addFile($dump, 'database.dump')) {
                throw new RuntimeException('Tidak dapat menambahkan database ke ZIP.');
            }

            $media = $this->addMedia($zip);
            $manifest = json_encode([
                'format' => 'portfolio-backup-v1',
                'created_utc' => gmdate(DATE_ATOM),
                'database_format' => 'postgresql-custom',
                'database_sha256' => hash_file('sha256', $dump),
                'media_files' => $media,
                'media_mount' => 'storage/app/private',
                'note' => 'Ephemeral session/cache/queue data excluded. App key and environment must be secured separately.',
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);

            if (! $zip->addFromString('manifest.json', $manifest) || ! $zip->close()) {
                throw new RuntimeException('Gagal menyelesaikan ZIP backup.');
            }
        } catch (Throwable $exception) {
            // Close a partially constructed archive, which create() removes.
            try {
                $zip->close();
            } catch (Throwable) {
                // Preserve the original failure.
            }
            throw $exception;
        }

        if ($zip->open($archive, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Arsip ZIP tidak valid.');
        }
        $zip->close();
    }

    private function addMedia(ZipArchive $zip): int
    {
        $root = realpath(Storage::disk('local')->path(''));
        if ($root === false) {
            return 0;
        }

        $count = 0;
        foreach (self::MEDIA_DIRECTORIES as $folder) {
            $path = $root.DIRECTORY_SEPARATOR.$folder;
            if (! is_dir($path)) {
                continue;
            }
            if (is_link($path)) {
                throw new RuntimeException('Folder media tidak aman untuk backup.');
            }

            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isLink() || ! $file->isFile()) {
                    continue;
                }
                $resolved = $file->getRealPath();
                if (! is_string($resolved) || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)) {
                    throw new RuntimeException('File media tidak aman untuk backup.');
                }
                $relative = substr($resolved, strlen($root) + 1);
                if (str_contains($relative, '\\') || ! $zip->addFile($resolved, 'media/'.$relative)) {
                    throw new RuntimeException('File media tidak dapat disalin.');
                }
                $count++;
            }
        }

        return $count;
    }
}
