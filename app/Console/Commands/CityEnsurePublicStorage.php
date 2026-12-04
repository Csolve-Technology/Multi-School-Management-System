<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CityEnsurePublicStorage extends Command
{
    protected $signature = 'city:ensure-public-storage
                            {--copy : Mirror files into public/storage instead of using a symlink}
                            {--force : Recreate the link/mirror even if public/storage already exists}';

    protected $description = 'Ensure pagebuilder/optionbuilder uploads are web-accessible via public/storage (cPanel-safe).';

    public function handle(): int
    {
        $target = storage_path('app/public');
        $link = public_path('storage');
        $uploads = $target . DIRECTORY_SEPARATOR . 'optionbuilder' . DIRECTORY_SEPARATOR . 'uploads';

        File::ensureDirectoryExists($uploads);

        $this->info('Target: ' . $target);
        $this->info('Web path: ' . $link);

        $force = (bool) $this->option('force');
        $preferCopy = (bool) $this->option('copy');

        if ($force && file_exists($link)) {
            if (is_link($link) || $this->isJunction($link)) {
                $this->removeLink($link);
            } elseif (is_dir($link) && !$this->looksLikeMirror($link, $target)) {
                $this->error('public/storage exists as a real directory with unexpected contents. Move it aside manually, then re-run.');
                return self::FAILURE;
            } elseif (is_dir($link)) {
                // Keep mirror dir; will refresh copy below when --copy
                $this->warn('public/storage is a directory mirror; refreshing files.');
            }
        }

        $ok = false;

        if (!$preferCopy && file_exists($link) && (is_link($link) || $this->isJunction($link) || is_dir($link))) {
            $ok = true;
            $this->line('public/storage already present (' . (is_link($link) || $this->isJunction($link) ? 'link' : 'directory') . ').');
        }

        if (!$preferCopy && !$ok) {
            try {
                if (PHP_OS_FAMILY === 'Windows') {
                    // Junction works without admin rights more often than symlink on Windows.
                    $cmd = 'cmd /c mklink /J "' . str_replace('/', '\\', $link) . '" "' . str_replace('/', '\\', $target) . '"';
                    exec($cmd, $out, $code);
                    $ok = $code === 0 && file_exists($link);
                } else {
                    $this->callSilent('storage:link', $force ? ['--force' => true] : []);
                    $ok = file_exists($link);
                    if (!$ok) {
                        @symlink($target, $link);
                        $ok = file_exists($link) || is_link($link);
                    }
                }
            } catch (\Throwable $e) {
                $this->warn('Symlink/junction failed: ' . $e->getMessage());
                $ok = false;
            }
        }

        if (!$ok || $preferCopy) {
            $this->warn('Using directory mirror (copy) — common on cPanel when symlinks are disabled.');
            File::ensureDirectoryExists($link);
            File::ensureDirectoryExists($link . DIRECTORY_SEPARATOR . 'optionbuilder' . DIRECTORY_SEPARATOR . 'uploads');
            File::copyDirectory($target, $link);
            $ok = is_dir($link);
        }

        // Probe readability
        $probeName = 'city-storage-probe.txt';
        $probeRelative = 'optionbuilder/uploads/' . $probeName;
        $probeDisk = $target . DIRECTORY_SEPARATOR . 'optionbuilder' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $probeName;
        $probePublic = $link . DIRECTORY_SEPARATOR . 'optionbuilder' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $probeName;
        @file_put_contents($probeDisk, 'ok ' . date('c'));
        if (is_dir($link) && !is_link($link) && !$this->isJunction($link)) {
            @copy($probeDisk, $probePublic);
        }

        $url = function_exists('pbPublicStorageUrl')
            ? pbPublicStorageUrl($probeRelative)
            : rtrim(config('app.url'), '/') . '/public/storage/' . $probeRelative;

        $readable = is_file($probeDisk) && (is_file($probePublic) || is_file($probeDisk));
        @unlink($probeDisk);
        if (is_file($probePublic) && realpath($probePublic) !== realpath($probeDisk)) {
            @unlink($probePublic);
        }

        if (!$ok || !$readable) {
            $this->error('Could not make public storage readable.');
            $this->line('Check permissions on storage/ and public/, and that APP_URL matches the live domain.');
            return self::FAILURE;
        }

        $this->info('Public storage is ready.');
        $this->line('Example media URL format: ' . $url);
        $this->line('Upload dir: ' . $uploads);
        $uploadCount = count(File::files($uploads));
        $this->line('Existing optionbuilder uploads: ' . $uploadCount);

        return self::SUCCESS;
    }

    private function isJunction(string $path): bool
    {
        if (PHP_OS_FAMILY !== 'Windows' || !file_exists($path)) {
            return false;
        }
        $attrs = @shell_exec('cmd /c fsutil reparsepoint query "' . str_replace('/', '\\', $path) . '"');
        return is_string($attrs) && stripos($attrs, 'Reparse Tag Value') !== false;
    }

    private function removeLink(string $path): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            @exec('cmd /c rmdir "' . str_replace('/', '\\', $path) . '"');
        } else {
            @unlink($path);
        }
    }

    private function looksLikeMirror(string $link, string $target): bool
    {
        return is_dir($link . DIRECTORY_SEPARATOR . 'optionbuilder')
            || is_dir($target . DIRECTORY_SEPARATOR . 'optionbuilder');
    }
}
