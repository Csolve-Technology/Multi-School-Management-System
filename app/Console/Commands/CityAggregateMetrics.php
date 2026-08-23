<?php

namespace App\Console\Commands;

use App\Models\SchoolDailyMetric;
use App\Services\CityExamAggregator;
use App\SmClass;
use App\SmFeesPayment;
use App\SmParent;
use App\SmSchool;
use App\SmSection;
use App\SmStaff;
use App\SmStudent;
use App\SmStudentAttendance;
use App\Scopes\ActiveStatusSchoolScope;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CityAggregateMetrics extends Command
{
    protected $signature = 'city:aggregate-metrics {--date=} {--school=} {--days=1} {--exam=} {--skip-exam}';

    protected $description = 'Aggregate per-school ops, exam, and promotion KPIs for the City dashboard';

    /** @var array<string, int[]> */
    private $genderIds = [];

    public function handle()
    {
        if (!Schema::hasTable('school_daily_metrics')) {
            $this->error('school_daily_metrics table missing. Run migrations first.');
            return 1;
        }

        $end = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : Carbon::today();

        $days = max(1, (int) $this->option('days'));

        $query = SmSchool::query()->where('active_status', 1)
            ->whereIn('id', cityManagedSchoolIds() ?: [0]);

        if ($this->option('school')) {
            $query = SmSchool::query()->where('id', (int) $this->option('school'));
        }

        $schools = $query->get();
        $this->info("Aggregating metrics for {$schools->count()} school(s), {$days} day(s) ending {$end->toDateString()}");

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $end->copy()->subDays($i)->toDateString();
            foreach ($schools as $school) {
                $this->aggregateSchool($school, $date);
            }
        }

        if (!$this->option('skip-exam')) {
            $examFilter = $this->option('exam');
            $exam = new CityExamAggregator();
            foreach ($schools as $school) {
                $n = $exam->aggregateSchool($school, $examFilter);
                $this->line("  Exam/promotion snapshots for {$school->school_name}: {$n} exam term(s)");
            }
        }

        Cache::forget('city_dashboard_payload');
        $this->info('Done.');
        return 0;
    }

    private function aggregateSchool(SmSchool $school, string $date): void
    {
        $sid = (int) $school->id;

        $studentsTotal = $this->countScoped(SmStudent::class, $sid);
        $studentsActive = $this->countScoped(SmStudent::class, $sid, ['active_status' => 1]);
        $studentsMale = $this->countStudentsByGender($sid, 'Male');
        $studentsFemale = $this->countStudentsByGender($sid, 'Female');
        $parentsTotal = $this->countScoped(SmParent::class, $sid, ['active_status' => 1]);
        $teachersTotal = $this->countStaff($sid, [4], true);
        $staffTotal = $this->countStaff($sid, [1, 4], false);
        $classesTotal = $this->countScoped(SmClass::class, $sid, ['active_status' => 1]);
        $sectionsTotal = $this->countScoped(SmSection::class, $sid, ['active_status' => 1]);

        $attendance = $this->attendanceCounts($sid, $date, $date);
        $attendance7d = $this->attendanceCounts($sid, Carbon::parse($date)->subDays(6)->toDateString(), $date);

        $feesCollected = $this->feesCollectedOnDate($sid, $date);
        $feesDue = $this->feesDue($sid);

        $payload = [
            'students_total' => $studentsTotal,
            'students_active' => $studentsActive,
            'staff_total' => $staffTotal,
            'attendance_present' => $attendance['present'],
            'attendance_total' => $attendance['total'],
            'fees_collected' => $feesCollected,
            'fees_due' => $feesDue,
            'exams_pass_rate' => null,
            'classes_total' => $classesTotal,
        ];

        if (Schema::hasColumn('school_daily_metrics', 'students_male')) {
            $payload['students_male'] = $studentsMale;
            $payload['students_female'] = $studentsFemale;
            $payload['parents_total'] = $parentsTotal;
            $payload['teachers_total'] = $teachersTotal;
            $payload['sections_total'] = $sectionsTotal;
            $payload['attendance_7d_present'] = $attendance7d['present'];
            $payload['attendance_7d_total'] = $attendance7d['total'];
        }

        SchoolDailyMetric::updateOrCreate(
            ['school_id' => $sid, 'metric_date' => $date],
            $payload
        );

        Cache::forget('city_dashboard_' . $sid);
        $this->line("  {$date} School #{$sid} {$school->school_name}: students={$studentsActive}/{$studentsTotal}, teachers={$teachersTotal}, staff={$staffTotal}");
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

    private function countStudentsByGender(int $schoolId, string $genderName): int
    {
        if (!Schema::hasTable('sm_students')) {
            return 0;
        }

        $ids = $this->genderSetupIds($genderName);
        if (!$ids) {
            return 0;
        }

        return (int) SmStudent::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereIn('gender_id', $ids)
            ->count();
    }

    /**
     * @return int[]
     */
    private function genderSetupIds(string $name): array
    {
        if (isset($this->genderIds[$name])) {
            return $this->genderIds[$name];
        }

        if (!Schema::hasTable('sm_base_setups')) {
            $this->genderIds[$name] = $name === 'Male' ? [1] : [2];
            return $this->genderIds[$name];
        }

        $ids = DB::table('sm_base_setups')
            ->where('base_setup_name', $name)
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        if (!$ids) {
            $ids = $name === 'Male' ? [1] : [2];
        }

        $this->genderIds[$name] = $ids;
        return $ids;
    }

    /**
     * @param int[] $roleIds
     */
    private function countStaff(int $schoolId, array $roleIds, bool $include): int
    {
        if (!Schema::hasTable('sm_staffs')) {
            return 0;
        }

        $q = SmStaff::withoutGlobalScope(ActiveStatusSchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('active_status', 1);

        if ($include) {
            $q->whereIn('role_id', $roleIds);
        } else {
            $q->whereNotIn('role_id', $roleIds);
        }

        return (int) $q->count();
    }

    /**
     * @return array{present:int,total:int}
     */
    private function attendanceCounts(int $schoolId, string $from, string $to): array
    {
        $empty = ['present' => 0, 'total' => 0];
        if (!Schema::hasTable('sm_student_attendances')) {
            return $empty;
        }

        $q = SmStudentAttendance::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to);

        $total = (clone $q)->count();
        $present = (clone $q)->whereIn('attendance_type', ['P', 'Present', 'present', 1, '1'])->count();

        return ['present' => $present, 'total' => $total];
    }

    private function feesCollectedOnDate(int $schoolId, string $date): float
    {
        if (!Schema::hasTable('sm_fees_payments')) {
            return 0;
        }

        return (float) SmFeesPayment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->whereDate('payment_date', $date)
            ->sum('amount');
    }

    private function feesDue(int $schoolId): float
    {
        if (!Schema::hasTable('sm_fees_assigns')) {
            return 0;
        }

        $assignedQuery = DB::table('sm_fees_assigns')
            ->where('school_id', $schoolId)
            ->where('active_status', 1);

        $assigned = (float) $assignedQuery->sum('fees_amount');
        if (Schema::hasColumn('sm_fees_assigns', 'applied_discount')) {
            $assigned -= (float) DB::table('sm_fees_assigns')
                ->where('school_id', $schoolId)
                ->where('active_status', 1)
                ->sum('applied_discount');
        }

        $paid = 0.0;
        if (Schema::hasTable('sm_fees_payments')) {
            $paid = (float) DB::table('sm_fees_payments')
                ->where('school_id', $schoolId)
                ->where('active_status', 1)
                ->sum('amount');
            if (Schema::hasColumn('sm_fees_payments', 'discount_amount')) {
                $paid += (float) DB::table('sm_fees_payments')
                    ->where('school_id', $schoolId)
                    ->where('active_status', 1)
                    ->sum('discount_amount');
            }
        }

        return max(0, round($assigned - $paid, 2));
    }
}
