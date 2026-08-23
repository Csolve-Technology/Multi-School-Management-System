<?php

namespace App\Services;

use App\Models\CityExamTopPerformer;
use App\Models\SchoolDailyMetric;
use App\Models\SchoolExamMetric;
use App\Models\SchoolPromotionMetric;
use App\SmSchool;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CityExamAggregator
{
    public function aggregateSchool(SmSchool $school, $examFilter = null): int
    {
        $sid = (int) $school->id;
        $written = 0;

        if (!Schema::hasTable('sm_exam_types') || !Schema::hasTable('school_exam_metrics')) {
            return 0;
        }

        $years = $this->academicYears($sid);
        $types = $this->examTypes($sid, $examFilter);

        foreach ($types as $type) {
            $academic = $years->get((int) $type->academic_id);
            if ($this->writeExamSnapshot($sid, $type, $academic)) {
                $written++;
            }
        }

        foreach ($years as $academic) {
            $this->writePromotionSnapshot($sid, $academic);
        }

        $this->copyLatestPassRateToDaily($sid);

        return $written;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function academicYears(int $schoolId)
    {
        if (!Schema::hasTable('sm_academic_years')) {
            return collect();
        }

        return DB::table('sm_academic_years')
            ->where('school_id', $schoolId)
            ->get()
            ->keyBy('id');
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    private function examTypes(int $schoolId, $examFilter)
    {
        $q = DB::table('sm_exam_types')->where('school_id', $schoolId);
        if ($examFilter !== null && $examFilter !== '') {
            if (is_numeric($examFilter)) {
                $q->where('id', (int) $examFilter);
            } else {
                $q->where('title', $examFilter);
            }
        }

        return $q->orderBy('id')->get();
    }

    private function writeExamSnapshot(int $schoolId, $type, $academic): bool
    {
        $examTypeId = (int) $type->id;
        $academicId = (int) $type->academic_id;

        $students = $this->studentExamRows($schoolId, $academicId, $examTypeId);
        if ($students->isEmpty()) {
            $students = $this->studentRowsFromMerit($schoolId, $academicId, $examTypeId);
        }
        if ($students->isEmpty()) {
            return false;
        }

        $thresholds = $this->gradeThresholds($schoolId, $academicId);
        $examined = $students->count();
        $passed = $students->filter(function ($row) use ($thresholds) {
            return $row->gpa >= $thresholds['pass'];
        })->count();
        $distinction = $students->filter(function ($row) use ($thresholds) {
            return $row->gpa >= $thresholds['distinction'];
        })->count();

        $classIds = $students->pluck('class_id')->filter()->unique()->values()->all();
        $inClasses = $this->activeStudentsInClasses($schoolId, $academicId, $classIds);

        $avgGpa = round((float) $students->avg('gpa'), 2);
        $percentRows = $students->filter(function ($row) {
            return $row->marks_percent !== null;
        });
        $avgPercent = $percentRows->isEmpty() ? null : round((float) $percentRows->avg('marks_percent'), 2);

        SchoolExamMetric::updateOrCreate(
            [
                'school_id' => $schoolId,
                'academic_id' => $academicId,
                'exam_type_id' => $examTypeId,
            ],
            [
                'academic_year' => $academic->year ?? null,
                'academic_title' => $academic->title ?? null,
                'exam_type_title' => $type->title,
                'students_examined' => $examined,
                'students_in_classes' => $inClasses,
                'avg_gpa' => $avgGpa,
                'avg_marks_percent' => $avgPercent,
                'exams_pass_rate' => $examined ? round(($passed / $examined) * 100, 2) : null,
                'exams_fail_rate' => $examined ? round((($examined - $passed) / $examined) * 100, 2) : null,
                'distinction_rate' => $examined ? round(($distinction / $examined) * 100, 2) : null,
                'result_completeness' => $inClasses ? round(($examined / $inClasses) * 100, 2) : null,
            ]
        );

        $this->writeTopPerformers($schoolId, $academicId, $examTypeId, $students);

        return true;
    }

    /**
     * One row per student: gpa, obtained marks, percent, class/section.
     *
     * @return \Illuminate\Support\Collection
     */
    private function studentExamRows(int $schoolId, int $academicId, int $examTypeId)
    {
        if (!Schema::hasTable('sm_result_stores')) {
            return collect();
        }

        $raw = DB::table('sm_result_stores')
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_type_id', $examTypeId)
            ->where(function ($inner) {
                $inner->where('active_status', 1)->orWhereNull('active_status');
            })
            ->select('student_id', 'class_id', 'section_id', 'subject_id', 'total_marks', 'total_gpa_point')
            ->get();

        if ($raw->isEmpty()) {
            return collect();
        }

        $examMarks = collect();
        if (Schema::hasTable('sm_exams')) {
            $examMarks = DB::table('sm_exams')
                ->where('school_id', $schoolId)
                ->where('academic_id', $academicId)
                ->where('exam_type_id', $examTypeId)
                ->select('class_id', 'section_id', 'subject_id', 'exam_mark')
                ->get()
                ->groupBy(function ($row) {
                    return $row->class_id . '-' . $row->section_id . '-' . $row->subject_id;
                })
                ->map(function ($group) {
                    return (float) ($group->first()->exam_mark ?: 100);
                });
        }

        return $raw->groupBy('student_id')->map(function ($subjects) use ($examMarks) {
            $first = $subjects->first();
            $obtained = (float) $subjects->sum('total_marks');
            $full = 0.0;
            foreach ($subjects as $subject) {
                $key = $subject->class_id . '-' . $subject->section_id . '-' . $subject->subject_id;
                $full += $examMarks->get($key, 100);
            }

            return (object) [
                'student_id' => (int) $first->student_id,
                'class_id' => $first->class_id,
                'section_id' => $first->section_id,
                'gpa' => round((float) $subjects->avg('total_gpa_point'), 2),
                'obtained' => $obtained,
                'marks_percent' => $full > 0 ? round(($obtained / $full) * 100, 2) : null,
                'source' => 'result_store',
            ];
        })->values();
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    private function studentRowsFromMerit(int $schoolId, int $academicId, int $examTypeId)
    {
        if (Schema::hasTable('exam_merit_positions')) {
            $rows = DB::table('exam_merit_positions')
                ->where('school_id', $schoolId)
                ->where('academic_id', $academicId)
                ->where('exam_term_id', $examTypeId)
                ->get();
            if ($rows->isNotEmpty()) {
                return $rows->map(function ($row) {
                    return (object) [
                        'student_id' => $row->record_id,
                        'class_id' => $row->class_id,
                        'section_id' => $row->section_id,
                        'gpa' => round((float) $row->gpa, 2),
                        'obtained' => (float) $row->total_mark,
                        'marks_percent' => null,
                        'position' => (int) $row->position,
                        'admission_no' => $row->admission_no,
                        'source' => 'merit',
                    ];
                });
            }
        }

        if (!Schema::hasTable('sm_temporary_meritlists')) {
            return collect();
        }

        $examIds = [$examTypeId];
        if (Schema::hasTable('sm_exams')) {
            $examIds = array_merge(
                $examIds,
                DB::table('sm_exams')->where('school_id', $schoolId)
                    ->where('exam_type_id', $examTypeId)
                    ->pluck('id')->all()
            );
        }

        return DB::table('sm_temporary_meritlists')
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->whereIn('exam_id', array_unique($examIds))
            ->get()
            ->map(function ($row) {
                return (object) [
                    'student_id' => (int) $row->student_id,
                    'class_id' => $row->class_id,
                    'section_id' => $row->section_id,
                    'gpa' => round((float) $row->gpa_point, 2),
                    'obtained' => (float) $row->total_marks,
                    'marks_percent' => $row->average_mark !== null ? round((float) $row->average_mark, 2) : null,
                    'position' => (int) $row->merit_order,
                    'student_name' => $row->student_name,
                    'admission_no' => $row->admission_no,
                    'source' => 'temp_merit',
                ];
            });
    }

    /**
     * @return array{pass:float,distinction:float}
     */
    private function gradeThresholds(int $schoolId, int $academicId): array
    {
        $defaults = ['pass' => 1.0, 'distinction' => 5.0];
        if (!Schema::hasTable('sm_marks_grades')) {
            return $defaults;
        }

        $grades = DB::table('sm_marks_grades')
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($academicId) {
                $q->where('academic_id', $academicId)->orWhereNull('academic_id');
            })
            ->where('active_status', 1)
            ->get();

        if ($grades->isEmpty()) {
            return $defaults;
        }

        $pass = $grades->filter(function ($g) {
            return strtoupper((string) $g->grade_name) !== 'F';
        })->min('gpa');

        $distinction = $grades->filter(function ($g) {
            return in_array(strtoupper((string) $g->grade_name), ['A+', 'A'], true);
        })->max('gpa');

        return [
            'pass' => $pass !== null ? (float) $pass : $defaults['pass'],
            'distinction' => $distinction !== null ? (float) $distinction : $defaults['distinction'],
        ];
    }

    /**
     * @param int[] $classIds
     */
    private function activeStudentsInClasses(int $schoolId, int $academicId, array $classIds): int
    {
        if (!$classIds || !Schema::hasTable('student_records')) {
            return 0;
        }

        return (int) DB::table('student_records')
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->whereIn('class_id', $classIds)
            ->where('active_status', 1)
            ->distinct()
            ->count('student_id');
    }

    private function writeTopPerformers(int $schoolId, int $academicId, int $examTypeId, $students): void
    {
        CityExamTopPerformer::where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('exam_type_id', $examTypeId)
            ->delete();

        $classNames = $this->classNames($schoolId);
        $sectionNames = $this->sectionNames($schoolId);
        $studentMeta = $this->studentMeta($students->pluck('student_id')->filter()->unique()->all());

        $inserts = [];
        foreach ($students->groupBy('class_id') as $classId => $classRows) {
            $ranked = $classRows->sort(function ($a, $b) {
                $posA = isset($a->position) ? (int) $a->position : 0;
                $posB = isset($b->position) ? (int) $b->position : 0;
                if ($posA > 0 && $posB > 0 && $posA !== $posB) {
                    return $posA <=> $posB;
                }
                if ($b->gpa != $a->gpa) {
                    return $b->gpa <=> $a->gpa;
                }
                return $b->obtained <=> $a->obtained;
            })->values()->take(5);

            $place = 1;
            foreach ($ranked as $row) {
                $sid = (int) $row->student_id;
                $meta = $studentMeta->get($sid);
                $inserts[] = [
                    'school_id' => $schoolId,
                    'academic_id' => $academicId,
                    'exam_type_id' => $examTypeId,
                    'class_id' => $classId ?: null,
                    'section_id' => $row->section_id ?: null,
                    'class_name' => $classNames->get((int) $classId),
                    'section_name' => $sectionNames->get((int) $row->section_id),
                    'student_id' => $sid ?: null,
                    'student_name' => $row->student_name ?? optional($meta)->full_name,
                    'admission_no' => $row->admission_no ?? optional($meta)->admission_no,
                    'position' => $place,
                    'gpa' => $row->gpa,
                    'total_mark' => $row->obtained,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $place++;
            }
        }

        if ($inserts) {
            CityExamTopPerformer::insert($inserts);
        }
    }

    private function classNames(int $schoolId)
    {
        if (!Schema::hasTable('sm_classes')) {
            return collect();
        }
        return DB::table('sm_classes')->where('school_id', $schoolId)->pluck('class_name', 'id');
    }

    private function sectionNames(int $schoolId)
    {
        if (!Schema::hasTable('sm_sections')) {
            return collect();
        }
        return DB::table('sm_sections')->where('school_id', $schoolId)->pluck('section_name', 'id');
    }

    /**
     * @param int[] $studentIds
     */
    private function studentMeta(array $studentIds)
    {
        if (!$studentIds || !Schema::hasTable('sm_students')) {
            return collect();
        }

        return DB::table('sm_students')
            ->whereIn('id', $studentIds)
            ->select('id', 'full_name', 'admission_no')
            ->get()
            ->keyBy('id');
    }

    private function writePromotionSnapshot(int $schoolId, $academic): void
    {
        if (!Schema::hasTable('sm_student_promotions') || !Schema::hasTable('school_promotion_metrics')) {
            return;
        }

        $academicId = (int) $academic->id;
        $rows = DB::table('sm_student_promotions')
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($academicId) {
                $q->where('previous_session_id', $academicId)
                    ->orWhere(function ($inner) use ($academicId) {
                        $inner->whereNull('previous_session_id')->where('academic_id', $academicId);
                    });
            })
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $classNames = $this->classNames($schoolId);
        $promoted = 0;
        $failed = 0;
        $byClass = [];

        foreach ($rows as $row) {
            $isFail = strtoupper((string) $row->result_status) === 'F'
                || (int) $row->current_class_id === (int) $row->previous_class_id;
            $isPass = strtoupper((string) $row->result_status) === 'P'
                || (!$isFail && (int) $row->current_class_id !== (int) $row->previous_class_id);

            if ($isFail) {
                $failed++;
                $bucket = 'failed';
            } elseif ($isPass) {
                $promoted++;
                $bucket = 'promoted';
            } else {
                continue;
            }

            $cid = (int) $row->previous_class_id;
            if (!isset($byClass[$cid])) {
                $byClass[$cid] = [
                    'class_id' => $cid,
                    'class_name' => $classNames->get($cid, 'Class '.$cid),
                    'promoted' => 0,
                    'failed' => 0,
                ];
            }
            $byClass[$cid][$bucket]++;
        }

        $denom = $promoted + $failed;
        foreach ($byClass as &$item) {
            $d = $item['promoted'] + $item['failed'];
            $item['rate'] = $d ? round(($item['promoted'] / $d) * 100, 1) : null;
        }

        SchoolPromotionMetric::updateOrCreate(
            ['school_id' => $schoolId, 'academic_id' => $academicId],
            [
                'academic_year' => $academic->year ?? null,
                'academic_title' => $academic->title ?? null,
                'promoted_count' => $promoted,
                'failed_count' => $failed,
                'promotion_rate' => $denom ? round(($promoted / $denom) * 100, 2) : null,
                'by_class' => array_values($byClass),
            ]
        );
    }

    private function copyLatestPassRateToDaily(int $schoolId): void
    {
        $currentAcademicId = $this->currentAcademicId($schoolId);
        $q = SchoolExamMetric::where('school_id', $schoolId);
        if ($currentAcademicId) {
            $q->where('academic_id', $currentAcademicId);
        }
        $latest = $q->orderByDesc('exam_type_id')->first();
        if (!$latest) {
            return;
        }

        SchoolDailyMetric::where('school_id', $schoolId)
            ->where('metric_date', Carbon::today()->toDateString())
            ->update(['exams_pass_rate' => $latest->exams_pass_rate]);
    }

    private function currentAcademicId(int $schoolId): ?int
    {
        if (!Schema::hasTable('sm_general_settings')) {
            return null;
        }
        $id = DB::table('sm_general_settings')->where('school_id', $schoolId)->value('session_id');
        return $id ? (int) $id : null;
    }
}
