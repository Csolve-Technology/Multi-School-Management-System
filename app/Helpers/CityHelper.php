<?php

use App\Models\BreakGlassLog;
use App\Models\Organization;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixRole;

if (!function_exists('cityPlatformSchoolId')) {
    function cityPlatformSchoolId(): int
    {
        return (int) config('city.platform_school_id', 1);
    }
}

if (!function_exists('cityPublicWebsiteSchoolId')) {
    /**
     * School whose public frontend is shown when there is no subdomain.
     */
    function cityPublicWebsiteSchoolId(): int
    {
        $configured = (int) config('city.public_website_school_id', 0);
        if ($configured && $configured !== cityPlatformSchoolId()) {
            return $configured;
        }

        $pageTable = config('pagebuilder.db_prefix', '') . 'pages';
        if (Schema::hasTable($pageTable)) {
            $id = (int) \Illuminate\Support\Facades\DB::table($pageTable)
                ->where('home_page', 1)
                ->where('status', 'published')
                ->orderBy('id')
                ->value('school_id');
            if ($id && $id !== cityPlatformSchoolId()) {
                return $id;
            }
        }

        $first = \App\SmSchool::where('active_status', 1)
            ->where('id', '!=', cityPlatformSchoolId())
            ->orderBy('id')
            ->value('id');

        return $first ? (int) $first : cityPlatformSchoolId();
    }
}

if (!function_exists('resolveTenantSchoolId')) {
    /**
     * Resolve the active tenant school for ops (SMS/email/settings).
     * Prefer break-glass school, else authenticated user's school, else platform.
     */
    function resolveTenantSchoolId(): int
    {
        if (function_exists('activeBreakGlass') && ($bg = activeBreakGlass())) {
            return (int) $bg->school_id;
        }
        if (Auth::check()) {
            return (int) Auth::user()->school_id;
        }
        return cityPlatformSchoolId();
    }
}

if (!function_exists('isCityOfficer')) {
    function isCityOfficer($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        // Saas platform superadmin
        if ((int) $user->home_school_id === cityPlatformSchoolId()
            && (int) $user->role_id === 1
            && ($user->is_administrator ?? 'no') === 'yes') {
            return true;
        }

        if (!Schema::hasTable('organization_user')) {
            return false;
        }

        return $user->organizations()->exists();
    }
}

if (!function_exists('cityOrganizationsForUser')) {
    function cityOrganizationsForUser($user = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return collect();
        }

        if ((int) $user->home_school_id === cityPlatformSchoolId()
            && (int) $user->role_id === 1
            && ($user->is_administrator ?? 'no') === 'yes') {
            return Organization::where('active_status', 1)->get();
        }

        if (!method_exists($user, 'organizations')) {
            return collect();
        }

        return $user->organizations()->where('active_status', 1)->get();
    }
}

if (!function_exists('cityCanOnboardSchools')) {
    /**
     * Locked decision: only organization_user.access_level = admin (or platform superadmin).
     */
    function cityCanOnboardSchools($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }
        if (function_exists('isPlatformSuperAdmin') && isPlatformSuperAdmin($user)) {
            return true;
        }
        if (!method_exists($user, 'organizations')) {
            return false;
        }
        return $user->organizations()->wherePivot('access_level', 'admin')->exists();
    }
}

if (!function_exists('cityAdminOrganizationIds')) {
    /** @return int[] */
    function cityAdminOrganizationIds($user = null): array
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return [];
        }
        if (function_exists('isPlatformSuperAdmin') && isPlatformSuperAdmin($user)) {
            return Organization::where('active_status', 1)->pluck('id')->all();
        }
        if (!method_exists($user, 'organizations')) {
            return [];
        }
        return $user->organizations()
            ->where('organizations.active_status', 1)
            ->wherePivot('access_level', 'admin')
            ->pluck('organizations.id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
    }
}

if (!function_exists('cityAllowedSchoolIds')) {
    function cityAllowedSchoolIds($user = null): array
    {
        $user = $user ?: Auth::user();
        $cacheKey = 'city_allowed_schools_' . ($user ? $user->id : 0);

        return Cache::remember($cacheKey, 300, function () use ($user) {
            $orgs = cityOrganizationsForUser($user);
            $ids = [];
            foreach ($orgs as $org) {
                $ids = array_merge($ids, $org->allSchoolIds());
            }
            return array_values(array_unique(array_filter($ids)));
        });
    }
}

if (!function_exists('citySubdomainRoutingEnabled')) {
    /**
     * True when each school is reachable on its own host name. When false the
     * whole city runs on one host and login must not bounce users to a subdomain.
     */
    function citySubdomainRoutingEnabled(): bool
    {
        return moduleStatusCheck('Saas') === true || (bool) config('city.subdomain_routing', false);
    }
}

if (!function_exists('cityTemplateSchoolId')) {
    /**
     * School to copy settings and role permissions from when onboarding. The
     * platform tenant is usually the City Office and carries no school data, so
     * prefer whichever school actually has permission assignments configured.
     */
    function cityTemplateSchoolId(): int
    {
        if (Schema::hasTable('assign_permissions')) {
            $row = \Illuminate\Support\Facades\DB::table('assign_permissions')
                ->select('school_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
                ->groupBy('school_id')
                ->orderByDesc('total')
                ->first();

            if ($row && $row->school_id) {
                return (int) $row->school_id;
            }
        }

        return cityPlatformSchoolId();
    }
}

if (!function_exists('cityManagedSchoolIds')) {
    /**
     * Every school the city platform reports on: membership of an organization is
     * what makes a school "city managed", so the platform tenant is excluded only
     * while it has no organization of its own. This lets a city that runs its
     * office inside an existing school still see that school on the dashboard.
     */
    function cityManagedSchoolIds(): array
    {
        if (!Schema::hasColumn('sm_schools', 'organization_id')) {
            return \App\SmSchool::where('active_status', 1)
                ->where('id', '!=', cityPlatformSchoolId())
                ->pluck('id')->all();
        }

        $ids = \App\SmSchool::where('active_status', 1)
            ->whereNotNull('organization_id')
            ->pluck('id')->all();

        if (!empty($ids)) {
            return array_map('intval', $ids);
        }

        // Nothing assigned yet: fall back to every school except the platform.
        return array_map('intval', \App\SmSchool::where('active_status', 1)
            ->where('id', '!=', cityPlatformSchoolId())
            ->pluck('id')->all());
    }
}

if (!function_exists('activeBreakGlass')) {
    function activeBreakGlass($user = null): ?BreakGlassLog
    {
        $user = $user ?: Auth::user();
        if (!$user || !Schema::hasTable('break_glass_logs')) {
            return null;
        }

        static $resolved = [];
        $logId = session('break_glass_log_id');
        $memoKey = (int) $user->id . ':' . (string) $logId;
        if (array_key_exists($memoKey, $resolved)) {
            return $resolved[$memoKey];
        }

        if (!$logId) {
            return $resolved[$memoKey] = null;
        }

        $log = BreakGlassLog::find($logId);
        if (!$log || (int) $log->city_user_id !== (int) $user->id || !$log->isActive()) {
            session()->forget(['break_glass_log_id', 'break_glass_school_id']);
            session(['isSchoolAdmin' => false]);
            cityForgetTenantSessionCache();
            if ($log && !$log->ended_at) {
                $log->update(['ended_at' => now()]);
            }
            return $resolved[$memoKey] = null;
        }

        return $resolved[$memoKey] = $log;
    }
}

if (!function_exists('cityBreakGlassSchoolId')) {
    function cityBreakGlassSchoolId($user = null): ?int
    {
        $log = activeBreakGlass($user);
        return $log ? (int) $log->school_id : null;
    }
}

if (!function_exists('cityRedirectIfBreakGlassExpired')) {
    /**
     * When TTL ends, send the officer back to the city dashboard instead of 403.
     * @return \Illuminate\Http\RedirectResponse|null
     */
    function cityRedirectIfBreakGlassExpired($request)
    {
        if (!Auth::check() || !function_exists('isCityOfficer') || !isCityOfficer()) {
            return null;
        }

        $routeName = optional($request->route())->getName();
        if (in_array($routeName, ['city.exit-school', 'city.dashboard', 'login', 'logout', 'student-logout'], true)
            || $request->is('city/exit-school', 'city/dashboard', 'logout', 'student-logout')) {
            activeBreakGlass();
            return null;
        }

        $hadSession = session()->has('break_glass_log_id') || session()->has('break_glass_school_id');
        $log = activeBreakGlass();
        if ($hadSession && !$log) {
            session(['isSchoolAdmin' => false]);
            if (class_exists(\Brian2694\Toastr\Facades\Toastr::class)) {
                \Brian2694\Toastr\Facades\Toastr::warning(
                    'Your school session expired. You are back at the City dashboard.',
                    'Expired'
                );
            }
            return redirect()->route('city.dashboard');
        }

        return null;
    }
}

if (!function_exists('cityPermissionRoutes')) {
    /** @return string[] */
    function cityPermissionRoutes(): array
    {
        static $routes = null;
        if ($routes !== null) {
            return $routes;
        }
        $file = base_path('resources/var/permission/city_permissions.php');
        if (!is_file($file)) {
            return $routes = ['city', 'city.dashboard', 'city.schools', 'city.exit-school'];
        }
        $tree = include $file;
        $collect = function (array $items) use (&$collect): array {
            $out = [];
            foreach ($items as $item) {
                if (!empty($item['route'])) {
                    $out[] = (string) $item['route'];
                }
                if (!empty($item['child']) && is_array($item['child'])) {
                    $out = array_merge($out, $collect($item['child']));
                }
            }
            return $out;
        };
        return $routes = array_values(array_unique($collect(is_array($tree) ? $tree : [])));
    }
}

if (!function_exists('cityOfficerAssignmentSchoolId')) {
    /**
     * School id that should own City Education Officer permission rows.
     * Fresh installs often still have the default platform id 1 until .env is updated.
     */
    function cityOfficerAssignmentSchoolId(?int $preferred = null): int
    {
        if ($preferred && Schema::hasTable('sm_schools') && \App\SmSchool::where('id', $preferred)->exists()) {
            return $preferred;
        }

        $envId = env('CITY_PLATFORM_SCHOOL_ID');
        if ($envId !== null && $envId !== '' && Schema::hasTable('sm_schools')
            && \App\SmSchool::where('id', (int) $envId)->exists()) {
            return (int) $envId;
        }

        if (Auth::check()) {
            $user = Auth::user();
            $roleId = function_exists('cityRoleId') ? cityRoleId() : null;
            if ($roleId && (int) $user->role_id === (int) $roleId && (int) $user->school_id) {
                return (int) $user->school_id;
            }
        }

        if (Schema::hasTable('sm_schools')) {
            $officeId = \App\SmSchool::where('domain', 'cityoffice')->value('id');
            if ($officeId) {
                return (int) $officeId;
            }
        }

        return cityPlatformSchoolId();
    }
}

if (!function_exists('ensureCityOfficerAccess')) {
    /**
     * Fresh installs never ran city:sync-city-role-permissions, so the city
     * dashboard sidebar only showed the fallback "City Education Office" link.
     * Register city permissions, assign them to the officer role, and seed the
     * city sidebar. Existing production assignments are left in place.
     */
    function ensureCityOfficerAccess(?int $schoolId = null): array
    {
        $result = ['permissions' => 0, 'assigned' => 0, 'sidebars' => 0, 'school_id' => 0, 'role_id' => 0];

        try {
            if (!class_exists(\Modules\RolePermission\Entities\Permission::class)
                || !Schema::hasTable('permissions')
                || !Schema::hasTable('assign_permissions')) {
                return $result;
            }

            $role = function_exists('ensureCityOfficerRole') ? ensureCityOfficerRole() : null;
            if (!$role) {
                return $result;
            }

            $roleId = (int) $role->id;
            $schoolId = cityOfficerAssignmentSchoolId($schoolId);
            $result['role_id'] = $roleId;
            $result['school_id'] = $schoolId;

            $file = base_path('resources/var/permission/city_permissions.php');
            if (!is_file($file) || !function_exists('storePermissionData')) {
                return $result;
            }

            $tree = include $file;
            foreach ((array) $tree as $item) {
                storePermissionData($item);
            }

            $routes = cityPermissionRoutes();
            $permissionIds = \Modules\RolePermission\Entities\Permission::whereIn('route', $routes)->pluck('id')->all();
            $result['permissions'] = count($permissionIds);
            if (!$permissionIds) {
                return $result;
            }

            $existing = \Illuminate\Support\Facades\DB::table('assign_permissions')
                ->where('role_id', $roleId)
                ->where('school_id', $schoolId)
                ->pluck('permission_id')
                ->all();

            $rows = [];
            foreach ($permissionIds as $permissionId) {
                if (in_array($permissionId, $existing, false)) {
                    continue;
                }
                $rows[] = [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                    'status' => 1,
                    'menu_status' => 1,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'school_id' => $schoolId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            foreach (array_chunk($rows, 100) as $chunk) {
                \Illuminate\Support\Facades\DB::table('assign_permissions')->insert($chunk);
            }
            $result['assigned'] = count($rows);

            $result['sidebars'] = seedCityOfficerSidebars($roleId, $routes, $schoolId);

            Cache::forget('PermissionList_' . (function_exists('SaasDomain') ? SaasDomain() : 'app'));
            Cache::forget('RoleList_' . (function_exists('SaasDomain') ? SaasDomain() : 'app'));
            Cache::forget('sidebar_role_' . $roleId);
            if (Auth::check()) {
                Cache::forget('sidebars' . Auth::id());
            }
            if (app()->bound('permission')) {
                app()->forgetInstance('permission');
            }
        } catch (\Throwable $e) {
            return $result;
        }

        return $result;
    }
}

if (!function_exists('seedCityOfficerSidebars')) {
    function seedCityOfficerSidebars(int $roleId, array $routes, int $schoolId): int
    {
        if (!class_exists(\Modules\MenuManage\Entities\Sidebar::class) || !Schema::hasTable('sidebars')) {
            return 0;
        }

        $permissions = \Modules\RolePermission\Entities\Permission::whereIn('route', $routes)
            ->where('is_menu', 1)
            ->orderBy('position')
            ->get();
        $parent = $permissions->firstWhere('route', 'city');
        if (!$parent) {
            return 0;
        }

        $userIds = User::where('role_id', $roleId)->pluck('id')->all();
        $targets = array_map('intval', $userIds);
        $targets[] = null;
        $written = 0;

        foreach ($targets as $userId) {
            \Modules\MenuManage\Entities\Sidebar::updateOrCreate(
                [
                    'permission_id' => $parent->id,
                    'user_id' => $userId,
                    'role_id' => $roleId,
                ],
                [
                    'parent' => null,
                    'position' => 1,
                    'level' => 1,
                    'active_status' => 1,
                    'ignore' => 0,
                    'school_id' => $schoolId,
                ]
            );
            $written++;
            $position = 1;
            foreach ($permissions as $permission) {
                if ($permission->route === 'city') {
                    continue;
                }
                $position++;
                \Modules\MenuManage\Entities\Sidebar::updateOrCreate(
                    [
                        'permission_id' => $permission->id,
                        'user_id' => $userId,
                        'role_id' => $roleId,
                    ],
                    [
                        'parent' => $parent->id,
                        'position' => $position,
                        'level' => (int) ($permission->type ?: 2),
                        'active_status' => 1,
                        'ignore' => 0,
                        'school_id' => $schoolId,
                    ]
                );
                $written++;
            }
            if ($userId) {
                Cache::forget('sidebars' . $userId);
            }
        }

        Cache::forget('sidebar_role_' . $roleId);
        return $written;
    }
}

if (!function_exists('cityOfficerMayAccessRoute')) {
    /**
     * City-mode: assigned city routes only (seed missing → city routes, never school ops).
     * Break-glass: school Admin (role 5) overlay from app('permission').
     */
    function cityOfficerMayAccessRoute($route, $permissions = null): bool
    {
        $route = (string) $route;
        if ($route === '') {
            return false;
        }
        if ($permissions === null && app()->bound('permission')) {
            $permissions = app('permission');
        }
        $permissions = is_array($permissions) ? $permissions : [];

        if (function_exists('activeBreakGlass') && activeBreakGlass()) {
            return in_array($route, $permissions, false);
        }

        if (in_array($route, $permissions, false)) {
            return true;
        }

        return empty($permissions) && function_exists('isCityRouteName') && isCityRouteName($route);
    }
}

if (!function_exists('cityLogAdminAction')) {
    function cityLogAdminAction(string $action, ?int $schoolId = null, array $payload = []): void
    {
        if (!Schema::hasTable('city_admin_logs')) {
            return;
        }
        try {
            $summary = $payload ? json_encode($payload) : null;
            if (is_string($summary) && strlen($summary) > 1000) {
                $summary = substr($summary, 0, 997) . '...';
            }
            \App\Models\CityAdminLog::create([
                'actor_user_id' => Auth::id(),
                'action' => substr($action, 0, 64),
                'school_id' => $schoolId,
                'payload_summary' => $summary,
                'ip' => request() ? request()->ip() : null,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('city.admin_log_failed', [
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

if (!function_exists('cityBreakGlassAllowsWrite')) {
    /** True only for an active break-glass session that opted into write. */
    function cityBreakGlassAllowsWrite($user = null): bool
    {
        $log = activeBreakGlass($user);
        return $log && $log->allowsWrite();
    }
}

if (!function_exists('cityEnsureBreakGlassSidebar')) {
    /**
     * Break-glass must show the school's Admin menus. A previous copy of the
     * City Office tree onto role 5 would hide Student Info etc. and 403 those
     * links; drop that copy so MenuManage can seed the Admin sidebar.
     */
    function cityEnsureBreakGlassSidebar($user = null): void
    {
        $user = $user ?: Auth::user();
        if (!$user || !class_exists(\Modules\MenuManage\Entities\Sidebar::class)) {
            return;
        }

        $targetRole = cityBreakGlassRoleId();
        $rows = \Modules\MenuManage\Entities\Sidebar::with('permissionInfo')
            ->where('user_id', $user->id)
            ->where('role_id', $targetRole)
            ->get();
        if ($rows->isEmpty()) {
            return;
        }

        $onlyCity = $rows->every(function ($row) {
            $route = optional($row->permissionInfo)->route;
            return !$route || (function_exists('isCityRouteName') && isCityRouteName($route));
        });
        if (!$onlyCity) {
            return;
        }

        \Modules\MenuManage\Entities\Sidebar::where('user_id', $user->id)
            ->where('role_id', $targetRole)
            ->delete();
        Cache::forget('sidebars' . $user->id);
        Cache::forget('sidebar_role_' . $targetRole);
    }
}

if (!function_exists('refreshTenantBranding')) {
    /**
     * Reload general settings and related session keys for the active tenant.
     * Call after login or when app('school') is rebound to a different school_id.
     */
    function refreshTenantBranding(?int $schoolId = null): void
    {
        $schoolId = $schoolId ?: (function_exists('resolveTenantSchoolId') ? resolveTenantSchoolId() : null);
        if (!$schoolId) {
            return;
        }

        cityForgetTenantSessionCache();

        $gs = \App\SmGeneralSettings::where('school_id', $schoolId)->first();
        if ($gs) {
            session()->put('generalSetting', $gs);
            session()->put('school_config', $gs);
            app()->forgetInstance('school_info');
            app()->instance('school_info', $gs);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_background_settings')) {
            $dashboardBackground = \Illuminate\Support\Facades\DB::table('sm_background_settings')
                ->where('school_id', $schoolId)
                ->where('is_default', 1)
                ->where('title', 'Dashboard Background')
                ->first();
            session()->put('dashboard_background', $dashboardBackground);
            app()->forgetInstance('dashboard_bg');
        }
    }
}

if (!function_exists('cityForgetTenantSessionCache')) {
    /**
     * Settings resolved once per session are tenant specific. Flush them whenever
     * the active tenant changes so a break-glass session does not inherit the
     * City Office academic year, language, styles or date format.
     */
    function cityForgetTenantSessionCache(): void
    {
        session()->forget([
            'generalSetting',
            'school_config',
            'system_date_format',
            'sessionId',
            'session',
            'academic_years',
            'email_template',
            'all_styles',
            'text_direction',
            'user_text_direction',
            'user_language',
            'selected_language',
            'systemLanguage',
            'dashboard_background',
        ]);
        if (app()->bound('school_info')) {
            app()->forgetInstance('school_info');
        }
        if (app()->bound('dashboard_bg')) {
            app()->forgetInstance('dashboard_bg');
        }
    }
}

if (!function_exists('isPlatformSuperAdmin')) {
    function isPlatformSuperAdmin($user = null): bool
    {
        $user = $user ?: Auth::user();

        return $user
            && (int) $user->home_school_id === cityPlatformSchoolId()
            && (int) $user->role_id === 1
            && ($user->is_administrator ?? 'no') === 'yes';
    }
}

if (!function_exists('cityCanViewSchool')) {
    /**
     * May the current user read data belonging to $schoolId?
     * Own tenant is always allowed; anything else requires platform superadmin,
     * an org membership covering the school, or an active break-glass session.
     */
    function cityCanViewSchool($schoolId): bool
    {
        $schoolId = (int) $schoolId;
        if (!$schoolId || !Auth::check()) {
            return false;
        }

        if ((int) Auth::user()->school_id === $schoolId) {
            return true;
        }

        if (isPlatformSuperAdmin()) {
            return true;
        }

        if (($bg = activeBreakGlass()) && (int) $bg->school_id === $schoolId) {
            return true;
        }

        return in_array($schoolId, cityAllowedSchoolIds(), true);
    }
}

if (!function_exists('cityCanActAsSchool')) {
    /**
     * Stricter than cityCanViewSchool: may the current user have the whole request
     * bound to $schoolId as its tenant? City officers get aggregated metrics only,
     * so browsing a school directly requires break-glass.
     */
    function cityCanActAsSchool($schoolId): bool
    {
        $schoolId = (int) $schoolId;
        if (!$schoolId || !Auth::check()) {
            return false;
        }

        if ((int) Auth::user()->school_id === $schoolId) {
            return true;
        }

        if (isPlatformSuperAdmin()) {
            return true;
        }

        return ($bg = activeBreakGlass()) && (int) $bg->school_id === $schoolId;
    }
}

if (!function_exists('cityRoleId')) {
    function cityRoleId(): ?int
    {
        if (!class_exists(InfixRole::class)) {
            return null;
        }
        $role = InfixRole::where('name', config('city.city_role_name', 'City Education Officer'))->first();
        return $role ? (int) $role->id : null;
    }
}

if (!function_exists('ensureCityOfficerRole')) {
    /**
     * InfixRole blocks mass assignment, so firstOrCreate() fails on a fresh install
     * when the City Education Officer role does not exist yet.
     */
    function ensureCityOfficerRole(): ?InfixRole
    {
        if (!class_exists(InfixRole::class) || !Schema::hasTable('infix_roles')) {
            return null;
        }

        $name = config('city.city_role_name', 'City Education Officer');
        $role = InfixRole::where('name', $name)->first();
        if ($role) {
            return $role;
        }

        $schoolId = 1;
        if (Schema::hasTable('sm_schools')) {
            $configured = function_exists('cityPlatformSchoolId') ? (int) cityPlatformSchoolId() : 1;
            if ($configured && \App\SmSchool::where('id', $configured)->exists()) {
                $schoolId = $configured;
            } elseif (!\App\SmSchool::where('id', 1)->exists()) {
                $schoolId = (int) (\App\SmSchool::orderBy('id')->value('id') ?: 1);
            }
        }

        $role = new InfixRole();
        $role->name = $name;
        $role->type = 'System';
        $role->active_status = 1;
        $role->is_saas = 0;
        $role->school_id = $schoolId;
        $role->created_by = 1;
        $role->updated_by = 1;
        $role->save();

        return $role;
    }
}

if (!function_exists('cityBreakGlassRoleId')) {
    /** School Admin role used while a city officer is inside a school. */
    function cityBreakGlassRoleId(): int
    {
        return 5;
    }
}

if (!function_exists('cityEffectiveRoleId')) {
    function cityEffectiveRoleId($user = null): int
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return 0;
        }
        if (function_exists('activeBreakGlass') && activeBreakGlass($user)) {
            return cityBreakGlassRoleId();
        }
        return (int) $user->role_id;
    }
}

if (!function_exists('isCityOfficerInCityMode')) {
    /**
     * City Education Officer on the platform menu (not superadmin, not break-glass).
     */
    function isCityOfficerInCityMode($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }
        $cityRoleId = cityRoleId();
        if (!$cityRoleId || (int) $user->role_id !== (int) $cityRoleId) {
            return false;
        }
        if (function_exists('activeBreakGlass') && activeBreakGlass($user)) {
            return false;
        }
        return true;
    }
}

if (!function_exists('shouldShowCitySidebar')) {
    /**
     * City Education sidebar is only for city officers on the platform tenant,
     * not for school admins or break-glass school sessions.
     */
    function shouldShowCitySidebar($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user || !function_exists('isCityOfficer') || !isCityOfficer($user)) {
            return false;
        }
        if (function_exists('activeBreakGlass') && activeBreakGlass($user)) {
            return false;
        }
        if (function_exists('isCityOfficerInCityMode') && isCityOfficerInCityMode($user)) {
            return true;
        }
        // Platform superadmin with city org access (role 1 on platform school).
        if ((int) $user->role_id === 1
            && ($user->is_administrator ?? 'no') === 'yes'
            && (int) ($user->home_school_id ?? $user->school_id) === cityPlatformSchoolId()) {
            return true;
        }

        return false;
    }
}

if (!function_exists('isCityRouteName')) {
    function isCityRouteName($route): bool
    {
        $route = (string) $route;
        return $route === 'city' || $route === 'city.dashboard' || strpos($route, 'city.') === 0;
    }
}

if (!function_exists('cityExcludeCityRoleUnlessPlatform')) {
    /**
     * City Education Officer is a platform-tenant role. Hide it from school
     * Role & Permission / staff pickers so schools cannot assign it.
     */
    function cityExcludeCityRoleUnlessPlatform($query)
    {
        $cityRoleId = cityRoleId();
        if (!$cityRoleId) {
            return $query;
        }
        $onPlatform = Auth::check() && (int) Auth::user()->school_id === cityPlatformSchoolId();
        if (!$onPlatform) {
            $query->where('id', '!=', $cityRoleId);
        }
        return $query;
    }
}

if (!function_exists('cityBrand')) {
    /**
     * Full city public-site brand config (name, tagline, colors).
     */
    function cityBrand(?string $key = null, $default = null)
    {
        if ($key === null) {
            return config('city_brand');
        }

        return config('city_brand.' . $key, $default);
    }
}

if (!function_exists('publicSiteSchoolId')) {
    /**
     * School used for public Frontend CMS languages/menus.
     */
    function publicSiteSchoolId(): int
    {
        if (app()->bound('school') && app('school')) {
            return (int) app('school')->id;
        }
        if (function_exists('cityPublicWebsiteSchoolId')) {
            return (int) cityPublicWebsiteSchoolId();
        }
        if (Auth::check()) {
            return (int) Auth::user()->school_id;
        }

        return function_exists('cityPlatformSchoolId') ? cityPlatformSchoolId() : 1;
    }
}

if (!function_exists('publicSiteLanguages')) {
    /**
     * Languages available on the public site — same SmLanguage rows as admin.
     */
    function publicSiteLanguages(?int $schoolId = null)
    {
        $schoolId = $schoolId ?: publicSiteSchoolId();

        $langs = \App\SmLanguage::where('school_id', $schoolId)
            ->orderByDesc('active_status')
            ->orderBy('id')
            ->get();

        // Fallback: platform/template school languages if tenant has none
        if ($langs->isEmpty() && function_exists('cityPlatformSchoolId')) {
            $langs = \App\SmLanguage::where('school_id', cityPlatformSchoolId())
                ->orderByDesc('active_status')
                ->orderBy('id')
                ->get();
        }

        return $langs;
    }
}

if (!function_exists('siteNavLabel')) {
    /**
     * Translate a Frontend CMS nav title when a site.* key exists; otherwise keep DB title.
     */
    function siteNavLabel(?string $title): string
    {
        $title = trim((string) $title);
        if ($title === '') {
            return '';
        }

        $slug = \Illuminate\Support\Str::slug($title, '_');
        $key = 'site.nav.' . $slug;
        $translated = __($key);

        return $translated !== $key ? $translated : $title;
    }
}

if (!function_exists('siteLocaleShortLabel')) {
    /**
     * Compact label for the language switcher button.
     */
    function siteLocaleShortLabel($language, ?string $fallback = null): string
    {
        $code = is_object($language)
            ? (string) ($language->language_universal ?? '')
            : (string) $language;

        $map = [
            'en' => 'EN',
            'am' => 'አማ',
            'om' => 'OM',
            'ar' => 'ع',
            'bn' => 'বাং',
            'fr' => 'FR',
            'es' => 'ES',
        ];

        if (isset($map[$code])) {
            return $map[$code];
        }

        if (is_object($language) && !empty($language->native)) {
            return mb_substr((string) $language->native, 0, 3);
        }

        return strtoupper($fallback ?: ($code !== '' ? $code : 'EN'));
    }
}

if (!function_exists('cityBrandColor')) {
    /**
     * Resolve one brand color from config/city_brand.php.
     */
    function cityBrandColor(string $key, string $fallback = '#2865af'): string
    {
        $value = (string) config('city_brand.colors.' . $key, $fallback);

        return $value !== '' ? $value : $fallback;
    }
}

if (!function_exists('cityHexToRgb')) {
    /**
     * Convert #RRGGBB / #RGB to [r, g, b].
     */
    function cityHexToRgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [40, 101, 175];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}

if (!function_exists('cityBrandCssVariables')) {
    /**
     * CSS custom properties for the public site theme.
     * Change colors in config/city_brand.php (or .env) — this maps them site-wide.
     */
    function cityBrandCssVariables(): array
    {
        $primary = cityBrandColor('primary', '#2865af');
        $secondary = cityBrandColor('secondary', '#193b88');
        $secondaryDeep = cityBrandColor('secondary_deep', '#132e6b');
        $accent = cityBrandColor('accent', '#0e6b5c');
        $highlight = cityBrandColor('highlight', '#fbb61b');
        $primarySoft = cityBrandColor('primary_soft', '#e8f0fa');
        $accentSoft = cityBrandColor('accent_soft', '#e6f3f0');
        $highlightSoft = cityBrandColor('highlight_soft', '#fff6dd');
        $ink = cityBrandColor('ink', '#14233f');
        $muted = cityBrandColor('muted', '#5b6b7c');
        $line = cityBrandColor('line', '#d5e0ef');
        $surface = cityBrandColor('surface', '#f3f7fc');
        $white = cityBrandColor('white', '#ffffff');

        [$pr, $pg, $pb] = cityHexToRgb($primary);
        [$sr, $sg, $sb] = cityHexToRgb($secondary);
        [$ar, $ag, $ab] = cityHexToRgb($accent);
        [$hr, $hg, $hb] = cityHexToRgb($highlight);

        return [
            '--aio-blue' => $primary,
            '--aio-navy' => $secondary,
            '--aio-navy-deep' => $secondaryDeep,
            '--aio-teal' => $accent,
            '--aio-gold' => $highlight,
            '--aio-blue-soft' => $primarySoft,
            '--aio-teal-soft' => $accentSoft,
            '--aio-gold-soft' => $highlightSoft,
            '--aio-ink' => $ink,
            '--aio-muted' => $muted,
            '--aio-line' => $line,
            '--aio-surface' => $surface,
            '--aio-white' => $white,
            '--aio-blue-rgb' => "{$pr}, {$pg}, {$pb}",
            '--aio-navy-rgb' => "{$sr}, {$sg}, {$sb}",
            '--aio-teal-rgb' => "{$ar}, {$ag}, {$ab}",
            '--aio-gold-rgb' => "{$hr}, {$hg}, {$hb}",
            '--aio-brand-grad' => "linear-gradient(135deg, {$secondary} 0%, {$primary} 55%, {$accent} 120%)",
            '--aio-hero-grad' => "linear-gradient(90deg, rgba({$sr}, {$sg}, {$sb}, 0.82) 0%, rgba({$pr}, {$pg}, {$pb}, 0.45) 55%, rgba({$ar}, {$ag}, {$ab}, 0.28) 100%)",
            '--aio-shadow' => "0 10px 28px rgba({$sr}, {$sg}, {$sb}, 0.1)",
            '--aio-radius' => '14px',
            '--aio-font' => '"IBM Plex Sans", "Segoe UI", system-ui, sans-serif',
        ];
    }
}

if (!function_exists('cityBrandCss')) {
    /**
     * Inline :root CSS block for layouts that need the brand theme.
     */
    function cityBrandCss(): string
    {
        $lines = [];
        foreach (cityBrandCssVariables() as $property => $value) {
            $lines[] = '  ' . $property . ': ' . $value . ';';
        }

        return ":root {\n" . implode("\n", $lines) . "\n}";
    }
}

if (!function_exists('frontendCmsPageSettings')) {
    /**
     * Read section settings from a Frontend CMS page (by name/slug) for a school.
     * Used when pagesetting() is unavailable outside the current section render.
     */
    function frontendCmsPageSettings(string $pageName, ?string $slug = null, ?int $schoolId = null): array
    {
        static $cache = [];

        $schoolId = $schoolId ?: (function_exists('publicSiteSchoolId')
            ? publicSiteSchoolId()
            : (app()->bound('school') ? (int) app('school')->id : 1));
        $cacheKey = $schoolId . ':' . $pageName . ':' . ($slug ?: '');

        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $settings = [];
        try {
            if (!class_exists(\Larabuild\Pagebuilder\Models\Page::class)) {
                return $cache[$cacheKey] = $settings;
            }

            $page = \Larabuild\Pagebuilder\Models\Page::query()
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($pageName, $slug) {
                    $q->where('name', $pageName);
                    if ($slug) {
                        $q->orWhere('slug', $slug);
                    }
                })
                ->first();

            if (!$page && function_exists('cityPublicWebsiteSchoolId')) {
                $publicId = (int) cityPublicWebsiteSchoolId();
                if ($publicId !== (int) $schoolId) {
                    $page = \Larabuild\Pagebuilder\Models\Page::query()
                        ->where('school_id', $publicId)
                        ->where(function ($q) use ($pageName, $slug) {
                            $q->where('name', $pageName);
                            if ($slug) {
                                $q->orWhere('slug', $slug);
                            }
                        })
                        ->first();
                }
            }

            $sectionData = $page->settings['section_data'] ?? [];
            if (is_array($sectionData)) {
                foreach ($sectionData as $section) {
                    $fields = $section['settings'] ?? [];
                    if (!is_array($fields)) {
                        continue;
                    }
                    foreach ($fields as $key => $meta) {
                        if (!is_array($meta) || !array_key_exists('value', $meta)) {
                            continue;
                        }
                        $value = $meta['value'];
                        if ($value === null || $value === '') {
                            continue;
                        }
                        if (is_array($value) && count($value) === 0) {
                            continue;
                        }
                        // Prefer first non-empty value; allow later sections to replace empty placeholders
                        if (!array_key_exists($key, $settings) || $settings[$key] === null || $settings[$key] === '' || (is_array($settings[$key]) && count($settings[$key]) === 0)) {
                            $settings[$key] = $value;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $settings = [];
        }

        return $cache[$cacheKey] = $settings;
    }
}

if (!function_exists('headerCmsSetting')) {
    /**
     * One Header Content CMS value. Prefer live pagesetting() when in that section.
     */
    function headerCmsSetting(string $key, $default = null)
    {
        $isEmpty = static function ($value): bool {
            if ($value === null || $value === '') {
                return true;
            }
            if (is_array($value) && count($value) === 0) {
                return true;
            }

            return false;
        };

        if (function_exists('pagesetting')) {
            try {
                $live = pagesetting($key);
                if (!$isEmpty($live)) {
                    return $live;
                }
            } catch (\Throwable $e) {
                // fall through to page lookup
            }
        }

        $settings = frontendCmsPageSettings('header_menu', 'frontend-header');
        if (!array_key_exists($key, $settings) || $isEmpty($settings[$key])) {
            return $default;
        }

        return $settings[$key];
    }
}

if (!function_exists('headerCmsBrand')) {
    /**
     * Brand strings for header / mobile — CMS first, then cityBrand / lang fallbacks.
     *
     * @return array{name:string,tagline:string,short:string,subtitle:string,phone:?string,email:?string,address:?string,logo:?string}
     */
    function headerCmsBrand(): array
    {
        $name = trim((string) headerCmsSetting(
            'header_brand_name',
            function_exists('cityBrand') ? cityBrand('name', 'Mechara-Micheta City Education Office') : 'Mechara-Micheta City Education Office'
        ));
        $tagline = trim((string) headerCmsSetting('header_tagline', __('site.tagline')));
        $short = trim((string) headerCmsSetting('header_brand_short', __('site.brand_short')));
        $subtitle = trim((string) headerCmsSetting('header_brand_subtitle', __('site.education_office')));
        $phone = trim((string) headerCmsSetting('header_contact_phone', ''));
        $email = trim((string) headerCmsSetting('header_contact_email', ''));
        $address = trim((string) headerCmsSetting('header_contact_address', ''));

        // Fall back to left-menu repeater for phone/email if dedicated fields empty
        if ($phone === '' || $email === '') {
            $left = headerCmsSetting('header-left-menus', []);
            if (is_array($left)) {
                foreach ($left as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $label = trim((string) ($item['header-left-menu-label'] ?? ''));
                    $url = trim((string) ($item['header-left-menu-icon-url'] ?? ''));
                    $icon = strtolower((string) ($item['header-left-menu-icon-class'] ?? ''));
                    if ($phone === '' && (str_contains($icon, 'phone') || str_starts_with($url, 'tel:') || preg_match('/\+?\d[\d\s\-]{6,}/', $label))) {
                        $phone = $label !== '' ? $label : preg_replace('/^tel:/i', '', $url);
                    }
                    if ($email === '' && (str_contains($icon, 'envelope') || str_contains($icon, 'mail') || str_starts_with($url, 'mailto:') || str_contains($label, '@'))) {
                        $email = $label !== '' ? $label : preg_replace('/^mailto:/i', '', $url);
                    }
                }
            }
        }

        $logo = null;
        if (function_exists('pbImageSrc')) {
            $logo = pbImageSrc(headerCmsSetting('header_menu_image'));
        } elseif (function_exists('pbMediaUrl')) {
            $logo = pbMediaUrl(headerCmsSetting('header_menu_image'));
        }
        if (!$logo) {
            $logo = defaultLogo(optional(generalSetting())->logo ?? null);
        }

        return [
            'name' => $name !== '' ? $name : 'Mechara-Micheta City Education Office',
            'tagline' => $tagline !== '' ? $tagline : 'All In One School Management System',
            'short' => $short !== '' ? $short : 'Mechara-Micheta',
            'subtitle' => $subtitle !== '' ? $subtitle : 'Education Office',
            'phone' => $phone !== '' ? $phone : null,
            'email' => $email !== '' ? $email : null,
            'address' => $address !== '' ? $address : null,
            'logo' => $logo,
        ];
    }
}

if (!function_exists('footerCmsSetting')) {
    function footerCmsSetting(string $key, $default = null)
    {
        $isEmpty = static function ($value): bool {
            if ($value === null || $value === '') {
                return true;
            }
            if (is_array($value) && count($value) === 0) {
                return true;
            }

            return false;
        };

        if (function_exists('pagesetting')) {
            try {
                $live = pagesetting($key);
                if (!$isEmpty($live)) {
                    return $live;
                }
            } catch (\Throwable $e) {
            }
        }

        $settings = frontendCmsPageSettings('footer_menu', 'frontend-footer');
        if (!array_key_exists($key, $settings) || $isEmpty($settings[$key])) {
            return $default;
        }

        return $settings[$key];
    }
}

if (!function_exists('loginCmsSettings')) {
    /**
     * Read Frontend CMS login-content settings for the public/login school.
     * Safe when the login_page row is missing (returns []).
     */
    function loginCmsSettings(?int $schoolId = null): array
    {
        static $cache = [];

        $schoolId = $schoolId ?: (function_exists('publicSiteSchoolId')
            ? publicSiteSchoolId()
            : (app()->bound('school') ? (int) app('school')->id : 1));

        if (array_key_exists($schoolId, $cache)) {
            return $cache[$schoolId];
        }

        $settings = [];
        try {
            if (!class_exists(\Larabuild\Pagebuilder\Models\Page::class)) {
                return $cache[$schoolId] = $settings;
            }

            $page = \Larabuild\Pagebuilder\Models\Page::query()
                ->where('school_id', $schoolId)
                ->where(function ($q) {
                    $q->where('name', 'login_page')->orWhere('slug', 'frontend-login');
                })
                ->first();

            if (!$page && function_exists('cityPublicWebsiteSchoolId')) {
                $publicId = (int) cityPublicWebsiteSchoolId();
                if ($publicId !== (int) $schoolId) {
                    $page = \Larabuild\Pagebuilder\Models\Page::query()
                        ->where('school_id', $publicId)
                        ->where(function ($q) {
                            $q->where('name', 'login_page')->orWhere('slug', 'frontend-login');
                        })
                        ->first();
                }
            }

            $sectionData = $page->settings['section_data'] ?? [];
            if (is_array($sectionData)) {
                foreach ($sectionData as $section) {
                    $fields = $section['settings'] ?? [];
                    if (!is_array($fields)) {
                        continue;
                    }
                    foreach ($fields as $key => $meta) {
                        if (!is_array($meta) || !array_key_exists('value', $meta)) {
                            continue;
                        }
                        $value = $meta['value'];
                        if ($value === null || $value === '') {
                            continue;
                        }
                        $settings[$key] = $value;
                    }
                }
            }
        } catch (\Throwable $e) {
            $settings = [];
        }

        return $cache[$schoolId] = $settings;
    }
}

if (!function_exists('loginCmsSetting')) {
    /**
     * One Frontend CMS login setting with fallback.
     */
    function loginCmsSetting(string $key, $default = null)
    {
        $settings = loginCmsSettings();
        if (!array_key_exists($key, $settings) || $settings[$key] === null || $settings[$key] === '') {
            return $default;
        }

        return $settings[$key];
    }
}

if (!function_exists('loginCmsLogoUrl')) {
    /**
     * Optional login logo from Frontend CMS; null means use system default logo.
     */
    function loginCmsLogoUrl(): ?string
    {
        $file = loginCmsSetting('login_logo');
        if (!$file) {
            return null;
        }

        if (function_exists('pbMediaUrl')) {
            $url = pbMediaUrl($file);
            if ($url) {
                return $url;
            }
        }

        if (is_array($file) && !empty($file[0]['thumbnail'])) {
            return function_exists('pbNormalizeMediaUrl')
                ? pbNormalizeMediaUrl((string) $file[0]['thumbnail'])
                : $file[0]['thumbnail'];
        }

        return null;
    }
}
