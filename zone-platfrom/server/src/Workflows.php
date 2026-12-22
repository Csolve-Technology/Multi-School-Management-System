<?php

declare(strict_types=1);

namespace Zone;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use InvalidArgumentException;

final class Workflows
{
    private const LIMIT = 1000000;
    private const TABLES = [
        'plan' => 'wf_plans', 'notice' => 'wf_notices', 'intervention' => 'wf_interventions',
        'exam' => 'wf_exams', 'book' => 'wf_books',
    ];

    public function __construct(private Connection $db, private ?Connections $connections = null) {}

    public function migrate(): void
    {
        if (Database::driver($this->db) !== 'sqlite') {
            $this->db->unprepared(<<<'SQL'
                CREATE TABLE IF NOT EXISTS wf_plans (
                    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(16) NOT NULL, city VARCHAR(120) NOT NULL,
                    school VARCHAR(120) NOT NULL, target TEXT NOT NULL, deadline CHAR(10) NOT NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'Not submitted',
                    progress INT, evidence TEXT, review TEXT, version INT NOT NULL DEFAULT 1,
                    CHECK (progress IS NULL OR progress BETWEEN 0 AND 100)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_notices (
                    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(16) NOT NULL, title VARCHAR(200) NOT NULL,
                    body TEXT NOT NULL, audience VARCHAR(16) NOT NULL, targets TEXT NOT NULL,
                    author VARCHAR(80) NOT NULL, published_at VARCHAR(40) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_interventions (
                    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(16) NOT NULL, city VARCHAR(120) NOT NULL,
                    school VARCHAR(120), title VARCHAR(200) NOT NULL, owner VARCHAR(160) NOT NULL,
                    deadline CHAR(10) NOT NULL, status VARCHAR(32) NOT NULL DEFAULT 'Assigned',
                    note TEXT, version INT NOT NULL DEFAULT 1
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_exams (
                    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(16) NOT NULL, title VARCHAR(200) NOT NULL,
                    starts_at VARCHAR(16) NOT NULL, duration INT NOT NULL, grade INT NOT NULL,
                    version INT NOT NULL DEFAULT 1
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_questions (
                    id INT AUTO_INCREMENT PRIMARY KEY, exam_id INT NOT NULL, question TEXT NOT NULL,
                    marks INT NOT NULL, CONSTRAINT questions_exam FOREIGN KEY (exam_id) REFERENCES wf_exams(id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_sites (
                    id INT AUTO_INCREMENT PRIMARY KEY, exam_id INT NOT NULL, school VARCHAR(120) NOT NULL,
                    city VARCHAR(120) NOT NULL, packet VARCHAR(200), rooms INT, invigilators INT,
                    arrangements TEXT, expected INT, attended INT, submitted INT,
                    marked INT NOT NULL DEFAULT 0, passed INT,
                    UNIQUE KEY exam_school (exam_id, school),
                    CONSTRAINT sites_exam FOREIGN KEY (exam_id) REFERENCES wf_exams(id),
                    CHECK (expected IS NULL OR expected > 0),
                    CHECK (attended IS NULL OR expected IS NULL OR attended BETWEEN 0 AND expected),
                    CHECK (submitted IS NULL OR attended IS NULL OR submitted BETWEEN 0 AND attended),
                    CHECK (marked BETWEEN 0 AND COALESCE(submitted, marked)),
                    CHECK (passed IS NULL OR marked IS NULL OR passed BETWEEN 0 AND marked)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_books (
                    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(16) NOT NULL, city VARCHAR(120) NOT NULL,
                    school VARCHAR(120) NOT NULL, title VARCHAR(200) NOT NULL, grade INT NOT NULL,
                    allocated INT NOT NULL, dispatched INT NOT NULL DEFAULT 0, received INT NOT NULL DEFAULT 0,
                    distributed INT NOT NULL DEFAULT 0, version INT NOT NULL DEFAULT 1,
                    CHECK (allocated > 0 AND allocated >= dispatched AND dispatched >= received
                          AND received >= distributed AND distributed >= 0)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                CREATE TABLE IF NOT EXISTS wf_audit (
                    id INT AUTO_INCREMENT PRIMARY KEY, actor_id INT NOT NULL, actor VARCHAR(80) NOT NULL,
                    at VARCHAR(40) NOT NULL, action VARCHAR(50) NOT NULL, record_id INT, details TEXT
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL);
            return;
        }
        $this->db->unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS wf_plans (
                id INTEGER PRIMARY KEY, year TEXT NOT NULL, city TEXT NOT NULL, school TEXT NOT NULL,
                target TEXT NOT NULL, deadline TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Not submitted',
                progress INTEGER CHECK(progress BETWEEN 0 AND 100), evidence TEXT, review TEXT,
                version INTEGER NOT NULL DEFAULT 1
            );
            CREATE TABLE IF NOT EXISTS wf_notices (
                id INTEGER PRIMARY KEY, year TEXT NOT NULL, title TEXT NOT NULL, body TEXT NOT NULL,
                audience TEXT NOT NULL, targets TEXT NOT NULL, author TEXT NOT NULL, published_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS wf_interventions (
                id INTEGER PRIMARY KEY, year TEXT NOT NULL, city TEXT NOT NULL, school TEXT,
                title TEXT NOT NULL, owner TEXT NOT NULL, deadline TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'Assigned', note TEXT, version INTEGER NOT NULL DEFAULT 1
            );
            CREATE TABLE IF NOT EXISTS wf_exams (
                id INTEGER PRIMARY KEY, year TEXT NOT NULL, title TEXT NOT NULL, starts_at TEXT NOT NULL,
                duration INTEGER NOT NULL, grade INTEGER NOT NULL, version INTEGER NOT NULL DEFAULT 1
            );
            CREATE TABLE IF NOT EXISTS wf_questions (
                id INTEGER PRIMARY KEY, exam_id INTEGER NOT NULL REFERENCES wf_exams(id),
                question TEXT NOT NULL, marks INTEGER NOT NULL, UNIQUE(exam_id, question)
            );
            CREATE TABLE IF NOT EXISTS wf_sites (
                id INTEGER PRIMARY KEY, exam_id INTEGER NOT NULL REFERENCES wf_exams(id),
                school TEXT NOT NULL, city TEXT NOT NULL, packet TEXT, rooms INTEGER,
                invigilators INTEGER, arrangements TEXT, expected INTEGER, attended INTEGER,
                submitted INTEGER, marked INTEGER NOT NULL DEFAULT 0, passed INTEGER,
                UNIQUE(exam_id, school),
                CHECK(expected > 0 AND attended BETWEEN 0 AND expected AND submitted BETWEEN 0 AND attended
                      AND marked BETWEEN 0 AND submitted AND passed BETWEEN 0 AND marked)
            );
            CREATE TABLE IF NOT EXISTS wf_books (
                id INTEGER PRIMARY KEY, year TEXT NOT NULL, city TEXT NOT NULL, school TEXT NOT NULL,
                title TEXT NOT NULL, grade INTEGER NOT NULL, allocated INTEGER NOT NULL,
                dispatched INTEGER NOT NULL DEFAULT 0, received INTEGER NOT NULL DEFAULT 0,
                distributed INTEGER NOT NULL DEFAULT 0, version INTEGER NOT NULL DEFAULT 1,
                CHECK(allocated > 0 AND allocated >= dispatched AND dispatched >= received
                      AND received >= distributed AND distributed >= 0)
            );
            CREATE TABLE IF NOT EXISTS wf_audit (
                id INTEGER PRIMARY KEY, actor_id INTEGER NOT NULL, actor TEXT NOT NULL, at TEXT NOT NULL,
                action TEXT NOT NULL, record_id INTEGER, details TEXT
            );
            CREATE UNIQUE INDEX IF NOT EXISTS wf_read_once ON wf_audit(actor_id, record_id)
                WHERE action = 'notice.read';
            SQL);
    }

    public function read(array $user): array
    {
        self::ensure(in_array($user['role'] ?? '', ['admin', 'officer', 'viewer'], true), 'Access denied.');
        return $this->db->transaction(function () use ($user) {
            $data = [];
            foreach (self::TABLES as $kind => $table) {
                $data[$kind.'s'] = $this->db->table($table)->orderByDesc('id')->get()->all();
            }

            $reads = [];
            $data['audit'] = $this->db->table('wf_audit')->orderByDesc('id')->get()->all();
            foreach ($data['audit'] as $event) {
                $event->details = json_decode($event->details, false, 512, JSON_THROW_ON_ERROR);
                if ($event->action === 'notice.read' && $event->actor_id === $user['id']) {
                    $reads[$event->record_id] = $event->at;
                }
            }
            foreach ($data['notices'] as $notice) {
                $notice->targets = json_decode($notice->targets, false, 512, JSON_THROW_ON_ERROR);
                $notice->read_at = $reads[$notice->id] ?? null;
            }
            // Read-only monitoring does not grant access to exam paper contents.
            $questions = $user['role'] === 'viewer' ? null
                : $this->db->table('wf_questions')->orderBy('id')->get()->groupBy('exam_id');
            $sites = $this->db->table('wf_sites')->orderBy('city')->orderBy('school')->get()->groupBy('exam_id');
            foreach ($data['exams'] as $exam) {
                $exam->questions = $questions?->get($exam->id)?->all() ?? [];
                $exam->sites = $sites->get($exam->id)?->all() ?? [];
            }
            return $data;
        });
    }

    public function save(array $input, array $user, array $directory): void
    {
        self::ensure(in_array($user['role'] ?? '', ['admin', 'officer'], true), 'This account is read-only.');
        $action = self::text($input, 'action', 50);
        $kind = explode('.', $action)[0];
        $table = self::TABLES[$kind] ?? throw new InvalidArgumentException('Unknown workflow.');
        $schools = array_column($directory, null, 'id');
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $this->db->transaction(function () use ($input, $user, $action, $table, $schools, $now) {
            // Take a writer lock before reading balances or statuses. Failed commands
            // roll back the audit entry and every associated change together.
            $event = $this->db->table('wf_audit')->insertGetId([
                'action' => $action, 'actor_id' => $user['id'], 'actor' => $user['name'], 'at' => $now,
            ]);
            if (in_array($action, ['plan.add', 'notice.publish', 'intervention.assign', 'exam.schedule', 'book.allocate'], true)) {
                [$id, $details] = $this->create($action, $table, $input, $schools, $user['name'], $now);
            } else {
                $id = self::number($input, 'id', 1, PHP_INT_MAX);
                $row = $this->db->table($table)->find($id);
                self::ensure($row !== null, 'Record not found.');
                if (isset($row->version)) {
                    self::ensure(self::number($input, 'version', 1, PHP_INT_MAX) === $row->version,
                        'This record has changed. Refresh and try again.');
                    $this->db->table($table)->where('id', $id)->increment('version');
                }
                $details = match ($action) {
                    'notice.read' => $this->markRead($id, $user['id']),
                    'plan.submit', 'plan.review' => $this->plan($action, $row, $input),
                    'intervention.start', 'intervention.resolve' => $this->intervention($action, $row, $input),
                    'book.dispatch', 'book.receive', 'book.distribute' => $this->moveBooks($action, $row, $input),
                    'exam.question', 'exam.packet', 'exam.ready', 'exam.attendance', 'exam.submit',
                    'exam.mark', 'exam.results' => $this->exam($action, $row, $input),
                    default => throw new InvalidArgumentException('Unknown workflow action.'),
                };
            }
            $this->db->table('wf_audit')->where('id', $event)->update([
                'record_id' => $id, 'details' => json_encode((object) $details, JSON_THROW_ON_ERROR),
            ]);
            if ($this->connections && in_array($action, [
                'plan.add', 'plan.review', 'notice.publish', 'intervention.assign',
                'book.allocate', 'book.dispatch', 'exam.schedule',
            ], true)) {
                $record = $this->db->table($table)->find($id);
                if (in_array($action, ['notice.publish', 'exam.schedule'], true)) {
                    [, , $sites] = self::audience($input, $schools);
                } elseif (isset($record->school)) {
                    $sites = [$schools[$record->school]];
                } else {
                    $sites = array_filter($schools, fn ($s) => $s['city'] === $record->city);
                }
                $this->connections->publish($action, $record, $sites, $details, $now);
            }
        });
    }

    private function create(string $action, string $table, array $in, array $schools, string $actor, string $now): array
    {
        $year = self::text($in, 'year', 9);
        self::ensure((bool) preg_match('~^([1-9]\d{3})(?:/(\d{4}|\d{2}))?$~D', $year, $match)
            && (!isset($match[2]) || str_ends_with((string) ((int) $match[1] + 1), $match[2])),
            'Enter a valid academic year.');
        $values = ['year' => $year];
        if ($action !== 'plan.add') {
            $values['title'] = self::text($in, 'title', 200);
        }
        if ($action === 'notice.publish' || $action === 'exam.schedule') {
            [$audience, $targets, $sites] = self::audience($in, $schools);
        } elseif ($action === 'intervention.assign' && ($in['school'] ?? '') === '') {
            $city = self::text($in, 'city', 255);
            self::ensure(in_array($city, array_column($schools, 'city'), true), 'Select a city from the directory.');
            $values['city'] = $city;
        } else {
            $school = self::text($in, 'school', 255);
            self::ensure(isset($schools[$school]), 'Select a school from the directory.');
            $values += ['school' => $school, 'city' => $schools[$school]['city']];
        }

        switch ($action) {
            case 'plan.add':
                $values += ['target' => self::text($in, 'target', 400), 'deadline' => self::date($in, 'deadline')];
                break;
            case 'intervention.assign':
                $values += ['owner' => self::text($in, 'owner', 160), 'deadline' => self::date($in, 'deadline')];
                break;
            case 'notice.publish':
                $values += ['body' => self::text($in, 'body'), 'audience' => $audience,
                    'targets' => json_encode($targets, JSON_THROW_ON_ERROR), 'author' => $actor, 'published_at' => $now];
                break;
            case 'exam.schedule':
                self::ensure(count($sites) > 0, 'Choose at least one examination school.');
                $values += ['starts_at' => self::date($in, 'starts_at', true),
                    'grade' => self::number($in, 'grade', 1, 12), 'duration' => self::number($in, 'duration', 1, 720)];
                break;
            case 'book.allocate':
                $values += ['grade' => self::number($in, 'grade', 1, 12), 'allocated' => self::number($in, 'quantity')];
                break;
        }

        $id = $this->db->table($table)->insertGetId($values);
        $details = [];
        if ($action === 'exam.schedule') {
            $details = ['schools' => count($sites)];
            foreach (array_chunk($sites, 200) as $batch) {
                $this->db->table('wf_sites')->insert(array_map(static fn ($site) => [
                    'exam_id' => $id, 'school' => $site['id'], 'city' => $site['city'],
                ], $batch));
            }
        }
        if ($action === 'book.allocate') {
            $details = ['quantity' => $values['allocated'], 'reference' => self::text($in, 'reference', 200)];
        }
        return [$id, $details];
    }

    private static function audience(array $in, array $schools): array
    {
        $audience = self::text($in, 'audience', 10);
        if ($audience === 'zone') {
            self::ensure(($in['targets'] ?? []) === [], 'Zone-wide records do not take individual targets.');
            return [$audience, [], $schools];
        }
        self::ensure(in_array($audience, ['cities', 'schools'], true), 'Select a valid audience.');
        $targets = $in['targets'] ?? null;
        $key = $audience === 'cities' ? 'city' : 'id';
        $available = array_column($schools, null, $key);
        self::ensure(is_array($targets) && array_is_list($targets) && count($targets) > 0
            && count($targets) <= count($available), 'Choose one or more destinations.');
        $selected = [];
        foreach ($targets as $value) {
            self::ensure(is_string($value) && isset($available[$value]) && !isset($selected[$value]),
                'Choose distinct destinations from the directory.');
            $selected[$value] = true;
        }
        return [$audience, $targets, array_filter($schools, static fn ($s) => isset($selected[$s[$key]]))];
    }

    private function markRead(int $id, int $userId): array
    {
        self::ensure(!$this->db->table('wf_audit')->where([
            'action' => 'notice.read', 'record_id' => $id, 'actor_id' => $userId,
        ])->exists(), 'This notice has already been marked read.');
        return [];
    }

    private function plan(string $action, object $row, array $in): array
    {
        if ($action === 'plan.submit') {
            self::ensure(in_array($row->status, ['Not submitted', 'Returned'], true),
                'Only outstanding or returned milestones can be submitted.');
            $changes = ['progress' => self::number($in, 'progress', 0, 100),
                'evidence' => self::text($in, 'evidence'), 'status' => 'Submitted', 'review' => null];
        } else {
            self::ensure($row->status === 'Submitted', 'Only submitted milestones can be reviewed.');
            $status = self::text($in, 'status', 20);
            self::ensure(in_array($status, ['Approved', 'Returned'], true), 'Choose a review decision.');
            $changes = ['status' => $status, 'review' => self::text($in, 'review')];
        }
        $this->db->table('wf_plans')->where('id', $row->id)->update($changes);
        return $changes;
    }

    private function intervention(string $action, object $row, array $in): array
    {
        if ($action === 'intervention.start') {
            self::ensure($row->status === 'Assigned', 'Only assigned actions can be started.');
            $changes = ['status' => 'In progress'];
        } else {
            self::ensure(in_array($row->status, ['Assigned', 'In progress'], true), 'Action already resolved.');
            $changes = ['status' => 'Resolved', 'note' => self::text($in, 'note')];
        }
        $this->db->table('wf_interventions')->where('id', $row->id)->update($changes);
        return $changes;
    }

    private function moveBooks(string $action, object $row, array $in): array
    {
        [$from, $to] = match ($action) {
            'book.dispatch' => ['allocated', 'dispatched'],
            'book.receive' => ['dispatched', 'received'],
            'book.distribute' => ['received', 'distributed'],
        };
        $quantity = self::number($in, 'quantity');
        $available = $row->$from - $row->$to;
        self::ensure($quantity <= $available, "Only {$available} books are available for this step.");
        $this->db->table('wf_books')->where('id', $row->id)->increment($to, $quantity);
        return ['quantity' => $quantity, 'reference' => self::text($in, 'reference', 200)];
    }

    private function exam(string $action, object $exam, array $in): array
    {
        $sites = $this->db->table('wf_sites')->where('exam_id', $exam->id);
        if ($action === 'exam.question') {
            self::ensure(!$sites->whereNotNull('packet')->exists(), 'Questions are locked after the first packet is recorded.');
            $question = self::text($in, 'question');
            $questions = $this->db->table('wf_questions');
            self::ensure(!(clone $questions)->where(['exam_id' => $exam->id, 'question' => $question])->exists(),
                'That question is already on this paper.');
            $id = $questions->insertGetId(['exam_id' => $exam->id, 'question' => $question,
                'marks' => self::number($in, 'marks', 1, 1000)]);
            return ['question_id' => $id];
        }

        $school = self::text($in, 'school', 255);
        $site = $sites->where('school', $school)->first();
        self::ensure($site !== null, 'School is not on this examination schedule.');
        switch ($action) {
            case 'exam.packet':
                self::ensure($site->packet === null, 'Packet already recorded.');
                $changes = ['packet' => self::text($in, 'packet', 200)];
                break;
            case 'exam.ready':
                self::ensure($site->packet !== null && $site->expected === null,
                    'Record the packet before confirming school readiness, once only.');
                $changes = ['expected' => self::number($in, 'expected'), 'rooms' => self::number($in, 'rooms'),
                    'invigilators' => self::number($in, 'invigilators'), 'arrangements' => self::text($in, 'arrangements')];
                break;
            case 'exam.attendance':
                self::ensure($site->expected !== null && $site->attended === null,
                    'Confirm readiness before recording attendance, once only.');
                self::ensure(new DateTimeImmutable($exam->starts_at, new DateTimeZone('Africa/Addis_Ababa')) <= new DateTimeImmutable(),
                    'Participation cannot be reported before the scheduled start.');
                $changes = ['attended' => self::number($in, 'attended', 0, $site->expected)];
                break;
            case 'exam.submit':
                self::ensure($site->attended !== null && $site->submitted === null,
                    'Record participation before reporting the final submission count, once only.');
                $changes = ['submitted' => self::number($in, 'submitted', 0, $site->attended)];
                break;
            case 'exam.mark':
                self::ensure($site->submitted !== null && $site->marked < $site->submitted,
                    'There are no submitted scripts awaiting marking.');
                $changes = ['marked' => $site->marked + self::number($in, 'quantity', 1, $site->submitted - $site->marked)];
                break;
            case 'exam.results':
                self::ensure($site->submitted !== null && $site->marked === $site->submitted && $site->passed === null,
                    'Report results once, after all submitted scripts have been marked.');
                $changes = ['passed' => self::number($in, 'passed', 0, $site->marked)];
                break;
        }
        $sites->update($changes);
        return ['school' => $school] + $changes;
    }

    private static function text(array $in, string $key, int $max = 4000): string
    {
        $value = $in[$key] ?? null;
        $label = str_replace('_', ' ', $key);
        self::ensure(is_string($value) && !str_contains($value, "\0") && preg_match('/\S/u', $value) && mb_strlen($value) <= $max,
            "Enter {$label} (up to {$max} characters).");
        return trim($value);
    }

    private static function number(array $in, string $key, int $min = 1, int $max = self::LIMIT): int
    {
        $value = $in[$key] ?? null;
        self::ensure((is_int($value) || (is_string($value) && ctype_digit($value)))
            && filter_var($value, FILTER_VALIDATE_INT) !== false && $value >= $min && $value <= $max,
            "Enter {$key} as a whole number from {$min} to {$max}.");
        return (int) $value;
    }

    private static function date(array $in, string $key, bool $time = false): string
    {
        $value = self::text($in, $key, 16);
        $format = $time ? 'Y-m-d\TH:i' : 'Y-m-d';
        $date = DateTimeImmutable::createFromFormat('!'.$format, $value, new DateTimeZone('Africa/Addis_Ababa'));
        self::ensure($date && $date->format($format) === $value && (int) $value > 0, 'Enter a valid calendar date and time.');
        return $value;
    }

    private static function ensure(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new InvalidArgumentException($message);
        }
    }
}
