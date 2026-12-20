<?php

use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use ZoneBaseline\CityBaseline;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$options = getopt('', ['site:', 'date:', 'release:', 'help']);
$usage = 'php scripts/zone-baseline.php --site=C01 --date=YYYY-MM-DD [--release=tag-or-commit]';
if (isset($options['help'])) {
    echo $usage, PHP_EOL;
    exit(0);
}

$site = $options['site'] ?? '';
$date = $options['date'] ?? '';
$release = $options['release'] ?? null;
if (!is_string($site) || !preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $site)
    || !is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
    || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
    || ($release !== null && (!is_string($release) || !preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $release)))) {
    fwrite(STDERR, $usage . PHP_EOL);
    exit(2);
}

try {
    require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/zone/CityBaseline.php';

    // Load the city's configured connection without booting providers, jobs or the web app.
    $app = require __DIR__ . '/../bootstrap/app.php';
    (new LoadEnvironmentVariables())->bootstrap($app);
    (new LoadConfiguration())->bootstrap($app);
    $config = $app['config'];
    $name = $config->get('database.default');
    $db = (new ConnectionFactory($app))->make($config->get("database.connections.$name"), $name);
    $report = [
        'format_version' => 1,
        'site' => $site,
        'release' => $release,
        'collected_at_utc' => gmdate('c'),
        'php_cli' => PHP_VERSION,
        'laravel' => $app->version(),
        'database_driver' => $db->getDriverName(),
        'database_version' => $db->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),
        'app_timezone' => $config->get('app.timezone'),
        'queue_driver' => $config->get('queue.default'),
        'subdomain_routing' => $config->get('city.subdomain_routing'),
        'curl_loaded' => extension_loaded('curl'),
        'openssl_loaded' => extension_loaded('openssl'),
    ] + CityBaseline::collect($db, (int) $config->get('city.platform_school_id'), $date);

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    // Database exception text can contain server addresses, SQL or credentials.
    fwrite(STDERR, 'Baseline unavailable. Check local dependencies, configuration and read access. ('
        . get_class($error) . ')' . PHP_EOL);
    exit(1);
}
