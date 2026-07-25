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

        $logId = session('break_glass_log_id');
        if (!$logId) {
            return null;
        }

        $log = BreakGlassLog::find($logId);
        if (!$log || (int) $log->city_user_id !== (int) $user->id || !$log->isActive()) {
            session()->forget(['break_glass_log_id', 'break_glass_school_id']);
            session(['isSchoolAdmin' => false]);
            cityForgetTenantSessionCache();
            if ($log && !$log->ended_at) {
                $log->update(['ended_at' => now()]);
            }
            return null;
        }

        return $log;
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
        ]);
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
