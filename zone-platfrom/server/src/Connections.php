<?php

declare(strict_types=1);

namespace Zone;

use Illuminate\Database\Connection;
use InvalidArgumentException;

/** Trust boundary for the city-initiated v1 protocol. Never accepts a caller-supplied city scope. */
final class Connections
{
    public function __construct(private Connection $db, private Reporting $reports, private bool $demo) {}

    public function migrate(): void
    {
        $this->db->unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS installations (
                code TEXT PRIMARY KEY REFERENCES reporting_cities(code), uuid TEXT NOT NULL UNIQUE,
                digest TEXT UNIQUE, last_seen TEXT, last_report TEXT
            );
            CREATE TABLE IF NOT EXISTS deliveries (
                id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL REFERENCES installations(code),
                kind TEXT NOT NULL, record_id INTEGER NOT NULL, version INTEGER NOT NULL,
                school TEXT, title TEXT NOT NULL, body TEXT NOT NULL, year TEXT NOT NULL,
                pending INTEGER NOT NULL DEFAULT 1, status TEXT NOT NULL DEFAULT 'Queued', note TEXT,
                sequence INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL, updated_at TEXT NOT NULL
            );
            CREATE INDEX IF NOT EXISTS feed ON deliveries(code,pending,id);
            CREATE INDEX IF NOT EXISTS recent_deliveries ON deliveries(updated_at DESC,id DESC);
            CREATE TABLE IF NOT EXISTS bridge_history (
                id INTEGER PRIMARY KEY, code TEXT NOT NULL, action TEXT NOT NULL,
                actor INTEGER, delivery INTEGER REFERENCES deliveries(id), seq INTEGER,
                note TEXT, at TEXT NOT NULL, UNIQUE(delivery,seq)
            );
            CREATE TABLE IF NOT EXISTS report_revisions (
                code TEXT NOT NULL REFERENCES installations(code), date TEXT NOT NULL,
                revision INTEGER NOT NULL, fingerprint TEXT NOT NULL, received_at TEXT NOT NULL,
                PRIMARY KEY(code,date,revision)
            );
            CREATE TABLE IF NOT EXISTS exchange_limits (
                code TEXT PRIMARY KEY REFERENCES installations(code), minute INTEGER NOT NULL, requests INTEGER NOT NULL
            );
            SQL);
    }

    private static function check(bool $ok, string $message): void
    {
        if (!$ok) {
            throw new InvalidArgumentException($message);
        }
    }

    public function overview(): array
    {
        if ($this->demo) {
            return ['cities' => [], 'deliveries' => []];
        }
        $cities = $this->db->select(<<<'SQL'
            SELECT i.code,c.name,i.uuid,i.digest IS NOT NULL AS enabled,i.last_seen,i.last_report,
              (SELECT count(*) FROM reporting_schools s WHERE s.city_code=i.code) AS schools,
              coalesce(sum(d.pending),0) AS pending,count(d.id)-coalesce(sum(d.pending),0) AS delivered,
              min(CASE WHEN d.pending=1 THEN d.created_at END) AS oldest_pending
            FROM installations i JOIN reporting_cities c ON c.code=i.code
            LEFT JOIN deliveries d ON d.code=i.code GROUP BY i.code ORDER BY c.name
            SQL);
        foreach ($cities as $city) {
            $city->enabled = (bool) $city->enabled;
        }
        $deliveries = $this->db->table('deliveries')->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(100)->get(['id', 'code', 'title', 'kind', 'school', 'status', 'note', 'updated_at'])->all();
        return compact('cities', 'deliveries');
    }

    public function manage(array $input, array $user): array
    {
        self::check(!$this->demo && ($user['role'] ?? '') === 'admin', 'Zone administrator required.');
        $action = $input['action'] ?? '';
        $code = $input['code'] ?? '';
        self::check(is_string($code) && preg_match('/^[A-Z][A-Z0-9_-]{0,31}$/D', $code)
            && in_array($action, ['register', 'rotate', 'revoke', 'replay'], true), 'Invalid city or operation.');
        return $this->db->transaction(function () use ($code, $action, $input, $user) {
            $at = gmdate('c');
            $audit = $this->db->table('bridge_history')->insertGetId(compact('code', 'action', 'at') + [
                'actor' => $user['id'],
            ]);
            $query = $this->db->table('installations')->where('code', $code);
            $uuid = $query->value('uuid');
            if ($action === 'register') {
                $name = $input['name'] ?? null;
                self::check(!$uuid && is_string($name) && $name === trim($name) && strcasecmp($name, 'All cities')
                    && preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N} .,'’&()\\/-]{0,119}$/uD", $name),
                    'Supply a new code and a valid official name.');
                $cities = $this->db->table('reporting_cities');
                $known = $cities->where('code', $code)->orWhereRaw('name = ? COLLATE NOCASE', [$name])->get();
                if ($known->isEmpty()) {
                    $cities->insert(compact('code', 'name'));
                } else {
                    self::check($known->count() === 1 && $known[0]->code === $code && $known[0]->name === $name,
                        'The existing directory code and name must both match.');
                }
                $bytes = random_bytes(16);
                $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
                $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
                $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
                $query->insert(compact('code', 'uuid'));
            }
            self::check((bool) $uuid, 'Unknown city installation.');
            if ($action === 'replay') {
                $id = self::deliveryId($input);
                $updated = $this->db->table('deliveries')->where('code', $code)->where('id', $id)
                    ->update(['pending' => 1, 'updated_at' => $at]);
                self::check($updated === 1, 'Delivery not found for this city.');
                $this->db->table('bridge_history')->where('id', $audit)->update(['delivery' => $id]);
                return ['replayed' => true];
            }
            if ($action === 'revoke') {
                $query->update(['digest' => null]);
                return ['revoked' => true];
            }
            $credential = bin2hex(random_bytes(32));
            $query->update(['digest' => hash('sha256', $credential)]);
            return compact('uuid', 'credential');
        });
    }

    /** Called inside the originating workflow transaction; only explicit, non-exam-content fields leave the office. */
    public function publish(string $kind, object $row, array $sites, array $details, string $now): void
    {
        if ($this->demo) {
            return;
        }
        $enabled = $this->db->table('installations')->whereNotNull('digest')->pluck('code')->flip();
        $targets = [];
        foreach ($sites as $site) {
            [$code, $local] = explode(':', $site['id'], 2);
            if (!$enabled->has($code)) {
                continue;
            }
            $targets[$code] ??= [null]; // Separate city receipt and school acknowledgments.
            if ($kind !== 'intervention.assign' || isset($row->school)) {
                $targets[$code][] = $local;
            }
        }
        $body = match ($kind) {
            'notice.publish' => $row->body,
            'plan.add' => "$row->target\nDue: $row->deadline",
            'plan.review' => "$row->target\n$row->status: $row->review",
            'intervention.assign' => "Responsible: $row->owner\nDue: $row->deadline",
            'book.allocate', 'book.dispatch' => "Grade $row->grade · Quantity: {$details['quantity']}\nReference: {$details['reference']}",
            'exam.schedule' => "Grade $row->grade · $row->starts_at EAT · $row->duration minutes",
        };
        $base = [
            'kind' => $kind, 'record_id' => $row->id, 'version' => $row->version ?? 1,
            'title' => $row->title ?? 'Annual education plan', 'body' => $body, 'year' => $row->year,
            'created_at' => $now, 'updated_at' => $now,
        ];
        foreach ($targets as $code => $schools) {
            $scope = count($schools) === 1 ? 'City office only' : (count($schools) <= 21
                ? 'Local school IDs: ' . implode(', ', array_slice($schools, 1))
                : (count($schools) - 1) . ' schools targeted');
            foreach (array_chunk($schools, 80) as $chunk) {
                $this->db->table('deliveries')->insert(array_map(
                    fn ($school) => ['code' => $code, 'school' => $school,
                        'body' => $school === null ? "$scope\n$body" : $body] + $base, $chunk
                ));
            }
        }
    }

    /** null is an authentication failure. The first write serializes credential changes with accepted exchanges. */
    public function exchange(string $credential, array $input): ?array
    {
        if ($this->demo || !preg_match('/^[a-f0-9]{64}$/D', $credential) || !is_string($input['uuid'] ?? null)) {
            return null;
        }
        $key = ['uuid' => $input['uuid'], 'digest' => hash('sha256', $credential)];
        $code = $this->db->table('installations')->where($key)->value('code');
        if (!$code) {
            return null;
        }
        return $this->db->transaction(function () use ($input, $key, $code) {
            $at = gmdate('c');
            $minute = intdiv(time(), 60);
            $this->db->statement('INSERT INTO exchange_limits(code,minute,requests) VALUES(?,?,1)
                ON CONFLICT(code) DO UPDATE SET minute=excluded.minute,
                requests=CASE WHEN minute=excluded.minute THEN requests+1 ELSE 1 END', [$code, $minute]);
            if ($this->db->table('exchange_limits')->where('code', $code)->value('requests') > 30) {
                return ['limited' => true];
            }
            if (!$this->db->table('installations')->where($key)->update(['last_seen' => $at])) {
                return null;
            }
            self::check(($input['version'] ?? null) === 1 && ($input['code'] ?? '') === $code
                && !array_diff_key($input, array_flip(['version', 'uuid', 'code', 'events', 'report', 'kinds'])),
                'Check connector version and registration.');
            $result = ['version' => 1, 'uuid' => $key['uuid'], 'code' => $code];
            if (isset($input['report'])) {
                self::check(is_array($input['report']) && !isset($input['events']), 'Use a separate report exchange.');
                $this->report($code, $input['report'], $at);
                return $result + ['revision' => $input['report']['revision'], 'date' => $input['report']['date']];
            }
            $events = $input['events'] ?? [];
            $kinds = $input['kinds'] ?? [];
            self::check(is_array($events) && array_is_list($events) && count($events) <= 50
                && is_array($kinds) && array_is_list($kinds) && count($kinds) <= 10
                && !array_filter($kinds, fn ($v) => !is_string($v)), 'Invalid exchange page.');
            foreach ($events as $event) {
                self::check(is_array($event), 'Invalid response.');
                $this->receive($code, $event, $at);
            }
            $commands = $this->db->table('deliveries')->where(['code' => $code, 'pending' => 1])
                ->whereIn('kind', $kinds)->orderBy('id')->limit(50)
                ->get(['id', 'kind', 'record_id', 'school', 'title', 'body', 'year', 'version'])
                ->map(fn ($r) => (array) $r)->all();
            return $result + ['accepted' => count($events), 'commands' => $commands];
        });
    }

    private static function deliveryId(array $item): int
    {
        self::check(is_int($item['id'] ?? null) && $item['id'] > 0, 'Invalid delivery identifier.');
        return $item['id'];
    }

    private function receive(string $code, array $event, string $at): void
    {
        $id = self::deliveryId($event);
        $query = $this->db->table('deliveries')->where(compact('code', 'id'));
        $delivery = $query->first();
        $seq = $event['seq'] ?? null;
        $status = $event['status'] ?? null;
        $note = $event['note'] ?? '';
        self::check($delivery && array_key_exists('school', $event) && $delivery->school === $event['school']
            && $delivery->version === ($event['version'] ?? null) && is_int($seq) && $seq >= 0
            && is_string($note) && mb_strlen($note) <= 500, 'Unknown or mismatched delivery.');
        if ($seq === 0) {
            self::check($status === 'Received' && $note === '', 'Invalid technical receipt.');
            $query->update(['pending' => 0, 'updated_at' => $at] +
                ($delivery->status === 'Queued' ? ['status' => 'Received'] : []));
            if ($delivery->status !== 'Queued') {
                return;
            }
        } elseif ($seq <= $delivery->sequence) {
            $old = $this->db->table('bridge_history')->where(['delivery' => $id, 'seq' => $seq])->first();
            self::check($old && $old->action === $status && $old->note === $note, 'Conflicting replay.');
            return;
        } else {
            self::check($seq === $delivery->sequence + 1 && !in_array($delivery->status, ['Queued', 'Completed'], true)
                && in_array($status, ['Acknowledged', 'In progress', 'Completed'], true)
                && ($status === 'Acknowledged' ? $delivery->status === 'Received' : trim($note) !== ''),
                'Out-of-order response or invalid transition.');
            $query->update(compact('status', 'note') + ['sequence' => $seq, 'updated_at' => $at]);
        }
        $this->db->table('bridge_history')->insert(compact('code', 'seq', 'note', 'at') + [
            'delivery' => $id, 'action' => $status,
        ]);
    }

    private function report(string $code, array $report, string $at): void
    {
        $revision = $report['revision'] ?? null;
        $date = $report['date'] ?? null;
        self::check(is_int($revision) && $revision > 0 && is_string($date) && $date <= gmdate('Y-m-d', time() + 10800)
            && !array_diff_key($report, array_flip(['revision', 'year', 'date', 'semester', 'schools'])),
            'Invalid report envelope.');
        $fingerprint = hash('sha256', json_encode($report, JSON_THROW_ON_ERROR));
        $prior = $this->db->table('report_revisions')->where(compact('code', 'date'))->orderByDesc('revision')->first();
        if ($prior && $revision === $prior->revision) {
            self::check($fingerprint === $prior->fingerprint, 'Conflicting report revision.');
            return;
        }
        self::check($revision === ($prior->revision ?? 0) + 1, 'Stale or missing report revision.');
        if (!$prior) {
            self::check(!$this->db->table('reporting_snapshots as s')
                ->join('reporting_schools as r', 's.school_id', '=', 'r.id')
                ->where('r.city_code', $code)->where('s.date', $date)->exists(), 'Manual reporting period already exists.');
        }
        unset($report['revision']);
        $name = $this->db->table('reporting_cities')->where('code', $code)->value('name');
        $this->reports->import(['approved' => true, 'version' => 1, 'city' => compact('code', 'name')] + $report);
        $ids = array_map(fn ($id) => "$code:$id", array_column($report['schools'], 'id'));
        self::check(!array_diff($this->db->table('reporting_schools')->where('city_code', $code)->pluck('id')->all(), $ids),
            'Incomplete roster. Reconcile missing schools before submitting.');
        if ($prior) {
            $stored = $this->db->table('reporting_snapshots as s')
                ->join('reporting_schools as r', 's.school_id', '=', 'r.id')
                ->where('r.city_code', $code)->where('s.date', $date)->count();
            self::check($stored === count(array_filter(array_column($report['schools'], 'metrics'), 'is_array')),
                'A correction cannot silently remove a previously reported school.');
        }
        $this->db->table('report_revisions')->insert(compact('code', 'date', 'revision', 'fingerprint') + ['received_at' => $at]);
        $this->db->table('installations')->where('code', $code)->update(['last_report' => $at]);
    }
}
