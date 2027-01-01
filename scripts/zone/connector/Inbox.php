<?php

declare(strict_types=1);

namespace EducationBridge;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/** Private per-installation journal. The web application never needs the service credential. */
final class Inbox
{
    private PDO $db;

    public function __construct(string $directory, ?string $initializeFor = null)
    {
        $path = $directory . DIRECTORY_SEPARATOR . 'inbox.sqlite';
        if (!is_dir($directory) || (!is_file($path) && $initializeFor === null)) {
            throw new RuntimeException('Initialize the connector from its CLI first.');
        }
        $this->db = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('PRAGMA busy_timeout=3000; PRAGMA foreign_keys=ON');
        $this->ensureSchema();
        if ($initializeFor !== null) {
            $this->db->exec(<<<'SQL'
                CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
                CREATE TABLE IF NOT EXISTS messages (
                    id INTEGER PRIMARY KEY, school TEXT, kind TEXT NOT NULL, title TEXT NOT NULL,
                    year TEXT NOT NULL, body TEXT NOT NULL, version INTEGER NOT NULL,
                    received_at TEXT NOT NULL, fingerprint TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Received',
                    seq INTEGER NOT NULL DEFAULT 0, note TEXT
                );
                CREATE INDEX IF NOT EXISTS recipient ON messages(school,id);
                CREATE TABLE IF NOT EXISTS responses (
                    serial INTEGER PRIMARY KEY AUTOINCREMENT, message INTEGER REFERENCES messages(id),
                    seq INTEGER NOT NULL, operator INTEGER, status TEXT NOT NULL, note TEXT NOT NULL,
                    created_at TEXT NOT NULL, sent_at TEXT, UNIQUE(message,seq)
                );
                CREATE INDEX IF NOT EXISTS unsent ON responses(serial) WHERE sent_at IS NULL;
                CREATE TABLE IF NOT EXISTS snapshots (
                    date TEXT PRIMARY KEY, revision INTEGER NOT NULL, payload TEXT, fingerprint TEXT NOT NULL
                );
                SQL);
            $this->run("INSERT OR IGNORE INTO settings VALUES ('installation',?)", [$initializeFor]);
            if ($this->get('installation') !== $initializeFor) {
                throw new RuntimeException('This inbox belongs to another installation.');
            }
        }
    }

    private function ensureSchema(): void
    {
        $this->db->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS school_hashes (
                date TEXT NOT NULL, school_id TEXT NOT NULL, fingerprint TEXT NOT NULL,
                PRIMARY KEY(date, school_id)
            );
            CREATE TABLE IF NOT EXISTS sync_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT, at TEXT NOT NULL, channel TEXT NOT NULL,
                level TEXT NOT NULL, message TEXT NOT NULL
            );
            SQL);
    }

    private function run(string $sql, array $params = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    private function write(callable $callback): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $callback();
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function get(string $key): string
    {
        return (string) $this->run('SELECT value FROM settings WHERE key=?', [$key])->fetchColumn();
    }

    public function set(string $key, string $value): void
    {
        if ($key === 'installation') {
            throw new InvalidArgumentException('Installation binding is immutable.');
        }
        $this->run('INSERT OR REPLACE INTO settings VALUES (?,?)', [$key, $value]);
    }

    public function page(?string $school, int $page): array
    {
        $offset = 20 * max(0, min(9999, $page - 1));
        $items = $this->run("SELECT id,school,kind,title,body,version,year,status,note,received_at
            FROM messages WHERE school IS ? ORDER BY id DESC LIMIT 21 OFFSET $offset", [$school])->fetchAll();
        return ['items' => array_slice($items, 0, 20), 'more' => count($items) > 20];
    }

    public function respond(int $id, ?string $school, int $userId, string $status, string $note): void
    {
        $this->write(function () use ($id, $school, $userId, $status, $note) {
            $row = $this->run('SELECT status,seq FROM messages WHERE id=? AND school IS ?', [$id, $school])->fetch();
            if (!$row || $row['status'] === 'Completed' || $userId <= 0 || mb_strlen($note) > 500
                || !in_array($status, ['Acknowledged', 'In progress', 'Completed'], true)
                || ($status === 'Acknowledged' ? $row['status'] !== 'Received' : trim($note) === '')) {
                throw new InvalidArgumentException('Invalid status or recipient.');
            }
            $this->run('UPDATE messages SET status=?,note=?,seq=seq+1 WHERE id=?', [$status, $note, $id]);
            $this->run('INSERT INTO responses(message,seq,operator,status,note,created_at) VALUES (?,?,?,?,?,?)',
                [$id, $row['seq'] + 1, $userId, $status, $note, gmdate('c')]);
        });
    }

    public function pending(): array
    {
        return $this->run('SELECT r.serial,m.id,m.school,m.version,r.seq,r.status,r.note
            FROM responses r JOIN messages m ON m.id=r.message
            WHERE r.sent_at IS NULL ORDER BY r.serial LIMIT 50')->fetchAll();
    }

    /** Atomically record accepted uploads and new commands. A lost HTTP response can be retried unchanged. */
    public function commitPage(array $sent, array $commands, array $levels, array $kinds): void
    {
        $this->write(function () use ($sent, $commands, $levels, $kinds) {
            $now = gmdate('c');
            foreach ($sent as $item) {
                $this->run('UPDATE responses SET sent_at=? WHERE serial=?', [$now, $item['serial']]);
            }
            foreach ($commands as $item) {
                if (!is_array($item) || !is_int($item['id'] ?? null) || $item['id'] <= 0
                    || !is_int($item['version'] ?? null) || $item['version'] < 1
                    || !is_int($item['record_id'] ?? null) || !in_array($item['kind'] ?? null, $kinds, true)
                    || !array_key_exists('school', $item)
                    || ($item['school'] !== null && (!is_string($item['school']) || !isset($levels[$item['school']])))
                    || !is_string($item['title'] ?? null) || !is_string($item['year'] ?? null)
                    || !is_string($item['body'] ?? null)
                    || mb_strlen($item['body']) > (($item['kind'] ?? '') === 'exam.online' ? 200000 : 6000)) {
                    throw new RuntimeException('Invalid command or unmapped school. Reconcile the roster.');
                }
                $id = $item['id'];
                $fingerprint = hash('sha256', json_encode($item, JSON_THROW_ON_ERROR));
                $old = $this->run('SELECT fingerprint FROM messages WHERE id=?', [$id])->fetchColumn();
                if ($old === false) {
                    $this->run('INSERT INTO messages(id,school,kind,title,year,body,version,received_at,fingerprint)
                        VALUES(?,?,?,?,?,?,?,?,?)', [$id, $item['school'], $item['kind'], $item['title'],
                        $item['year'], $item['body'], $item['version'], $now, $fingerprint]);
                } elseif ($old !== $fingerprint) {
                    throw new RuntimeException('Delivery identity conflicts with saved content.');
                }
                $this->run("INSERT INTO responses(message,seq,status,note,created_at) VALUES(?,0,'Received','',?)
                    ON CONFLICT(message,seq) DO UPDATE SET sent_at=NULL", [$id, $now]);
            }
        });
    }

    public function onlineExamMessages(): array
    {
        return $this->run("SELECT id,school,kind,title,body,version FROM messages
            WHERE kind='exam.online' AND id NOT IN (
                SELECT CAST(substr(key, 14) AS INTEGER) FROM settings WHERE key LIKE 'exam.applied.%'
            ) ORDER BY id")->fetchAll();
    }

    public function markExamApplied(int $id): void
    {
        $this->run("INSERT OR REPLACE INTO settings VALUES (?, '1')", ['exam.applied.' . $id]);
    }

    public function log(string $channel, string $level, string $message): void
    {
        $this->run('INSERT INTO sync_log(at,channel,level,message) VALUES(?,?,?,?)',
            [gmdate('c'), $channel, $level, mb_substr($message, 0, 500)]);
        $cut = (int) $this->db->query('SELECT COALESCE(MAX(id),0) - 500 FROM sync_log')->fetchColumn();
        if ($cut > 0) {
            $this->run('DELETE FROM sync_log WHERE id <= ?', [$cut]);
        }
    }

    public function recentLog(int $limit = 20): array
    {
        return $this->run('SELECT at,channel,level,message FROM sync_log ORDER BY id DESC LIMIT ' . max(1, min(100, $limit)))
            ->fetchAll();
    }

    public function schoolHash(string $date, string $schoolId): string
    {
        return (string) $this->run('SELECT fingerprint FROM school_hashes WHERE date=? AND school_id=?',
            [$date, $schoolId])->fetchColumn();
    }

    public function rememberSchools(string $date, array $schools): void
    {
        $this->write(function () use ($date, $schools) {
            foreach ($schools as $school) {
                $this->run('INSERT OR REPLACE INTO school_hashes(date,school_id,fingerprint) VALUES(?,?,?)',
                    [$date, $school['id'], self::schoolFingerprint($school)]);
            }
        });
    }

    public static function schoolFingerprint(array $school): string
    {
        $metrics = $school['metrics'];
        if (is_array($metrics)) {
            ksort($metrics);
        }
        return hash('sha256', json_encode([
            'id' => (string) $school['id'], 'name' => $school['name'],
            'level' => $school['level'], 'metrics' => $metrics,
        ], JSON_THROW_ON_ERROR));
    }

    public static function dayChecksum(array $schools): string
    {
        $rows = [];
        foreach ($schools as $school) {
            $metrics = $school['metrics'];
            if (is_array($metrics)) {
                ksort($metrics);
            }
            $rows[] = [
                'id' => (string) $school['id'], 'name' => $school['name'],
                'level' => $school['level'], 'metrics' => $metrics,
            ];
        }
        usort($rows, fn ($a, $b) => $a['id'] <=> $b['id']);
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    public function queuedReport(): ?array
    {
        $json = $this->db->query('SELECT payload FROM snapshots WHERE payload IS NOT NULL ORDER BY date LIMIT 1')->fetchColumn();
        return $json === false ? null : json_decode($json, true, 20, JSON_THROW_ON_ERROR);
    }

    public function confirmedRevision(string $date): ?int
    {
        $row = $this->run('SELECT revision, payload FROM snapshots WHERE date=?', [$date])->fetch();
        if (!$row) {
            return null;
        }
        if ($row['payload'] === null) {
            return (int) $row['revision'];
        }
        return (int) $row['revision'] > 1 ? (int) $row['revision'] - 1 : null;
    }

    public function hasSchoolHashes(string $date): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM school_hashes WHERE date=?', [$date])->fetchColumn() > 0;
    }

    public function stage(array $snapshot): void
    {
        $date = $snapshot['date'];
        $prior = $this->run('SELECT * FROM snapshots WHERE date=?', [$date])->fetch();
        $fingerprint = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
        if ($prior && $prior['fingerprint'] === $fingerprint) {
            return;
        }
        if ($this->queuedReport()) {
            throw new RuntimeException('Reconcile pending upload first.');
        }
        $revision = ($prior['revision'] ?? 0) + 1;
        $payload = json_encode($snapshot + compact('revision'), JSON_THROW_ON_ERROR);
        $this->run('INSERT OR REPLACE INTO snapshots(date,revision,payload,fingerprint) VALUES(?,?,?,?)',
            [$date, $revision, $payload, $fingerprint]);
    }

    public function confirmReport(string $date, int $revision): void
    {
        $this->run('UPDATE snapshots SET payload=NULL WHERE date=? AND revision=?', [$date, $revision]);
    }

    /** Explicit operator repair only. The Zone still rejects different contents for an accepted revision. */
    public function repair(array $snapshot): void
    {
        $pending = $this->queuedReport();
        if (!$pending || $pending['date'] !== $snapshot['date']) {
            throw new InvalidArgumentException('Only the pending date may be repaired.');
        }
        $fingerprint = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
        $payload = json_encode($snapshot + ['revision' => $pending['revision']], JSON_THROW_ON_ERROR);
        $this->run('UPDATE snapshots SET payload=?,fingerprint=? WHERE date=? AND revision=? AND payload IS NOT NULL',
            [$payload, $fingerprint, $pending['date'], $pending['revision']]);
    }
}
