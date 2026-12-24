<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\SmAssignSubject;
use App\SmExam;
use App\SmExamSetup;
use App\SmMarkStore;
use App\SmResultStore;
use App\SmStudent;
use Illuminate\Support\Collection;

/**
 * Builds tabulation rows from exact marks-register saves (sm_mark_stores).
 * Subject totals are the sum of saved part marks (CW/HW/ASS/TEST/MID/FIN…),
 * not recalculated percentages. GPA/grade come from sm_result_stores when present.
 */
class TabulationSheetBuilder
{
    /**
     * Preferred display order for common continuous-assessment titles.
     *
     * @var string[]
     */
    private array $partTitleOrder = ['CW', 'HW', 'ASS', 'TEST', 'MID', 'FIN', 'FINAL'];

    /**
     * @return array{
     *   subjects: Collection,
     *   students: Collection,
     *   rows: array<int, array>,
     *   subject_ids: int[],
     *   setups_by_subject: Collection
     * }
     */
    public function build(int $schoolId, int $academicId, int $examTermId, int $classId, int $sectionId, ?int $studentId = null): array
    {
        // Use withoutGlobalScopes + explicit school/academic filters so marks-register
        // rows are not dropped by session AcademicSchoolScope mismatches.
        $examSubjectIds = SmExam::withoutGlobalScopes()
            ->where('exam_type_id', $examTermId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->pluck('subject_id')
            ->unique()
            ->filter()
            ->values()
            ->all();

        $subjects = SmAssignSubject::withoutGlobalScopes()
            ->with(['subject' => function ($q) {
                $q->withoutGlobalScopes();
            }])
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->when($examSubjectIds, fn ($q) => $q->whereIn('subject_id', $examSubjectIds))
            ->get()
            ->unique('subject_id')
            ->values()
            ->sortBy(function ($row) {
                return mb_strtolower((string) optional($row->subject)->subject_name);
            }, SORT_NATURAL)
            ->values();

        $subjectIds = $subjects->pluck('subject_id')->map(fn ($id) => (int) $id)->all();

        $records = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('active_status', 1)
            ->where('is_promote', 0)
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->with(['studentDetail' => function ($q) {
                $q->withoutGlobalScopes()
                    ->select('id', 'full_name', 'first_name', 'middle_name', 'last_name', 'admission_no', 'roll_no', 'active_status', 'session_id');
            }])
            ->get()
            ->filter(fn ($r) => $r->studentDetail && (int) $r->studentDetail->active_status === 1)
            ->sort(function ($a, $b) {
                // Same alphabetical order used by StudentRollNumberService
                $nameA = mb_strtolower(trim((string) ($a->studentDetail->full_name
                    ?: ($a->studentDetail->first_name . ' ' . $a->studentDetail->last_name))));
                $nameB = mb_strtolower(trim((string) ($b->studentDetail->full_name
                    ?: ($b->studentDetail->first_name . ' ' . $b->studentDetail->last_name))));
                $byName = strnatcasecmp($nameA, $nameB);
                if ($byName !== 0) {
                    return $byName;
                }
                $rollA = (int) preg_replace('/\D+/', '', (string) ($a->roll_no ?? '')) ?: PHP_INT_MAX;
                $rollB = (int) preg_replace('/\D+/', '', (string) ($b->roll_no ?? '')) ?: PHP_INT_MAX;

                return $rollA <=> $rollB;
            })
            ->values();

        $studentIds = $records->pluck('student_id')->unique()->values()->all();

        $setupsBySubject = SmExamSetup::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_term_id', $examTermId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->when($subjectIds, fn ($q) => $q->whereIn('subject_id', $subjectIds))
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($s) => (int) $s->subject_id)
            ->map(function (Collection $group) {
                return $group->sort(function ($a, $b) {
                    $oa = $this->partSortIndex((string) $a->exam_title);
                    $ob = $this->partSortIndex((string) $b->exam_title);
                    if ($oa !== $ob) {
                        return $oa <=> $ob;
                    }

                    return ((int) $a->id) <=> ((int) $b->id);
                })->values();
            });

        $markStores = SmMarkStore::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_term_id', $examTermId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->when($subjectIds, fn ($q) => $q->whereIn('subject_id', $subjectIds))
            ->when($studentIds, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->get();

        // Prefer latest row per student+subject+setup (exact register cell)
        $marksByStudentSubjectSetup = [];
        foreach ($markStores->sortBy('id') as $mark) {
            $marksByStudentSubjectSetup[(int) $mark->student_id][(int) $mark->subject_id][(int) $mark->exam_setup_id] = $mark;
        }

        $resultStores = SmResultStore::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_type_id', $examTermId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->when($subjectIds, fn ($q) => $q->whereIn('subject_id', $subjectIds))
            ->when($studentIds, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->get();

        $resultsByStudentSubject = [];
        foreach ($resultStores as $result) {
            $resultsByStudentSubject[(int) $result->student_id][(int) $result->subject_id] = $result;
        }

        $rows = [];
        foreach ($records as $record) {
            $student = $record->studentDetail;
            $sid = (int) $record->student_id;
            $subjectCells = [];
            $grandTotal = 0.0;
            $markedSubjectCount = 0;
            $gpaSum = 0.0;
            $gpaCount = 0;
            $hasFail = false;
            $hasAnyMark = false;

            foreach ($subjects as $assign) {
                $subId = (int) $assign->subject_id;
                $setups = $setupsBySubject->get($subId, collect());
                $parts = [];
                $sumParts = 0.0;
                $anyPart = false;
                $absent = false;

                foreach ($setups as $setup) {
                    $stored = $marksByStudentSubjectSetup[$sid][$subId][(int) $setup->id] ?? null;
                    $marks = null;
                    $partAbsent = false;
                    if ($stored) {
                        $anyPart = true;
                        $partAbsent = (int) $stored->is_absent === 1;
                        $marks = $partAbsent ? null : (float) $stored->total_marks;
                        if ($partAbsent) {
                            $absent = true;
                        } else {
                            $sumParts += (float) $stored->total_marks;
                        }
                    }
                    $parts[] = [
                        'setup_id' => (int) $setup->id,
                        'title' => (string) $setup->exam_title,
                        'full_mark' => (float) $setup->exam_mark,
                        'marks' => $marks,
                        'is_absent' => $partAbsent,
                        'has_entry' => (bool) $stored,
                    ];
                }

                $result = $resultsByStudentSubject[$sid][$subId] ?? null;
                if ($result && (int) $result->is_absent === 1) {
                    $absent = true;
                }

                // Exact subject total = sum of saved part marks (marks register)
                $subjectTotal = null;
                if ($absent && $anyPart) {
                    $subjectTotal = null;
                } elseif ($anyPart) {
                    $subjectTotal = $sumParts;
                    $hasAnyMark = true;
                    $grandTotal += $sumParts;
                    $markedSubjectCount++;
                } elseif ($result && (int) $result->is_absent !== 1) {
                    // Legacy rows with result but no part rows
                    $subjectTotal = (float) $result->total_marks;
                    $hasAnyMark = true;
                    $grandTotal += $subjectTotal;
                    $markedSubjectCount++;
                }

                $gpa = $result ? (float) ($result->total_gpa_point ?? 0) : null;
                $grade = $result ? (string) ($result->total_gpa_grade ?? '') : null;
                if ($result && !$absent) {
                    $gpaSum += (float) ($result->total_gpa_point ?? 0);
                    $gpaCount++;
                    if ((float) ($result->total_gpa_point ?? 0) < 1) {
                        $hasFail = true;
                    }
                }

                $subjectCells[$subId] = [
                    'total' => $subjectTotal,
                    'gpa' => $gpa,
                    'grade' => $grade,
                    'is_absent' => $absent,
                    'parts' => $parts,
                    'has_result' => (bool) $result,
                    'has_marks' => $anyPart || $subjectTotal !== null,
                ];
            }

            $avgGpa = $gpaCount > 0 ? round($gpaSum / $gpaCount, 2) : null;
            $average = $markedSubjectCount > 0 ? round($grandTotal / $markedSubjectCount, 2) : null;

            $rows[] = [
                'student_id' => $sid,
                'record_id' => (int) $record->id,
                'name' => trim((string) ($student->full_name ?: ($student->first_name . ' ' . $student->last_name))),
                'admission_no' => $student->admission_no,
                'roll_no' => $record->roll_no,
                'subjects' => $subjectCells,
                'total_marks' => $hasAnyMark ? $grandTotal : null,
                'average' => $average,
                'gpa' => $avgGpa,
                'failed' => $hasFail,
                'has_marks' => $hasAnyMark,
            ];
        }

        $ranked = collect($rows)
            ->filter(fn ($r) => $r['has_marks'] && !$r['failed'] && $r['total_marks'] !== null)
            ->sortByDesc('total_marks')
            ->values();

        $positionMap = [];
        $pos = 1;
        foreach ($ranked as $rankedRow) {
            $positionMap[$rankedRow['student_id']] = $pos++;
        }

        foreach ($rows as &$row) {
            $row['position'] = $positionMap[$row['student_id']] ?? null;
        }
        unset($row);

        $students = SmStudent::whereIn('id', $studentIds)->get()->keyBy('id');

        return [
            'subjects' => $subjects,
            'subject_ids' => $subjectIds,
            'students' => $students,
            'rows' => $rows,
            'setups_by_subject' => $setupsBySubject,
        ];
    }

    private function partSortIndex(string $title): int
    {
        $key = strtoupper(trim($title));
        $idx = array_search($key, $this->partTitleOrder, true);

        return $idx === false ? 1000 : $idx;
    }
}
