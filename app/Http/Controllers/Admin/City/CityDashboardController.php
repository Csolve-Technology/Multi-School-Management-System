<?php

namespace App\Http\Controllers\Admin\City;

use App\Http\Controllers\Controller;
use App\Models\BreakGlassLog;
use App\Models\CityExamTopPerformer;
use App\Models\Organization;
use App\Models\SchoolDailyMetric;
use App\Models\SchoolExamMetric;
use App\Models\SchoolPromotionMetric;
use App\Services\CityLiveDashboard;
use App\Services\CityTenantProvisioner;
use App\SmFeesPayment;
use App\SmGeneralSettings;
use App\SmSchool;
use App\SmStudent;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CityDashboardController extends Controller
{
    public function index(Request $request)
    {
        $live = $this->livePayload($request);
        $metrics = $live['metrics'];
        $feesMtdBySchool = $live['feesMtdBySchool'];
        $examBySchool = $live['examBySchool'];
        $promoBySchool = $live['promoBySchool'];
        $date = $live['filters']['date'];
        $academicYear = $live['filters']['academic_year'];
        $examTerm = $live['filters']['exam_term'];
        $schoolId = $live['filters']['school_id'];
        $level = $live['filters']['level'];
        $className = $live['filters']['class_name'];
        $gender = $live['filters']['gender'];
        $usingLatestFallback = false;
        $trend = $live['trend'];
        $academicYearOptions = $live['academicYearOptions'];
        $examTermOptions = $live['examTermOptions'];
        $schoolOptions = $live['schoolOptions'];
        $levelOptions = $live['levelOptions'];
        $classOptions = $live['classOptions'];
        $cityTop5 = $live['cityTop5'];
        $filterQuery = $live['filters'];

        $totals = [
            'schools' => $metrics->count(),
            'students_active' => $metrics->sum('students_active'),
            'students_total' => $metrics->sum('students_total'),
            'students_male' => $metrics->sum('students_male'),
            'students_female' => $metrics->sum('students_female'),
            'parents_total' => $metrics->sum('parents_total'),
            'teachers_total' => $metrics->sum('teachers_total'),
            'staff_total' => $metrics->sum('staff_total'),
            'fees_collected' => $metrics->sum('fees_collected'),
            'fees_collected_mtd' => array_sum($feesMtdBySchool),
            'fees_due' => $metrics->sum('fees_due'),
            'attendance_present' => $metrics->sum('attendance_present'),
            'attendance_total' => $metrics->sum('attendance_total'),
            'attendance_7d_present' => $metrics->sum('attendance_7d_present'),
            'attendance_7d_total' => $metrics->sum('attendance_7d_total'),
            'classes_total' => $metrics->sum('classes_total'),
            'sections_total' => $metrics->sum('sections_total'),
        ];
        $totals['attendance_rate'] = $totals['attendance_total']
            ? round(($totals['attendance_present'] / $totals['attendance_total']) * 100, 1)
            : null;
        $totals['attendance_7d_rate'] = $totals['attendance_7d_total']
            ? round(($totals['attendance_7d_present'] / $totals['attendance_7d_total']) * 100, 1)
            : null;
        $totals['student_teacher_ratio'] = $totals['teachers_total']
            ? round($totals['students_active'] / $totals['teachers_total'], 1)
            : null;

        $ranks = $this->computeRanks($metrics, $examBySchool, $promoBySchool, $feesMtdBySchool);

        $examRows = $examBySchool->filter();
        $promoRows = $promoBySchool->filter(function ($p) {
            return $p && $p->hasData();
        });
        $totals['avg_gpa'] = $this->weightedAvg($examRows, 'avg_gpa', 'students_examined');
        $totals['avg_marks_percent'] = $this->weightedAvg($examRows, 'avg_marks_percent', 'students_examined');
        $totals['exams_pass_rate'] = $this->weightedAvg($examRows, 'exams_pass_rate', 'students_examined');
        $totals['promotion_rate'] = $this->weightedAvg($promoRows, 'promotion_rate', function ($p) {
            return (int) $p->promoted_count + (int) $p->failed_count;
        });
        $totals['students_examined'] = $examRows->sum('students_examined');

        $glance = $this->glanceLeaders($metrics, $examBySchool, $promoBySchool, $ranks);
        $rankBoards = $this->rankBoards($metrics, $examBySchool, $promoBySchool, $ranks);

        $breakGlass = activeBreakGlass();
        $orgs = cityOrganizationsForUser();

        return view('backEnd.city.dashboard', compact(
            'metrics',
            'totals',
            'date',
            'breakGlass',
            'orgs',
            'feesMtdBySchool',
            'usingLatestFallback',
            'trend',
            'academicYear',
            'examTerm',
            'academicYearOptions',
            'examTermOptions',
            'examBySchool',
            'promoBySchool',
            'ranks',
            'glance',
            'rankBoards',
            'cityTop5',
            'schoolId',
            'level',
            'className',
            'gender',
            'schoolOptions',
            'levelOptions',
            'classOptions',
            'filterQuery'
        ));
    }

    public function schools(Request $request)
    {
        $allowed = cityAllowedSchoolIds();
        $ids = count($allowed) ? $allowed : (cityManagedSchoolIds() ?: [0]);
        $q = trim((string) $request->query('q', ''));
        $level = strtolower(trim((string) $request->query('level', '')));
        if (!in_array($level, ['secondary', 'primary', 'preprimary', 'other'], true)) {
            $level = '';
        }

        $schools = SmSchool::with('organization')
            ->whereIn('id', $ids)
            ->where('active_status', 1)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(function ($w) use ($like) {
                    $w->where('school_name', 'like', $like)
                        ->orWhere('domain', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('school_name')
            ->get();

        if ($level !== '') {
            $schools = $schools->filter(function ($school) use ($level) {
                return $this->directoryLevel($school->school_name) === $level;
            })->values();
        }

        $counts = (new CityLiveDashboard())->directoryCounts($schools->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all());
        $canOnboard = cityCanOnboardSchools();
        $canManage = $canOnboard;

        return view('backEnd.city.schools', compact('schools', 'counts', 'canOnboard', 'canManage', 'q', 'level'));
    }

    private function directoryLevel(string $name): string
    {
        $n = strtolower($name);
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

    public function onboardForm()
    {
        if (!cityCanOnboardSchools()) {
            Toastr::error('Only organization admins can onboard schools.', 'Denied');
            return redirect()->route('city.schools');
        }

        $organizations = Organization::whereIn('id', cityAdminOrganizationIds() ?: [0])
            ->where('active_status', 1)
            ->orderBy('name')
            ->get();
        $templates = SmSchool::whereIn('id', cityManagedSchoolIds() ?: [0])
            ->orderBy('school_name')
            ->get(['id', 'school_name', 'domain']);
        $defaultOrg = $organizations->firstWhere('type', 'city') ?: $organizations->first();
        $defaultTemplate = cityTemplateSchoolId();

        return view('backEnd.city.school-onboard', compact(
            'organizations',
            'templates',
            'defaultOrg',
            'defaultTemplate'
        ));
    }

    public function onboardStore(Request $request)
    {
        if (!cityCanOnboardSchools()) {
            Toastr::error('Only organization admins can onboard schools.', 'Denied');
            return redirect()->route('city.schools');
        }

        $adminOrgIds = cityAdminOrganizationIds();
        $managedIds = cityManagedSchoolIds();

        $request->validate([
            'name' => 'required|string|max:200',
            'domain' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
            'year' => 'nullable|string|max:16',
            'org_id' => 'required|integer',
            'template' => 'nullable|integer',
        ]);

        $orgId = (int) $request->org_id;
        if (!in_array($orgId, $adminOrgIds, true)) {
            Toastr::error('You can only onboard into an organization you administer.', 'Denied');
            return redirect()->back()->withInput();
        }

        $domain = Str::slug($request->domain, '');
        if ($domain === '') {
            Toastr::error('Domain must contain at least one letter or number.', 'Failed');
            return redirect()->back()->withInput();
        }
        if (SmSchool::where('domain', $domain)->exists()) {
            Toastr::error("Domain '{$domain}' already exists.", 'Failed');
            return redirect()->back()->withInput();
        }

        $template = (int) ($request->template ?: cityTemplateSchoolId());
        if ($template && !in_array($template, $managedIds, true) && $template !== cityPlatformSchoolId()) {
            Toastr::error('Template school is outside your organization.', 'Denied');
            return redirect()->back()->withInput();
        }

        try {
            $result = (new CityTenantProvisioner())->onboard([
                'name' => $request->name,
                'domain' => $domain,
                'email' => $request->email,
                'password' => $request->password,
                'org_id' => $orgId,
                'phone' => $request->phone,
                'address' => $request->address,
                'year' => $request->year ?: date('Y'),
                'template' => $template,
            ]);
        } catch (\Throwable $e) {
            Toastr::error($e->getMessage(), 'Failed');
            return redirect()->back()->withInput();
        }

        $school = $result['school'];
        Artisan::call('city:sync-permissions', ['--school' => $school->id, '--from' => $template]);
        Artisan::call('city:aggregate-metrics', ['--school' => $school->id]);
        Cache::forget('city_allowed_schools_' . Auth::id());

        Log::info('city.school.onboard', [
            'actor' => Auth::id(),
            'school_id' => $school->id,
            'domain' => $school->domain,
            'org_id' => $orgId,
        ]);
        if (function_exists('cityLogAdminAction')) {
            cityLogAdminAction('onboard', (int) $school->id, [
                'domain' => $school->domain,
                'org_id' => $orgId,
                'template' => $template,
            ]);
        }

        Toastr::success("School created. Admin login {$result['email']}. Give the password to the school admin now; it is not shown again.", 'Success');
        return redirect()->route('city.schools.show', $school->id)
            ->with('onboarded_credentials', [
                'email' => $result['email'],
                'password' => $result['password'],
                'domain' => $school->domain,
            ]);
    }

    public function configureForm($schoolId)
    {
        $school = $this->configurableSchool((int) $schoolId);
        if (!$school) {
            return redirect()->route('city.schools');
        }

        return view('backEnd.city.school-configure', compact('school'));
    }

    public function configureUpdate(Request $request, $schoolId)
    {
        $school = $this->configurableSchool((int) $schoolId);
        if (!$school) {
            return redirect()->route('city.schools');
        }

        $request->validate([
            'school_name' => 'required|string|max:200',
            'domain' => 'required|string|max:191',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
            'active_status' => 'required|in:0,1',
        ]);

        $domain = Str::slug($request->domain, '');
        if ($domain === '') {
            Toastr::error('Domain must contain at least one letter or number.', 'Failed');
            return redirect()->back()->withInput();
        }
        if (SmSchool::where('domain', $domain)->where('id', '!=', $school->id)->exists()) {
            Toastr::error("Domain '{$domain}' already exists.", 'Failed');
            return redirect()->back()->withInput();
        }

        $school->school_name = $request->school_name;
        $school->domain = $domain;
        $school->phone = $request->phone;
        $school->address = $request->address;
        $school->active_status = (int) $request->active_status;
        $school->save();

        $gs = SmGeneralSettings::where('school_id', $school->id)->first();
        if ($gs) {
            $gs->school_name = $school->school_name;
            $gs->phone = $school->phone;
            $gs->address = $school->address;
            $gs->save();
        }

        Log::info('city.school.configure', [
            'actor' => Auth::id(),
            'school_id' => $school->id,
            'domain' => $school->domain,
            'active_status' => $school->active_status,
        ]);
        if (function_exists('cityLogAdminAction')) {
            cityLogAdminAction('configure', (int) $school->id, [
                'domain' => $school->domain,
                'active_status' => $school->active_status,
            ]);
        }

        Toastr::success('School details updated.', 'Success');
        return redirect()->route('city.schools.show', $school->id);
    }

    public function destroySchool(Request $request, $schoolId)
    {
        $school = $this->configurableSchool((int) $schoolId);
        if (!$school) {
            return redirect()->route('city.schools');
        }

        if ((int) $school->id === cityTemplateSchoolId()) {
            Toastr::error('The template school cannot be deleted.', 'Denied');
            return redirect()->route('city.schools.show', $school->id);
        }

        $request->validate([
            'confirm_name' => 'required|string|max:200',
        ]);

        if (trim($request->confirm_name) !== trim($school->school_name)) {
            Toastr::error('Confirmation name did not match. School was not deleted.', 'Failed');
            return redirect()->route('city.schools.show', $school->id);
        }

        if (Schema::hasTable('break_glass_logs')) {
            $openSession = BreakGlassLog::where('school_id', $school->id)->whereNull('ended_at')->exists();
            if ($openSession) {
                Toastr::error('Close any active break-glass session for this school before deleting.', 'Denied');
                return redirect()->route('city.schools.show', $school->id);
            }
        }

        $studentCount = Schema::hasTable('sm_students')
            ? SmStudent::withoutGlobalScopes()->where('school_id', $school->id)->count()
            : 0;

        if ($studentCount > 0 && !$request->boolean('confirm_force')) {
            Toastr::error("This school has {$studentCount} student record(s). Check “Remove anyway” to deactivate it.", 'Denied');
            return redirect()->route('city.schools.show', $school->id);
        }

        $oldDomain = $school->domain;
        $school->active_status = 0;
        $school->domain = $oldDomain . '_removed_' . $school->id . '_' . time();
        $school->save();

        if (Schema::hasTable('users')) {
            User::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->update(['active_status' => 0]);
        }

        Cache::forget('city_allowed_schools_' . Auth::id());

        Log::info('city.school.delete', [
            'actor' => Auth::id(),
            'school_id' => $school->id,
            'old_domain' => $oldDomain,
            'student_count' => $studentCount,
        ]);
        if (function_exists('cityLogAdminAction')) {
            cityLogAdminAction('delete', (int) $school->id, [
                'old_domain' => $oldDomain,
                'student_count' => $studentCount,
            ]);
        }

        Toastr::success('School deactivated and removed from the city list. Domain key was freed for reuse.', 'Success');
        return redirect()->route('city.schools');
    }

    public function show(Request $request, $schoolId)
    {
        $schoolId = (int) $schoolId;
        if (!cityCanViewSchool($schoolId) || !in_array($schoolId, $this->dashboardSchoolIds(), true)) {
            Toastr::error('School is outside your organization.', 'Denied');
            return redirect()->route('city.schools');
        }

        $school = SmSchool::with('organization')->find($schoolId);
        if (!$school) {
            Toastr::error('School not found.', 'Failed');
            return redirect()->route('city.schools');
        }

        $live = $this->livePayload($request, [$schoolId]);
        $date = $live['filters']['date'];
        $academicYear = $live['filters']['academic_year'];
        $examTerm = $live['filters']['exam_term'];
        $className = $live['filters']['class_name'];
        $gender = $live['filters']['gender'];
        $daily = $live['metrics']->first();
        $trend = $live['trend'];
        $exam = $live['examBySchool']->get($schoolId);
        $promo = $live['promoBySchool']->get($schoolId);
        $examHistory = $live['examHistory'];
        $topByClass = $live['topByClass'];
        $academicYearOptions = $live['academicYearOptions'];
        $examTermOptions = $live['examTermOptions'];
        $classOptions = $live['classOptions'];
        $filterQuery = $live['filters'];
        $profile = (new CityLiveDashboard())->schoolProfile($schoolId, $filterQuery);
        $canManage = cityCanOnboardSchools();
        $studentCount = Schema::hasTable('sm_students')
            ? SmStudent::withoutGlobalScopes()->where('school_id', $schoolId)->count()
            : 0;

        return view('backEnd.city.school-show', compact(
            'school',
            'date',
            'daily',
            'trend',
            'exam',
            'promo',
            'examHistory',
            'topByClass',
            'academicYear',
            'examTerm',
            'academicYearOptions',
            'examTermOptions',
            'classOptions',
            'className',
            'gender',
            'filterQuery',
            'profile',
            'canManage',
            'studentCount'
        ));
    }

    public function export(Request $request)
    {
        $catalog = $this->exportColumnCatalog();
        $selected = array_values(array_intersect(array_keys($catalog), (array) $request->input('columns', [])));
        $filters = [
            'date' => $request->get('date', ''),
            'academic_year' => $request->get('academic_year', ''),
            'exam_term' => $request->get('exam_term', ''),
            'school_id' => $request->get('school_id', ''),
            'level' => $request->get('level', ''),
            'class_name' => $request->get('class_name', ''),
            'gender' => $request->get('gender', ''),
        ];

        if (!$request->boolean('download') || $selected === []) {
            return view('backEnd.city.export', [
                'catalog' => $catalog,
                'checked' => $request->boolean('download') ? $selected : array_keys($catalog),
                'filters' => $filters,
                'needsChoice' => $request->boolean('download') && $selected === [],
            ]);
        }

        $live = $this->livePayload($request);
        $date = $live['filters']['date'];
        $feesMtdBySchool = $live['feesMtdBySchool'];
        $metrics = $live['metrics'];
        $examBySchool = $live['examBySchool'];
        $promoBySchool = $live['promoBySchool'];
        $ranks = $this->computeRanks($metrics, $examBySchool, $promoBySchool, $feesMtdBySchool);
        $labels = array_map(function ($key) use ($catalog) {
            return $catalog[$key]['label'];
        }, $selected);

        $filename = 'city-metrics-' . $date . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($metrics, $feesMtdBySchool, $examBySchool, $promoBySchool, $ranks, $selected, $labels) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $labels);
            foreach ($metrics as $m) {
                $exam = $examBySchool->get($m->school_id);
                $promo = $promoBySchool->get($m->school_id);
                $row = $this->exportMetricRow($m, $exam, $promo, $feesMtdBySchool[$m->school_id] ?? 0, $ranks);
                $line = [];
                foreach ($selected as $key) {
                    $line[] = $row[$key] ?? '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * @return array<string, array{group: string, label: string}>
     */
    private function exportColumnCatalog(): array
    {
        return [
            'school' => ['group' => 'School', 'label' => 'School'],
            'domain' => ['group' => 'School', 'label' => 'Domain'],
            'students_active' => ['group' => 'Enrolment', 'label' => 'Students Active'],
            'students_total' => ['group' => 'Enrolment', 'label' => 'Students Total'],
            'students_male' => ['group' => 'Enrolment', 'label' => 'Students Male'],
            'students_female' => ['group' => 'Enrolment', 'label' => 'Students Female'],
            'parents' => ['group' => 'Enrolment', 'label' => 'Parents'],
            'teachers' => ['group' => 'Enrolment', 'label' => 'Teachers'],
            'staff' => ['group' => 'Enrolment', 'label' => 'Other Staff'],
            'ratio' => ['group' => 'Enrolment', 'label' => 'Student-Teacher Ratio'],
            'classes' => ['group' => 'Enrolment', 'label' => 'Classes'],
            'sections' => ['group' => 'Enrolment', 'label' => 'Sections'],
            'attendance_present' => ['group' => 'Attendance', 'label' => 'Attendance Present'],
            'attendance_total' => ['group' => 'Attendance', 'label' => 'Attendance Total'],
            'attendance_rate' => ['group' => 'Attendance', 'label' => 'Attendance %'],
            'attendance_7d_present' => ['group' => 'Attendance', 'label' => 'Attendance 7d Present'],
            'attendance_7d_total' => ['group' => 'Attendance', 'label' => 'Attendance 7d Total'],
            'attendance_7d_rate' => ['group' => 'Attendance', 'label' => 'Attendance 7d %'],
            'fees_day' => ['group' => 'Fees', 'label' => 'Fees Collected (day)'],
            'fees_mtd' => ['group' => 'Fees', 'label' => 'Fees Collected (MTD)'],
            'fees_due' => ['group' => 'Fees', 'label' => 'Fees Due'],
            'exam_term' => ['group' => 'Exams', 'label' => 'Exam term'],
            'students_examined' => ['group' => 'Exams', 'label' => 'Students examined'],
            'avg_gpa' => ['group' => 'Exams', 'label' => 'Avg GPA'],
            'avg_marks' => ['group' => 'Exams', 'label' => 'Avg marks %'],
            'pass_rate' => ['group' => 'Exams', 'label' => 'Pass rate'],
            'fail_rate' => ['group' => 'Exams', 'label' => 'Fail rate'],
            'result_completeness' => ['group' => 'Exams', 'label' => 'Result completeness'],
            'result_rank' => ['group' => 'Exams', 'label' => 'City result rank'],
            'promoted' => ['group' => 'Promotion', 'label' => 'Promoted'],
            'failed' => ['group' => 'Promotion', 'label' => 'Failed'],
            'promotion_rate' => ['group' => 'Promotion', 'label' => 'Promotion rate'],
            'promotion_rank' => ['group' => 'Promotion', 'label' => 'City promotion rank'],
        ];
    }

    private function exportMetricRow($metric, $exam, $promo, $feesMtd, array $ranks): array
    {
        $schoolId = $metric->school_id;

        return [
            'school' => optional($metric->school)->school_name,
            'domain' => optional($metric->school)->domain,
            'students_active' => $metric->students_active,
            'students_total' => $metric->students_total,
            'students_male' => $metric->students_male,
            'students_female' => $metric->students_female,
            'parents' => $metric->parents_total,
            'teachers' => $metric->teachers_total,
            'staff' => $metric->staff_total,
            'ratio' => $metric->studentTeacherRatio(),
            'classes' => $metric->classes_total,
            'sections' => $metric->sections_total,
            'attendance_present' => $metric->attendance_present,
            'attendance_total' => $metric->attendance_total,
            'attendance_rate' => $metric->attendanceRate(),
            'attendance_7d_present' => $metric->attendance_7d_present,
            'attendance_7d_total' => $metric->attendance_7d_total,
            'attendance_7d_rate' => $metric->attendance7dRate(),
            'fees_day' => $metric->fees_collected,
            'fees_mtd' => $feesMtd,
            'fees_due' => $metric->fees_due,
            'exam_term' => $exam->exam_type_title ?? '',
            'students_examined' => $exam->students_examined ?? '',
            'avg_gpa' => $exam->avg_gpa ?? '',
            'avg_marks' => $exam->avg_marks_percent ?? '',
            'pass_rate' => $exam->exams_pass_rate ?? '',
            'fail_rate' => $exam->exams_fail_rate ?? '',
            'result_completeness' => $exam->result_completeness ?? '',
            'result_rank' => $ranks['result'][$schoolId] ?? '',
            'promoted' => $promo->promoted_count ?? '',
            'failed' => $promo->failed_count ?? '',
            'promotion_rate' => $promo->promotion_rate ?? '',
            'promotion_rank' => $ranks['promotion'][$schoolId] ?? '',
        ];
    }

    public function enterSchool(Request $request, $schoolId)
    {
        $request->validate([
            'reason' => 'required|string|min:10|max:1000',
            'allow_write' => 'sometimes|boolean',
        ]);

        $schoolId = (int) $schoolId;
        $allowed = cityAllowedSchoolIds();
        $isSuper = Auth::user()->role_id == 1 && Auth::user()->is_administrator == 'yes';

        if ($schoolId === cityPlatformSchoolId()) {
            Toastr::error('Cannot enter the City Education Office tenant.', 'Denied');
            return redirect()->back();
        }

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

        $allowWrite = $request->boolean('allow_write');
        $ttl = (int) config('city.break_glass_ttl_minutes', 60);
        $log = BreakGlassLog::create([
            'city_user_id' => Auth::id(),
            'school_id' => $schoolId,
            'reason' => $request->reason,
            'allow_write' => $allowWrite,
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
        cityEnsureBreakGlassSidebar(Auth::user());

        // Bind school tenant for subsequent requests when Saas scopes check session
        if (app()->bound('school')) {
            app()->forgetInstance('school');
        }
        app()->instance('school', $school);
        // In-memory only: route Auth::user()->school_id writes to the elevated tenant.
        Auth::user()->school_id = $schoolId;
        Auth::user()->setRelation('school', $school);
        if (function_exists('refreshTenantBranding')) {
            refreshTenantBranding($schoolId);
        }

        $mode = $allowWrite ? 'write enabled' : 'read-only';
        Toastr::success("Break-glass started for {$school->school_name} ({$mode}). Expires in {$ttl} minutes.", 'Success');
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
        $isSuper = Auth::user()->role_id == 1 && Auth::user()->is_administrator == 'yes';
        $logs = BreakGlassLog::with(['cityUser', 'school'])
            ->when(Schema::hasTable('break_glass_actions'), function ($q) {
                $q->withCount('actions');
            })
            ->when(count($allowed) && !$isSuper, function ($q) use ($allowed) {
                $q->whereIn('school_id', $allowed);
            })
            ->orderByDesc('started_at')
            ->paginate(50);

        $adminLogs = collect();
        if (class_exists(\App\Models\CityAdminLog::class) && Schema::hasTable('city_admin_logs')) {
            $adminLogs = \App\Models\CityAdminLog::with(['actor', 'school'])
                ->when(count($allowed) && !$isSuper, function ($q) use ($allowed) {
                    $q->where(function ($inner) use ($allowed) {
                        $inner->whereIn('school_id', $allowed)->orWhereNull('school_id');
                    });
                })
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
        }

        return view('backEnd.city.audit', compact('logs', 'adminLogs'));
    }

    private function endBreakGlassInternal(): void
    {
        $logId = session('break_glass_log_id');
        if ($logId) {
            BreakGlassLog::where('id', $logId)->whereNull('ended_at')->update(['ended_at' => now()]);
        }
        session()->forget(['break_glass_log_id', 'break_glass_school_id']);
    }

    /**
     * @param int[]|null $onlySchoolIds
     */
    private function livePayload(Request $request, ?array $onlySchoolIds = null): array
    {
        $schoolIds = $onlySchoolIds ?: $this->dashboardSchoolIds();
        $filters = [
            'date' => $this->resolvedDate($request),
            'academic_year' => trim((string) $request->get('academic_year', '')),
            'exam_term' => trim((string) $request->get('exam_term', '')),
            'school_id' => (int) $request->get('school_id', 0),
            'level' => trim((string) $request->get('level', '')),
            'class_name' => trim((string) $request->get('class_name', '')),
            'gender' => trim((string) $request->get('gender', '')),
        ];

        if ($onlySchoolIds) {
            $filters['school_id'] = (int) $onlySchoolIds[0];
            $filters['level'] = '';
        } elseif ($filters['school_id'] && !in_array($filters['school_id'], $schoolIds, true)) {
            $filters['school_id'] = 0;
        }

        return (new CityLiveDashboard())->build($schoolIds, $filters);
    }

    private function resolvedDate(Request $request): string
    {
        $raw = $request->get('date');
        if (!$raw) {
            return Carbon::today()->toDateString();
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Exception $e) {
            return Carbon::today()->toDateString();
        }
    }

    /**
     * @return int[]
     */
    private function dashboardSchoolIds(): array
    {
        $allowed = cityAllowedSchoolIds();
        if (count($allowed)) {
            return $allowed;
        }

        if (isPlatformSuperAdmin()) {
            return cityManagedSchoolIds() ?: [0];
        }

        return [0];
    }

    /**
     * @param int[] $schoolIds
     * @return array<int, float>
     */
    private function feesMtdBySchool(array $schoolIds, string $date): array
    {
        if (!Schema::hasTable('sm_fees_payments') || $schoolIds === [0]) {
            return [];
        }

        $start = Carbon::parse($date)->startOfMonth()->toDateString();

        return SmFeesPayment::withoutGlobalScopes()
            ->whereIn('school_id', $schoolIds)
            ->where('active_status', 1)
            ->whereBetween('payment_date', [$start, $date])
            ->groupBy('school_id')
            ->selectRaw('school_id, SUM(amount) as mtd')
            ->pluck('mtd', 'school_id')
            ->map(function ($amount) {
                return (float) $amount;
            })
            ->all();
    }

    /**
     * @param int[] $schoolIds
     * @return \Illuminate\Support\Collection<int, \App\Models\SchoolExamMetric|null>
     */
    private function examMetricsForFilters(array $schoolIds, $year, $term)
    {
        $picked = collect();
        foreach ($schoolIds as $sid) {
            $picked[$sid] = null;
        }

        if (!Schema::hasTable('school_exam_metrics') || $schoolIds === [0]) {
            return $picked;
        }

        $all = SchoolExamMetric::whereIn('school_id', $schoolIds)->get()->groupBy('school_id');
        $current = $this->currentAcademicIds($schoolIds);

        foreach ($schoolIds as $sid) {
            $rows = $all->get($sid, collect());
            if ($year) {
                $rows = $rows->where('academic_year', $year);
            } else {
                $currentId = (int) ($current[$sid] ?? 0);
                $inCurrent = $rows->where('academic_id', $currentId);
                if ($inCurrent->isNotEmpty()) {
                    $rows = $inCurrent;
                }
            }
            if ($term) {
                $rows = $rows->where('exam_type_title', $term);
            }
            $picked[$sid] = $rows->sortByDesc('exam_type_id')->first();
        }

        return $picked;
    }

    /**
     * @param int[] $schoolIds
     * @return \Illuminate\Support\Collection<int, \App\Models\SchoolPromotionMetric|null>
     */
    private function promotionMetricsForFilters(array $schoolIds, $year, $examBySchool)
    {
        $picked = collect();
        foreach ($schoolIds as $sid) {
            $picked[$sid] = null;
        }

        if (!Schema::hasTable('school_promotion_metrics') || $schoolIds === [0]) {
            return $picked;
        }

        $all = SchoolPromotionMetric::whereIn('school_id', $schoolIds)->get()->groupBy('school_id');
        $current = $this->currentAcademicIds($schoolIds);

        foreach ($schoolIds as $sid) {
            $rows = $all->get($sid, collect());
            $exam = $examBySchool->get($sid);
            if ($year) {
                $rows = $rows->where('academic_year', $year);
            } elseif ($exam) {
                $rows = $rows->where('academic_id', $exam->academic_id);
            } else {
                $currentId = (int) ($current[$sid] ?? 0);
                $inCurrent = $rows->where('academic_id', $currentId);
                if ($inCurrent->isNotEmpty()) {
                    $rows = $inCurrent;
                }
            }
            $picked[$sid] = $rows->sortByDesc('academic_id')->first();
        }

        return $picked;
    }

    /**
     * @param int[] $schoolIds
     * @return array<int,int>
     */
    private function currentAcademicIds(array $schoolIds): array
    {
        if (!Schema::hasTable('sm_general_settings') || $schoolIds === [0]) {
            return [];
        }

        return DB::table('sm_general_settings')
            ->whereIn('school_id', $schoolIds)
            ->pluck('session_id', 'school_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
    }

    private function computeRanks($metrics, $examBySchool, $promoBySchool, array $feesMtdBySchool): array
    {
        $byId = $metrics->keyBy('school_id');

        return [
            'result' => $this->rankMap($examBySchool, function ($exam) {
                return ($exam && $exam->hasResults()) ? $exam->avg_gpa : null;
            }, true),
            'pass' => $this->rankMap($examBySchool, function ($exam) {
                return ($exam && $exam->hasResults()) ? $exam->exams_pass_rate : null;
            }, true),
            'promotion' => $this->rankMap($promoBySchool, function ($promo) {
                return ($promo && $promo->hasData()) ? $promo->promotion_rate : null;
            }, true),
            'attendance' => $this->rankMap($byId, function ($m) {
                return $m->attendanceRate();
            }, true),
            'students' => $this->rankMap($byId, function ($m) {
                return (int) $m->students_active;
            }, true),
            'teachers' => $this->rankMap($byId, function ($m) {
                return (int) $m->teachers_total;
            }, true),
            'ratio' => $this->rankMap($byId, function ($m) {
                return $m->studentTeacherRatio();
            }, false),
            'fees' => $this->rankMap($byId, function ($m) use ($feesMtdBySchool) {
                $collected = (float) ($feesMtdBySchool[$m->school_id] ?? 0);
                $due = (float) $m->fees_due;
                if ($collected <= 0 && $due <= 0) {
                    return null;
                }
                return round(($collected / ($collected + $due)) * 100, 1);
            }, true),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection|iterable  $items
     */
    private function rankMap($items, callable $valueFn, bool $descending): array
    {
        $eligible = [];
        foreach ($items as $id => $item) {
            if ($item === null) {
                continue;
            }
            $value = $valueFn($item);
            if ($value === null) {
                continue;
            }
            $eligible[$id] = $value;
        }

        if ($descending) {
            arsort($eligible, SORT_NUMERIC);
        } else {
            asort($eligible, SORT_NUMERIC);
        }

        $ranks = [];
        $rank = 1;
        $seen = 0;
        $prev = null;
        foreach ($eligible as $id => $value) {
            $seen++;
            if ($prev !== null && $value != $prev) {
                $rank = $seen;
            }
            $ranks[$id] = $rank;
            $prev = $value;
        }

        return $ranks;
    }

    private function weightedAvg($rows, string $field, $weightField)
    {
        $sum = 0.0;
        $weight = 0.0;
        foreach ($rows as $row) {
            if ($row === null || $row->{$field} === null) {
                continue;
            }
            $w = is_callable($weightField) ? (float) $weightField($row) : (float) $row->{$weightField};
            if ($w <= 0) {
                continue;
            }
            $sum += (float) $row->{$field} * $w;
            $weight += $w;
        }

        return $weight ? round($sum / $weight, 2) : null;
    }

    private function glanceLeaders($metrics, $examBySchool, $promoBySchool, array $ranks): array
    {
        $named = function ($schoolId) use ($metrics) {
            $m = $metrics->firstWhere('school_id', $schoolId);
            return $m && $m->school ? $m->school->school_name : 'School #'.$schoolId;
        };

        $resultId = array_search(1, $ranks['result'], true);
        $promoId = array_search(1, $ranks['promotion'], true);
        $attId = array_search(1, $ranks['attendance'], true);
        $sizeId = array_search(1, $ranks['students'], true);

        return [
            'result' => $resultId !== false ? [
                'school' => $named($resultId),
                'value' => optional($examBySchool->get($resultId))->avg_gpa,
            ] : null,
            'promotion' => $promoId !== false ? [
                'school' => $named($promoId),
                'value' => optional($promoBySchool->get($promoId))->promotion_rate,
            ] : null,
            'attendance' => $attId !== false ? [
                'school' => $named($attId),
                'value' => optional($metrics->firstWhere('school_id', $attId))->attendanceRate(),
            ] : null,
            'size' => $sizeId !== false ? [
                'school' => $named($sizeId),
                'value' => optional($metrics->firstWhere('school_id', $sizeId))->students_active,
            ] : null,
        ];
    }

    private function rankBoards($metrics, $examBySchool, $promoBySchool, array $ranks): array
    {
        return [
            'result' => $this->boardSlice($metrics, $ranks['result'], function ($id) use ($examBySchool) {
                $exam = $examBySchool->get($id);
                return $exam && $exam->hasResults() ? number_format($exam->avg_gpa, 2).' GPA' : null;
            }),
            'promotion' => $this->boardSlice($metrics, $ranks['promotion'], function ($id) use ($promoBySchool) {
                $promo = $promoBySchool->get($id);
                return $promo && $promo->hasData() ? number_format($promo->promotion_rate, 1).'%' : null;
            }),
            'attendance' => $this->boardSlice($metrics, $ranks['attendance'], function ($id) use ($metrics) {
                $m = $metrics->firstWhere('school_id', $id);
                $rate = $m ? $m->attendanceRate() : null;
                return $rate !== null ? $rate.'%' : null;
            }),
            'students' => $this->boardSlice($metrics, $ranks['students'], function ($id) use ($metrics) {
                $m = $metrics->firstWhere('school_id', $id);
                return $m ? (string) $m->students_active : null;
            }),
            'teachers' => $this->boardSlice($metrics, $ranks['teachers'], function ($id) use ($metrics) {
                $m = $metrics->firstWhere('school_id', $id);
                return $m ? (string) $m->teachers_total : null;
            }),
        ];
    }

    private function boardSlice($metrics, array $rankMap, callable $labelFn): array
    {
        $named = $metrics->keyBy('school_id');
        $sorted = $rankMap;
        asort($sorted, SORT_NUMERIC);
        $entries = [];
        foreach ($sorted as $id => $rank) {
            $label = $labelFn($id);
            if ($label === null) {
                continue;
            }
            $school = optional(optional($named->get($id))->school)->school_name ?: ('School #'.$id);
            $entries[] = ['rank' => $rank, 'school' => $school, 'value' => $label];
        }

        return [
            'top' => array_slice($entries, 0, 5),
            'bottom' => array_slice(array_reverse($entries), 0, 5),
        ];
    }

    private function cityTopPerformers($examBySchool)
    {
        if (!Schema::hasTable('city_exam_top_performers')) {
            return collect();
        }

        $keys = $examBySchool->filter()->map(function ($exam) {
            return $exam->school_id.'-'.$exam->academic_id.'-'.$exam->exam_type_id;
        })->values()->all();

        if (!$keys) {
            return collect();
        }

        return CityExamTopPerformer::with('school')
            ->whereIn('school_id', $examBySchool->keys()->all())
            ->get()
            ->filter(function ($row) use ($keys) {
                return in_array($row->school_id.'-'.$row->academic_id.'-'.$row->exam_type_id, $keys, true);
            })
            ->sort(function ($a, $b) {
                if ($b->gpa != $a->gpa) {
                    return $b->gpa <=> $a->gpa;
                }
                return $b->total_mark <=> $a->total_mark;
            })
            ->values()
            ->take(5);
    }

    /**
     * @param int[] $schoolIds
     */
    private function academicYearOptions(array $schoolIds)
    {
        $years = collect();
        if (Schema::hasTable('school_exam_metrics')) {
            $years = $years->merge(
                SchoolExamMetric::whereIn('school_id', $schoolIds)->pluck('academic_year')
            );
        }
        if (Schema::hasTable('school_promotion_metrics')) {
            $years = $years->merge(
                SchoolPromotionMetric::whereIn('school_id', $schoolIds)->pluck('academic_year')
            );
        }
        if (Schema::hasTable('sm_academic_years')) {
            $years = $years->merge(
                DB::table('sm_academic_years')->whereIn('school_id', $schoolIds)->pluck('year')
            );
        }

        return $years->filter()->unique()->sortDesc()->values();
    }

    /**
     * @param int[] $schoolIds
     */
    private function examTermOptions(array $schoolIds)
    {
        $titles = collect();
        if (Schema::hasTable('school_exam_metrics')) {
            $titles = $titles->merge(
                SchoolExamMetric::whereIn('school_id', $schoolIds)->pluck('exam_type_title')
            );
        }
        if (Schema::hasTable('sm_exam_types')) {
            $titles = $titles->merge(
                DB::table('sm_exam_types')->whereIn('school_id', $schoolIds)->where('active_status', 1)->pluck('title')
            );
        }

        return $titles->filter()->unique()->sort()->values();
    }

    private function configurableSchool(int $schoolId): ?SmSchool
    {
        if (!cityCanOnboardSchools()) {
            Toastr::error('Only organization admins can configure schools.', 'Denied');
            return null;
        }
        if ($schoolId === cityPlatformSchoolId()) {
            Toastr::error('The City Education Office tenant cannot be edited here.', 'Denied');
            return null;
        }
        if (!cityCanViewSchool($schoolId) || !in_array($schoolId, cityAllowedSchoolIds(), true)) {
            Toastr::error('School is outside your organization.', 'Denied');
            return null;
        }

        $school = SmSchool::with('organization')->find($schoolId);
        if (!$school) {
            Toastr::error('School not found.', 'Failed');
            return null;
        }

        $orgId = (int) $school->organization_id;
        if ($orgId && !in_array($orgId, cityAdminOrganizationIds(), true)
            && !(function_exists('isPlatformSuperAdmin') && isPlatformSuperAdmin())) {
            Toastr::error('You can only configure schools in an organization you administer.', 'Denied');
            return null;
        }

        return $school;
    }
}
