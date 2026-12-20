<?php

declare(strict_types=1);

// Static only: do not load either application, its autoloader, .env or database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
$errors = [];
$checked = 0;

function source(string $path): string
{
    global $root;
    $contents = file_get_contents($root . '/' . $path);
    if ($contents === false) {
        throw new RuntimeException("Cannot read $path");
    }

    return str_replace("\r\n", "\n", $contents);
}

function checkCityFile(string $path): void
{
    global $errors, $checked;
    $contents = source($path);
    ++$checked;
    if ($path === 'config/education_bridge.php') {
        if (!str_contains($contents, "env('ZONE_INTEGRATION_ENABLED', false) === true")) {
            $errors[] = 'The city inbox must require explicit enablement';
        }
        $contents = str_replace(['ZONE_INTEGRATION_ENABLED', 'ZONE_CONNECTOR_DIR',
            'ZONE_CITY_OPERATORS', 'ZONE_SCHOOL_OPERATORS', 'scripts/zone/connector/Inbox.php'], '', $contents);
    }

    // Runtime paths, PHP namespaces, Zone configuration and schema identifiers.
    // The existing student field zone_of_birth is a geographic attribute.
    if (preg_match('~zone-platfrom|\bZone\\\\|\bzone[./]|\bzone_(?!of_birth\b)~i', $contents)) {
        $errors[] = "$path references the Zone runtime or schema";
    }
    if (preg_match('~/migrations/.*_zone_~i', $path)) {
        $errors[] = "$path looks like a Zone migration in a city migration directory";
    }
}

foreach (['artisan', 'index.php', 'server.php', 'composer.json', '.env.example', 'bootstrap/app.php'] as $path) {
    checkCityFile($path);
}
if (is_file($root . '/public/index.php')) {
    checkCityFile('public/index.php');
}

foreach (['app', 'config', 'routes', 'database/migrations', 'Modules'] as $directory) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($files as $file) {
        if (!$file->isFile() || $file->isLink() || $file->getExtension() !== 'php') {
            continue;
        }
        checkCityFile(str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1)));
    }
}

// Check the push filter specifically. A manual dispatch is still a full city release.
if (!str_contains(source('routes/web.php'), "if (config('education_bridge.enabled') === true) {")) {
    $errors[] = 'City inbox routes must be opt-in';
}
$city = source('.github/workflows/deploy-cpanel.yml');
preg_match('/^  push:\n((?:    .*\n)+)/m', $city, $push);
preg_match('/^    paths-ignore:\n((?:      - .*\n)+)/m', $push[1] ?? '', $ignored);
foreach (['zone-platfrom/**', 'docs/ZONE_*.md', 'tests/Zone/**', 'scripts/zone/**',
          'scripts/zone-baseline.php', '.github/workflows/zone-checks.yml'] as $path) {
    if (!str_contains($ignored[1] ?? '', "      - '$path'\n")) {
        $errors[] = "City pushes must ignore $path";
    }
}

$zone = source('.github/workflows/zone-checks.yml');
// The event paths watch deploy-cpanel.yml; only the jobs must never invoke it.
$jobs = explode("\njobs:\n", $zone, 2)[1] ?? '';
if (!str_contains($zone, "permissions:\n  contents: read\n")
    || preg_match('~cpanel|ssh-action|secrets\.|git\s+(?:push|reset)|:\s*write\b|^\s*environment:~im', $jobs)) {
    $errors[] = 'Zone checks must remain read-only and independent of city deployment';
}
if (!str_contains($jobs, 'run: php tests/Zone/release-isolation.php')) {
    $errors[] = 'Zone CI must run this isolation check';
}

if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

echo "Static release isolation checks passed ($checked city files and both workflows).\n";
