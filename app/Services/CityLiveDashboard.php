<?php

namespace App\Services;

use App\Models\CityExamTopPerformer;
use App\Models\SchoolDailyMetric;
use App\Models\SchoolExamMetric;
use App\Models\SchoolPromotionMetric;
use App\SmSchool;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * City dashboard figures read from live school records (students, staff,
 * attendance, fees, exams) so filters always match the current data.
 */
class CityLiveDashboard
{
    /** @var array<string, int[]> */
    private $genderIds = [];

    /**
     * @param int[] $schoolIds
     * @param array{date?:string,academic_year?:string,exam_term?:string,school_id?:int,level?:string,class_name?:string,gender?:string} $filters
     */
    public function build(array $schoolIds, array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $schoolIds = array_values(array_unique(array_filter(array_map('intval', $schoolIds))));

        $allSchools = $this->loadSchools($schoolIds);
        $options = $this->options($allSchools);

        $schools = $this->applySchoolFilters($allSchools, $filters);
        $scopedIds = $schools->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        $academicBySchool = $this->academicIdsForFilter($scopedIds, $filters['academic_year']);
        $classIds = $this->classIds($scopedIds, $filters['class_name']);
        $genderFilterIds = $filters['gender'] !== '' ? $this->genderSetupIds($filters['gender']) : [];

        $metrics = $this->operationalMetrics(
            $schools,
            $academicBySchool,
            $classIds,
            $genderFilterIds,
            $filters
        );

        $feesMtdBySchool = [];
        foreach ($metrics as $metric) {
            $feesMtdBySchool[$metric->school_id] = (float) $metric->fees_mtd;
        }

        $exams = $this->examBundle($schools, $academicBySchool, $filters['exam_term'], $classIds);
        $promos = $this->promotionBySchool($schools, $academicBySchool, $filters['academic_year']);
        $trend = $this->trend($scopedIds, $academicBySchool, $classIds, $genderFilterIds, $filters['date']);

        return [
            'filters' => $filters,
            'schools' => $schools,
            'metrics' => $metrics,
            'feesMtdBySchool' => $feesMtdBySchool,
            'examBySchool' => $exams['selected'],
            'promoBySchool' => $promos,
            'trend' => $trend,
            'cityTop5' => $exams['top'],
            'topByClass' => $exams['topByClass'],
            'examHistory' => $exams['history'],
            'schoolOptions' => $options['schools'],
            'levelOptions' => $options['levels'],
            'academicYearOptions' => $options['years'],
            'classOptions' => $this->classNames($scopedIds),
            'examTermOptions' => $options['terms'],
            'usingLatestFallback' => false,
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $date = $filters['date'] ?? Carbon::today()->toDateString();
        try {
            $date = Carbon::parse($date)->toDateString();
        } catch (\Exception $e) {
            $date = Carbon::today()->toDateString();
        }

        $level = strtolower(trim((string) ($filters['level'] ?? '')));
        if (!in_array($level, ['secondary', 'primary', 'preprimary', 'other'], true)) {
            $level = '';
        }

        $gender = strtolower(trim((string) ($filters['gender'] ?? '')));
        if (!in_array($gender, ['male', 'female'], true)) {
            $gender = '';
        }

        return [
            'date' => $date,
            'academic_year' => trim((string) ($filters['academic_year'] ?? '')),
            'exam_term' => trim((string) ($filters['exam_term'] ?? '')),
            'school_id' => (int) ($filters['school_id'] ?? 0),
            'level' => $level,
            'class_name' => trim((string) ($filters['class_name'] ?? '')),
            'gender' => $gender,
        ];
    }

    /**
     * @param int[] $schoolIds
     */
    private function loadSchools(array $schoolIds): Collection
    {
        if (!$schoolIds) {
            return collect();
        }

        return SmSchool::with('organization')
            ->whereIn('id', $schoolIds)
            ->where('active_status', 1)
            ->orderBy('school_name')
            ->get();
    }

    private function options(Collection $schools): array
    {
        $levels = [
            'secondary' => 'Secondary',
            'primary' => 'Primary',
            'preprimary' => 'Pre-primary',
            'other' => 'Other',
        ];
        $present = $schools->map(function (SmSchool $school) {
            return $this->schoolLevel($school->school_name);
        })->unique()->all();

        $levelOptions = [];
        foreach ($levels as $key => $label) {
            if (in_array($key, $present, true)) {
                $levelOptions[$key] = $label;
            }
        }

        $ids = $schools->pluck('id')->all();
        $years = collect();
        if ($ids && Schema::hasTable('sm_academic_years')) {
            $years = DB::table('sm_academic_years')
                ->whereIn('school_id', $ids)
                ->pluck('year');
        }

        $terms = collect();
        if ($ids && Schema::hasTable('sm_exam_types')) {
            $terms = DB::table('sm_exam_types')
                ->whereIn('school_id', $ids)
                ->where('active_status', 1)
                ->pluck('title');
        }

        return [
            'schools' => $schools,
            'levels' => $levelOptions,
            'years' => $years->filter()->unique()->sortDesc()->values(),
            'terms' => $terms->filter()->unique()->sort()->values(),
        ];
    }

    private function applySchoolFilters(Collection $schools, array $filters): Collection
    {
        return $schools->filter(function (SmSchool $school) use ($filters) {
            if ($filters['school_id'] && (int) $school->id !== $filters['school_id']) {
                return false;
            }
            if ($filters['level'] !== '' && $this->schoolLevel($school->school_name) !== $filters['level']) {
                return false;
            }
            return true;
        })->values();
    }

    public function schoolLevel(?string $name): string
    {
        $n = strtolower((string) $name);
        if (str_contains($n, 'preprimary') || str_contains($n, 'pre-primary') || str_contains($n, 'pre primary')) {
            return 'preprimary';
        }
        if (str_contains($n, 'secondary')) {
            return 'secondary';
        }
        if (str_contains($n, 'primary')) {
            return 'primary';
        }
        return 'other';
    }

    /**
     * @param int[] $schoolIds
     * @return array<int, int>
     */
    private function academicIdsForFilter(array $schoolIds, string $year): array
    {
        $map = [];
        foreach ($schoolIds as $id) {
            $map[$id] = 0;
        }
        if (!$schoolIds) {
            return $map;
        }

        if ($year !== '' && Schema::hasTable('sm_academic_years')) {
            $rows = DB::table('sm_academic_years')
                ->whereIn('school_id', $schoolIds)
                ->where('year', $year)
                ->orderByDesc('id')
                ->get(['school_id', 'id']);
            foreach ($rows as $row) {
                $sid = (int) $row->school_id;
                if (empty($map[$sid])) {
                    $map[$sid] = (int) $row->id;
                }
            }
            return $map;
        }

        if (Schema::hasTable('sm_general_settings')) {
            $sessions = DB::table('sm_general_settings')
                ->whereIn('school_id', $schoolIds)
                ->pluck('session_id', 'school_id');
            foreach ($sessions as $sid => $academicId) {
                $map[(int) $sid] = (int) $academicId;
            }
        }

        if (Schema::hasTable('sm_academic_years')) {
            $latest = DB::table('sm_academic_years')
                ->whereIn('school_id', $schoolIds)
                ->where('active_status', 1)
                ->orderByDesc('id')
                ->get(['school_id', 'id']);
            foreach ($latest as $row) {
                $sid = (int) $row->school_id;
                if (empty($map[$sid])) {
                    $map[$sid] = (int) $row->id;
                }
            }
        }

        return $map;
    }

    /**
     * @param int[] $schoolIds
     * @return int[]
     */
    private function classIds(array $schoolIds, string $className): array
    {
        if ($className === '' || !$schoolIds || !Schema::hasTable('sm_classes')) {
            return [];
        }

        $ids = DB::table('sm_classes')
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->where('class_name', $className)
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        return $ids ?: [0];
    }

    /**
     * @param int[] $schoolIds
     */
    private function classNames(array $schoolIds): Collection
    {
        if (!$schoolIds || !Schema::hasTable('sm_classes')) {
            return collect();
        }

        return DB::table('sm_classes')
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->orderBy('class_name')
            ->pluck('class_name')
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     */
    private function operationalMetrics(Collection $schools, array $academicBySchool, array $classIds, array $genderFilterIds, array $filters): Collection
    {
        $ids = array_keys($academicBySchool);
        $students = $this->studentAggregates($academicBySchool, $classIds, $genderFilterIds);
        $parents = $this->parentAggregates($academicBySchool, $classIds, $genderFilterIds);
        $teachers = $this->teacherAggregates($ids, $academicBySchool, $classIds, $filters['class_name'] !== '');
        $staff = $this->otherStaffAggregates($ids);
        $classes = $this->countBySchool('sm_classes', $ids, $classIds, $filters['class_name']);
        $sections = $this->sectionAggregates($academicBySchool, $classIds, $genderFilterIds, $filters['class_name'] !== '');
        $attendanceDay = $this->attendanceAggregates($academicBySchool, $classIds, $genderFilterIds, $filters['date'], $filters['date']);
        $from7 = Carbon::parse($filters['date'])->subDays(6)->toDateString();
        $attendance7 = $this->attendanceAggregates($academicBySchool, $classIds, $genderFilterIds, $from7, $filters['date']);
        $fees = $this->feeAggregates($academicBySchool, $classIds, $genderFilterIds, $filters['date']);

        return $schools->map(function (SmSchool $school) use ($students, $parents, $teachers, $staff, $classes, $sections, $attendanceDay, $attendance7, $fees, $filters) {
            $sid = (int) $school->id;
            $student = $students[$sid] ?? ['total' => 0, 'active' => 0, 'male' => 0, 'female' => 0];
            $fee = $fees[$sid] ?? ['day' => 0, 'mtd' => 0, 'due' => 0];
            $day = $attendanceDay[$sid] ?? ['present' => 0, 'total' => 0];
            $week = $attendance7[$sid] ?? ['present' => 0, 'total' => 0];

            $metric = new SchoolDailyMetric([
                'school_id' => $sid,
                'students_total' => $student['total'],
                'students_active' => $student['active'],
                'students_male' => $student['male'],
                'students_female' => $student['female'],
                'parents_total' => $parents[$sid] ?? 0,
                'teachers_total' => $teachers[$sid] ?? 0,
                'staff_total' => $staff[$sid] ?? 0,
                'attendance_present' => $day['present'],
                'attendance_total' => $day['total'],
                'attendance_7d_present' => $week['present'],
                'attendance_7d_total' => $week['total'],
                'fees_collected' => $fee['day'],
                'fees_due' => $fee['due'],
                'classes_total' => $classes[$sid] ?? 0,
                'sections_total' => $sections[$sid] ?? 0,
            ]);
            $metric->metric_date = $filters['date'];
            $metric->fees_mtd = $fee['mtd'];
            $metric->setRelation('school', $school);

            return $metric;
        })->values();
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array<int, array{total:int,active:int,male:int,female:int}>
     */
    private function studentAggregates(array $academicBySchool, array $classIds, array $genderFilterIds): array
    {
        if (!Schema::hasTable('sm_students') || !$this->hasAcademicPairs($academicBySchool)) {
            return [];
        }

        $male = $this->genderSetupIds('Male');
        $female = $this->genderSetupIds('Female');
        $maleList = $male ? implode(',', $male) : '0';
        $femaleList = $female ? implode(',', $female) : '0';

        $q = DB::table('sm_students');
        $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, '');

        $rows = $q->groupBy('school_id')
            ->selectRaw("school_id,
                COUNT(*) as total,
                SUM(active_status = 1) as active,
                SUM(active_status = 1 AND gender_id IN ({$maleList})) as male,
                SUM(active_status = 1 AND gender_id IN ({$femaleList})) as female")
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->school_id] = [
                'total' => (int) $row->total,
                'active' => (int) $row->active,
                'male' => (int) $row->male,
                'female' => (int) $row->female,
            ];
        }
        return $out;
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array<int, int>
     */
    private function parentAggregates(array $academicBySchool, array $classIds, array $genderFilterIds): array
    {
        if (!Schema::hasTable('sm_students') || !$this->hasAcademicPairs($academicBySchool)) {
            return [];
        }

        $q = DB::table('sm_students')->where('active_status', 1)->where('parent_id', '>', 0);
        $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, '');

        return $q->groupBy('school_id')
            ->selectRaw('school_id, COUNT(DISTINCT parent_id) as parents')
            ->pluck('parents', 'school_id')
            ->map(function ($n) {
                return (int) $n;
            })
            ->all();
    }

    /**
     * @param int[] $schoolIds
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @return array<int, int>
     */
    private function teacherAggregates(array $schoolIds, array $academicBySchool, array $classIds, bool $classFiltered): array
    {
        if (!$schoolIds || !Schema::hasTable('sm_staffs')) {
            return [];
        }

        if ($classFiltered && $classIds && Schema::hasTable('sm_assign_class_teachers') && Schema::hasTable('sm_class_teachers')) {
            $q = DB::table('sm_class_teachers as ct')
                ->join('sm_assign_class_teachers as a', 'a.id', '=', 'ct.assign_class_teacher_id')
                ->whereIn('a.school_id', $schoolIds)
                ->where('a.active_status', 1)
                ->where('ct.active_status', 1)
                ->whereIn('a.class_id', $classIds);

            $q->where(function ($w) use ($academicBySchool) {
                foreach ($academicBySchool as $sid => $aid) {
                    if (!$aid) {
                        continue;
                    }
                    $w->orWhere(function ($inner) use ($sid, $aid) {
                        $inner->where('a.school_id', $sid)->where('a.academic_id', $aid);
                    });
                }
            });

            return $q->groupBy('a.school_id')
                ->selectRaw('a.school_id as school_id, COUNT(DISTINCT ct.teacher_id) as total')
                ->pluck('total', 'school_id')
                ->map(function ($n) {
                    return (int) $n;
                })
                ->all();
        }

        return DB::table('sm_staffs')
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->where('role_id', 4)
            ->groupBy('school_id')
            ->selectRaw('school_id, COUNT(*) as total')
            ->pluck('total', 'school_id')
            ->map(function ($n) {
                return (int) $n;
            })
            ->all();
    }

    /**
     * @param int[] $schoolIds
     * @return array<int, int>
     */
    private function otherStaffAggregates(array $schoolIds): array
    {
        if (!$schoolIds || !Schema::hasTable('sm_staffs')) {
            return [];
        }

        return DB::table('sm_staffs')
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->whereNotIn('role_id', [1, 4])
            ->groupBy('school_id')
            ->selectRaw('school_id, COUNT(*) as total')
            ->pluck('total', 'school_id')
            ->map(function ($n) {
                return (int) $n;
            })
            ->all();
    }

    /**
     * @param int[] $schoolIds
     * @param int[] $classIds
     * @return array<int, int>
     */
    private function countBySchool(string $table, array $schoolIds, array $classIds, string $className): array
    {
        if (!$schoolIds || !Schema::hasTable($table)) {
            return [];
        }

        $q = DB::table($table)->whereIn('school_id', $schoolIds)->where('active_status', 1);
        if ($className !== '' && $table === 'sm_classes') {
            if (!$classIds) {
                return [];
            }
            $q->whereIn('id', $classIds);
        }

        return $q->groupBy('school_id')
            ->selectRaw('school_id, COUNT(*) as total')
            ->pluck('total', 'school_id')
            ->map(function ($n) {
                return (int) $n;
            })
            ->all();
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array<int, int>
     */
    private function sectionAggregates(array $academicBySchool, array $classIds, array $genderFilterIds, bool $classFiltered): array
    {
        if (($classFiltered || $genderFilterIds) && Schema::hasTable('student_records')) {
            if (!$this->hasAcademicPairs($academicBySchool)) {
                return [];
            }
            $q = DB::table('student_records as sr')
                ->join('sm_students as s', 's.id', '=', 'sr.student_id')
                ->where('sr.active_status', 1)
                ->where('s.active_status', 1)
                ->whereNotNull('sr.section_id');
            $this->applyStudentScope($q, $academicBySchool, [], $genderFilterIds, 's.');
            if ($classIds) {
                $q->whereIn('sr.class_id', $classIds);
            }
            return $q->groupBy('sr.school_id')
                ->selectRaw('sr.school_id as school_id, COUNT(DISTINCT sr.section_id) as total')
                ->pluck('total', 'school_id')
                ->map(function ($n) {
                    return (int) $n;
                })
                ->all();
        }

        return $this->countBySchool('sm_sections', array_keys($academicBySchool), [], '');
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array<int, array{present:int,total:int}>
     */
    private function attendanceAggregates(array $academicBySchool, array $classIds, array $genderFilterIds, string $from, string $to): array
    {
        if (!Schema::hasTable('sm_student_attendances') || !Schema::hasTable('sm_students') || !$this->hasAcademicPairs($academicBySchool)) {
            return [];
        }

        $q = DB::table('sm_student_attendances as a')
            ->join('sm_students as s', 's.id', '=', 'a.student_id')
            ->whereDate('a.attendance_date', '>=', $from)
            ->whereDate('a.attendance_date', '<=', $to);
        $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, 's.');

        $rows = $q->groupBy('a.school_id')
            ->selectRaw("a.school_id as school_id, COUNT(*) as total, SUM(a.attendance_type IN ('P','Present','present','1')) as present")
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->school_id] = [
                'present' => (int) $row->present,
                'total' => (int) $row->total,
            ];
        }
        return $out;
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array<int, array{day:float,mtd:float,due:float}>
     */
    private function feeAggregates(array $academicBySchool, array $classIds, array $genderFilterIds, string $date): array
    {
        $out = [];
        if (!$this->hasAcademicPairs($academicBySchool) || !Schema::hasTable('sm_students')) {
            return $out;
        }

        $monthStart = Carbon::parse($date)->startOfMonth()->toDateString();

        if (Schema::hasTable('sm_fees_assigns')) {
            $q = DB::table('sm_fees_assigns as f')
                ->join('sm_students as s', 's.id', '=', 'f.student_id')
                ->where('f.active_status', 1);
            $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, 's.');
            $assigned = $q->groupBy('f.school_id')
                ->selectRaw('f.school_id as school_id, SUM(f.fees_amount) as assigned, SUM(COALESCE(f.applied_discount, 0)) as discount')
                ->get();
            foreach ($assigned as $row) {
                $sid = (int) $row->school_id;
                $out[$sid] = [
                    'day' => 0.0,
                    'mtd' => 0.0,
                    'due' => max(0, round((float) $row->assigned - (float) $row->discount, 2)),
                ];
            }
        }

        if (!Schema::hasTable('sm_fees_payments')) {
            return $out;
        }

        $paidQuery = DB::table('sm_fees_payments as p')
            ->join('sm_students as s', 's.id', '=', 'p.student_id')
            ->where('p.active_status', 1);
        $this->applyStudentScope($paidQuery, $academicBySchool, $classIds, $genderFilterIds, 's.');
        $paid = $paidQuery->groupBy('p.school_id')
            ->selectRaw('p.school_id as school_id, SUM(p.amount) as amount, SUM(COALESCE(p.discount_amount, 0)) as discount')
            ->get();
        foreach ($paid as $row) {
            $sid = (int) $row->school_id;
            if (!isset($out[$sid])) {
                $out[$sid] = ['day' => 0.0, 'mtd' => 0.0, 'due' => 0.0];
            }
            $out[$sid]['due'] = max(0, round($out[$sid]['due'] - (float) $row->amount - (float) $row->discount, 2));
        }

        $window = DB::table('sm_fees_payments as p')
            ->join('sm_students as s', 's.id', '=', 'p.student_id')
            ->where('p.active_status', 1)
            ->whereBetween('p.payment_date', [$monthStart, $date]);
        $this->applyStudentScope($window, $academicBySchool, $classIds, $genderFilterIds, 's.');
        $windows = $window->groupBy('p.school_id')
            ->selectRaw('p.school_id as school_id, SUM(CASE WHEN p.payment_date = ? THEN p.amount ELSE 0 END) as day_amount, SUM(p.amount) as mtd_amount', [$date])
            ->get();
        foreach ($windows as $row) {
            $sid = (int) $row->school_id;
            if (!isset($out[$sid])) {
                $out[$sid] = ['day' => 0.0, 'mtd' => 0.0, 'due' => 0.0];
            }
            $out[$sid]['day'] = round((float) $row->day_amount, 2);
            $out[$sid]['mtd'] = round((float) $row->mtd_amount, 2);
        }

        return $out;
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     */
    private function trend(array $schoolIds, array $academicBySchool, array $classIds, array $genderFilterIds, string $date): Collection
    {
        $end = Carbon::parse($date);
        $start = $end->copy()->subDays(29);
        $byDate = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $key = $cursor->toDateString();
            $byDate[$key] = ['present' => 0, 'total' => 0, 'fees' => 0.0];
        }

        if ($this->hasAcademicPairs($academicBySchool) && Schema::hasTable('sm_student_attendances') && Schema::hasTable('sm_students')) {
            $q = DB::table('sm_student_attendances as a')
                ->join('sm_students as s', 's.id', '=', 'a.student_id')
                ->whereBetween('a.attendance_date', [$start->toDateString(), $end->toDateString()]);
            $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, 's.');
            $rows = $q->groupBy('a.attendance_date')
                ->selectRaw("a.attendance_date as metric_date, COUNT(*) as total, SUM(a.attendance_type IN ('P','Present','present','1')) as present")
                ->get();
            foreach ($rows as $row) {
                $key = Carbon::parse($row->metric_date)->toDateString();
                if (!isset($byDate[$key])) {
                    continue;
                }
                $byDate[$key]['present'] = (int) $row->present;
                $byDate[$key]['total'] = (int) $row->total;
            }
        }

        if ($this->hasAcademicPairs($academicBySchool) && Schema::hasTable('sm_fees_payments') && Schema::hasTable('sm_students')) {
            $q = DB::table('sm_fees_payments as p')
                ->join('sm_students as s', 's.id', '=', 'p.student_id')
                ->where('p.active_status', 1)
                ->whereBetween('p.payment_date', [$start->toDateString(), $end->toDateString()]);
            $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, 's.');
            $rows = $q->groupBy('p.payment_date')
                ->selectRaw('p.payment_date as metric_date, SUM(p.amount) as fees')
                ->get();
            foreach ($rows as $row) {
                $key = Carbon::parse($row->metric_date)->toDateString();
                if (!isset($byDate[$key])) {
                    continue;
                }
                $byDate[$key]['fees'] = round((float) $row->fees, 2);
            }
        }

        $trend = collect();
        foreach ($byDate as $day => $row) {
            $metric = new SchoolDailyMetric([
                'attendance_present' => $row['present'],
                'attendance_total' => $row['total'],
                'fees_collected' => $row['fees'],
            ]);
            $metric->metric_date = $day;
            $trend->push($metric);
        }

        return $trend;
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @return array{selected: Collection, history: Collection, top: Collection, topByClass: Collection}
     */
    private function examBundle(Collection $schools, array $academicBySchool, string $term, array $classIds): array
    {
        $empty = [
            'selected' => $schools->mapWithKeys(function (SmSchool $school) {
                return [(int) $school->id => null];
            }),
            'history' => collect(),
            'top' => collect(),
            'topByClass' => collect(),
        ];

        if (!Schema::hasTable('sm_exam_types') || $schools->isEmpty()) {
            return $empty;
        }

        $schoolIds = $schools->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $types = DB::table('sm_exam_types')->whereIn('school_id', $schoolIds)->get();
        if ($types->isEmpty()) {
            return $empty;
        }

        $yearLabels = $this->yearLabels($schoolIds);
        $classNames = $this->lookupNames('sm_classes', 'class_name', $schoolIds);
        $sectionNames = $this->lookupNames('sm_sections', 'section_name', $schoolIds);
        $rowsByType = $this->examStudentRows($schoolIds, $types, $classIds);
        $thresholds = $this->gradeThresholds($schoolIds);

        $history = collect();
        $selected = $empty['selected'];
        $selectedStudents = collect();

        $grouped = $types->groupBy(function ($type) {
            return (int) $type->school_id;
        });

        foreach ($schools as $school) {
            $sid = (int) $school->id;
            $academicId = (int) ($academicBySchool[$sid] ?? 0);
            $schoolTypes = $grouped->get($sid, collect())->filter(function ($type) use ($academicId) {
                return $academicId && (int) $type->academic_id === $academicId;
            });

            $built = [];
            foreach ($schoolTypes as $type) {
                $students = $rowsByType->get($sid.'-'.(int) $type->id, collect());
                if ($students->isEmpty()) {
                    continue;
                }
                $metric = $this->makeExamMetric($school, $type, $students, $yearLabels, $thresholds);
                $history->push($metric);
                $built[] = ['metric' => $metric, 'students' => $students, 'type' => $type];
            }

            $pick = null;
            if ($term !== '') {
                foreach ($built as $item) {
                    if ((string) $item['type']->title === $term) {
                        $pick = $item;
                        break;
                    }
                }
            } elseif ($built) {
                $pick = collect($built)->sortByDesc(function ($item) {
                    return (int) $item['type']->id;
                })->first();
            }

            if ($pick) {
                $selected[$sid] = $pick['metric'];
                foreach ($pick['students'] as $student) {
                    $student->school_id = $sid;
                    $student->academic_id = (int) $pick['type']->academic_id;
                    $student->exam_type_id = (int) $pick['type']->id;
                    $selectedStudents->push($student);
                }
            }
        }

        $top = $this->topPerformers($selectedStudents, $schools, $classNames, $sectionNames, null);
        $topByClass = collect();
        if ($schools->count() === 1) {
            $topByClass = $this->topPerformers($selectedStudents, $schools, $classNames, $sectionNames, 5)
                ->groupBy(function ($row) {
                    return $row->class_name ?: ('Class '.$row->class_id);
                });
        }

        return [
            'selected' => $selected,
            'history' => $history->sortByDesc(function ($metric) {
                return sprintf('%08d-%08d', (int) $metric->academic_id, (int) $metric->exam_type_id);
            })->values(),
            'top' => $top->take(5)->values(),
            'topByClass' => $topByClass,
        ];
    }

    private function makeExamMetric(SmSchool $school, $type, Collection $students, Collection $yearLabels, array $thresholds): SchoolExamMetric
    {
        $sid = (int) $school->id;
        $academicId = (int) $type->academic_id;
        $limits = $thresholds[$sid.'-'.$academicId] ?? $thresholds[$sid.'-0'] ?? ['pass' => 1.0, 'distinction' => 5.0];
        $examined = $students->count();
        $passed = $students->filter(function ($row) use ($limits) {
            return (float) $row->gpa >= $limits['pass'];
        })->count();
        $distinction = $students->filter(function ($row) use ($limits) {
            return (float) $row->gpa >= $limits['distinction'];
        })->count();
        $percentRows = $students->filter(function ($row) {
            return $row->marks_percent !== null;
        });
        $year = $yearLabels->get($academicId);

        $metric = new SchoolExamMetric([
            'school_id' => $sid,
            'academic_id' => $academicId,
            'exam_type_id' => (int) $type->id,
            'academic_year' => $year->year ?? null,
            'academic_title' => $year->title ?? null,
            'exam_type_title' => $type->title,
            'students_examined' => $examined,
            'students_in_classes' => $examined,
            'avg_gpa' => round((float) $students->avg('gpa'), 2),
            'avg_marks_percent' => $percentRows->isEmpty() ? null : round((float) $percentRows->avg('marks_percent'), 2),
            'exams_pass_rate' => $examined ? round(($passed / $examined) * 100, 2) : null,
            'exams_fail_rate' => $examined ? round((($examined - $passed) / $examined) * 100, 2) : null,
            'distinction_rate' => $examined ? round(($distinction / $examined) * 100, 2) : null,
            'result_completeness' => null,
        ]);
        $metric->setRelation('school', $school);

        return $metric;
    }

    /**
     * @param \Illuminate\Support\Collection $types
     * @param int[] $classIds
     */
    private function examStudentRows(array $schoolIds, $types, array $classIds): Collection
    {
        $typeIds = $types->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $academicIds = $types->pluck('academic_id')->map(function ($id) {
            return (int) $id;
        })->unique()->all();

        $examIdToType = [];
        foreach ($typeIds as $typeId) {
            $examIdToType[$typeId] = $typeId;
        }
        if (Schema::hasTable('sm_exams')) {
            $exams = DB::table('sm_exams')
                ->whereIn('school_id', $schoolIds)
                ->whereIn('exam_type_id', $typeIds)
                ->get(['id', 'exam_type_id', 'school_id']);
            foreach ($exams as $exam) {
                $examIdToType[(int) $exam->id] = (int) $exam->exam_type_id;
            }
        }

        $grouped = collect();
        $locked = [];
        $push = function ($schoolId, $examTypeId, $row) use (&$grouped, &$locked, $classIds) {
            $key = ((int) $schoolId).'-'.((int) $examTypeId);
            if (!empty($locked[$key])) {
                return;
            }
            if ($classIds && !in_array((int) $row->class_id, $classIds, true)) {
                return;
            }
            if (!$grouped->has($key)) {
                $grouped[$key] = collect();
            }
            $grouped[$key]->push($row);
        };
        $lockFilled = function () use (&$grouped, &$locked) {
            foreach ($grouped as $key => $bucket) {
                if ($bucket->isNotEmpty()) {
                    $locked[$key] = true;
                }
            }
        };

        if (Schema::hasTable('sm_result_stores')) {
            $raw = DB::table('sm_result_stores')
                ->whereIn('school_id', $schoolIds)
                ->whereIn('academic_id', $academicIds ?: [0])
                ->whereIn('exam_type_id', $typeIds ?: [0])
                ->where(function ($inner) {
                    $inner->where('active_status', 1)->orWhereNull('active_status');
                })
                ->get(['school_id', 'student_id', 'class_id', 'section_id', 'exam_type_id', 'total_marks', 'total_gpa_point']);

            foreach ($raw->groupBy(function ($row) {
                return $row->school_id.'-'.$row->exam_type_id.'-'.$row->student_id;
            }) as $subjects) {
                $first = $subjects->first();
                $push($first->school_id, $first->exam_type_id, (object) [
                    'student_id' => (int) $first->student_id,
                    'class_id' => $first->class_id,
                    'section_id' => $first->section_id,
                    'gpa' => round((float) $subjects->avg('total_gpa_point'), 2),
                    'obtained' => (float) $subjects->sum('total_marks'),
                    'marks_percent' => null,
                    'student_name' => null,
                    'admission_no' => null,
                ]);
            }
        }

        $lockFilled();

        if (Schema::hasTable('exam_merit_positions')) {
            $rows = DB::table('exam_merit_positions')
                ->whereIn('school_id', $schoolIds)
                ->whereIn('academic_id', $academicIds ?: [0])
                ->whereIn('exam_term_id', $typeIds ?: [0])
                ->get();
            foreach ($rows as $row) {
                $push($row->school_id, $row->exam_term_id, (object) [
                    'student_id' => (int) $row->record_id,
                    'class_id' => $row->class_id,
                    'section_id' => $row->section_id,
                    'gpa' => round((float) $row->gpa, 2),
                    'obtained' => (float) $row->total_mark,
                    'marks_percent' => null,
                    'student_name' => null,
                    'admission_no' => $row->admission_no,
                    'position' => (int) $row->position,
                ]);
            }
        }

        $lockFilled();

        if (Schema::hasTable('sm_temporary_meritlists') && $examIdToType) {
            $rows = DB::table('sm_temporary_meritlists')
                ->whereIn('school_id', $schoolIds)
                ->whereIn('academic_id', $academicIds ?: [0])
                ->whereIn('exam_id', array_keys($examIdToType))
                ->get();
            foreach ($rows as $row) {
                $typeId = $examIdToType[(int) $row->exam_id] ?? null;
                if (!$typeId) {
                    continue;
                }
                $push($row->school_id, $typeId, (object) [
                    'student_id' => (int) $row->student_id,
                    'class_id' => $row->class_id,
                    'section_id' => $row->section_id,
                    'gpa' => round((float) $row->gpa_point, 2),
                    'obtained' => (float) $row->total_marks,
                    'marks_percent' => $row->average_mark !== null ? round((float) $row->average_mark, 2) : null,
                    'student_name' => $row->student_name,
                    'admission_no' => $row->admission_no,
                    'position' => (int) $row->merit_order,
                ]);
            }
        }

        $missingIds = $grouped->flatten(1)->pluck('student_id')->filter()->unique()->all();
        $meta = $this->studentMeta($missingIds);
        foreach ($grouped as $bucket) {
            foreach ($bucket as $row) {
                $info = $meta->get((int) $row->student_id);
                if (!$row->student_name && $info) {
                    $row->student_name = $info->full_name;
                }
                if (!$row->admission_no && $info) {
                    $row->admission_no = $info->admission_no;
                }
            }
        }

        return $grouped;
    }

    private function topPerformers(Collection $students, Collection $schools, Collection $classNames, Collection $sectionNames, ?int $perClass): Collection
    {
        $schoolsById = $schools->keyBy('id');
        $groups = $perClass ? $students->groupBy(function ($row) {
            return $row->school_id.'-'.$row->class_id;
        }) : collect(['all' => $students]);

        $out = collect();
        foreach ($groups as $rows) {
            $ranked = $rows->sort(function ($a, $b) use ($perClass) {
                $posA = isset($a->position) ? (int) $a->position : 0;
                $posB = isset($b->position) ? (int) $b->position : 0;
                if ($perClass && $posA > 0 && $posB > 0 && $posA !== $posB) {
                    return $posA <=> $posB;
                }
                if ((float) $b->gpa !== (float) $a->gpa) {
                    return (float) $b->gpa <=> (float) $a->gpa;
                }
                return (float) $b->obtained <=> (float) $a->obtained;
            })->values();
            if ($perClass) {
                $ranked = $ranked->take($perClass);
            }

            $place = 1;
            foreach ($ranked as $row) {
                $performer = new CityExamTopPerformer([
                    'school_id' => $row->school_id,
                    'academic_id' => $row->academic_id ?? null,
                    'exam_type_id' => $row->exam_type_id ?? null,
                    'class_id' => $row->class_id,
                    'section_id' => $row->section_id,
                    'class_name' => $classNames->get((int) $row->class_id),
                    'section_name' => $sectionNames->get((int) $row->section_id),
                    'student_id' => $row->student_id,
                    'student_name' => $row->student_name,
                    'admission_no' => $row->admission_no,
                    'position' => $perClass ? $place : $place,
                    'gpa' => $row->gpa,
                    'total_mark' => $row->obtained,
                ]);
                $performer->setRelation('school', $schoolsById->get($row->school_id));
                $out->push($performer);
                $place++;
            }
        }

        if (!$perClass) {
            return $out->sort(function ($a, $b) {
                if ((float) $b->gpa !== (float) $a->gpa) {
                    return (float) $b->gpa <=> (float) $a->gpa;
                }
                return (float) $b->total_mark <=> (float) $a->total_mark;
            })->values()->map(function ($row, $index) {
                $row->position = $index + 1;
                return $row;
            });
        }

        return $out;
    }

    /**
     * @param array<int, int> $academicBySchool
     */
    private function promotionBySchool(Collection $schools, array $academicBySchool, string $year): Collection
    {
        $picked = $schools->mapWithKeys(function (SmSchool $school) {
            return [(int) $school->id => null];
        });

        if (!Schema::hasTable('sm_student_promotions') || $schools->isEmpty()) {
            return $picked;
        }

        $schoolIds = $schools->pluck('id')->all();
        $classNames = $this->lookupNames('sm_classes', 'class_name', $schoolIds);
        $yearLabels = $this->yearLabels($schoolIds);
        $rows = DB::table('sm_student_promotions')->whereIn('school_id', $schoolIds)->get();

        foreach ($schools as $school) {
            $sid = (int) $school->id;
            $academicId = (int) ($academicBySchool[$sid] ?? 0);
            $mine = $rows->filter(function ($row) use ($sid, $academicId) {
                if ((int) $row->school_id !== $sid || !$academicId) {
                    return false;
                }
                $previous = isset($row->previous_session_id) ? (int) $row->previous_session_id : 0;
                if ($previous) {
                    return $previous === $academicId;
                }
                return (int) ($row->academic_id ?? 0) === $academicId;
            });
            if ($mine->isEmpty()) {
                continue;
            }

            $promoted = 0;
            $failed = 0;
            $byClass = [];
            foreach ($mine as $row) {
                $isFail = strtoupper((string) ($row->result_status ?? '')) === 'F'
                    || (int) ($row->current_class_id ?? 0) === (int) ($row->previous_class_id ?? 0);
                $bucket = $isFail ? 'failed' : 'promoted';
                if ($isFail) {
                    $failed++;
                } else {
                    $promoted++;
                }
                $cid = (int) ($row->previous_class_id ?? 0);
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
            foreach ($byClass as &$item) {
                $denom = $item['promoted'] + $item['failed'];
                $item['rate'] = $denom ? round(($item['promoted'] / $denom) * 100, 1) : null;
            }
            unset($item);

            $denom = $promoted + $failed;
            $label = $yearLabels->get($academicId);
            $metric = new SchoolPromotionMetric([
                'school_id' => $sid,
                'academic_id' => $academicId,
                'academic_year' => $year !== '' ? $year : ($label->year ?? null),
                'academic_title' => $label->title ?? null,
                'promoted_count' => $promoted,
                'failed_count' => $failed,
                'promotion_rate' => $denom ? round(($promoted / $denom) * 100, 2) : null,
                'by_class' => array_values($byClass),
            ]);
            $picked[$sid] = $metric;
        }

        return $picked;
    }

    /**
     * @param int[] $schoolIds
     */
    private function yearLabels(array $schoolIds): Collection
    {
        if (!Schema::hasTable('sm_academic_years')) {
            return collect();
        }
        return DB::table('sm_academic_years')
            ->whereIn('school_id', $schoolIds)
            ->get()
            ->keyBy('id');
    }

    /**
     * @param int[] $schoolIds
     */
    private function lookupNames(string $table, string $column, array $schoolIds): Collection
    {
        if (!$schoolIds || !Schema::hasTable($table)) {
            return collect();
        }
        return DB::table($table)->whereIn('school_id', $schoolIds)->pluck($column, 'id');
    }

    /**
     * @param int[] $studentIds
     */
    private function studentMeta(array $studentIds): Collection
    {
        if (!$studentIds || !Schema::hasTable('sm_students')) {
            return collect();
        }
        return DB::table('sm_students')
            ->whereIn('id', $studentIds)
            ->get(['id', 'full_name', 'admission_no'])
            ->keyBy('id');
    }

    /**
     * @param int[] $schoolIds
     * @return array<string, array{pass:float,distinction:float}>
     */
    private function gradeThresholds(array $schoolIds): array
    {
        $defaults = ['pass' => 1.0, 'distinction' => 5.0];
        $out = [];
        if (!Schema::hasTable('sm_marks_grades')) {
            return $out;
        }

        $grades = DB::table('sm_marks_grades')
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->get();

        foreach ($grades->groupBy(function ($grade) {
            return (int) $grade->school_id.'-'.(int) ($grade->academic_id ?? 0);
        }) as $key => $group) {
            $pass = $group->filter(function ($g) {
                return strtoupper((string) $g->grade_name) !== 'F';
            })->min('gpa');
            $distinction = $group->filter(function ($g) {
                return in_array(strtoupper((string) $g->grade_name), ['A+', 'A'], true);
            })->max('gpa');
            $out[$key] = [
                'pass' => $pass !== null ? (float) $pass : $defaults['pass'],
                'distinction' => $distinction !== null ? (float) $distinction : $defaults['distinction'],
            ];
        }

        return $out;
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     */
    private function applyStudentScope($query, array $academicBySchool, array $classIds, array $genderFilterIds, string $prefix): void
    {
        $pairs = array_filter($academicBySchool);
        if (!$pairs) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($w) use ($pairs, $prefix) {
            foreach ($pairs as $sid => $aid) {
                $w->orWhere(function ($inner) use ($sid, $aid, $prefix) {
                    $inner->where($prefix.'school_id', (int) $sid)
                        ->where($prefix.'academic_id', (int) $aid);
                });
            }
        });

        if ($classIds && Schema::hasTable('student_records')) {
            $studentId = ($prefix !== '' ? $prefix : 'sm_students.').'id';
            $schoolCol = ($prefix !== '' ? $prefix : 'sm_students.').'school_id';
            $academicCol = ($prefix !== '' ? $prefix : 'sm_students.').'academic_id';
            $query->whereExists(function ($sub) use ($classIds, $studentId, $schoolCol, $academicCol) {
                $sub->select(DB::raw(1))
                    ->from('student_records as sr')
                    ->whereColumn('sr.student_id', $studentId)
                    ->whereColumn('sr.school_id', $schoolCol)
                    ->whereColumn('sr.academic_id', $academicCol)
                    ->where('sr.active_status', 1)
                    ->whereIn('sr.class_id', $classIds);
            });
        } elseif ($classIds) {
            $query->whereIn($prefix.'class_id', $classIds);
        }

        if ($genderFilterIds) {
            $query->whereIn($prefix.'gender_id', $genderFilterIds);
        }
    }

    /**
     * @param array<int, int> $academicBySchool
     */
    private function hasAcademicPairs(array $academicBySchool): bool
    {
        return count(array_filter($academicBySchool)) > 0;
    }

    /**
     * @return int[]
     */
    private function genderSetupIds(string $name): array
    {
        $key = ucfirst(strtolower($name));
        if ($key === 'Male' || $key === 'Female') {
            $name = $key;
        }
        if (isset($this->genderIds[$name])) {
            return $this->genderIds[$name];
        }

        if (!Schema::hasTable('sm_base_setups')) {
            return $this->genderIds[$name] = $name === 'Male' ? [1] : ($name === 'Female' ? [2] : []);
        }

        $ids = DB::table('sm_base_setups')
            ->where('base_setup_name', $name)
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        if (!$ids && $name === 'Male') {
            $ids = [1];
        }
        if (!$ids && $name === 'Female') {
            $ids = [2];
        }

        return $this->genderIds[$name] = $ids;
    }

    /**
     * Current-year headcount for the schools directory.
     *
     * @param int[] $schoolIds
     * @return array<int, array{students:int,teachers:int,staff:int}>
     */
    public function directoryCounts(array $schoolIds): array
    {
        $schoolIds = array_values(array_unique(array_filter(array_map('intval', $schoolIds))));
        $academicBySchool = $this->academicIdsForFilter($schoolIds, '');
        $students = $this->studentAggregates($academicBySchool, [], []);
        $teachers = $this->teacherAggregates($schoolIds, $academicBySchool, [], false);
        $staff = $this->otherStaffAggregates($schoolIds);
        $out = [];
        foreach ($schoolIds as $id) {
            $out[$id] = [
                'students' => (int) ($students[$id]['active'] ?? 0),
                'teachers' => (int) ($teachers[$id] ?? 0),
                'staff' => (int) ($staff[$id] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Extra detail for one school: classes, student status, staff, and staff attendance.
     *
     * @param array{date?:string,academic_year?:string,exam_term?:string,class_name?:string,gender?:string} $filters
     */
    public function schoolProfile(int $schoolId, array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $academicBySchool = $this->academicIdsForFilter([$schoolId], $filters['academic_year']);
        $classIds = $this->classIds([$schoolId], $filters['class_name']);
        $genderFilterIds = $filters['gender'] !== '' ? $this->genderSetupIds($filters['gender']) : [];
        $academicId = (int) ($academicBySchool[$schoolId] ?? 0);

        $academic = null;
        if ($academicId && Schema::hasTable('sm_academic_years')) {
            $academic = DB::table('sm_academic_years')->where('id', $academicId)->first();
        }

        return [
            'academic' => $academic,
            'classes' => $this->classBreakdown($schoolId, $academicBySchool, $classIds, $genderFilterIds),
            'status' => $this->studentStatus($schoolId, $academicBySchool, $classIds, $genderFilterIds),
            'staff' => $this->staffRoles($schoolId, $academicId, $classIds, $filters['class_name'] !== ''),
            'staffAttendance' => $this->staffAttendance($schoolId, $filters['date'], $academicId, $classIds, $filters['class_name'] !== ''),
        ];
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     */
    private function classBreakdown(int $schoolId, array $academicBySchool, array $classIds, array $genderFilterIds): Collection
    {
        if (!Schema::hasTable('student_records') || !Schema::hasTable('sm_classes') || !Schema::hasTable('sm_students')) {
            return collect();
        }
        if (!$this->hasAcademicPairs($academicBySchool)) {
            return collect();
        }

        $male = implode(',', $this->genderSetupIds('Male') ?: [0]);
        $female = implode(',', $this->genderSetupIds('Female') ?: [0]);

        $q = DB::table('student_records as sr')
            ->join('sm_students as s', 's.id', '=', 'sr.student_id')
            ->join('sm_classes as c', 'c.id', '=', 'sr.class_id')
            ->where('sr.active_status', 1)
            ->where('s.active_status', 1)
            ->where('sr.school_id', $schoolId);
        $this->applyStudentScope($q, $academicBySchool, [], $genderFilterIds, 's.');
        if ($classIds) {
            $q->whereIn('sr.class_id', $classIds);
        }

        return $q->groupBy('c.id', 'c.class_name')
            ->orderBy('c.class_name')
            ->selectRaw("c.id as class_id, c.class_name,
                COUNT(DISTINCT s.id) as students,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$male}) THEN s.id END) as male,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$female}) THEN s.id END) as female,
                COUNT(DISTINCT sr.section_id) as sections")
            ->get()
            ->map(function ($row) {
                return [
                    'class_id' => (int) $row->class_id,
                    'class_name' => $row->class_name,
                    'students' => (int) $row->students,
                    'male' => (int) $row->male,
                    'female' => (int) $row->female,
                    'sections' => (int) $row->sections,
                ];
            });
    }

    /**
     * @param array<int, int> $academicBySchool
     * @param int[] $classIds
     * @param int[] $genderFilterIds
     * @return array{active:int,inactive:int,unassigned:int}
     */
    private function studentStatus(int $schoolId, array $academicBySchool, array $classIds, array $genderFilterIds): array
    {
        $empty = ['active' => 0, 'inactive' => 0, 'unassigned' => 0];
        if (!Schema::hasTable('sm_students') || !$this->hasAcademicPairs($academicBySchool)) {
            return $empty;
        }

        $q = DB::table('sm_students')->where('school_id', $schoolId);
        $this->applyStudentScope($q, $academicBySchool, $classIds, $genderFilterIds, '');
        $row = $q->selectRaw('SUM(active_status = 1) as active, SUM(active_status <> 1) as inactive')->first();

        $unassigned = 0;
        if (!$classIds && Schema::hasTable('student_records')) {
            $u = DB::table('sm_students as s')->where('s.school_id', $schoolId)->where('s.active_status', 1);
            $this->applyStudentScope($u, $academicBySchool, [], $genderFilterIds, 's.');
            $u->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('student_records as sr')
                    ->whereColumn('sr.student_id', 's.id')
                    ->whereColumn('sr.school_id', 's.school_id')
                    ->whereColumn('sr.academic_id', 's.academic_id')
                    ->where('sr.active_status', 1)
                    ->whereNotNull('sr.class_id');
            });
            $unassigned = (int) $u->count();
        }

        return [
            'active' => (int) ($row->active ?? 0),
            'inactive' => (int) ($row->inactive ?? 0),
            'unassigned' => $unassigned,
        ];
    }

    /**
     * @param int[] $classIds
     */
    private function staffRoles(int $schoolId, int $academicId, array $classIds, bool $classFiltered): Collection
    {
        if (!Schema::hasTable('sm_staffs')) {
            return collect();
        }

        $roleTable = Schema::hasTable('roles') ? 'roles' : (Schema::hasTable('infix_roles') ? 'infix_roles' : null);
        $q = DB::table('sm_staffs as s')->where('s.school_id', $schoolId)->where('s.active_status', 1);
        if ($roleTable) {
            $q->leftJoin($roleTable.' as r', 'r.id', '=', 's.role_id')
                ->groupBy('s.role_id', 'r.name')
                ->selectRaw('s.role_id as role_id, COALESCE(r.name, CONCAT("Role ", s.role_id)) as name, COUNT(*) as total');
        } else {
            $q->groupBy('s.role_id')
                ->selectRaw('s.role_id as role_id, CONCAT("Role ", s.role_id) as name, COUNT(*) as total');
        }

        $rows = $q->orderByDesc('total')->get()->map(function ($row) {
            return [
                'role_id' => (int) $row->role_id,
                'name' => $row->name,
                'total' => (int) $row->total,
            ];
        });

        if ($classFiltered && $classIds) {
            $teacherIds = $this->classTeacherIds($schoolId, $academicId, $classIds);
            $rows = $rows->map(function ($row) use ($teacherIds) {
                if ((int) $row['role_id'] === 4) {
                    $row['total'] = count($teacherIds);
                    $row['name'] = $row['name'].' in this class';
                }
                return $row;
            });
        }

        return $rows->filter(function ($row) {
            return $row['total'] > 0;
        })->values();
    }

    /**
     * @param int[] $classIds
     * @return array{day:array,week:array,trend:Collection,teachers:array}
     */
    private function staffAttendance(int $schoolId, string $date, int $academicId, array $classIds, bool $classFiltered): array
    {
        $blank = ['present' => 0, 'late' => 0, 'absent' => 0, 'holiday' => 0, 'marked' => 0, 'rate' => null];
        $empty = ['day' => $blank, 'week' => $blank, 'teachers' => $blank, 'trend' => collect()];
        if (!Schema::hasTable('sm_staff_attendences')) {
            return $empty;
        }

        $staffIds = null;
        if ($classFiltered) {
            $staffIds = $this->classTeacherIds($schoolId, $academicId, $classIds);
            if (!$staffIds) {
                return $empty;
            }
        }

        $from7 = Carbon::parse($date)->subDays(6)->toDateString();
        $from30 = Carbon::parse($date)->subDays(29)->toDateString();

        return [
            'day' => $this->staffAttendanceWindow($schoolId, $date, $date, $staffIds, null),
            'week' => $this->staffAttendanceWindow($schoolId, $from7, $date, $staffIds, null),
            'teachers' => $this->staffAttendanceWindow($schoolId, $date, $date, $staffIds, 4),
            'trend' => $this->staffAttendanceTrend($schoolId, $from30, $date, $staffIds),
        ];
    }

    /**
     * @param int[]|null $staffIds
     * @return array{present:int,late:int,absent:int,holiday:int,marked:int,rate:?float}
     */
    private function staffAttendanceWindow(int $schoolId, string $from, string $to, ?array $staffIds, ?int $roleId): array
    {
        $q = DB::table('sm_staff_attendences as a')
            ->where('a.school_id', $schoolId)
            ->whereDate('a.attendence_date', '>=', $from)
            ->whereDate('a.attendence_date', '<=', $to);
        if ($staffIds !== null) {
            $q->whereIn('a.staff_id', $staffIds);
        }
        if ($roleId && Schema::hasTable('sm_staffs')) {
            $q->join('sm_staffs as s', 's.id', '=', 'a.staff_id')->where('s.role_id', $roleId);
        }

        $row = $q->selectRaw("
            SUM(a.attendence_type IN ('P','Present','present')) as present,
            SUM(a.attendence_type IN ('L','Late','late')) as late,
            SUM(a.attendence_type IN ('A','Absent','absent')) as absent,
            SUM(a.attendence_type IN ('H','Holiday','holiday')) as holiday
        ")->first();

        $present = (int) ($row->present ?? 0);
        $late = (int) ($row->late ?? 0);
        $absent = (int) ($row->absent ?? 0);
        $holiday = (int) ($row->holiday ?? 0);
        $marked = $present + $late + $absent;

        return [
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'holiday' => $holiday,
            'marked' => $marked,
            'rate' => $marked ? round((($present + $late) / $marked) * 100, 1) : null,
        ];
    }

    /**
     * @param int[]|null $staffIds
     */
    private function staffAttendanceTrend(int $schoolId, string $from, string $to, ?array $staffIds): Collection
    {
        $q = DB::table('sm_staff_attendences as a')
            ->where('a.school_id', $schoolId)
            ->whereBetween('a.attendence_date', [$from, $to]);
        if ($staffIds !== null) {
            $q->whereIn('a.staff_id', $staffIds ?: [0]);
        }

        $marked = $q->groupBy('a.attendence_date')
            ->selectRaw("a.attendence_date as metric_date,
                SUM(a.attendence_type IN ('P','Present','present','L','Late','late')) as present,
                SUM(a.attendence_type IN ('P','Present','present','L','Late','late','A','Absent','absent')) as marked")
            ->get()
            ->keyBy(function ($row) {
                return Carbon::parse($row->metric_date)->toDateString();
            });

        $trend = collect();
        $cursor = Carbon::parse($from);
        $end = Carbon::parse($to);
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $row = $marked->get($key);
            $present = $row ? (int) $row->present : 0;
            $total = $row ? (int) $row->marked : 0;
            $trend->push((object) [
                'date' => $key,
                'present' => $present,
                'marked' => $total,
                'rate' => $total ? round(($present / $total) * 100, 1) : null,
            ]);
            $cursor->addDay();
        }

        return $trend;
    }

    /**
     * @param int[] $classIds
     * @return int[]
     */
    private function classTeacherIds(int $schoolId, int $academicId, array $classIds): array
    {
        if (!$classIds || !$academicId || !Schema::hasTable('sm_class_teachers') || !Schema::hasTable('sm_assign_class_teachers')) {
            return [];
        }

        return DB::table('sm_class_teachers as ct')
            ->join('sm_assign_class_teachers as a', 'a.id', '=', 'ct.assign_class_teacher_id')
            ->where('a.school_id', $schoolId)
            ->where('a.academic_id', $academicId)
            ->where('a.active_status', 1)
            ->where('ct.active_status', 1)
            ->whereIn('a.class_id', $classIds)
            ->pluck('ct.teacher_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->unique()
            ->values()
            ->all();
    }
}
