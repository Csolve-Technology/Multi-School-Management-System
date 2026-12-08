<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Live school admin dashboard figures from current-school records.
 */
class SchoolAdminDashboard
{
    /** @var array<string, int[]> */
    private $genderIds = [];

    public function build(int $schoolId, ?int $academicId = null): array
    {
        $schoolId = (int) $schoolId;
        $academicId = $academicId ?: (int) getAcademicId();

        $maleIds = $this->genderSetupIds('Male');
        $femaleIds = $this->genderSetupIds('Female');

        $students = $this->studentTotals($schoolId, $academicId, $maleIds, $femaleIds);
        $teachers = $this->staffByRoles($schoolId, [4], $maleIds, $femaleIds);
        $staff = $this->staffTotals($schoolId, $maleIds, $femaleIds);
        $directors = $this->leadershipTotals($schoolId, 'director', $maleIds, $femaleIds);
        $viceDirectors = $this->leadershipTotals($schoolId, 'vice', $maleIds, $femaleIds);
        $classes = $this->classBreakdown($schoolId, $academicId, $maleIds, $femaleIds);
        $sections = $this->sectionBreakdown($schoolId, $academicId, $maleIds, $femaleIds);

        $today = Carbon::today()->toDateString();
        $weekStart = Carbon::today()->subDays(6)->toDateString();
        $dailyAttendance = $this->attendanceSummary($schoolId, $academicId, $today, $today);
        $weeklyAttendance = $this->attendanceSummary($schoolId, $academicId, $weekStart, $today);

        return [
            'students' => $students,
            'teachers' => $teachers,
            'staff' => $staff,
            'directors' => $directors,
            'viceDirectors' => $viceDirectors,
            'classCount' => $classes->count(),
            'sectionCount' => $sections->count(),
            'classes' => $classes,
            'sections' => $sections,
            'attendanceDaily' => $dailyAttendance,
            'attendanceWeekly' => $weeklyAttendance,
            'asOf' => $today,
            'academicId' => $academicId,
        ];
    }

    /**
     * @param int[] $maleIds
     * @param int[] $femaleIds
     * @return array{total:int,male:int,female:int}
     */
    private function studentTotals(int $schoolId, int $academicId, array $maleIds, array $femaleIds): array
    {
        $empty = ['total' => 0, 'male' => 0, 'female' => 0];
        if (!Schema::hasTable('sm_students')) {
            return $empty;
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        if (Schema::hasTable('student_records') && $academicId) {
            $row = DB::table('student_records as sr')
                ->join('sm_students as s', 's.id', '=', 'sr.student_id')
                ->where('sr.school_id', $schoolId)
                ->where('sr.academic_id', $academicId)
                ->where('sr.active_status', 1)
                ->where('s.active_status', 1)
                ->selectRaw("COUNT(DISTINCT s.id) as total,
                    COUNT(DISTINCT CASE WHEN s.gender_id IN ({$maleList}) THEN s.id END) as male,
                    COUNT(DISTINCT CASE WHEN s.gender_id IN ({$femaleList}) THEN s.id END) as female")
                ->first();
        } else {
            $row = DB::table('sm_students')
                ->where('school_id', $schoolId)
                ->where('active_status', 1)
                ->when($academicId, function ($q) use ($academicId) {
                    $q->where('academic_id', $academicId);
                })
                ->selectRaw("COUNT(*) as total,
                    SUM(gender_id IN ({$maleList})) as male,
                    SUM(gender_id IN ({$femaleList})) as female")
                ->first();
        }

        return [
            'total' => (int) ($row->total ?? 0),
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }

    /**
     * Teachers (role 4) with gender split.
     *
     * @param int[] $roleIds
     * @param int[] $maleIds
     * @param int[] $femaleIds
     * @return array{total:int,male:int,female:int}
     */
    private function staffByRoles(int $schoolId, array $roleIds, array $maleIds, array $femaleIds): array
    {
        $empty = ['total' => 0, 'male' => 0, 'female' => 0];
        if (!Schema::hasTable('sm_staffs') || !$roleIds) {
            return $empty;
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        $row = DB::table('sm_staffs')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereIn('role_id', $roleIds)
            ->selectRaw("COUNT(*) as total,
                SUM(gender_id IN ({$maleList})) as male,
                SUM(gender_id IN ({$femaleList})) as female")
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }

    /**
     * All active staff excluding Super Admin / Student / Parent roles.
     *
     * @param int[] $maleIds
     * @param int[] $femaleIds
     * @return array{total:int,male:int,female:int}
     */
    private function staffTotals(int $schoolId, array $maleIds, array $femaleIds): array
    {
        $empty = ['total' => 0, 'male' => 0, 'female' => 0];
        if (!Schema::hasTable('sm_staffs')) {
            return $empty;
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        $row = DB::table('sm_staffs')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereNotIn('role_id', [1, 2, 3])
            ->selectRaw("COUNT(*) as total,
                SUM(gender_id IN ({$maleList})) as male,
                SUM(gender_id IN ({$femaleList})) as female")
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }

    /**
     * Directors / vice directors by role name (and matching designations).
     *
     * @param int[] $maleIds
     * @param int[] $femaleIds
     * @return array{total:int,male:int,female:int}
     */
    private function leadershipTotals(int $schoolId, string $kind, array $maleIds, array $femaleIds): array
    {
        $empty = ['total' => 0, 'male' => 0, 'female' => 0];
        if (!Schema::hasTable('sm_staffs') || !Schema::hasTable('infix_roles')) {
            return $empty;
        }

        $roleIds = $this->leadershipRoleIds($kind);
        $designationIds = $this->leadershipDesignationIds($schoolId, $kind);

        if (!$roleIds && !$designationIds) {
            return $empty;
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        $q = DB::table('sm_staffs')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->where(function ($w) use ($roleIds, $designationIds) {
                if ($roleIds) {
                    $w->orWhereIn('role_id', $roleIds);
                }
                if ($designationIds) {
                    $w->orWhereIn('designation_id', $designationIds);
                }
            });

        $row = $q->selectRaw("COUNT(*) as total,
                SUM(gender_id IN ({$maleList})) as male,
                SUM(gender_id IN ({$femaleList})) as female")
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }

    /**
     * @return int[]
     */
    private function leadershipRoleIds(string $kind): array
    {
        $roles = DB::table('infix_roles')->select('id', 'name')->get();
        $ids = [];
        foreach ($roles as $role) {
            $name = strtolower(trim((string) $role->name));
            $isVice = str_contains($name, 'vice')
                || str_contains($name, 'vise')
                || (bool) preg_match('/\bv[\.\s_-]*director\b/', $name);
            $isDirector = str_contains($name, 'director') || str_contains($name, 'principal');

            if ($kind === 'vice' && $isVice) {
                $ids[] = (int) $role->id;
            } elseif ($kind === 'director' && $isDirector && !$isVice) {
                $ids[] = (int) $role->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return int[]
     */
    private function leadershipDesignationIds(int $schoolId, string $kind): array
    {
        if (!Schema::hasTable('sm_designations')) {
            return [];
        }

        $rows = DB::table('sm_designations')
            ->where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)->orWhereNull('school_id');
            })
            ->get(['id', 'title']);

        $ids = [];
        foreach ($rows as $row) {
            $title = strtolower(trim((string) $row->title));
            $isVice = str_contains($title, 'vice') || str_contains($title, 'vise');
            $isDirector = str_contains($title, 'director') || str_contains($title, 'principal');

            if ($kind === 'vice' && $isVice && ($isDirector || str_contains($title, 'principal'))) {
                $ids[] = (int) $row->id;
            } elseif ($kind === 'director' && $isDirector && !$isVice) {
                $ids[] = (int) $row->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param int[] $maleIds
     * @param int[] $femaleIds
     */
    private function classBreakdown(int $schoolId, int $academicId, array $maleIds, array $femaleIds): Collection
    {
        if (!Schema::hasTable('student_records') || !Schema::hasTable('sm_classes') || !Schema::hasTable('sm_students')) {
            return collect();
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        return DB::table('student_records as sr')
            ->join('sm_students as s', 's.id', '=', 'sr.student_id')
            ->join('sm_classes as c', 'c.id', '=', 'sr.class_id')
            ->where('sr.school_id', $schoolId)
            ->where('sr.academic_id', $academicId)
            ->where('sr.active_status', 1)
            ->where('s.active_status', 1)
            ->whereNotNull('sr.class_id')
            ->groupBy('c.id', 'c.class_name')
            ->selectRaw("c.id as class_id, c.class_name,
                COUNT(DISTINCT s.id) as total,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$maleList}) THEN s.id END) as male,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$femaleList}) THEN s.id END) as female")
            ->get()
            ->map(function ($row) {
                return [
                    'id' => (int) $row->class_id,
                    'name' => $row->class_name,
                    'total' => (int) $row->total,
                    'male' => (int) $row->male,
                    'female' => (int) $row->female,
                ];
            })
            ->sort(function ($a, $b) {
                return strnatcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
            })
            ->values();
    }

    /**
     * @param int[] $maleIds
     * @param int[] $femaleIds
     */
    private function sectionBreakdown(int $schoolId, int $academicId, array $maleIds, array $femaleIds): Collection
    {
        if (!Schema::hasTable('student_records') || !Schema::hasTable('sm_classes') || !Schema::hasTable('sm_sections') || !Schema::hasTable('sm_students')) {
            return collect();
        }

        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        return DB::table('student_records as sr')
            ->join('sm_students as s', 's.id', '=', 'sr.student_id')
            ->join('sm_classes as c', 'c.id', '=', 'sr.class_id')
            ->join('sm_sections as sec', 'sec.id', '=', 'sr.section_id')
            ->where('sr.school_id', $schoolId)
            ->where('sr.academic_id', $academicId)
            ->where('sr.active_status', 1)
            ->where('s.active_status', 1)
            ->whereNotNull('sr.class_id')
            ->whereNotNull('sr.section_id')
            ->groupBy('c.id', 'c.class_name', 'sec.id', 'sec.section_name')
            ->selectRaw("c.id as class_id, c.class_name, sec.id as section_id, sec.section_name,
                COUNT(DISTINCT s.id) as total,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$maleList}) THEN s.id END) as male,
                COUNT(DISTINCT CASE WHEN s.gender_id IN ({$femaleList}) THEN s.id END) as female")
            ->get()
            ->map(function ($row) {
                return [
                    'class_id' => (int) $row->class_id,
                    'section_id' => (int) $row->section_id,
                    'name' => trim($row->class_name . ' - ' . $row->section_name),
                    'class_name' => $row->class_name,
                    'section_name' => $row->section_name,
                    'total' => (int) $row->total,
                    'male' => (int) $row->male,
                    'female' => (int) $row->female,
                ];
            })
            ->sort(function ($a, $b) {
                $byClass = strnatcasecmp((string) ($a['class_name'] ?? ''), (string) ($b['class_name'] ?? ''));
                if ($byClass !== 0) {
                    return $byClass;
                }

                return strnatcasecmp((string) ($a['section_name'] ?? ''), (string) ($b['section_name'] ?? ''));
            })
            ->values();
    }

    /**
     * @return array{present:int,absent:int,late:int,total:int,percent:float}
     */
    private function attendanceSummary(int $schoolId, int $academicId, string $from, string $to): array
    {
        $empty = ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'percent' => 0.0];
        if (!Schema::hasTable('sm_student_attendances')) {
            return $empty;
        }

        $row = DB::table('sm_student_attendances')
            ->where('school_id', $schoolId)
            ->when($academicId, function ($q) use ($academicId) {
                $q->where('academic_id', $academicId);
            })
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->selectRaw("COUNT(*) as total,
                SUM(attendance_type IN ('P','Present','present','1')) as present,
                SUM(attendance_type IN ('A','Absent','absent','0')) as absent,
                SUM(attendance_type IN ('L','Late','late')) as late")
            ->first();

        $total = (int) ($row->total ?? 0);
        $present = (int) ($row->present ?? 0);
        $absent = (int) ($row->absent ?? 0);
        $late = (int) ($row->late ?? 0);
        $percent = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;

        return [
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'total' => $total,
            'percent' => $percent,
        ];
    }

    /**
     * @return int[]
     */
    private function genderSetupIds(string $name): array
    {
        $key = ucfirst(strtolower($name));
        if (isset($this->genderIds[$key])) {
            return $this->genderIds[$key];
        }

        if (!Schema::hasTable('sm_base_setups')) {
            return $this->genderIds[$key] = $key === 'Male' ? [1] : ($key === 'Female' ? [2] : []);
        }

        $ids = DB::table('sm_base_setups')
            ->where('base_setup_name', $key)
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        if (!$ids && $key === 'Male') {
            $ids = [1];
        }
        if (!$ids && $key === 'Female') {
            $ids = [2];
        }

        return $this->genderIds[$key] = $ids;
    }
}
