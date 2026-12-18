<?php
/**
 * Laravel 10 session handlers shipped here omit SessionHandlerInterface::create_sid().
 * PHP 8.4 treats that as a deprecation that Artisan/Ignition turns into a fatal error.
 *
 * Run from the app root: php scripts/cpanel-php84-session-compat.php
 */

$root = dirname(__DIR__);
$dir = $root . '/vendor/laravel/framework/src/Illuminate/Session';

if (!is_dir($dir)) {
    fwrite(STDERR, "ERROR: {$dir} not found. Upload vendor/ before deploy.\n");
    exit(1);
}

$method = <<<'PHP'

    /**
     * {@inheritdoc}
     *
     * Required by SessionHandlerInterface on PHP 8.4+.
     *
     * @return string
     */
    public function create_sid(): string
    {
        if (function_exists('session_create_id')) {
            $id = session_create_id();
            if (is_string($id) && $id !== '') {
                return $id;
            }
        }

        return bin2hex(random_bytes(20));
    }

PHP;

$patched = 0;
$skipped = 0;

foreach (glob($dir . '/*SessionHandler.php') ?: [] as $file) {
    $src = file_get_contents($file);
    if ($src === false) {
        fwrite(STDERR, "ERROR: could not read {$file}\n");
        exit(1);
    }

    if (strpos($src, 'function create_sid') !== false) {
        $skipped++;
        continue;
    }

    $pos = strrpos($src, '}');
    if ($pos === false) {
        fwrite(STDERR, "ERROR: could not patch {$file}\n");
        exit(1);
    }

    $src = substr($src, 0, $pos) . $method . "}\n";
    if (file_put_contents($file, $src) === false) {
        fwrite(STDERR, "ERROR: could not write {$file}\n");
        exit(1);
    }

    echo 'Patched ' . basename($file) . PHP_EOL;
    $patched++;
}

echo "PHP 8.4 session compat: patched {$patched}, already OK {$skipped}\n";
exit(0);
