<?php

declare(strict_types=1);

namespace Zone;

use Illuminate\Database\Connection;
use InvalidArgumentException;
use RuntimeException;

final class Office
{
    public readonly Reporting $reports;
    public readonly Workflows $workflows;
    public readonly Connections $connections;
    public readonly OnlineExams $onlineExams;

    public function __construct(private Connection $db, public readonly bool $demo = false)
    {
        if (Database::driver($db) === 'sqlite') {
            $db->statement('PRAGMA foreign_keys = ON');
            $db->statement('PRAGMA busy_timeout = 5000');
        } else {
            $db->statement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->reports = new Reporting($db);
        $this->connections = new Connections($db, $this->reports, $demo);
        $this->workflows = new Workflows($db, $this->connections);
        $this->onlineExams = new OnlineExams($db, $this->connections);
    }

    public static function open(bool $create = false): self
    {
        $demo = getenv('ZONE_DEMO') === '1';
        if ($demo && !in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
            throw new RuntimeException('Demo mode requires the local development server.');
        }
        $db = Database::open($create, $demo);
        if (!$create && !Database::initialized($db, $demo)) {
            throw new RuntimeException('Zone database has not been initialized.');
        }
        return new self($db, $demo);
    }

    public function migrate(): void
    {
        if (Database::driver($this->db) === 'sqlite') {
            // Single host, local disk only. Keep dashboard readers from blocking connector commits.
            $this->db->select('PRAGMA journal_mode = WAL');
        }
        $migrate = function () {
            if (Database::driver($this->db) === 'sqlite') {
                $this->db->unprepared(<<<'SQL'
                    CREATE TABLE IF NOT EXISTS office_users (
                        id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
                        password TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('admin','officer','viewer')),
                        preferences TEXT NOT NULL DEFAULT '{}'
                    );
                    CREATE TABLE IF NOT EXISTS login_limits (
                        client TEXT PRIMARY KEY, failures INTEGER NOT NULL, expires INTEGER NOT NULL
                    );
                    CREATE TABLE IF NOT EXISTS alert_ack (
                        user_id INTEGER REFERENCES office_users(id), alert TEXT NOT NULL,
                        PRIMARY KEY(user_id, alert)
                    );
                    SQL);
            } else {
                $this->db->unprepared(<<<'SQL'
                    CREATE TABLE IF NOT EXISTS office_users (
                        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
                        password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL,
                        preferences TEXT NOT NULL,
                        CHECK (role IN ('admin','officer','viewer'))
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    CREATE TABLE IF NOT EXISTS login_limits (
                        client VARCHAR(64) PRIMARY KEY, failures INT NOT NULL, expires INT NOT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    CREATE TABLE IF NOT EXISTS alert_ack (
                        user_id INT NOT NULL, alert VARCHAR(300) NOT NULL,
                        PRIMARY KEY (user_id, alert),
                        CONSTRAINT ack_user FOREIGN KEY (user_id) REFERENCES office_users(id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    SQL);
            }
            $this->reports->migrate();
            $this->workflows->migrate();
            $this->connections->migrate();
            $this->onlineExams->migrate();
        };
        if (Database::driver($this->db) === 'sqlite') {
            $this->db->transaction($migrate);
        } else {
            $migrate();
        }
        $this->adoptSqlite();
    }

    private function adoptSqlite(): void
    {
        $path = dirname(__DIR__) . '/storage/zone.sqlite';
        if ($this->demo || Database::driver($this->db) !== 'mysql' || !is_file($path)
            || $this->db->table('office_users')->exists() || $this->db->table('reporting_cities')->exists()) {
            return;
        }
        $source = new \PDO('sqlite:' . $path);
        $source->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $tables = [
            'reporting_cities', 'reporting_schools', 'reporting_snapshots', 'office_users',
            'login_limits', 'alert_ack', 'installations', 'deliveries', 'bridge_history',
            'report_revisions', 'exchange_limits', 'wf_plans', 'wf_notices', 'wf_interventions',
            'wf_exams', 'wf_questions', 'wf_sites', 'wf_books', 'wf_audit',
        ];
        $this->db->statement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                $exists = $source->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name=" . $source->quote($table))->fetchColumn();
                if (!$exists) {
                    continue;
                }
                foreach ($source->query('SELECT * FROM ' . $table) as $row) {
                    $this->db->table($table)->insert($row);
                }
            }
        } finally {
            $this->db->statement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    public function addUser(string $name, string $email, string $role, string $password): void
    {
        $email = strtolower(trim($email));
        $name = trim($name);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || mb_strlen($name) > 80
            || !in_array($role, ['admin', 'officer', 'viewer'], true)
            || strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Provide a valid name, email, role and a 12–72 byte password.');
        }
        if ($this->db->table('office_users')->where('email', $email)->exists()) {
            throw new InvalidArgumentException('That account already exists.');
        }
        $this->db->table('office_users')->insert([
            'name' => $name, 'email' => $email, 'role' => $role,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'preferences' => '{}',
        ]);
    }

    public function seed(): void
    {
        if (!$this->demo || PHP_SAPI !== 'cli') {
            throw new RuntimeException('Use a separate demo database.');
        }
        if ($this->db->table('office_users')->exists()) {
            return;
        }
        $this->db->transaction(function () {
            $this->reports->seedDemo();
            $this->addUser('Executive Admin', 'demo@example.test', 'admin', bin2hex(random_bytes(24)));
        });
    }

    public function authenticate(string $email, string $password, string $client): ?int
    {
        $now = time();
        $this->db->table('login_limits')->where('expires', '<=', $now)->delete();
        $limits = $this->db->table('login_limits')->where('client', $client);
        if ($limits->value('failures') >= 8) {
            return null;
        }
        $record = $this->db->table('office_users')->where('email', strtolower(trim($email)))->first();
        if ($record && strlen($password) <= 72 && password_verify($password, $record->password)) {
            $limits->delete();
            return (int) $record->id;
        }
        if (Database::driver($this->db) === 'sqlite') {
            $this->db->statement('INSERT INTO login_limits (client, failures, expires) VALUES (?,1,?)
                ON CONFLICT(client) DO UPDATE SET failures = failures + 1', [$client, $now + 300]);
        } else {
            $this->db->statement('INSERT INTO login_limits (client, failures, expires) VALUES (?,1,?)
                ON DUPLICATE KEY UPDATE failures = failures + 1', [$client, $now + 300]);
        }
        return null;
    }

    public function user(int $id): ?array
    {
        $user = $this->db->table('office_users')->select('id', 'name', 'role', 'preferences')->find($id);
        if (!$user) {
            return null;
        }
        $user->preferences = json_decode($user->preferences);
        $user->ack = $this->db->table('alert_ack')->where('user_id', $id)->pluck('alert')->all();
        return (array) $user;
    }

    public function savePreferences(int $userId, array $input): void
    {
        $language = $input['language'] ?? '';
        if (!in_array($language, ['English', 'Afaan Oromoo', 'Amharic'], true)) {
            throw new InvalidArgumentException('Choose a supported language.');
        }
        $bounds = [];
        foreach (['pass', 'attendance', 'amber'] as $key) {
            $value = $input['bounds'][$key] ?? null;
            if (!is_int($value) || $value < ($key === 'amber' ? 0 : 1) || $value > 100) {
                throw new InvalidArgumentException('Invalid performance benchmark.');
            }
            $bounds[$key] = $value;
        }
        $this->db->table('office_users')->where('id', $userId)->update([
            'preferences' => json_encode(compact('language', 'bounds'), JSON_THROW_ON_ERROR),
        ]);
    }

    public function acknowledge(int $userId, string $alert): void
    {
        if ($alert === '' || strlen($alert) > 300) {
            throw new InvalidArgumentException('Invalid alert.');
        }
        $this->db->table('alert_ack')->insertOrIgnore(['user_id' => $userId, 'alert' => $alert]);
    }

    public function saveWorkflow(array $input, array $user): void
    {
        $directory = $this->db->table('reporting_schools as s')
            ->join('reporting_cities as c', 's.city_code', '=', 'c.code')
            ->get(['s.id', 's.name', 's.level', 'c.name as city'])
            ->map(fn ($school) => (array) $school)->all();
        $this->workflows->save($input, $user, $directory);
    }

    public function import(array $batch): void
    {
        if ($this->demo) {
            throw new InvalidArgumentException('Do not import real reports into the demo workspace.');
        }
        $this->db->transaction(function () use ($batch) {
            $code = $batch['city']['code'] ?? null;
            if (is_string($code) && $this->db->table('installations')->where('code', $code)->exists()) {
                throw new InvalidArgumentException('This city is managed by a connector. Submit corrections from the city.');
            }
            $this->reports->import($batch);
        });
    }
}
