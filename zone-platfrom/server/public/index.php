<?php

declare(strict_types=1);

use Zone\Office;

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$spa = $path === '/' || (!str_starts_with((string) $path, '/api/') && !preg_match('/\.[A-Za-z0-9]+$/', (string) $path));
if ($spa) {
    if (!is_file(__DIR__ . '/index.html')) {
        http_response_code(503);
        exit('Build the Zone dashboard first.');
    }
    readfile(__DIR__ . '/index.html');
    exit;
}
if (!str_starts_with((string) $path, '/api/')) {
    if (PHP_SAPI === 'cli-server') {
        return false;
    }
    http_response_code(404);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function newSession(?int $id = null): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $id, 'csrf' => bin2hex(random_bytes(32)), 'active' => time()];
}

try {
    require dirname(__DIR__) . '/bootstrap.php';
    Zone\Env::load();
    umask(0077);
    $office = Office::open();
    $client = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($office->demo && !in_array($client, ['127.0.0.1', '::1'], true)) {
        respond(['message' => 'Local demo only.'], 403);
    }
    $https = in_array($_SERVER['HTTPS'] ?? '', ['1', 'on'], true);
    $local = PHP_SAPI === 'cli-server' && getenv('ZONE_LOCAL_SYNC') === '1'
        && in_array($client, ['127.0.0.1', '::1'], true);
    if ($path === '/api/v1/exchange') {
        // Dedicated machine endpoint: no session cookies, browser login, or forwarded-header trust.
        if ($office->demo || $_SERVER['REQUEST_METHOD'] !== 'POST' || (!$https && !$local)) {
            respond(['message' => 'HTTPS connector endpoint unavailable.'], 403);
        }
        if (!preg_match('/^Bearer ([a-f0-9]{64})$/D', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $match)) {
            respond(['message' => 'Invalid installation.'], 401);
        }
        $body = file_get_contents('php://input', false, null, 0, 4194305);
        if (strlen($body) > 4194304) {
            respond(['message' => 'Exchange exceeds 4 MiB.'], 413);
        }
        $input = json_decode($body, true, 20, JSON_THROW_ON_ERROR);
        $result = is_array($input) ? $office->connections->exchange($match[1], $input) : null;
        if ($result === null) {
            respond(['message' => 'Invalid installation.'], 401);
        }
        if (isset($result['limited'])) {
            header('Retry-After: 60');
            respond(['message' => 'Retry in the next minute.'], 429);
        }
        respond($result);
    }
    $sessions = dirname(__DIR__) . '/storage/' . ($office->demo ? 'demo-sessions' : 'office-sessions');
    if (!is_dir($sessions) && !@mkdir($sessions, 0700) && !is_dir($sessions)) {
        throw new RuntimeException('Zone session storage is unavailable.');
    }
    session_save_path($sessions);
    session_name($office->demo ? 'EOZ_DEMO' : 'EOZ_OFFICE');
    session_start([
        'use_strict_mode' => true, 'use_only_cookies' => true, 'cookie_httponly' => true,
        'gc_maxlifetime' => 1800,
        'cookie_samesite' => 'Strict', 'cookie_path' => '/api',
        'cookie_secure' => PHP_SAPI !== 'cli-server' || !empty($_SERVER['HTTPS']),
    ]);
    if (!isset($_SESSION['csrf']) || ($_SESSION['active'] ?? 0) < time() - 1800) {
        newSession();
    }
    $_SESSION['active'] = time();
    $method = $_SERVER['REQUEST_METHOD'];
    $route = "$method $path";
    $input = [];
    if ($method === 'POST') {
        if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            respond(['message' => 'Session changed. Reload and sign in again.'], 419);
        }
        $body = file_get_contents('php://input', false, null, 0, 4194305);
        if (strlen($body) > 4194304) {
            respond(['message' => 'Maximum request size is 4 MB.'], 413);
        }
        $input = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            respond(['message' => 'Expected a JSON object.'], 422);
        }
    }
    if ($route === 'POST /api/login') {
        $id = $office->demo ? 1 : $office->authenticate(
            is_string($input['email'] ?? null) ? $input['email'] : '',
            is_string($input['password'] ?? null) ? $input['password'] : '', $client
        );
        if (!$id) {
            respond(['message' => 'Unable to sign in. Check your details or wait five minutes after repeated attempts.'], 401);
        }
        newSession($id);
    } elseif ($route === 'POST /api/logout') {
        newSession();
    }
    $user = $office->user($_SESSION['uid'] ?? 0);
    if (in_array($route, ['GET /api/session', 'POST /api/login', 'POST /api/logout'], true)) {
        respond(['user' => $user, 'demo' => $office->demo, 'csrf' => $_SESSION['csrf']]);
    }
    if (!$user) {
        respond(['message' => 'Please sign in again.'], 401);
    }
    session_write_close();
    switch ($route) {
        case 'GET /api/connections':
        case 'POST /api/connections':
            if ($user['role'] !== 'admin') {
                respond(['message' => 'Only Zone administrators can manage installations.'], 403);
            }
            if ($method === 'POST' && !$https && !$local) {
                respond(['message' => 'Use the HTTPS Zone office to provision connections.'], 403);
            }
            respond($method === 'GET' ? $office->connections->overview() : $office->connections->manage($input, $user));
        case 'GET /api/dashboard':
            respond($office->reports->dashboard($_GET));
        case 'POST /api/workflows':
            if ($user['role'] === 'viewer') {
                respond(['message' => 'This account is read-only.'], 403);
            }
            $office->saveWorkflow($input, $user);
            respond($office->workflows->read($user));
        case 'GET /api/workflows':
            respond($office->workflows->read($user));
        case 'GET /api/online-exams':
            respond($office->onlineExams->read($user, $_GET));
        case 'POST /api/online-exams':
            if ($user['role'] === 'viewer') {
                respond(['message' => 'This account is read-only.'], 403);
            }
            respond($office->onlineExams->save($input, $user));
        case 'POST /api/preferences':
            $office->savePreferences($user['id'], $input);
            respond($office->user($user['id']));
        case 'POST /api/acknowledge':
            $office->acknowledge($user['id'], is_string($input['alert'] ?? null) ? $input['alert'] : '');
            respond($office->user($user['id']));
        case 'POST /api/import':
            if ($user['role'] !== 'admin') {
                respond(['message' => 'Only Zone administrators can import reports.'], 403);
            }
            $office->import($input);
            respond(['imported' => true]);
        default:
            respond(['message' => 'Unknown endpoint.'], 404);
    }
} catch (InvalidArgumentException $error) {
    respond(['message' => $error->getMessage()], 422);
} catch (JsonException $error) {
    respond(['message' => 'Invalid report or request JSON.'], 422);
} catch (Throwable $error) {
    error_log('Zone server: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    respond(['message' => 'Zone service unavailable. Check setup and retry.'], 500);
}
