<?php

namespace App\Console\Commands;

use App\Models\SchoolDailyMetric;
use App\SmClass;
use App\SmFeesPayment;
use App\SmSchool;
use App\SmStaff;
use App\SmStudent;
use App\SmStudentAttendance;
use App\Scopes\ActiveStatusSchoolScope;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CityAggregateMetrics extends Command
{
    protected $signature = 'city:aggregate-metrics {--date=} {--school=}';

    protected $description = 'Aggregate per-school KPIs into school_daily_metrics for the City dashboard';

    public function handle()
    {
        if (!Schema::hasTable('school_daily_metrics')) {
            $this->error('school_daily_metrics table missing. Run migrations first.');
            return 1;
        }

        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->toDateString()
            : Carbon::today()->toDateString();

        $query = SmSchool::query()->where('active_status', 1)
            ->whereIn('id', cityManagedSchoolIds() ?: [0]);

        if ($this->option('school')) {
            $query = SmSchool::query()->where('id', (int) $this->option('school'));
        }

        $schools = $query->get();
        $this->info("Aggregating metrics for {$schools->count()} school(s) on {$date}");

        foreach ($schools as $school) {
            $sid = (int) $school->id;

            $studentsTotal = $this->countScoped(SmStudent::class, $sid);
            $studentsActive = $this->countScoped(SmStudent::class, $sid, ['active_status' => 1]);
            $staffTotal = $this->countStaff($sid);
            $classesTotal = $this->countClasses($sid);

            $attendancePresent = 0;
            $attendanceTotal = 0;
            if (Schema::hasTable('sm_student_attendances')) {
                $attQ = SmStudentAttendance::withoutGlobalScopes()
                    ->where('school_id', $sid)
                    ->whereDate('attendance_date', $date);
                $attendanceTotal = (clone $attQ)->count();
                $attendancePresent = (clone $attQ)->whereIn('attendance_type', ['P', 'Present', 'present', 1, '1'])->count();
                // Fallback: many installs use 'P' only
                if ($attendancePresent === 0 && $attendanceTotal > 0) {
                    $attendancePresent = (clone $attQ)->where('attendance_type', 'P')->count();
                }
            }

            $feesCollected = 0;
            $feesDue = 0;
            if (Schema::hasTable('sm_fees_payments')) {
                $feesCollected = (float) SmFeesPayment::withoutGlobalScopes()
                    ->where('school_id', $sid)
                    ->where('active_status', 1)
                    ->sum('amount');
            }

            SchoolDailyMetric::updateOrCreate(
                ['school_id' => $sid, 'metric_date' => $date],
                [
                    'students_total' => $studentsTotal,
                    'students_active' => $studentsActive,
                    'staff_total' => $staffTotal,
                    'attendance_present' => $attendancePresent,
                    'attendance_total' => $attendanceTotal,
                    'fees_collected' => $feesCollected,
                    'fees_due' => $feesDue,
                    'exams_pass_rate' => null,
                    'classes_total' => $classesTotal,
                ]
            );

            Cache::forget('city_dashboard_' . $sid);
            $this->line("  School #{$sid} {$school->school_name}: students={$studentsActive}/{$studentsTotal}, staff={$staffTotal}");
        }

        Cache::forget('city_dashboard_payload');
        $this->info('Done.');
        return 0;
    }

    private function countScoped(string $modelClass, int $schoolId, array $extra = []): int
    {
        if (!class_exists($modelClass) || !Schema::hasTable((new $modelClass)->getTable())) {
            return 0;
        }

        $q = $modelClass::withoutGlobalScopes()->where('school_id', $schoolId);
        foreach ($extra as $k => $v) {
            $q->where($k, $v);
        }
        return (int) $q->count();
    }

    private function countStaff(int $schoolId): int
    {
        if (!Schema::hasTable('sm_staffs')) {
            return 0;
        }
        return (int) SmStaff::withoutGlobalScope(ActiveStatusSchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->where('role_id', '!=', 1)
            ->count();
    }

    private function countClasses(int $schoolId): int
    {
        if (!Schema::hasTable('sm_classes')) {
            return 0;
        }
        return (int) SmClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->count();
    }
}
