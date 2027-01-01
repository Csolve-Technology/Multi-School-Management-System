<?php

declare(strict_types=1);

namespace Zone;

use Illuminate\Database\Connection;
use InvalidArgumentException;

/** Zone-owned online exams. Cities receive copies; schools run the existing student exam flow. */
final class OnlineExams
{
    public function __construct(private Connection $db, private ?Connections $connections = null) {}

    public function migrate(): void
    {
        $mysql = Database::driver($this->db) !== 'sqlite';
        $id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY';
        $text = $mysql ? 'TEXT' : 'TEXT';
        $this->db->unprepared(<<<SQL
            CREATE TABLE IF NOT EXISTS oe_groups (
                id $id, title VARCHAR(200) NOT NULL, created_at VARCHAR(40) NOT NULL
            );
            CREATE TABLE IF NOT EXISTS oe_questions (
                id $id, group_id INT NOT NULL, type VARCHAR(2) NOT NULL, question $text NOT NULL,
                marks INT NOT NULL, true_false VARCHAR(1), suitable_words $text, options $text,
                created_at VARCHAR(40) NOT NULL
            );
            CREATE TABLE IF NOT EXISTS oe_exams (
                id $id, year VARCHAR(16) NOT NULL, title VARCHAR(200) NOT NULL, exam_date CHAR(10) NOT NULL,
                start_time CHAR(8) NOT NULL, end_time CHAR(8) NOT NULL, end_date CHAR(10) NOT NULL,
                percentage INT NOT NULL, instruction $text, auto_mark INT NOT NULL DEFAULT 1,
                shuffle_enabled INT NOT NULL DEFAULT 1, shuffle_times INT NOT NULL DEFAULT 4,
                security_enabled INT NOT NULL DEFAULT 1, security_max_violations INT NOT NULL DEFAULT 3,
                security_violation_action VARCHAR(20) NOT NULL DEFAULT 'submit',
                class_name VARCHAR(120) NOT NULL, subject_name VARCHAR(120) NOT NULL,
                section_names $text NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'draft',
                version INT NOT NULL DEFAULT 1, created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
            );
            CREATE TABLE IF NOT EXISTS oe_exam_questions (
                exam_id INT NOT NULL, question_id INT NOT NULL, PRIMARY KEY (exam_id, question_id)
            );
            CREATE TABLE IF NOT EXISTS oe_targets (
                exam_id INT NOT NULL, school VARCHAR(120) NOT NULL, city VARCHAR(120) NOT NULL,
                class_name VARCHAR(120) NOT NULL, subject_name VARCHAR(120) NOT NULL,
                section_names $text NOT NULL, PRIMARY KEY (exam_id, school)
            );
            CREATE TABLE IF NOT EXISTS oe_sync (
                exam_id INT NOT NULL, school VARCHAR(120) NOT NULL, status VARCHAR(32) NOT NULL,
                message $text, local_exam_id INT, updated_at VARCHAR(40) NOT NULL,
                PRIMARY KEY (exam_id, school)
            );
            CREATE TABLE IF NOT EXISTS oe_results (
                exam_id INT NOT NULL, school VARCHAR(120) NOT NULL, student_key VARCHAR(80) NOT NULL,
                student_name VARCHAR(160) NOT NULL, city VARCHAR(120) NOT NULL,
                class_name VARCHAR(120) NOT NULL, section_name VARCHAR(120) NOT NULL,
                status VARCHAR(32) NOT NULL, obtained DECIMAL(10,2), total DECIMAL(10,2) NOT NULL,
                fingerprint CHAR(64) NOT NULL, updated_at VARCHAR(40) NOT NULL,
                PRIMARY KEY (exam_id, school, student_key)
            );
            CREATE TABLE IF NOT EXISTS oe_catalog (
                school VARCHAR(120) PRIMARY KEY, payload $text NOT NULL, updated_at VARCHAR(40) NOT NULL
            );
            SQL);
    }

    public function read(array $user, array $query = []): array
    {
        $groups = $this->db->table('oe_groups')->orderBy('title')->get()->all();
        $questions = $user['role'] === 'viewer'
            ? []
            : $this->db->table('oe_questions')->orderByDesc('id')->get()->map(function ($row) {
                $row->options = json_decode((string) $row->options, true) ?: [];
                return $row;
            })->all();
        $exams = $this->db->table('oe_exams')->orderByDesc('id')->get()->map(function ($exam) use ($user) {
            $exam->questions = $this->db->table('oe_exam_questions')->where('exam_id', $exam->id)->pluck('question_id')->all();
            $exam->targets = $this->db->table('oe_targets')->where('exam_id', $exam->id)->orderBy('city')->orderBy('school')->get()->all();
            $exam->sync = $this->db->table('oe_sync')->where('exam_id', $exam->id)->get()->all();
            $exam->section_names = json_decode((string) $exam->section_names, true) ?: [];
            if ($user['role'] === 'viewer') {
                $exam->questions = [];
            }
            return $exam;
        })->all();
        $results = $this->filteredResults($query);
        $examsById = [];
        foreach ($exams as $exam) {
            $examsById[(int) $exam->id] = $exam->title;
        }
        foreach ($results as $row) {
            $row->exam_title = $examsById[(int) $row->exam_id] ?? '';
        }
        $summary = [
            'participants' => count($results),
            'submitted' => count(array_filter($results, fn ($row) => in_array($row->status, ['Submitted', 'Marked'], true))),
            'average' => $this->average($results),
        ];
        $catalog = [];
        foreach ($this->db->table('oe_catalog')->get() as $row) {
            $catalog[$row->school] = json_decode((string) $row->payload, true) ?: [];
        }

        return compact('groups', 'questions', 'exams', 'results', 'summary', 'catalog');
    }

    public function save(array $input, array $user): array
    {
        if (($user['role'] ?? '') === 'viewer') {
            throw new InvalidArgumentException('This account is read-only.');
        }
        $action = is_string($input['action'] ?? null) ? $input['action'] : '';
        $now = gmdate('c');
        $this->db->transaction(function () use ($action, $input, $now) {
            match ($action) {
                'group.add' => $this->addGroup($input, $now),
                'question.add' => $this->addQuestion($input, $now),
                'exam.create' => $this->createExam($input, $now),
                'exam.assign' => $this->assignQuestions($input, $now),
                'exam.sync' => $this->syncExam($input, $now, false),
                'exam.publish' => $this->syncExam($input, $now, true),
                default => throw new InvalidArgumentException('Unknown online exam action.'),
            };
        });

        return $this->read($user);
    }

    public function receiveResults(string $code, array $rows, string $at): void
    {
        self::ensure(array_is_list($rows) && count($rows) <= 50, 'Send at most 50 exam results.');
        foreach ($rows as $row) {
            self::ensure(is_array($row), 'Invalid exam result.');
            $examId = $row['exam_id'] ?? null;
            $school = $row['school'] ?? null;
            $student = $row['student_key'] ?? null;
            self::ensure(is_int($examId) && is_string($school) && str_starts_with($school, $code . ':')
                && is_string($student) && $student !== '' && mb_strlen($student) <= 80
                && is_string($row['student_name'] ?? null) && mb_strlen($row['student_name']) <= 160
                && is_string($row['class_name'] ?? null) && is_string($row['section_name'] ?? null)
                && is_string($row['status'] ?? null) && in_array($row['status'], ['Started', 'Submitted', 'Marked'], true)
                && is_numeric($row['total'] ?? null) && (float) $row['total'] >= 0
                && (($row['obtained'] ?? null) === null || is_numeric($row['obtained'])),
                'Invalid exam result row.');
            $exam = $this->db->table('oe_exams')->where('id', $examId)->first();
            $target = $this->db->table('oe_targets')->where(['exam_id' => $examId, 'school' => $school])->first();
            self::ensure($exam && $target, 'That school is not on this Zone exam.');
            $payload = [
                'exam_id' => $examId, 'school' => $school, 'student_key' => $student,
                'student_name' => trim($row['student_name']), 'city' => $target->city,
                'class_name' => $row['class_name'], 'section_name' => $row['section_name'],
                'status' => $row['status'],
                'obtained' => $row['obtained'] === null ? null : round((float) $row['obtained'], 2),
                'total' => round((float) $row['total'], 2),
            ];
            $fingerprint = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
            $existing = $this->db->table('oe_results')->where([
                'exam_id' => $examId, 'school' => $school, 'student_key' => $student,
            ])->first();
            if ($existing && $existing->fingerprint === $fingerprint) {
                continue;
            }
            $this->db->table('oe_results')->updateOrInsert(
                ['exam_id' => $examId, 'school' => $school, 'student_key' => $student],
                $payload + ['fingerprint' => $fingerprint, 'updated_at' => $at]
            );
        }
    }

    public function receiveCatalog(string $code, array $catalog, string $at): void
    {
        $schools = $catalog['schools'] ?? null;
        self::ensure(is_array($schools) && array_is_list($schools) && count($schools) <= 1000, 'Invalid school catalog.');
        foreach ($schools as $school) {
            self::ensure(is_array($school) && is_string($school['id'] ?? null)
                && preg_match('/^[1-9][0-9]{0,9}$/D', $school['id'])
                && is_array($school['classes'] ?? null), 'Invalid school catalog row.');
            $id = $code . ':' . $school['id'];
            if (!$this->db->table('reporting_schools')->where('id', $id)->exists()) {
                continue;
            }
            $classes = [];
            foreach ($school['classes'] as $class) {
                self::ensure(is_array($class) && is_string($class['name'] ?? null) && $class['name'] !== ''
                    && is_array($class['subjects'] ?? null) && is_array($class['sections'] ?? null),
                    'Invalid class catalog.');
                $classes[] = [
                    'name' => mb_substr($class['name'], 0, 120),
                    'subjects' => array_values(array_unique(array_filter($class['subjects'], 'is_string'))),
                    'sections' => array_values(array_unique(array_filter($class['sections'], 'is_string'))),
                ];
            }
            $this->db->table('oe_catalog')->updateOrInsert(
                ['school' => $id],
                ['payload' => json_encode(['classes' => $classes], JSON_THROW_ON_ERROR), 'updated_at' => $at]
            );
        }
    }

    public function receiveSyncStatus(string $code, array $rows, string $at): void
    {
        self::ensure(array_is_list($rows) && count($rows) <= 50, 'Send at most 50 sync updates.');
        foreach ($rows as $row) {
            self::ensure(is_array($row) && is_int($row['exam_id'] ?? null)
                && is_string($row['school'] ?? null) && str_starts_with($row['school'], $code . ':')
                && is_string($row['status'] ?? null)
                && in_array($row['status'], ['Received', 'Applied', 'Published', 'Failed'], true)
                && is_string($row['message'] ?? null) && mb_strlen($row['message']) <= 300, 'Invalid exam sync status.');
            self::ensure($this->db->table('oe_targets')->where([
                'exam_id' => $row['exam_id'], 'school' => $row['school'],
            ])->exists(), 'Unknown exam sync target.');
            $this->db->table('oe_sync')->updateOrInsert(
                ['exam_id' => $row['exam_id'], 'school' => $row['school']],
                [
                    'status' => $row['status'],
                    'message' => $row['message'],
                    'local_exam_id' => is_int($row['local_exam_id'] ?? null) ? $row['local_exam_id'] : null,
                    'updated_at' => $at,
                ]
            );
        }
    }

    private function addGroup(array $input, string $now): void
    {
        $title = $this->text($input['title'] ?? null, 200, 'Enter a question group name.');
        self::ensure(!$this->db->table('oe_groups')->where('title', $title)->exists(), 'That question group already exists.');
        $this->db->table('oe_groups')->insert(['title' => $title, 'created_at' => $now]);
    }

    private function addQuestion(array $input, string $now): void
    {
        $groupId = $this->int($input['group_id'] ?? null, 'Choose a question group.');
        self::ensure($this->db->table('oe_groups')->where('id', $groupId)->exists(), 'Choose a question group.');
        $type = $input['type'] ?? '';
        self::ensure(in_array($type, ['M', 'T', 'F'], true), 'Choose multiple choice, true/false, or short answer.');
        $question = $this->text($input['question'] ?? null, 4000, 'Enter the question.');
        $marks = $this->int($input['marks'] ?? null, 'Enter the marks.');
        self::ensure($marks >= 1 && $marks <= 100, 'Marks must be between 1 and 100.');
        $options = [];
        $trueFalse = null;
        $suitable = null;
        if ($type === 'M') {
            $raw = $input['options'] ?? [];
            self::ensure(is_array($raw) && count($raw) >= 2 && count($raw) <= 6, 'Add between 2 and 6 options.');
            $correct = 0;
            foreach ($raw as $option) {
                self::ensure(is_array($option), 'Invalid option.');
                $title = $this->text($option['title'] ?? null, 500, 'Enter each option.');
                $isCorrect = !empty($option['correct']);
                $correct += $isCorrect ? 1 : 0;
                $options[] = ['title' => $title, 'correct' => $isCorrect];
            }
            self::ensure($correct === 1, 'Mark exactly one correct option.');
        } elseif ($type === 'T') {
            $trueFalse = strtoupper((string) ($input['true_false'] ?? ''));
            self::ensure(in_array($trueFalse, ['T', 'F'], true), 'Choose true or false.');
        } else {
            $suitable = $this->text($input['suitable_words'] ?? null, 500, 'Enter the accepted answer.');
        }
        $this->db->table('oe_questions')->insert([
            'group_id' => $groupId, 'type' => $type, 'question' => $question, 'marks' => $marks,
            'true_false' => $trueFalse, 'suitable_words' => $suitable,
            'options' => json_encode($options, JSON_THROW_ON_ERROR), 'created_at' => $now,
        ]);
    }

    private function createExam(array $input, string $now): void
    {
        $year = $this->text($input['year'] ?? null, 16, 'Choose the academic year.');
        $title = $this->text($input['title'] ?? null, 191, 'Enter the exam title.');
        $date = $this->date($input['date'] ?? null);
        $endDate = $this->date($input['end_date'] ?? $date);
        $start = $this->time($input['start_time'] ?? null);
        $end = $this->time($input['end_time'] ?? null);
        self::ensure($endDate . ' ' . $end > $date . ' ' . $start, 'The exam must end after it starts.');
        $percentage = $this->int($input['percentage'] ?? 50, 'Enter the pass percentage.');
        self::ensure($percentage >= 1 && $percentage <= 100, 'Pass percentage must be between 1 and 100.');
        $className = $this->text($input['class_name'] ?? null, 120, 'Enter the class name used by the schools.');
        $subjectName = $this->text($input['subject_name'] ?? null, 120, 'Enter the subject name used by the schools.');
        $sections = $this->sections($input['section_names'] ?? []);
        $targets = $input['targets'] ?? [];
        self::ensure(is_array($targets) && $targets !== [] && array_is_list($targets), 'Select at least one school.');
        $examId = $this->db->table('oe_exams')->insertGetId([
            'year' => $year, 'title' => $title, 'exam_date' => $date, 'start_time' => $start,
            'end_time' => $end, 'end_date' => $endDate, 'percentage' => $percentage,
            'instruction' => is_string($input['instruction'] ?? null) ? mb_substr(trim($input['instruction']), 0, 2000) : '',
            'auto_mark' => !empty($input['auto_mark']) ? 1 : 0,
            'shuffle_enabled' => array_key_exists('shuffle_enabled', $input) ? (!empty($input['shuffle_enabled']) ? 1 : 0) : 1,
            'shuffle_times' => max(1, min(10, (int) ($input['shuffle_times'] ?? 4))),
            'security_enabled' => array_key_exists('security_enabled', $input) ? (!empty($input['security_enabled']) ? 1 : 0) : 1,
            'security_max_violations' => max(1, min(20, (int) ($input['security_max_violations'] ?? 3))),
            'security_violation_action' => ($input['security_violation_action'] ?? '') === 'lock' ? 'lock' : 'submit',
            'class_name' => $className, 'subject_name' => $subjectName,
            'section_names' => json_encode($sections, JSON_THROW_ON_ERROR),
            'status' => 'draft', 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $seen = [];
        foreach ($targets as $school) {
            self::ensure(is_string($school) && preg_match('/^[A-Z][A-Z0-9_-]{0,31}:[1-9][0-9]{0,9}$/D', $school), 'Invalid school.');
            self::ensure(!isset($seen[$school]), 'Each school can be selected once.');
            $seen[$school] = true;
            $directory = $this->db->table('reporting_schools')->where('id', $school)->first();
            self::ensure($directory !== null, 'Unknown school.');
            $city = $this->db->table('reporting_cities')->where('code', $directory->city_code)->value('name') ?: $directory->city_code;
            $this->db->table('oe_targets')->insert([
                'exam_id' => $examId, 'school' => $school, 'city' => $city,
                'class_name' => $className, 'subject_name' => $subjectName,
                'section_names' => json_encode($sections, JSON_THROW_ON_ERROR),
            ]);
            $this->db->table('oe_sync')->insert([
                'exam_id' => $examId, 'school' => $school, 'status' => 'Draft',
                'message' => '', 'local_exam_id' => null, 'updated_at' => $now,
            ]);
        }
    }

    private function assignQuestions(array $input, string $now): void
    {
        $exam = $this->exam($input['exam_id'] ?? null);
        self::ensure($exam->status === 'draft', 'Questions can be changed only before the exam is synchronized.');
        $ids = $input['question_ids'] ?? [];
        self::ensure(is_array($ids) && $ids !== [] && array_is_list($ids), 'Select at least one question.');
        $this->db->table('oe_exam_questions')->where('exam_id', $exam->id)->delete();
        foreach (array_unique($ids) as $id) {
            self::ensure(is_int($id) && $this->db->table('oe_questions')->where('id', $id)->exists(), 'Unknown question.');
            $this->db->table('oe_exam_questions')->insert(['exam_id' => $exam->id, 'question_id' => $id]);
        }
        $this->db->table('oe_exams')->where('id', $exam->id)->update(['updated_at' => $now, 'version' => $exam->version + 1]);
    }

    private function syncExam(array $input, string $now, bool $publish): void
    {
        $exam = $this->exam($input['exam_id'] ?? null);
        $questionIds = $this->db->table('oe_exam_questions')->where('exam_id', $exam->id)->pluck('question_id')->all();
        self::ensure($questionIds !== [], 'Assign questions before synchronizing.');
        if ($publish) {
            self::ensure(in_array($exam->status, ['synced', 'published'], true), 'Synchronize the exam first.');
        } else {
            self::ensure($exam->status !== 'published', 'This exam is already published.');
        }
        $questions = $this->db->table('oe_questions')->whereIn('id', $questionIds)->get()->map(function ($row) {
            return [
                'id' => (int) $row->id, 'type' => $row->type, 'question' => $row->question,
                'marks' => (int) $row->marks, 'true_false' => $row->true_false,
                'suitable_words' => $row->suitable_words,
                'options' => json_decode((string) $row->options, true) ?: [],
            ];
        })->all();
        $targets = $this->db->table('oe_targets')->where('exam_id', $exam->id)->get();
        $version = $exam->version + 1;
        $status = $publish ? 'published' : 'synced';
        $this->db->table('oe_exams')->where('id', $exam->id)->update([
            'status' => $status, 'version' => $version, 'updated_at' => $now,
        ]);
        if (!$this->connections || $this->connections->demoMode()) {
            foreach ($targets as $target) {
                $this->db->table('oe_sync')->where(['exam_id' => $exam->id, 'school' => $target->school])
                    ->update(['status' => $publish ? 'Published' : 'Queued', 'updated_at' => $now]);
            }
            return;
        }
        foreach ($targets as $target) {
            [$code, $local] = explode(':', $target->school, 2);
            $payload = [
                'action' => $publish ? 'publish' : 'upsert',
                'zone_exam_id' => (int) $exam->id,
                'version' => $version,
                'exam' => [
                    'title' => $exam->title, 'year' => $exam->year, 'date' => $exam->exam_date,
                    'start_time' => $exam->start_time, 'end_time' => $exam->end_time, 'end_date' => $exam->end_date,
                    'percentage' => (int) $exam->percentage, 'instruction' => $exam->instruction,
                    'auto_mark' => (int) $exam->auto_mark, 'shuffle_enabled' => (int) $exam->shuffle_enabled,
                    'shuffle_times' => (int) $exam->shuffle_times, 'security_enabled' => (int) $exam->security_enabled,
                    'security_max_violations' => (int) $exam->security_max_violations,
                    'security_violation_action' => $exam->security_violation_action,
                    'class_name' => $target->class_name, 'subject_name' => $target->subject_name,
                    'section_names' => json_decode((string) $target->section_names, true) ?: [],
                ],
                'questions' => $questions,
            ];
            $body = json_encode($payload, JSON_THROW_ON_ERROR);
            self::ensure(strlen($body) <= 200000, 'This exam is too large to synchronize.');
            $this->connections->queueOnlineExam($code, $local, (int) $exam->id, $version, $exam->title, $exam->year, $body, $now);
            $this->db->table('oe_sync')->where(['exam_id' => $exam->id, 'school' => $target->school])
                ->update(['status' => 'Queued', 'message' => '', 'updated_at' => $now]);
        }
    }

    private function filteredResults(array $query): array
    {
        $rows = $this->db->table('oe_results')->orderBy('city')->orderBy('school')->orderBy('student_name')->get();
        $examId = isset($query['exam_id']) ? (int) $query['exam_id'] : 0;
        $city = is_string($query['city'] ?? null) ? $query['city'] : '';
        $school = is_string($query['school'] ?? null) ? $query['school'] : '';
        return $rows->filter(function ($row) use ($examId, $city, $school) {
            return ($examId === 0 || (int) $row->exam_id === $examId)
                && ($city === '' || $city === 'All cities' || $row->city === $city)
                && ($school === '' || $school === 'All schools' || $row->school === $school);
        })->values()->all();
    }

    private function average(array $results): ?float
    {
        $marked = array_values(array_filter($results, fn ($row) => $row->obtained !== null && (float) $row->total > 0));
        if ($marked === []) {
            return null;
        }
        $sum = 0;
        foreach ($marked as $row) {
            $sum += ((float) $row->obtained / (float) $row->total) * 100;
        }
        return round($sum / count($marked), 1);
    }

    private function exam(mixed $id): object
    {
        self::ensure(is_int($id) || (is_string($id) && ctype_digit($id)), 'Choose an exam.');
        $exam = $this->db->table('oe_exams')->where('id', (int) $id)->first();
        self::ensure($exam !== null, 'Choose an exam.');
        return $exam;
    }

    private function sections(mixed $value): array
    {
        if (is_string($value)) {
            $value = array_map('trim', explode(',', $value));
        }
        self::ensure(is_array($value), 'Enter the section names.');
        $names = array_values(array_unique(array_filter(array_map(
            fn ($name) => is_string($name) ? trim($name) : '',
            $value
        ))));
        return $names;
    }

    private function text(mixed $value, int $max, string $message): string
    {
        self::ensure(is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) <= $max, $message);
        return trim($value);
    }

    private function int(mixed $value, string $message): int
    {
        self::ensure(is_int($value) || (is_string($value) && preg_match('/^-?\d+$/D', $value)), $message);
        return (int) $value;
    }

    private function date(mixed $value): string
    {
        self::ensure(is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value), 'Enter a valid date.');
        return $value;
    }

    private function time(mixed $value): string
    {
        self::ensure(is_string($value) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/D', $value), 'Enter a valid time.');
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    private static function ensure(bool $ok, string $message): void
    {
        if (!$ok) {
            throw new InvalidArgumentException($message);
        }
    }
}
