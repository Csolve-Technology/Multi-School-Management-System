<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Teacher-scoped dashboard figures and RBAC-safe quick links.
 */
class TeacherDashboard
{
    public function build(int $userId, int $schoolId, ?int $academicId = null): array
    {
        $schoolId = (int) $schoolId;
        $academicId = $academicId ?: (int) getAcademicId();
        $today = Carbon::today()->toDateString();

        $staff = null;
        if (Schema::hasTable('sm_staffs')) {
            $staff = DB::table('sm_staffs')
                ->where('user_id', $userId)
                ->where('school_id', $schoolId)
                ->where('active_status', 1)
                ->first();
        }

        $staffId = $staff ? (int) $staff->id : 0;
        $assignments = $this->assignments($staffId, $schoolId, $academicId);
        $homerooms = $this->homeroomClasses($staffId, $schoolId, $academicId);
        $classSections = $this->uniqueClassSections($assignments, $homerooms);

        $students = $this->studentTotalsForPairs($classSections, $schoolId, $academicId);
        $todayPeriods = $this->todayPeriods($staffId, $schoolId, $academicId);
        $homework = $this->homeworkStats($userId, $schoolId, $academicId);
        $leaves = $this->leaveStats($staffId, $schoolId);
        $attendance = $this->attendanceForPairs($classSections, $schoolId, $academicId, $today);

        return [
            'staff' => $staff,
            'staffId' => $staffId,
            'asOf' => $today,
            'academicId' => $academicId,
            'assignmentCount' => $assignments->count(),
            'subjectCount' => $assignments->pluck('subject_id')->unique()->filter()->count(),
            'classCount' => $assignments->pluck('class_id')->unique()->filter()->count()
                ?: $homerooms->pluck('class_id')->unique()->filter()->count(),
            'sectionCount' => $classSections->count(),
            'students' => $students,
            'homerooms' => $homerooms,
            'assignments' => $assignments->take(12)->values(),
            'todayPeriods' => $todayPeriods,
            'todayPeriodCount' => $todayPeriods->count(),
            'homework' => $homework,
            'leaves' => $leaves,
            'attendanceToday' => $attendance,
            'quickLinks' => $this->quickLinks(),
        ];
    }

    private function assignments(int $staffId, int $schoolId, int $academicId): Collection
    {
        if (!$staffId || !Schema::hasTable('sm_assign_subjects')) {
            return collect();
        }

        $q = DB::table('sm_assign_subjects as a')
            ->leftJoin('sm_classes as c', 'c.id', '=', 'a.class_id')
            ->leftJoin('sm_sections as s', 's.id', '=', 'a.section_id')
            ->leftJoin('sm_subjects as sub', 'sub.id', '=', 'a.subject_id')
            ->where('a.teacher_id', $staffId)
            ->where('a.school_id', $schoolId)
            ->where('a.active_status', 1)
            ->when($academicId && Schema::hasColumn('sm_assign_subjects', 'academic_id'), function ($query) use ($academicId) {
                $query->where('a.academic_id', $academicId);
            })
            ->orderBy('c.class_name')
            ->orderBy('s.section_name')
            ->orderBy('sub.subject_name')
            ->select(
                'a.id',
                'a.class_id',
                'a.section_id',
                'a.subject_id',
                'c.class_name',
                's.section_name',
                'sub.subject_name'
            );

        return collect($q->get());
    }

    private function homeroomClasses(int $staffId, int $schoolId, int $academicId): Collection
    {
        if (!$staffId || !Schema::hasTable('sm_class_teachers') || !Schema::hasTable('sm_assign_class_teachers')) {
            return collect();
        }

        $q = DB::table('sm_class_teachers as ct')
            ->join('sm_assign_class_teachers as act', 'act.id', '=', 'ct.assign_class_teacher_id')
            ->leftJoin('sm_classes as c', 'c.id', '=', 'act.class_id')
            ->leftJoin('sm_sections as s', 's.id', '=', 'act.section_id')
            ->where('ct.teacher_id', $staffId)
            ->where('act.school_id', $schoolId)
            ->where('act.active_status', 1)
            ->when($academicId && Schema::hasColumn('sm_assign_class_teachers', 'academic_id'), function ($query) use ($academicId) {
                $query->where('act.academic_id', $academicId);
            })
            ->select('act.class_id', 'act.section_id', 'c.class_name', 's.section_name')
            ->distinct();

        return collect($q->get());
    }

    private function uniqueClassSections(Collection $assignments, Collection $homerooms): Collection
    {
        $pairs = collect();
        foreach ($assignments->merge($homerooms) as $row) {
            $classId = (int) ($row->class_id ?? 0);
            $sectionId = (int) ($row->section_id ?? 0);
            if (!$classId || !$sectionId) {
                continue;
            }
            $key = $classId . ':' . $sectionId;
            if (!$pairs->has($key)) {
                $pairs->put($key, (object) [
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'class_name' => $row->class_name ?? '',
                    'section_name' => $row->section_name ?? '',
                ]);
            }
        }

        return $pairs->values();
    }

    /**
     * @return array{total:int,male:int,female:int}
     */
    private function studentTotalsForPairs(Collection $pairs, int $schoolId, int $academicId): array
    {
        $empty = ['total' => 0, 'male' => 0, 'female' => 0];
        if ($pairs->isEmpty() || !Schema::hasTable('student_records') || !Schema::hasTable('sm_students')) {
            return $empty;
        }

        $maleIds = $this->genderSetupIds('Male');
        $femaleIds = $this->genderSetupIds('Female');
        $maleList = implode(',', $maleIds ?: [0]);
        $femaleList = implode(',', $femaleIds ?: [0]);

        $q = DB::table('student_records as sr')
            ->join('sm_students as st', 'st.id', '=', 'sr.student_id')
            ->where('sr.school_id', $schoolId)
            ->where('sr.active_status', 1)
            ->where('st.active_status', 1)
            ->when($academicId, function ($query) use ($academicId) {
                $query->where('sr.academic_id', $academicId);
            })
            ->where(function ($w) use ($pairs) {
                foreach ($pairs as $pair) {
                    $w->orWhere(function ($inner) use ($pair) {
                        $inner->where('sr.class_id', $pair->class_id)
                            ->where('sr.section_id', $pair->section_id);
                    });
                }
            });

        $row = $q->selectRaw("COUNT(DISTINCT st.id) as total,
                COUNT(DISTINCT CASE WHEN st.gender_id IN ({$maleList}) THEN st.id END) as male,
                COUNT(DISTINCT CASE WHEN st.gender_id IN ({$femaleList}) THEN st.id END) as female")
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }

    private function todayPeriods(int $staffId, int $schoolId, int $academicId): Collection
    {
        if (!$staffId || !Schema::hasTable('sm_class_routine_updates') || !Schema::hasTable('sm_weekends')) {
            return collect();
        }

        $dayName = Carbon::now()->format('l');
        $weekend = DB::table('sm_weekends')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereRaw('LOWER(name) = ?', [strtolower($dayName)])
            ->first();

        if (!$weekend) {
            return collect();
        }

        return collect(DB::table('sm_class_routine_updates as r')
            ->leftJoin('sm_classes as c', 'c.id', '=', 'r.class_id')
            ->leftJoin('sm_sections as s', 's.id', '=', 'r.section_id')
            ->leftJoin('sm_subjects as sub', 'sub.id', '=', 'r.subject_id')
            ->leftJoin('sm_class_rooms as room', 'room.id', '=', 'r.room_id')
            ->leftJoin('sm_class_times as t', 't.id', '=', 'r.class_period_id')
            ->where('r.teacher_id', $staffId)
            ->where('r.day', $weekend->id)
            ->where('r.school_id', $schoolId)
            ->when($academicId && Schema::hasColumn('sm_class_routine_updates', 'academic_id'), function ($query) use ($academicId) {
                $query->where('r.academic_id', $academicId);
            })
            ->orderBy('r.start_time')
            ->select(
                'r.start_time',
                'r.end_time',
                'c.class_name',
                's.section_name',
                'sub.subject_name',
                'room.room_no',
                't.period'
            )
            ->get());
    }

    /**
     * @return array{total:int,upcoming:int,evaluation_pending:int}
     */
    private function homeworkStats(int $userId, int $schoolId, int $academicId): array
    {
        $empty = ['total' => 0, 'upcoming' => 0, 'evaluation_pending' => 0];
        if (!Schema::hasTable('sm_homeworks')) {
            return $empty;
        }

        $base = DB::table('sm_homeworks')
            ->where('school_id', $schoolId)
            ->where('created_by', $userId)
            ->when($academicId && Schema::hasColumn('sm_homeworks', 'academic_id'), function ($q) use ($academicId) {
                $q->where('academic_id', $academicId);
            });

        $total = (clone $base)->count();
        $upcoming = (clone $base)
            ->whereDate('submission_date', '>=', Carbon::today()->toDateString())
            ->count();

        $evaluationPending = 0;
        if (Schema::hasTable('sm_homework_students')) {
            $evaluationPending = (int) DB::table('sm_homework_students as hs')
                ->join('sm_homeworks as h', 'h.id', '=', 'hs.homework_id')
                ->where('h.school_id', $schoolId)
                ->where('h.created_by', $userId)
                ->where(function ($q) {
                    $q->whereNull('hs.complete_status')
                        ->orWhere('hs.complete_status', '!=', 'C');
                })
                ->distinct('hs.homework_id')
                ->count('hs.homework_id');
        }

        return [
            'total' => $total,
            'upcoming' => $upcoming,
            'evaluation_pending' => $evaluationPending,
        ];
    }

    /**
     * @return array{pending:int,approved:int,total:int}
     */
    private function leaveStats(int $staffId, int $schoolId): array
    {
        $empty = ['pending' => 0, 'approved' => 0, 'total' => 0];
        if (!$staffId || !Schema::hasTable('sm_leave_requests')) {
            return $empty;
        }

        $rows = DB::table('sm_leave_requests')
            ->where('school_id', $schoolId)
            ->where('staff_id', $staffId)
            ->selectRaw("COUNT(*) as total,
                SUM(CASE WHEN approve_status = 'P' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN approve_status = 'A' THEN 1 ELSE 0 END) as approved")
            ->first();

        return [
            'total' => (int) ($rows->total ?? 0),
            'pending' => (int) ($rows->pending ?? 0),
            'approved' => (int) ($rows->approved ?? 0),
        ];
    }

    /**
     * @return array{present:int,absent:int,late:int,total:int,percent:float}
     */
    private function attendanceForPairs(Collection $pairs, int $schoolId, int $academicId, string $date): array
    {
        $empty = ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'percent' => 0.0];
        if ($pairs->isEmpty() || !Schema::hasTable('sm_student_attendances')) {
            return $empty;
        }

        $q = DB::table('sm_student_attendances as a')
            ->where('a.school_id', $schoolId)
            ->whereDate('a.attendance_date', $date)
            ->when($academicId && Schema::hasColumn('sm_student_attendances', 'academic_id'), function ($query) use ($academicId) {
                $query->where('a.academic_id', $academicId);
            });

        if (Schema::hasColumn('sm_student_attendances', 'class_id')) {
            $q->where(function ($w) use ($pairs) {
                foreach ($pairs as $pair) {
                    $w->orWhere(function ($inner) use ($pair) {
                        $inner->where('a.class_id', $pair->class_id)
                            ->where('a.section_id', $pair->section_id);
                    });
                }
            });
        } elseif (Schema::hasTable('student_records')) {
            $q->join('student_records as sr', 'sr.student_id', '=', 'a.student_id')
                ->where('sr.active_status', 1)
                ->where(function ($w) use ($pairs) {
                    foreach ($pairs as $pair) {
                        $w->orWhere(function ($inner) use ($pair) {
                            $inner->where('sr.class_id', $pair->class_id)
                                ->where('sr.section_id', $pair->section_id);
                        });
                    }
                });
        }

        $row = $q->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN a.attendance_type IN ('P','Present','present') THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN a.attendance_type IN ('A','Absent','absent') THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN a.attendance_type IN ('L','Late','late') THEN 1 ELSE 0 END) as late
            ")->first();

        $total = (int) ($row->total ?? 0);
        $present = (int) ($row->present ?? 0);

        return [
            'present' => $present,
            'absent' => (int) ($row->absent ?? 0),
            'late' => (int) ($row->late ?? 0),
            'total' => $total,
            'percent' => $total > 0 ? round(($present / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<int, array{label:string,route:?string,permission:?string,icon:string,desc:string}>
     */
    private function quickLinks(): array
    {
        $candidates = [
            [
                'label' => __('dashboard.card_student_attendance'),
                'route' => 'student_attendance',
                'permission' => 'student_attendance',
                'icon' => 'ti-check-box',
                'desc' => __('dashboard.take_class_attendance'),
            ],
            [
                'label' => __('dashboard.card_subject_attendance'),
                'route' => 'subject-wise-attendance',
                'permission' => 'subject-wise-attendance',
                'icon' => 'ti-bookmark-alt',
                'desc' => __('dashboard.subject_attendance'),
            ],
            [
                'label' => __('dashboard.card_homework_list'),
                'route' => 'homework-list',
                'permission' => 'homework-list',
                'icon' => 'ti-write',
                'desc' => __('dashboard.manage_homework'),
            ],
            [
                'label' => __('dashboard.card_add_homework'),
                'route' => 'add-homeworks',
                'permission' => 'add-homeworks',
                'icon' => 'ti-plus',
                'desc' => __('dashboard.assign_new_homework'),
            ],
            [
                'label' => __('dashboard.card_my_routine'),
                'route' => 'view-teacher-routine',
                'permission' => null, // dedicated teacher route, no RBAC middleware
                'icon' => 'ti-calendar',
                'desc' => __('dashboard.my_class_routine'),
            ],
            [
                'label' => __('dashboard.card_students'),
                'route' => 'student_list',
                'permission' => 'student_list',
                'icon' => 'ti-user',
                'desc' => __('dashboard.view_my_students'),
            ],
            [
                'label' => __('dashboard.card_exam_schedule'),
                'route' => 'exam_schedule',
                'permission' => 'exam_schedule',
                'icon' => 'ti-agenda',
                'desc' => __('dashboard.exam_timetable'),
            ],
            [
                'label' => __('dashboard.card_marks_register'),
                'route' => 'marks_register',
                'permission' => 'marks_register',
                'icon' => 'ti-pencil-alt',
                'desc' => __('dashboard.enter_marks'),
            ],
            [
                'label' => __('dashboard.card_study_material'),
                'route' => 'upload-content',
                'permission' => 'upload-content',
                'icon' => 'ti-files',
                'desc' => __('dashboard.share_materials'),
            ],
            [
                'label' => __('dashboard.card_apply_leave'),
                'route' => 'apply-leave',
                'permission' => 'apply-leave',
                'icon' => 'ti-shift-right',
                'desc' => __('dashboard.request_leave'),
            ],
            [
                'label' => __('dashboard.card_notices'),
                'route' => 'notice-list',
                'permissions' => ['notice-list', 'notice-board'],
                'icon' => 'ti-announcement',
                'desc' => __('dashboard.school_notices'),
            ],
            [
                'label' => __('dashboard.card_lesson_plan'),
                'route' => 'lesson.lesson-planner',
                'permission' => 'lesson.lesson-planner',
                'module' => 'Lesson',
                'icon' => 'ti-book',
                'desc' => __('dashboard.lesson_planning'),
            ],
            [
                'label' => __('dashboard.card_online_exam'),
                'route' => 'online-exam',
                'permission' => 'online-exam',
                'icon' => 'ti-desktop',
                'desc' => __('dashboard.online_assessments'),
            ],
        ];

        $links = [];
        foreach ($candidates as $item) {
            $route = $item['route'];
            if (!empty($item['module']) && function_exists('moduleStatusCheck') && !moduleStatusCheck($item['module'])) {
                continue;
            }
            if ($route && !Route::has($route)) {
                continue;
            }

            $allowed = true;
            if (!empty($item['permissions']) && is_array($item['permissions'])) {
                $allowed = false;
                foreach ($item['permissions'] as $perm) {
                    if (function_exists('userPermission') && userPermission($perm)) {
                        $allowed = true;
                        break;
                    }
                }
            } elseif (!empty($item['permission'])) {
                $allowed = !function_exists('userPermission') || userPermission($item['permission']);
            }

            if (!$allowed) {
                continue;
            }

            // Prefer teacher-specific routine when available
            if ($route === 'view-teacher-routine' && !Route::has('view-teacher-routine') && Route::has('teacher_class_routine_report')) {
                $route = 'teacher_class_routine_report';
            }

            $links[] = [
                'label' => $item['label'],
                'url' => route($route),
                'icon' => $item['icon'],
                'desc' => $item['desc'],
            ];
        }

        return $links;
    }

    /**
     * @return int[]
     */
    private function genderSetupIds(string $label): array
    {
        if (!Schema::hasTable('sm_base_setups')) {
            return [];
        }

        return DB::table('sm_base_setups')
            ->where('active_status', 1)
            ->where(function ($q) use ($label) {
                $q->where('base_setup_name', $label)
                    ->orWhere('base_setup_name', strtolower($label));
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
