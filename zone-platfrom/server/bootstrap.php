<?php

declare(strict_types=1);

// Never bootstrap city providers, configuration, migrations or authentication.
$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload) && in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
    // Local XAMPP development without Composer: use the installed Illuminate library.
    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
}
if (!is_file($autoload)) {
    throw new RuntimeException('Run composer install inside the Zone server directory.');
}
require_once $autoload;
require_once __DIR__ . '/src/Env.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Reporting.php';
require_once __DIR__ . '/src/Connections.php';
require_once __DIR__ . '/src/Workflows.php';
require_once __DIR__ . '/src/OnlineExams.php';
require_once __DIR__ . '/src/Office.php';
