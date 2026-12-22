<?php

declare(strict_types=1);

use Zone\Office;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    require __DIR__ . '/bootstrap.php';
    Zone\Env::load();
    umask(0077);
    $command = $argv[1] ?? 'help';
    if ($command === 'demo') {
        putenv('ZONE_DEMO=1');
        $office = Office::open(true);
        $office->migrate();
        $office->seed();
        echo "Local sample workspace ready. Use ZONE_DEMO=1 when starting the development server.\n";
    } elseif ($command === 'init') {
        Office::open(true)->migrate();
        echo "Zone schema initialized. No city connections were made.\n";
    } elseif ($command === 'user' && count($argv) === 5) {
        $password = getenv('ZONE_NEW_PASSWORD');
        if (!$password) {
            throw new InvalidArgumentException('Supply the password using ZONE_NEW_PASSWORD, not a command-line argument.');
        }
        Office::open()->addUser($argv[2], $argv[3], $argv[4], $password);
        echo "Zone account created.\n";
    } elseif ($command === 'connect' && ($argv[2] ?? '') === 'list') {
        echo json_encode(Office::open()->connections->overview(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    } elseif ($command === 'connect' && ($argv[2] ?? '') === 'register' && count($argv) === 5) {
        $issued = Office::open()->connections->manage([
            'action' => 'register', 'code' => $argv[3], 'name' => $argv[4],
        ], ['id' => 0, 'role' => 'admin', 'name' => 'CLI']);
        echo json_encode($issued, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    } elseif ($command === 'serve') {
        $demo = getenv('ZONE_DEMO') === '1';
        $local = getenv('ZONE_LOCAL_SYNC') === '1';
        $host = getenv('ZONE_HOST') ?: '127.0.0.1';
        $port = getenv('ZONE_PORT') ?: ($demo ? '8787' : '8788');
        if (!preg_match('/^(?:127\.0\.0\.1|::1|localhost|[A-Za-z0-9.-]+)$/', $host)
            || !ctype_digit((string) $port) || (int) $port < 1 || (int) $port > 65535) {
            throw new InvalidArgumentException('ZONE_HOST or ZONE_PORT is invalid.');
        }
        if (($demo || $local) && !in_array($host, ['127.0.0.1', '::1', 'localhost'], true)) {
            throw new InvalidArgumentException('Demo mode and local sync may bind only to 127.0.0.1.');
        }
        if (!is_file(__DIR__ . '/public/index.html')) {
            throw new InvalidArgumentException('Build the Zone dashboard first.');
        }
        $office = Office::open(true);
        $office->migrate();
        if ($demo) {
            $office->seed();
        }
        echo ($demo ? 'Sample' : 'Live') . " Zone office: http://$host:$port/\n";
        chdir(__DIR__);
        passthru(escapeshellarg(PHP_BINARY) . ' -S ' . escapeshellarg("$host:$port")
            . ' -t public public/index.php', $status);
        exit($status);
    } elseif ($command === 'import' && isset($argv[2]) && is_file($argv[2])) {
        $batch = json_decode(file_get_contents($argv[2]), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($batch)) {
            throw new InvalidArgumentException('Expected a reporting batch.');
        }
        Office::open()->import($batch);
        echo "City snapshot imported.\n";
    } else {
        fwrite(STDERR, "php zone.php serve | init | demo | user NAME EMAIL admin|officer|viewer | import FILE.json | connect list | connect register CODE NAME\n");
        exit(2);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof InvalidArgumentException || $error instanceof JsonException
        ? $error->getMessage() . PHP_EOL
        : 'Could not complete Zone operation. Check dependencies, schema and storage permissions. ' . get_class($error) . PHP_EOL);
    exit(1);
}
