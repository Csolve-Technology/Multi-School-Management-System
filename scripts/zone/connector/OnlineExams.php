<?php

declare(strict_types=1);

namespace EducationBridge;

use Illuminate\Database\Connection;
use RuntimeException;
use Throwable;

/** Apply Zone online exams into the city database and return participation results. */
final class OnlineExams
{
    public function __construct(private Connection $db, private Inbox $inbox, private array $config) {}

    public function catalog(): array
    {
        $schools = [];
        foreach (array_keys($this->config['levels']) as $schoolId) {
            $schoolId = (string) $schoolId;
            $academicId = $this->academicId((int) $schoolId);
            $rows = $this->db->table('sm_assign_subjects as a')
                ->join('sm_classes as c', 'c.id', '=', 'a.class_id')
                ->join('sm_subjects as s', 's.id', '=', 'a.subject_id')
                ->join('sm_sections as sec', 'sec.id', '=', 'a.section_id')
                ->where('a.school_id', (int) $schoolId)
                ->when($academicId, fn ($query) => $query->where('a.academic_id', $academicId))
                ->get(['c.class_name', 's.subject_name', 'sec.section_name']);
            $classes = [];
            foreach ($rows as $row) {
                $name = (string) $row->class_name;
                $classes[$name] ??= ['name' => $name, 'subjects' => [], 'sections' => []];
                $classes[$name]['subjects'][] = (string) $row->subject_name;
                $classes[$name]['sections'][] = (string) $row->section_name;
            }
            foreach ($classes as &$class) {
                $class['subjects'] = array_values(array_unique($class['subjects']));
                $class['sections'] = array_values(array_unique($class['sections']));
            }
            unset($class);
            $schools[] = ['id' => $schoolId, 'classes' => array_values($classes)];
        }

        return ['schools' => $schools];
    }

    public function applyPending(): array
    {
        $this->ensureCitySchema();
        $updates = [];
        foreach ($this->inbox->onlineExamMessages() as $message) {
            try {
                $payload = json_decode((string) $message['body'], true, 32, JSON_THROW_ON_ERROR);
                $localId = $this->apply($message, is_array($payload) ? $payload : []);
                $updates[] = [
                    'exam_id' => (int) ($payload['zone_exam_id'] ?? $message['record_id'] ?? 0),
                    'school' => $this->config['code'] . ':' . $message['school'],
                    'status' => (($payload['action'] ?? '') === 'publish') ? 'Published' : 'Applied',
                    'message' => '',
                    'local_exam_id' => $localId,
                ];
                $this->inbox->markExamApplied((int) $message['id']);
            } catch (Throwable $error) {
                $failed = json_decode((string) ($message['body'] ?? ''), true);
                $updates[] = [
                    'exam_id' => (int) (is_array($failed) ? ($failed['zone_exam_id'] ?? 0) : 0),
                    'school' => $this->config['code'] . ':' . ($message['school'] ?? ''),
                    'status' => 'Failed',
                    'message' => mb_substr($error->getMessage(), 0, 300),
                    'local_exam_id' => null,
                ];
                $this->inbox->log('exam', 'error', 'Exam apply failed for delivery ' . $message['id']);
            }
        }

        return $updates;
    }

    public function syncStatus(): array
    {
        if (!$this->db->getSchemaBuilder()->hasTable('zone_online_exam_targets')) {
            return [];
        }
        $rows = [];
        $targets = $this->db->table('zone_online_exam_targets as t')
            ->join('zone_online_exams as z', 'z.id', '=', 't.zone_online_exam_id')
            ->leftJoin('sm_online_exams as e', 'e.id', '=', 't.online_exam_id')
            ->get(['z.zone_exam_id', 't.school_id', 't.online_exam_id', 'e.status']);
        foreach ($targets as $target) {
            $rows[] = [
                'exam_id' => (int) $target->zone_exam_id,
                'school' => $this->config['code'] . ':' . $target->school_id,
                'status' => (int) ($target->status ?? 0) === 1 ? 'Published' : 'Applied',
                'message' => '',
                'local_exam_id' => $target->online_exam_id ? (int) $target->online_exam_id : null,
            ];
        }

        return $rows;
    }

    public function results(): array
    {
        if (!$this->db->getSchemaBuilder()->hasColumn('sm_online_exams', 'zone_online_exam_id')) {
            return [];
        }
        $rows = [];
        $exams = $this->db->table('sm_online_exams')
            ->where('exam_scope', 'zone')
            ->whereNotNull('zone_online_exam_id')
            ->get(['id', 'school_id', 'zone_online_exam_id', 'class_id']);
        foreach ($exams as $exam) {
            $total = (float) $this->db->table('sm_online_exam_question_assigns as a')
                ->join('sm_question_banks as q', 'q.id', '=', 'a.question_bank_id')
                ->where('a.online_exam_id', $exam->id)
                ->sum('q.marks');
            $takes = $this->db->table('sm_student_take_online_exams as t')
                ->join('sm_students as s', 's.id', '=', 't.student_id')
                ->leftJoin('student_records as r', function ($join) {
                    $join->whereRaw('r.id = COALESCE(t.record_id, (SELECT sr.id FROM student_records sr WHERE sr.student_id = t.student_id AND sr.is_default = 1 AND sr.active_status = 1 LIMIT 1))');
                })
                ->leftJoin('sm_classes as c', 'c.id', '=', 'r.class_id')
                ->leftJoin('sm_sections as sec', 'sec.id', '=', 'r.section_id')
                ->where('t.online_exam_id', $exam->id)
                ->get([
                    't.student_id', 't.student_done', 't.total_marks', 't.status',
                    's.full_name', 's.first_name', 's.last_name',
                    'c.class_name', 'sec.section_name',
                ]);
            foreach ($takes as $take) {
                $name = trim((string) ($take->full_name ?: trim(($take->first_name ?? '') . ' ' . ($take->last_name ?? ''))));
                $done = (int) $take->student_done === 1;
                $obtained = $take->total_marks === null ? null : (float) $take->total_marks;
                $rows[] = [
                    'exam_id' => (int) $exam->zone_online_exam_id,
                    'school' => $this->config['code'] . ':' . $exam->school_id,
                    'student_key' => $exam->school_id . ':' . $take->student_id,
                    'student_name' => $name !== '' ? $name : 'Student ' . $take->student_id,
                    'class_name' => (string) ($take->class_name ?: ''),
                    'section_name' => (string) ($take->section_name ?: ''),
                    'status' => $done ? ($obtained === null ? 'Submitted' : 'Marked') : 'Started',
                    'obtained' => $obtained,
                    'total' => $total,
                ];
            }
        }

        return $rows;
    }

    private function apply(array $message, array $payload): int
    {
        $schoolId = (int) $message['school'];
        if (!isset($this->config['levels'][(string) $schoolId])) {
            throw new RuntimeException('School is not on this city roster.');
        }
        $exam = $payload['exam'] ?? null;
        $questions = $payload['questions'] ?? null;
        $zoneExamId = (int) ($payload['zone_exam_id'] ?? 0);
        $version = (int) ($payload['version'] ?? 0);
        if (!is_array($exam) || !is_array($questions) || $zoneExamId < 1 || $version < 1) {
            throw new RuntimeException('Invalid Zone exam payload.');
        }
        $academicId = $this->academicId($schoolId);
        $class = $this->named('sm_classes', $schoolId, $academicId, 'class_name', (string) $exam['class_name']);
        $subject = $this->named('sm_subjects', $schoolId, $academicId, 'subject_name', (string) $exam['subject_name']);
        if (!$class || !$subject) {
            throw new RuntimeException('Class or subject name was not found at this school.');
        }
        $sectionIds = $this->sectionIds($schoolId, $academicId, (int) $class->id, (int) $subject->id, $exam['section_names'] ?? []);
        if ($sectionIds === []) {
            throw new RuntimeException('No matching sections were found at this school.');
        }

        return (int) $this->db->transaction(function () use ($schoolId, $academicId, $class, $subject, $sectionIds, $exam, $questions, $zoneExamId, $version, $payload) {
            $parent = $this->db->table('zone_online_exams')->where('zone_exam_id', $zoneExamId)->first();
            if (!$parent) {
                $parentId = $this->db->table('zone_online_exams')->insertGetId([
                    'zone_exam_id' => $zoneExamId, 'version' => $version, 'title' => $exam['title'],
                    'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $parentId = (int) $parent->id;
                if ((int) $parent->version > $version) {
                    $current = $this->db->table('sm_online_exams')
                        ->where('school_id', $schoolId)
                        ->where('zone_online_exam_id', $zoneExamId)
                        ->value('id');
                    if ($current) {
                        return (int) $current;
                    }
                }
            }
            $existing = $this->db->table('sm_online_exams')
                ->where('school_id', $schoolId)
                ->where('zone_online_exam_id', $zoneExamId)
                ->first();
            $published = ($payload['action'] ?? '') === 'publish';
            if ($existing && (int) $existing->status === 1 && !$published) {
                return (int) $existing->id;
            }
            $values = [
                'title' => $exam['title'],
                'class_id' => $class->id,
                'section_id' => $sectionIds[0],
                'subject_id' => $subject->id,
                'date' => $exam['date'],
                'start_time' => $exam['start_time'],
                'end_time' => $exam['end_time'],
                'end_date_time' => $exam['end_date'] . ' ' . $exam['end_time'],
                'percentage' => $exam['percentage'],
                'instruction' => $exam['instruction'] ?? '',
                'auto_mark' => !empty($exam['auto_mark']) ? 1 : 0,
                'status' => $published ? 1 : (int) ($existing->status ?? 0),
                'school_id' => $schoolId,
                'academic_id' => $academicId,
                'exam_scope' => 'zone',
                'zone_online_exam_id' => $zoneExamId,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            foreach ([
                'shuffle_enabled', 'shuffle_times', 'security_enabled', 'security_max_violations',
                'security_violation_action',
            ] as $column) {
                if ($this->db->getSchemaBuilder()->hasColumn('sm_online_exams', $column) && array_key_exists($column, $exam)) {
                    $values[$column] = $exam[$column];
                }
            }
            if ($existing) {
                $this->db->table('sm_online_exams')->where('id', $existing->id)->update($values);
                $examId = (int) $existing->id;
            } else {
                $values['created_at'] = date('Y-m-d H:i:s');
                if ($this->db->getSchemaBuilder()->hasColumn('sm_online_exams', 'share_token')) {
                    $values['share_token'] = bin2hex(random_bytes(20));
                }
                $examId = (int) $this->db->table('sm_online_exams')->insertGetId($values);
            }
            $this->syncSections($examId, $schoolId, $academicId, $sectionIds);
            if (!$existing || (int) ($existing->status ?? 0) !== 1) {
                $this->replaceQuestions($examId, $schoolId, $academicId, (int) $class->id, $sectionIds[0], (string) $exam['title'], $questions);
            }
            if ($published) {
                $code = $this->db->table('sm_online_exams')->where('id', $examId)->value('exam_code');
                if (!$code) {
                    $this->db->table('sm_online_exams')->where('id', $examId)->update([
                        'exam_code' => $this->examCode($schoolId),
                        'status' => 1,
                    ]);
                } else {
                    $this->db->table('sm_online_exams')->where('id', $examId)->update(['status' => 1]);
                }
                $this->db->table('zone_online_exams')->where('id', $parentId)->update([
                    'status' => 1, 'version' => $version, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $this->db->table('zone_online_exams')->where('id', $parentId)->update([
                    'version' => $version, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $this->db->table('zone_online_exam_targets')->updateOrInsert(
                ['zone_online_exam_id' => $parentId, 'school_id' => $schoolId],
                [
                    'online_exam_id' => $examId, 'class_id' => $class->id, 'subject_id' => $subject->id,
                    'section_ids' => json_encode($sectionIds), 'academic_id' => $academicId,
                    'updated_at' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s'),
                ]
            );

            return $examId;
        });
    }

    private function replaceQuestions(int $examId, int $schoolId, ?int $academicId, int $classId, int $sectionId, string $title, array $questions): void
    {
        $old = $this->db->table('sm_online_exam_question_assigns')->where('online_exam_id', $examId)->pluck('question_bank_id')->all();
        $this->db->table('sm_online_exam_question_assigns')->where('online_exam_id', $examId)->delete();
        if ($old !== []) {
            $this->db->table('sm_question_bank_mu_options')->whereIn('question_bank_id', $old)->delete();
            $this->db->table('sm_question_banks')->whereIn('id', $old)->delete();
        }
        $groupId = $this->db->table('sm_question_groups')
            ->where('school_id', $schoolId)->where('title', $title)->value('id');
        if (!$groupId) {
            $groupId = $this->db->table('sm_question_groups')->insertGetId([
                'title' => $title, 'school_id' => $schoolId, 'academic_id' => $academicId,
                'active_status' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        foreach ($questions as $question) {
            $type = $question['type'] ?? '';
            if (!in_array($type, ['M', 'T', 'F'], true)) {
                throw new RuntimeException('Unsupported question type.');
            }
            $options = is_array($question['options'] ?? null) ? $question['options'] : [];
            $bankId = $this->db->table('sm_question_banks')->insertGetId([
                'type' => $type, 'q_group_id' => $groupId, 'class_id' => $classId, 'section_id' => $sectionId,
                'marks' => (int) $question['marks'], 'question' => $question['question'],
                'trueFalse' => $question['true_false'] ?? null, 'suitable_words' => $question['suitable_words'] ?? null,
                'number_of_option' => $type === 'M' ? (string) count($options) : null,
                'active_status' => 1, 'school_id' => $schoolId, 'academic_id' => $academicId,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            foreach ($options as $option) {
                $this->db->table('sm_question_bank_mu_options')->insert([
                    'question_bank_id' => $bankId, 'title' => $option['title'],
                    'status' => !empty($option['correct']) ? 1 : 0,
                    'school_id' => $schoolId, 'academic_id' => $academicId,
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $this->db->table('sm_online_exam_question_assigns')->insert([
                'online_exam_id' => $examId, 'question_bank_id' => $bankId,
                'school_id' => $schoolId, 'academic_id' => $academicId,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function syncSections(int $examId, int $schoolId, ?int $academicId, array $sectionIds): void
    {
        if (!$this->db->getSchemaBuilder()->hasTable('sm_online_exam_sections')) {
            return;
        }
        $this->db->table('sm_online_exam_sections')->where('online_exam_id', $examId)->delete();
        foreach ($sectionIds as $sectionId) {
            $this->db->table('sm_online_exam_sections')->insert([
                'online_exam_id' => $examId, 'section_id' => $sectionId,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function sectionIds(int $schoolId, ?int $academicId, int $classId, int $subjectId, mixed $names): array
    {
        $query = $this->db->table('sm_assign_subjects as a')
            ->join('sm_sections as s', 's.id', '=', 'a.section_id')
            ->where('a.school_id', $schoolId)->where('a.class_id', $classId)->where('a.subject_id', $subjectId)
            ->when($academicId, fn ($inner) => $inner->where('a.academic_id', $academicId));
        $wanted = is_array($names) ? array_values(array_filter(array_map('strval', $names))) : [];
        $rows = $query->get(['s.id', 's.section_name']);
        $ids = [];
        foreach ($rows as $row) {
            if ($wanted === [] || in_array(mb_strtolower((string) $row->section_name), array_map('mb_strtolower', $wanted), true)) {
                $ids[] = (int) $row->id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function named(string $table, int $schoolId, ?int $academicId, string $column, string $name): ?object
    {
        return $this->db->table($table)
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereRaw('LOWER(TRIM(' . $column . ')) = ?', [mb_strtolower(trim($name))])
            ->when($academicId && $this->db->getSchemaBuilder()->hasColumn($table, 'academic_id'), fn ($query) => $query->where('academic_id', $academicId))
            ->first();
    }

    private function academicId(int $schoolId): ?int
    {
        $settings = $this->db->table('sm_general_settings')->where('school_id', $schoolId)->first();
        if (!$settings) {
            return null;
        }
        $id = (int) ($settings->session_id ?: $settings->academic_id);

        return $id ?: null;
    }

    private function examCode(int $schoolId): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $exists = $this->db->table('sm_online_exams')->where('school_id', $schoolId)->where('exam_code', $code)->exists();
            if (!$exists) {
                return $code;
            }
        }
        throw new RuntimeException('Unable to generate a unique exam code.');
    }

    private function ensureCitySchema(): void
    {
        if (!$this->db->getSchemaBuilder()->hasTable('zone_online_exams')) {
            throw new RuntimeException('Run the city migrations before synchronizing Zone exams.');
        }
    }
}
