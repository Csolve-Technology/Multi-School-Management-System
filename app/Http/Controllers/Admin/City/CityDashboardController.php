<?php

namespace App\Http\Controllers\Admin\City;

use App\Http\Controllers\Controller;
use App\Models\BreakGlassLog;
use App\Models\Organization;
use App\Models\SchoolDailyMetric;
use App\SmSchool;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CityDashboardController extends Controller
{
    public function index()
    {
        $allowed = cityAllowedSchoolIds();
        $date = Carbon::today()->toDateString();

        $metrics = SchoolDailyMetric::with('school')
            ->where('metric_date', $date)
            ->when(count($allowed), function ($q) use ($allowed) {
                $q->whereIn('school_id', $allowed);
            }, function ($q) {
                // Superadmin with no org assignment sees every city managed school
                if (isPlatformSuperAdmin()) {
                    $q->whereIn('school_id', cityManagedSchoolIds() ?: [0]);
                } else {
                    $q->whereRaw('1=0');
                }
            })
            ->get();

        // Fallback: if no metrics for today, use latest per school
        if ($metrics->isEmpty()) {
            $schoolIds = count($allowed) ? $allowed : cityManagedSchoolIds();

            $latestIds = SchoolDailyMetric::select(DB::raw('MAX(id) as id'))
                ->whereIn('school_id', $schoolIds ?: [0])
                ->groupBy('school_id')
                ->pluck('id');

            $metrics = SchoolDailyMetric::with('school')->whereIn('id', $latestIds)->get();
        }

        $totals = [
            'schools' => $metrics->count(),
            'students_active' => $metrics->sum('students_active'),
            'students_total' => $metrics->sum('students_total'),
            'staff_total' => $metrics->sum('staff_total'),
            'fees_collected' => $metrics->sum('fees_collected'),
            'attendance_present' => $metrics->sum('attendance_present'),
            'attendance_total' => $metrics->sum('attendance_total'),
            'classes_total' => $metrics->sum('classes_total'),
        ];
        $totals['attendance_rate'] = $totals['attendance_total']
            ? round(($totals['attendance_present'] / $totals['attendance_total']) * 100, 1)
            : null;

        $breakGlass = activeBreakGlass();
        $orgs = cityOrganizationsForUser();

        return view('backEnd.city.dashboard', compact('metrics', 'totals', 'date', 'breakGlass', 'orgs'));
    }

    public function schools()
    {
        $allowed = cityAllowedSchoolIds();
        $schools = SmSchool::with('organization')
            ->whereIn('id', count($allowed) ? $allowed : (cityManagedSchoolIds() ?: [0]))
            ->where('active_status', 1)
            ->orderBy('school_name')
            ->get();

        return view('backEnd.city.schools', compact('schools'));
    }

    public function export(Request $request)
    {
        $allowed = cityAllowedSchoolIds();
        $date = $request->get('date', Carbon::today()->toDateString());

        $metrics = SchoolDailyMetric::with('school')
            ->where('metric_date', $date)
            ->when(count($allowed), function ($q) use ($allowed) {
                $q->whereIn('school_id', $allowed);
            })
            ->get();

        $filename = 'city-metrics-' . $date . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($metrics) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'School', 'Domain', 'Students Active', 'Students Total', 'Staff',
                'Classes', 'Attendance Present', 'Attendance Total', 'Attendance %', 'Fees Collected',
            ]);
            foreach ($metrics as $m) {
                fputcsv($out, [
                    optional($m->school)->school_name,
                    optional($m->school)->domain,
                    $m->students_active,
                    $m->students_total,
                    $m->staff_total,
                    $m->classes_total,
                    $m->attendance_present,
                    $m->attendance_total,
                    $m->attendanceRate(),
                    $m->fees_collected,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function enterSchool(Request $request, $schoolId)
    {
        $request->validate([
            'reason' => 'required|string|min:10|max:1000',
        ]);

        $schoolId = (int) $schoolId;
        $allowed = cityAllowedSchoolIds();
        $isSuper = Auth::user()->role_id == 1 && Auth::user()->is_administrator == 'yes';

        if (!$isSuper && !in_array($schoolId, $allowed, true)) {
            Toastr::error('School is outside your organization.', 'Denied');
            return redirect()->back();
        }

        $school = SmSchool::find($schoolId);
        if (!$school || !in_array($schoolId, cityManagedSchoolIds(), true)) {
            Toastr::error('Invalid school.', 'Failed');
            return redirect()->back();
        }

        if ($schoolId === (int) Auth::user()->school_id) {
            Toastr::error('You are already inside this tenant.', 'Failed');
            return redirect()->back();
        }

        // Close any open session first
        $this->endBreakGlassInternal();

        $ttl = (int) config('city.break_glass_ttl_minutes', 60);
        $log = BreakGlassLog::create([
            'city_user_id' => Auth::id(),
            'school_id' => $schoolId,
            'reason' => $request->reason,
            'started_at' => now(),
            'expires_at' => now()->addMinutes($ttl),
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        session([
            'break_glass_log_id' => $log->id,
            'break_glass_school_id' => $schoolId,
            'isSchoolAdmin' => true,
        ]);
        cityForgetTenantSessionCache();

        // Bind school tenant for subsequent requests when Saas scopes check session
        if (app()->bound('school')) {
            app()->forgetInstance('school');
        }
        app()->instance('school', $school);

        Toastr::success("Break-glass started for {$school->school_name}. Expires in {$ttl} minutes.", 'Success');
        return redirect('admin-dashboard');
    }

    public function exitSchool()
    {
        $this->endBreakGlassInternal();
        session(['isSchoolAdmin' => false]);
        cityForgetTenantSessionCache();

        $platform = SmSchool::find(cityPlatformSchoolId());
        if ($platform) {
            if (app()->bound('school')) {
                app()->forgetInstance('school');
            }
            app()->instance('school', $platform);
        }

        Toastr::success('Returned to City Education Office (read-only).', 'Success');
        return redirect()->route('city.dashboard');
    }

    public function auditLog()
    {
        $allowed = cityAllowedSchoolIds();
        $logs = BreakGlassLog::with(['cityUser', 'school'])
            ->when(count($allowed) && !(Auth::user()->role_id == 1 && Auth::user()->is_administrator == 'yes'), function ($q) use ($allowed) {
                $q->whereIn('school_id', $allowed);
            })
            ->orderByDesc('started_at')
            ->paginate(50);

        return view('backEnd.city.audit', compact('logs'));
    }

    private function endBreakGlassInternal(): void
    {
        $logId = session('break_glass_log_id');
        if ($logId) {
            BreakGlassLog::where('id', $logId)->whereNull('ended_at')->update(['ended_at' => now()]);
        }
        session()->forget(['break_glass_log_id', 'break_glass_school_id']);
    }
}
