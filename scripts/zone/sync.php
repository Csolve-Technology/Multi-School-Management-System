<?php

declare(strict_types=1);

use EducationBridge\CityReports;
use EducationBridge\Inbox;
use EducationBridge\Synchronizer;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function failure(Throwable $e): void
{
    // Never print untrusted response bodies, stack traces, query bindings or config values.
    $class = get_class($e);
    $message = in_array($class, [RuntimeException::class, UnexpectedValueException::class, InvalidArgumentException::class], true)
        && ($e->getFile() === __FILE__ || dirname($e->getFile(), 2) === __DIR__)
        ? $e->getMessage() : 'Check private configuration, dependencies and storage.';
    fwrite(STDERR, "$class: $message\n");
}

try {
    umask(0077);
    $root = dirname(__DIR__, 2);
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    (new LoadEnvironmentVariables())->bootstrap($app);
    (new LoadConfiguration())->bootstrap($app);
    $settings = $app['config'];
    if ($settings->get('education_bridge.enabled') !== true) {
        echo "City connector disabled.\n";
        exit(0);
    }
    require __DIR__ . '/connector/CityReports.php';
    require __DIR__ . '/connector/Inbox.php';
    require __DIR__ . '/connector/Synchronizer.php';
    require __DIR__ . '/connector/OnlineExams.php';
    $mode = $argv[1] ?? 'status';
    if (!in_array($mode, ['init', 'status', 'check', 'run', 'hourly', 'correct', 'repair'], true)
        || (in_array($mode, ['correct', 'repair'], true) && empty($argv[2]))) {
        throw new RuntimeException('Usage: php scripts/zone/sync.php init|status|check|run|hourly|correct DATE|repair DATE');
    }
    $path = $settings->get('education_bridge.directory');
    $directory = is_string($path) && $path !== '' ? realpath($path) : false;
    if (!$directory || $path !== $directory || !is_dir($directory) || dirname($directory) === $directory
        || stripos($directory . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR) === 0) {
        throw new RuntimeException('Use an existing canonical private directory outside the city application.');
    }
    $lock = fopen($directory . '/worker.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Worker already active or cannot lock the connector directory.');
    }
    $config = json_decode(file_get_contents($directory . '/installation.json'), true, 16, JSON_THROW_ON_ERROR);
    if (!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $config['uuid'] ?? '')
        || !preg_match('/^[A-Z][A-Z0-9_-]{0,31}$/D', $config['code'] ?? '')
        || !is_array($config['modules'] ?? null) || !is_array($config['levels'] ?? null) || !$config['levels']) {
        throw new RuntimeException('Invalid city registration or module configuration.');
    }
    $inbox = new Inbox($directory, $mode === 'init' ? $config['uuid'] : null);
    if ($inbox->get('installation') !== $config['uuid']) {
        throw new RuntimeException('Connector registration does not match this inbox.');
    }
    $reader = static function (string $date, string $year, string $semester) use ($app, $settings, $config) {
        $name = $settings->get('database.default');
        $db = (new ConnectionFactory($app))->make($settings->get("database.connections.$name"), $name);
        $reports = new CityReports($db, (int) $settings->get('city.platform_school_id'), $config['levels'], $config['aliases'] ?? []);
        return $reports->snapshot($date, $year, $semester);
    };
    if ($mode === 'init' || $mode === 'status') {
        echo json_encode([
            'code' => $config['code'], 'through' => $inbox->get('through'),
            'pending_report' => $inbox->queuedReport()['date'] ?? null,
            'last_poll' => $inbox->get('poll.success'), 'poll_failures' => (int) $inbox->get('poll.failures'),
            'report_failures' => (int) $inbox->get('report.failures'),
            'next_poll_retry' => (int) $inbox->get('poll.next'), 'next_report_retry' => (int) $inbox->get('report.next'),
            'last_hourly' => $inbox->get('hourly.success'), 'next_hourly' => (int) $inbox->get('hourly.next'),
            'recent_log' => $inbox->recentLog(),
        ], JSON_THROW_ON_ERROR) . PHP_EOL;
        exit(0);
    }
    if ($mode === 'check' || $mode === 'repair') {
        $date = $argv[2] ?? $config['start_date'];
        $terms = array_filter($config['terms'], fn ($t) => $date >= $t['from'] && $date <= $t['to']);
        if (count($terms) !== 1) {
            throw new RuntimeException('Expected exactly one matching term.');
        }
        $term = reset($terms);
        $batch = $reader($date, $term['year'], $term['semester']);
        if ($mode === 'repair') {
            $inbox->repair($batch);
            echo "Pending report rebuilt. No data transmitted.\n";
            exit(0);
        }
        $registered = count($batch['schools']);
        $reported = count(array_filter(array_column($batch['schools'], 'metrics'), 'is_array'));
        echo "$date: $reported/$registered schools reported. No data transmitted.\n";
        exit(0);
    }
    $credential = trim(file_get_contents($directory . '/credential'));
    $sync = new Synchronizer($inbox, $config, Synchronizer::https($config['origin'], $credential));
    $cityDb = (new ConnectionFactory($app))->make(
        $settings->get('database.connections.' . $settings->get('database.default')),
        $settings->get('database.default')
    );
    $onlineExams = new \EducationBridge\OnlineExams($cityDb, $inbox, $config);
    if ($mode === 'correct') {
        $sync->daily($reader, $argv[2]);
        echo "Correction reconciled.\n";
        exit(0);
    }
    $jobs = $mode === 'hourly' ? [] : ['poll' => function () use ($sync, $onlineExams) {
        $sync->poll();
        $sync->sendCatalog($onlineExams->catalog());
        $updates = $onlineExams->applyPending();
        $status = [];
        foreach ($onlineExams->syncStatus() as $row) {
            $status[$row['exam_id'] . ':' . $row['school']] = $row;
        }
        foreach ($updates as $row) {
            if (($row['status'] ?? '') === 'Failed' || !isset($status[$row['exam_id'] . ':' . $row['school']])) {
                $status[$row['exam_id'] . ':' . $row['school']] = $row;
            }
        }
        if ($status !== []) {
            $sync->sendExamSync(array_values($status));
        }
        $sync->sendExamResults($onlineExams->results());
    }];
    if (($config['approved_daily_reporting'] ?? false) === true) {
        $jobs['report'] = fn () => $sync->hourly($reader);
    }
    $exit = 0;
    foreach ($jobs as $channel => $job) {
        try {
            if (!$sync->attempt($channel, $job)) {
                fwrite(STDERR, "$channel: retry deferred; check status.\n");
                $exit = 1;
            }
        } catch (Throwable $e) {
            failure($e);
            $exit = 1;
        }
    }
    exit($exit);
} catch (Throwable $e) {
    failure($e);
    exit(1);
}
