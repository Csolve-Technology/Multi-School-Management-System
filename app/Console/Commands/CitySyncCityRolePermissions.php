<?php

namespace App\Console\Commands;

use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\MenuManage\Entities\Sidebar;
use Modules\RolePermission\Entities\InfixRole;
use Modules\RolePermission\Entities\Permission;

class CitySyncCityRolePermissions extends Command
{
    protected $signature = 'city:sync-city-role-permissions {--replace : Drop existing role-22 assignments on the platform school first}';

    protected $description = 'Register city routes in permissions and assign them to City Education Officer on the platform tenant';

    public function handle()
    {
        if (!class_exists(Permission::class) || !Schema::hasTable('permissions') || !Schema::hasTable('assign_permissions')) {
            $this->error('RolePermission tables missing.');
            return 1;
        }

        $roleId = cityRoleId();
        if (!$roleId) {
            $this->error('City Education Officer role not found. Run city:setup-office first.');
            return 1;
        }

        $role = InfixRole::find($roleId);
        if ($role && (int) $role->is_saas === 1) {
            $role->is_saas = 0;
            $role->save();
            $this->line("Set role #{$roleId} is_saas=0 so it appears in Role & Permission.");
        }

        $tree = include base_path('resources/var/permission/city_permissions.php');
        foreach ($tree as $item) {
            storePermissionData($item);
        }
        $this->info('City permission rows registered.');

        $routes = $this->collectRoutes($tree);
        $permissionIds = Permission::whereIn('route', $routes)->pluck('id')->all();
        if (!$permissionIds) {
            $this->error('City permission rows were not created.');
            return 1;
        }

        $schoolId = cityPlatformSchoolId();
        if ($this->option('replace')) {
            DB::table('assign_permissions')
                ->where('role_id', $roleId)
                ->where('school_id', $schoolId)
                ->delete();
        }

        $existing = DB::table('assign_permissions')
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
            DB::table('assign_permissions')->insert($chunk);
        }

        Cache::forget('PermissionList_' . (function_exists('SaasDomain') ? SaasDomain() : 'app'));
        Cache::forget('RoleList_' . (function_exists('SaasDomain') ? SaasDomain() : 'app'));
        $this->info('Assigned ' . count($permissionIds) . ' city permission(s) to role #' . $roleId . ' on school #' . $schoolId . ' (+' . count($rows) . ' new).');

        $this->syncCitySidebars($roleId, $routes, $schoolId);
        $this->stripCityPermissionsFromNonCityRoles($permissionIds, $roleId, $schoolId);
        $this->line('City officers should re-login so the sidebar refreshes.');
        return 0;
    }

    /**
     * City routes must not appear on school admin roles or non-platform schools.
     */
    private function stripCityPermissionsFromNonCityRoles(array $permissionIds, int $cityRoleId, int $platformSchoolId): void
    {
        if (!$permissionIds) {
            return;
        }

        $removed = DB::table('assign_permissions')
            ->whereIn('permission_id', $permissionIds)
            ->where(function ($q) use ($cityRoleId, $platformSchoolId) {
                $q->where('role_id', '!=', $cityRoleId)
                    ->orWhere('school_id', '!=', $platformSchoolId);
            })
            ->delete();

        if (class_exists(Sidebar::class) && Schema::hasTable('sidebars')) {
            Sidebar::whereIn('permission_id', $permissionIds)
                ->where(function ($q) use ($cityRoleId, $platformSchoolId) {
                    $q->where('role_id', '!=', $cityRoleId)
                        ->orWhere('school_id', '!=', $platformSchoolId);
                })
                ->delete();
        }

        if ($removed) {
            $this->info("Removed {$removed} city permission assignment(s) from non-city roles / schools.");
        }
    }

    /**
     * @param array $tree
     * @return string[]
     */
    private function collectRoutes(array $tree): array
    {
        $routes = [];
        foreach ($tree as $item) {
            if (!empty($item['route'])) {
                $routes[] = $item['route'];
            }
            if (!empty($item['child']) && is_array($item['child'])) {
                $routes = array_merge($routes, $this->collectRoutes($item['child']));
            }
        }
        return array_values(array_unique($routes));
    }

    /**
     * Put city items at the top of the City Education Officer sidebar so they
     * are not nested under Dashboard (MenuManage defaults parent_id=1).
     */
    private function syncCitySidebars(int $roleId, array $routes, int $schoolId): void
    {
        if (!class_exists(Sidebar::class) || !Schema::hasTable('sidebars')) {
            return;
        }

        $permissions = Permission::whereIn('route', $routes)
            ->where('is_menu', 1)
            ->orderBy('position')
            ->get();
        $parent = $permissions->firstWhere('route', 'city');
        if (!$parent) {
            $this->warn('City sidebar parent permission missing; skip sidebar seed.');
            return;
        }

        $userIds = User::where('role_id', $roleId)->pluck('id')->all();
        $targets = [];
        foreach ($userIds as $userId) {
            $targets[] = (int) $userId;
        }
        $targets[] = null;

        foreach ($targets as $userId) {
            Sidebar::updateOrCreate(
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
            $position = 1;
            foreach ($permissions as $permission) {
                if ($permission->route === 'city') {
                    continue;
                }
                $position++;
                Sidebar::updateOrCreate(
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
            }
            if ($userId) {
                Cache::forget('sidebars' . $userId);
            }
        }

        Cache::forget('sidebar_role_' . $roleId);
        $this->info('City sidebar seeded for ' . count($userIds) . ' officer(s) (+ role-based row).');
    }
}
