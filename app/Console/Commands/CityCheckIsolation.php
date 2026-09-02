<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixRole;

/**
 * Repeatable Phase 5 isolation checks. Does not mutate data.
 */
class CityCheckIsolation extends Command
{
    protected $signature = 'city:check-isolation';

    protected $description = 'Verify city route guards, role-22 permission seed, and tenant isolation';

    public function handle()
    {
        $ok = true;

        $this->info('City isolation checks');
        $this->line('Platform school_id: ' . cityPlatformSchoolId());

        $cityRoutes = collect(Route::getRoutes())->filter(function ($route) {
            $name = $route->getName();
            return $name && (strpos($name, 'city.') === 0 || $name === 'city');
        });

        if ($cityRoutes->isEmpty()) {
            $this->error('No named city.* routes registered.');
            $ok = false;
        } else {
            $missingGuard = [];
            foreach ($cityRoutes as $route) {
                $middleware = method_exists($route, 'gatherMiddleware')
                    ? $route->gatherMiddleware()
                    : $route->middleware();
                if (!in_array('cityOffice', $middleware, true)) {
                    $missingGuard[] = $route->getName() ?: implode('|', $route->methods()) . ' ' . $route->uri();
                }
            }
            if ($missingGuard) {
                $this->error('City routes missing cityOffice: ' . implode(', ', $missingGuard));
                $ok = false;
            } else {
                $this->info('All ' . $cityRoutes->count() . ' city route(s) sit behind cityOffice.');
            }
        }

        $student = collect(Route::getRoutes())->first(function ($route) {
            return $route->getName() === 'student_list' || $route->uri() === 'student-list';
        });
        if ($student) {
            $mw = method_exists($student, 'gatherMiddleware') ? $student->gatherMiddleware() : $student->middleware();
            if (in_array('cityOffice', $mw, true)) {
                $this->error('student-list must not use cityOffice.');
                $ok = false;
            } else {
                $this->info('student-list is not a city route (city officers need break-glass).');
            }
        }

        $roleId = function_exists('cityRoleId') ? cityRoleId() : null;
        if (!$roleId) {
            $this->error('City Education Officer role missing. Run city:setup-office.');
            $ok = false;
        } elseif (!Schema::hasTable('assign_permissions')) {
            $this->error('assign_permissions table missing.');
            $ok = false;
        } else {
            $count = DB::table('assign_permissions')
                ->where('role_id', $roleId)
                ->where('school_id', cityPlatformSchoolId())
                ->count();
            if ($count < 1) {
                $this->error('Role #' . $roleId . ' has no permissions on the platform tenant. Run city:sync-city-role-permissions.');
                $ok = false;
            } else {
                $this->info("Role #{$roleId} has {$count} permission assignment(s) on school #" . cityPlatformSchoolId() . '.');
            }
            $role = class_exists(InfixRole::class) ? InfixRole::find($roleId) : null;
            if ($role && (int) $role->is_saas === 1) {
                $this->warn('City role is_saas=1; Role & Permission may hide it. Re-run city:sync-city-role-permissions.');
            }
        }

        if (!Schema::hasTable('city_admin_logs')) {
            $this->error('city_admin_logs missing. Run php artisan migrate.');
            $ok = false;
        } else {
            $this->info('city_admin_logs table present.');
        }

        if (!Schema::hasTable('break_glass_logs')) {
            $this->error('break_glass_logs missing.');
            $ok = false;
        } else {
            $this->info('break_glass_logs table present.');
        }

        $scope = File::get(app_path('Scopes/SchoolScope.php'));
        if (strpos($scope, 'cityCanActAsSchool') === false) {
            $this->error('SchoolScope must gate ?school_id= with cityCanActAsSchool (not cityCanViewSchool).');
            $ok = false;
        } else {
            $this->info('SchoolScope does not treat ?school_id= as a city-wide read grant.');
        }

        $readOnly = File::get(app_path('Http/Middleware/CityReadOnlyMiddleware.php'));
        if (strpos($readOnly, "city/*") === false && strpos($readOnly, 'city/*') === false) {
            $this->error('CityReadOnlyMiddleware must allow POST on city/* (onboard/configure).');
            $ok = false;
        } else {
            $this->info('Onboard/configure POSTs remain allowed without break-glass (city/*).');
        }

        if (strpos($readOnly, 'cityRedirectIfBreakGlassExpired') === false) {
            $this->error('CityReadOnlyMiddleware must redirect expired break-glass to the city dashboard.');
            $ok = false;
        } else {
            $this->info('Expired break-glass redirects to city.dashboard.');
        }

        if (strpos($readOnly, 'isAuthSessionRoute') === false || strpos($readOnly, "'logout'") === false) {
            $this->error('CityReadOnlyMiddleware must allow logout for city officers.');
            $ok = false;
        } else {
            $this->info('City officers can logout without break-glass.');
        }

        $helper = File::get(app_path('Helpers/CityHelper.php'));
        if (strpos($helper, 'shouldShowCitySidebar') === false) {
            $this->error('CityHelper must define shouldShowCitySidebar for sidebar isolation.');
            $ok = false;
        } else {
            $this->info('City sidebar hidden from non-city users via shouldShowCitySidebar.');
        }

        $this->line('');
        $this->line('Manual isolation (browser, as each actor):');
        $this->line('  1. City officer, no break-glass: /student-list → 403 (or city dashboard), not another school’s students.');
        $this->line('  2. City officer: /student-list?school_id=OTHER → still cannot read that tenant.');
        $this->line('  3. School admin: /city/dashboard → denied.');
        $this->line('  4. City officer + break-glass: school sidebar GET pages load read-only; POST blocked unless Allow changes.');
        $this->line('  5. Wait for TTL: next click returns to /city/dashboard, not 403.');

        if ($ok) {
            $this->info('Isolation checks: OK');
            return 0;
        }

        $this->error('Isolation checks: FAILED');
        return 1;
    }
}
