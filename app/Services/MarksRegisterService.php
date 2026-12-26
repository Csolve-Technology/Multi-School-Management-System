<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\SmClass;
use App\SmExam;
use App\SmExamAttendance;
use App\SmExamAttendanceChild;
use App\SmExamSetup;
use App\SmExamType;
use App\SmMarkStore;
use App\SmMarksGrade;
use App\SmResultStore;
use App\SmSection;
use App\SmSubject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MarksRegisterService
{
    public function sectionId($value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    public function formOptions(): array
    {
        $schoolId = (int) Auth::user()->school_id;
        $academicId = getAcademicId();

        $exams = SmExamType::where('active_status', 1)
            ->where('academic_id', $academicId)
            ->where('school_id', $schoolId)
            ->orderBy('title')
            ->get(['id', 'title']);

        if (teacherAccess()) {
            $teacher = \App\SmStaff::where('user_id', Auth::id())->first();
            $classes = $teacher ? $teacher->classes : collect();
        } else {
            $classes = SmClass::where('school_id', $schoolId)
                ->where('academic_id', $academicId)
                ->orderBy('class_name')
                ->get(['id', 'class_name']);
        }

        return [
            'exams' => $exams,
            'classes' => $classes,
            'exam_types' => $exams,
        ];
    }

    public function entryPayload(int $examTypeId, int $classId, ?int $sectionId, int $subjectId): array
    {
        $schoolId = (int) Auth::user()->school_id;
        $academicId = getAcademicId();
        $examType = SmExamType::where('id', $examTypeId)->where('school_id', $schoolId)->first();
        $class = SmClass::where('id', $classId)->where('school_id', $schoolId)->first();
        $subject = SmSubject::where('id', $subjectId)->where('school_id', $schoolId)->first();
        $section = $sectionId ? SmSection::where('id', $sectionId)->where('school_id', $schoolId)->first() : null;

        if (!$examType || !$class || !$subject || ($sectionId && !$section)) {
            return ['error' => 'No result found or exam setup is not done!'];
        }

        $students = $this->students($schoolId, $academicId, $classId, $sectionId);
        if ($students->isEmpty()) {
            return ['error' => 'Student is not found in according this class and section!'];
        }

        $sectionIds = $sectionId ? [$sectionId] : $students->pluck('section_id')->unique()->filter()->values()->all();
        if (!isSkip('exam_attendance') && !$this->attendanceComplete($schoolId, $academicId, $examTypeId, $classId, $subjectId, $sectionIds)) {
            return ['error' => 'Exam Attendance not taken yet, please check exam attendance'];
        }

        $setups = $this->setups($schoolId, $academicId, $examTypeId, $classId, $subjectId, $sectionIds);
        if ($setups->isEmpty()) {
            return ['error' => 'No result found or exam setup is not done!'];
        }

        $columns = $this->columns($setups);
        $rows = $this->rows($students, $setups, $examTypeId, $classId, $subjectId, $schoolId, $academicId);

        return array_merge($this->formOptions(), [
            'students' => $students,
            'exam_id' => $examTypeId,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'subject_id' => $subjectId,
            'subjectNames' => $subject,
            'exam_type' => $examType,
            'marks_entry_form' => $setups,
            'number_of_exam_parts' => count($columns),
            'assessment_columns' => $columns,
            'mark_rows' => $rows,
            'search_info' => [
                'exam_name' => $examType->title,
                'class_name' => $class->class_name,
                'section_name' => $section ? $section->section_name : 'All Sections',
                'subject_name' => $subject->subject_name,
            ],
        ]);
    }

    public function store(array $input): array
    {
        $schoolId = (int) Auth::user()->school_id;
        $academicId = getAcademicId();
        $examTypeId = (int) ($input['exam_id'] ?? 0);
        $classId = (int) ($input['class_id'] ?? 0);
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $posted = $input['markStore'] ?? [];

        if (!$examTypeId || !$classId || !$subjectId || !is_array($posted) || $posted === []) {
            return ['error' => 'Operation Failed'];
        }

        $recordIds = array_map('intval', array_keys($posted));
        $records = StudentRecord::with('studentDetail')
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('class_id', $classId)
            ->whereIn('id', $recordIds)
            ->get()
            ->keyBy('id');

        $sectionIds = $records->pluck('section_id')->unique()->filter()->values()->all();
        $setups = $this->setups($schoolId, $academicId, $examTypeId, $classId, $subjectId, $sectionIds);
        $setupsById = $setups->keyBy('id');
        $setupsBySectionTitle = $setups->groupBy(function ($setup) {
            return $setup->section_id . '|' . $setup->exam_title;
        });

        $existing = SmMarkStore::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_term_id', $examTypeId)
            ->where('subject_id', $subjectId)
            ->where('class_id', $classId)
            ->whereIn('student_record_id', $recordIds)
            ->get()
            ->keyBy(function ($mark) {
                return $mark->student_record_id . '|' . $mark->exam_setup_id;
            });

        $grades = SmMarksGrade::where('academic_id', $academicId)
            ->where('school_id', $schoolId)
            ->get(['grade_name', 'gpa', 'percent_from', 'percent_upto']);

        $fullMarks = [];
        foreach ($sectionIds as $sectionId) {
            $fullMarks[$sectionId] = subjectFullMark($examTypeId, $subjectId, $classId, $sectionId);
        }

        $attendance = $this->attendanceMap($schoolId, $academicId, $examTypeId, $classId, $subjectId, $sectionIds, $recordIds);
        $skipAttendance = isSkip('exam_attendance');

        DB::beginTransaction();
        try {
            foreach ($posted as $recordId => $recordInput) {
                $record = $records->get((int) $recordId);
                if (!$record || !is_array($recordInput)) {
                    continue;
                }

                $present = $skipAttendance || (($attendance[(int) $recordId] ?? null) === 'P');
                $absent = $present ? 0 : 1;
                $remarks = isset($recordInput['teacher_remarks']) ? trim((string) $recordInput['teacher_remarks']) : null;
                $marks = $recordInput['marks'] ?? [];
                if (!is_array($marks)) {
                    $marks = [];
                }

                $total = 0;
                foreach ($marks as $setupId => $rawMark) {
                    $setup = $this->resolveSetup((int) $setupId, $record, $setupsById, $setupsBySectionTitle);
                    if (!$setup) {
                        continue;
                    }

                    $mark = $this->normalizeMark($rawMark, $setup->exam_mark);
                    if ($mark === null) {
                        DB::rollBack();
                        return ['error' => 'Marks cannot be higher than the assessment mark.'];
                    }
                    if ($absent) {
                        $mark = 0;
                    }
                    $total += $mark;

                    $key = $record->id . '|' . $setup->id;
                    $row = $existing->get($key);
                    if (!$row) {
                        $row = new SmMarkStore();
                        $row->exam_term_id = $examTypeId;
                        $row->class_id = $classId;
                        $row->section_id = $record->section_id;
                        $row->subject_id = $subjectId;
                        $row->student_id = $record->student_id;
                        $row->student_record_id = $record->id;
                        $row->exam_setup_id = $setup->id;
                        $row->school_id = $schoolId;
                        $row->academic_id = $academicId;
                        $row->student_roll_no = $record->roll_no ?: 1;
                        $row->student_addmission_no = optional($record->studentDetail)->admission_no ?: 1;
                    }

                    $row->section_id = $record->section_id;
                    $row->total_marks = $mark;
                    $row->is_absent = $absent;
                    $row->teacher_remarks = $remarks;
                    $row->save();
                    $existing->put($key, $row);
                }

                $this->saveResult($record, $examTypeId, $classId, $subjectId, $schoolId, $academicId, $total, $absent, $remarks, $fullMarks[$record->section_id] ?? 0, $grades);
            }

            $this->removeMismatchedMarks($schoolId, $academicId, $examTypeId, $classId, $subjectId, $recordIds);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return ['error' => 'Operation Failed'];
        }

        return [
            'exam_id' => $examTypeId,
            'class_id' => $classId,
            'section_id' => $this->sectionId($input['section_id'] ?? null),
            'subject_id' => $subjectId,
        ];
    }

    public function repairMismatchedMarks(?int $schoolId = null): int
    {
        $query = DB::table('sm_mark_stores as m')
            ->join('sm_exam_setups as s', 's.id', '=', 'm.exam_setup_id')
            ->whereColumn('m.section_id', '<>', 's.section_id')
            ->select('m.*', 's.exam_title');
        if ($schoolId) {
            $query->where('m.school_id', $schoolId);
        }

        $rows = $query->get();
        $fixed = 0;
        $touched = [];

        foreach ($rows as $row) {
            $target = DB::table('sm_exam_setups')
                ->where('school_id', $row->school_id)
                ->where('academic_id', $row->academic_id)
                ->where('class_id', $row->class_id)
                ->where('section_id', $row->section_id)
                ->where('subject_id', $row->subject_id)
                ->where('exam_term_id', $row->exam_term_id)
                ->where('exam_title', $row->exam_title)
                ->orderBy('id')
                ->first();

            if (!$target) {
                continue;
            }

            $correct = DB::table('sm_mark_stores')
                ->where('student_record_id', $row->student_record_id)
                ->where('exam_setup_id', $target->id)
                ->where('exam_term_id', $row->exam_term_id)
                ->where('subject_id', $row->subject_id)
                ->first();

            if ($correct) {
                $correctMark = (float) $correct->total_marks;
                $wrongMark = (float) $row->total_marks;
                if ($correctMark == 0.0 && $wrongMark != 0.0) {
                    DB::table('sm_mark_stores')->where('id', $correct->id)->update([
                        'total_marks' => $row->total_marks,
                        'teacher_remarks' => $correct->teacher_remarks ?: $row->teacher_remarks,
                        'is_absent' => $correct->is_absent,
                        'updated_at' => now(),
                    ]);
                }
                DB::table('sm_mark_stores')->where('id', $row->id)->delete();
            } else {
                DB::table('sm_mark_stores')->where('id', $row->id)->update([
                    'exam_setup_id' => $target->id,
                    'section_id' => $row->section_id,
                    'updated_at' => now(),
                ]);
            }

            $touched[$row->student_record_id . '|' . $row->exam_term_id . '|' . $row->subject_id] = $row;
            $fixed++;
        }

        foreach ($touched as $row) {
            $this->recomputeStoredResult($row);
        }

        return $fixed;
    }

    private function students(int $schoolId, int $academicId, int $classId, ?int $sectionId): Collection
    {
        return StudentRecord::with([
            'studentDetail:id,parent_id,admission_no,full_name,first_name,middle_name,last_name,active_status',
            'studentDetail.parents:id,fathers_name',
            'class:id,class_name',
            'section:id,section_name',
        ])
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('class_id', $classId)
            ->where('is_promote', 0)
            ->when($sectionId, function ($query) use ($sectionId) {
                $query->where('section_id', $sectionId);
            })
            ->whereHas('studentDetail', function ($query) {
                $query->where('active_status', 1);
            })
            ->get()
            ->unique('student_id')
            ->sortBy(function ($record) {
                return sprintf('%s-%08d-%s', optional($record->section)->section_name, (int) $record->roll_no, optional($record->studentDetail)->displayFullName());
            })
            ->values();
    }

    private function setups(int $schoolId, int $academicId, int $examTypeId, int $classId, int $subjectId, array $sectionIds): Collection
    {
        if ($sectionIds === []) {
            return collect();
        }

        return SmExamSetup::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_term_id', $examTypeId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereIn('section_id', $sectionIds)
            ->orderBy('section_id')
            ->orderBy('id')
            ->get();
    }

    private function columns(Collection $setups): array
    {
        $columns = [];
        foreach ($setups as $setup) {
            $title = (string) $setup->exam_title;
            if (!isset($columns[$title])) {
                $columns[$title] = [
                    'title' => $title,
                    'exam_mark' => $setup->exam_mark,
                    'same_mark' => true,
                ];
            } elseif ((string) $columns[$title]['exam_mark'] !== (string) $setup->exam_mark) {
                $columns[$title]['same_mark'] = false;
                $columns[$title]['exam_mark'] = null;
            }
        }

        return array_values($columns);
    }

    private function rows(Collection $students, Collection $setups, int $examTypeId, int $classId, int $subjectId, int $schoolId, int $academicId): array
    {
        $recordIds = $students->pluck('id')->all();
        $sectionIds = $students->pluck('section_id')->unique()->filter()->values()->all();
        $setupsBySection = $setups->groupBy('section_id');
        $setupById = $setups->keyBy('id');
        $studentsById = $students->keyBy('id');

        $marks = SmMarkStore::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_term_id', $examTypeId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereIn('student_record_id', $recordIds)
            ->get();

        $markBySetup = [];
        $markByTitle = [];
        $remarks = [];
        foreach ($marks as $mark) {
            $markBySetup[$mark->student_record_id . '|' . $mark->exam_setup_id] = $mark;
            $setup = $setupById->get($mark->exam_setup_id);
            $student = $studentsById->get($mark->student_record_id);
            if ($setup && $student && (int) $setup->section_id === (int) $student->section_id) {
                $markByTitle[$mark->student_record_id . '|' . $setup->exam_title] = $mark;
            }
            if ($mark->teacher_remarks && empty($remarks[$mark->student_record_id])) {
                $remarks[$mark->student_record_id] = $mark->teacher_remarks;
            }
        }

        $attendance = $this->attendanceMap($schoolId, $academicId, $examTypeId, $classId, $subjectId, $sectionIds, $recordIds);
        $skipAttendance = isSkip('exam_attendance');
        $rows = [];

        foreach ($students as $student) {
            $parts = [];
            $total = 0;
            $entered = false;
            foreach ($setupsBySection->get($student->section_id, collect()) as $setup) {
                $stored = $markBySetup[$student->id . '|' . $setup->id] ?? ($markByTitle[$student->id . '|' . $setup->exam_title] ?? null);
                $value = $stored ? $stored->total_marks : 0;
                $entered = true;
                $total += (float) $value;
                $parts[$setup->exam_title] = [
                    'setup_id' => $setup->id,
                    'exam_mark' => $setup->exam_mark,
                    'mark' => $value,
                ];
            }

            $attendanceType = $attendance[$student->id] ?? null;
            $rows[$student->id] = [
                'record' => $student,
                'present' => $skipAttendance || $attendanceType === 'P',
                'attendance_type' => $skipAttendance ? 'P' : $attendanceType,
                'remarks' => $remarks[$student->id] ?? '',
                'parts' => $parts,
                'total' => $entered ? $total : null,
                'entered' => $entered,
            ];
        }

        return $rows;
    }

    private function attendanceComplete(int $schoolId, int $academicId, int $examTypeId, int $classId, int $subjectId, array $sectionIds): bool
    {
        foreach ($sectionIds as $sectionId) {
            $exam = SmExam::where('school_id', $schoolId)
                ->where('academic_id', $academicId)
                ->where('exam_type_id', $examTypeId)
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('subject_id', $subjectId)
                ->first();
            if (!$exam) {
                return false;
            }
            $taken = SmExamAttendance::where('school_id', $schoolId)
                ->where('exam_id', $exam->id)
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('subject_id', $subjectId)
                ->exists();
            if (!$taken) {
                return false;
            }
        }

        return true;
    }

    private function attendanceMap(int $schoolId, int $academicId, int $examTypeId, int $classId, int $subjectId, array $sectionIds, array $recordIds): array
    {
        if ($sectionIds === [] || $recordIds === []) {
            return [];
        }

        $exams = SmExam::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_type_id', $examTypeId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereIn('section_id', $sectionIds)
            ->get(['id', 'section_id']);

        if ($exams->isEmpty()) {
            return [];
        }

        $attendances = SmExamAttendance::where('school_id', $schoolId)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereIn('section_id', $sectionIds)
            ->get(['id']);

        if ($attendances->isEmpty()) {
            return [];
        }

        return SmExamAttendanceChild::whereIn('exam_attendance_id', $attendances->pluck('id'))
            ->whereIn('student_record_id', $recordIds)
            ->pluck('attendance_type', 'student_record_id')
            ->all();
    }

    private function resolveSetup(int $setupId, StudentRecord $record, Collection $setupsById, Collection $setupsBySectionTitle)
    {
        $setup = $setupsById->get($setupId);
        if ($setup && (int) $setup->section_id === (int) $record->section_id && (int) $setup->class_id === (int) $record->class_id) {
            return $setup;
        }
        if (!$setup) {
            return null;
        }

        return optional($setupsBySectionTitle->get($record->section_id . '|' . $setup->exam_title))->first();
    }

    private function normalizeMark($rawMark, $examMark): ?float
    {
        if ($rawMark === null || $rawMark === '') {
            return 0.0;
        }
        if (!is_numeric($rawMark)) {
            return 0.0;
        }
        $mark = round((float) $rawMark, 2);
        if ($mark < 0) {
            $mark = 0.0;
        }
        if ($examMark !== null && $examMark !== '' && $mark > (float) $examMark) {
            return null;
        }

        return $mark;
    }

    private function saveResult(StudentRecord $record, int $examTypeId, int $classId, int $subjectId, int $schoolId, int $academicId, float $total, int $absent, ?string $remarks, $fullMark, Collection $grades): void
    {
        $percentage = subjectPercentageMark($total, $fullMark);
        $grade = $grades->first(function ($item) use ($percentage) {
            return $item->percent_from <= $percentage && $item->percent_upto >= $percentage;
        });

        $result = SmResultStore::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('student_record_id', $record->id)
            ->where('exam_type_id', $examTypeId)
            ->where('subject_id', $subjectId)
            ->first();

        if (!$result) {
            $result = new SmResultStore();
            $result->class_id = $classId;
            $result->section_id = $record->section_id;
            $result->subject_id = $subjectId;
            $result->exam_type_id = $examTypeId;
            $result->student_id = $record->student_id;
            $result->student_record_id = $record->id;
            $result->school_id = $schoolId;
            $result->academic_id = $academicId;
        }

        $result->section_id = $record->section_id;
        $result->is_absent = $absent;
        $result->total_marks = $total;
        $result->total_gpa_point = optional($grade)->gpa;
        $result->total_gpa_grade = optional($grade)->grade_name;
        $result->teacher_remarks = $remarks;
        $result->save();
    }

    private function removeMismatchedMarks(int $schoolId, int $academicId, int $examTypeId, int $classId, int $subjectId, array $recordIds): void
    {
        $badIds = DB::table('sm_mark_stores as m')
            ->join('sm_exam_setups as s', 's.id', '=', 'm.exam_setup_id')
            ->where('m.school_id', $schoolId)
            ->where('m.academic_id', $academicId)
            ->where('m.exam_term_id', $examTypeId)
            ->where('m.class_id', $classId)
            ->where('m.subject_id', $subjectId)
            ->whereIn('m.student_record_id', $recordIds)
            ->whereColumn('m.section_id', '<>', 's.section_id')
            ->pluck('m.id');

        if ($badIds->isNotEmpty()) {
            DB::table('sm_mark_stores')->whereIn('id', $badIds)->delete();
        }
    }

    private function recomputeStoredResult($row): void
    {
        $total = DB::table('sm_mark_stores as m')
            ->join('sm_exam_setups as s', 's.id', '=', 'm.exam_setup_id')
            ->where('m.student_record_id', $row->student_record_id)
            ->where('m.exam_term_id', $row->exam_term_id)
            ->where('m.subject_id', $row->subject_id)
            ->whereColumn('m.section_id', 's.section_id')
            ->sum('m.total_marks');

        DB::table('sm_result_stores')
            ->where('student_record_id', $row->student_record_id)
            ->where('exam_type_id', $row->exam_term_id)
            ->where('subject_id', $row->subject_id)
            ->update([
                'total_marks' => $total,
                'updated_at' => now(),
            ]);
    }
}
