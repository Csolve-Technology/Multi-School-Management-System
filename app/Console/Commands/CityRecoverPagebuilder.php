<?php

namespace App\Console\Commands;

use App\SmGeneralSettings;
use App\SmSchool;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\MenuManage\Entities\Sidebar;
use Modules\RolePermission\Entities\Permission;

class CityRecoverPagebuilder extends Command
{
    protected $signature = 'city:recover-pagebuilder
        {--school= : Limit theme/permission fix to one school id}
        {--dry-run : Show what would change without writing}';

    protected $description = 'Recover Aora Pagebuilder under Frontend CMS (theme, permissions, sidebars, caches)';

    /** Edulia-only Frontend CMS routes that ThemeManageController toggles */
    protected array $eduliaRoutes = [
        'home-slider',
        'expert-teacher',
        'photo-gallery',
        'video-gallery',
        'front-result',
        'front-class-routine',
        'front-exam-routine',
        'front-academic-calendar',
        'news-comment-list',
        'pagebuilder',
        'pagebuilder.header',
        'pagebuilder.login',
        'pagebuilder.footer',
    ];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $schoolFilter = $this->option('school') !== null ? (int) $this->option('school') : null;

        $this->info('==> Aora Pagebuilder recovery' . ($dry ? ' (dry-run)' : ''));

        if (!$this->assertPackagePresent()) {
            return 1;
        }

        if (!Schema::hasTable('permissions')) {
            $this->error('permissions table missing.');
            return 1;
        }

        $this->ensurePermissionRows($dry);
        $this->enableEduliaThemeAndMenus($schoolFilter, $dry);
        $this->ensureAssignPermissions($dry);
        $this->ensureSidebars($dry);
        $this->ensurePagesTable($dry);

        if (!$dry) {
            $this->clearCaches();
        }

        $this->newLine();
        $this->diagnose();
        $this->newLine();
        $this->info('Done. Ask admins to re-login (or hard-refresh) so the sidebar reloads.');
        $this->line('Then open: Frontend CMS → Aora Pagebuilder');

        return 0;
    }

    protected function assertPackagePresent(): bool
    {
        $provider = base_path('packages/larabuild/pagebuilder/src/ServiceProvider.php');
        $config = config_path('pagebuilder.php');

        if (!is_file($provider)) {
            $this->error("Missing package file: {$provider}");
            $this->line('Run git pull on the server so packages/larabuild/pagebuilder is present.');
            return false;
        }

        if (!is_file($config)) {
            $this->warn('config/pagebuilder.php missing — publishing config…');
            Artisan::call('vendor:publish', [
                '--provider' => 'Larabuild\\Pagebuilder\\ServiceProvider',
                '--tag' => 'config',
                '--force' => true,
            ]);
        }

        if (!class_exists(\Larabuild\Pagebuilder\ServiceProvider::class)) {
            $this->error('Larabuild\\Pagebuilder\\ServiceProvider class not autoloadable.');
            $this->line('On the server run: composer dump-autoload -o');
            return false;
        }

        $this->line('Package OK: packages/larabuild/pagebuilder');
        return true;
    }

    protected function ensurePermissionRows(bool $dry): void
    {
        $needed = [
            'pagebuilder' => [
                'name' => 'Aora Pagebuilder',
                'lang_name' => 'front_settings.Aora Pagebuilder',
                'parent_route' => 'frontend_cms',
                'position' => 2,
            ],
            'pagebuilder.header' => [
                'name' => 'Header Content',
                'lang_name' => 'front_settings.Header Content',
                'parent_route' => 'frontend_cms',
                'position' => 3,
            ],
            'pagebuilder.login' => [
                'name' => 'Login Content',
                'lang_name' => 'front_settings.Login Content',
                'parent_route' => 'frontend_cms',
                'position' => 5,
            ],
            'pagebuilder.footer' => [
                'name' => 'Footer Content',
                'lang_name' => 'front_settings.Footer Content',
                'parent_route' => 'frontend_cms',
                'position' => 4,
            ],
            'frontend_cms' => [
                'name' => 'Frontend CMS',
                'lang_name' => 'common.frontend_cms',
                'parent_route' => null,
                'position' => 16,
            ],
        ];

        foreach ($needed as $route => $meta) {
            $exists = Permission::where('route', $route)->exists();
            if ($exists) {
                $this->line("Permission exists: {$route}");
                continue;
            }

            $this->warn("Creating missing permission: {$route}");
            if ($dry) {
                continue;
            }

            Permission::create([
                'module' => null,
                'sidebar_menu' => 'front_setting',
                'name' => $meta['name'],
                'lang_name' => $meta['lang_name'],
                'icon' => $route === 'frontend_cms' ? 'flaticon-website' : null,
                'route' => $route,
                'parent_route' => $meta['parent_route'],
                'is_admin' => 1,
                'is_teacher' => 0,
                'is_student' => 0,
                'is_parent' => 0,
                'position' => $meta['position'],
                'is_saas' => 0,
                'is_menu' => 1,
                'status' => 1,
                'menu_status' => 1,
                'permission_section' => 0,
                'type' => 2,
                'school_id' => 1,
            ]);
        }
    }

    protected function enableEduliaThemeAndMenus(?int $schoolFilter, bool $dry): void
    {
        $schools = SmSchool::query()
            ->when($schoolFilter, fn ($q) => $q->where('id', $schoolFilter))
            ->where('active_status', 1)
            ->pluck('school_name', 'id');

        foreach ($schools as $schoolId => $name) {
            $gs = SmGeneralSettings::where('school_id', $schoolId)->first();
            if (!$gs) {
                $this->warn("No general settings for school #{$schoolId} ({$name})");
                continue;
            }

            if ($gs->active_theme !== 'edulia') {
                $this->warn("School #{$schoolId}: active_theme was [{$gs->active_theme}] → edulia");
                if (!$dry) {
                    $gs->active_theme = 'edulia';
                    $gs->save();
                }
            } else {
                $this->line("School #{$schoolId}: theme already edulia");
            }
        }

        $query = Permission::whereIn('route', $this->eduliaRoutes);
        $disabled = (clone $query)->where(function ($q) {
            $q->where('status', '!=', 1)->orWhere('menu_status', '!=', 1);
        })->count();

        $this->line("Permissions to enable: {$disabled} row(s) among edulia frontend routes");

        if (!$dry) {
            $query->update(['status' => 1, 'menu_status' => 1]);
            // Parent Frontend CMS must stay visible
            Permission::where('route', 'frontend_cms')->update(['status' => 1, 'menu_status' => 1]);
        }
    }

    protected function ensureAssignPermissions(bool $dry): void
    {
        if (!Schema::hasTable('assign_permissions')) {
            $this->warn('assign_permissions table missing — skip role assignment.');
            return;
        }

        $permissionIds = Permission::whereIn('route', array_merge(['frontend_cms'], $this->eduliaRoutes))
            ->pluck('id')
            ->all();

        if (!$permissionIds) {
            $this->error('No pagebuilder/frontend_cms permission ids found.');
            return;
        }

        // Super admin + school admin (Infix defaults)
        $roleIds = [1, 5];
        if (Schema::hasTable('infix_roles')) {
            $roleIds = DB::table('infix_roles')
                ->whereIn('id', [1, 5])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all() ?: [1];
        }

        $schoolIds = SmSchool::where('active_status', 1)->pluck('id')->all();
        $added = 0;

        foreach ($schoolIds as $schoolId) {
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    $exists = DB::table('assign_permissions')
                        ->where('school_id', $schoolId)
                        ->where('role_id', $roleId)
                        ->where('permission_id', $permissionId)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $added++;
                    if ($dry) {
                        continue;
                    }

                    DB::table('assign_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                        'status' => 1,
                        'menu_status' => 1,
                        'created_by' => 1,
                        'updated_by' => 1,
                        'school_id' => $schoolId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        $this->line("Assign permissions added: {$added}");
    }

    protected function ensureSidebars(bool $dry): void
    {
        if (!Schema::hasTable('sidebars') || !class_exists(Sidebar::class)) {
            $this->warn('sidebars table/module missing — skip sidebar repair.');
            return;
        }

        $permissions = Permission::whereIn('route', ['frontend_cms', 'pagebuilder', 'pagebuilder.header', 'pagebuilder.login', 'pagebuilder.footer'])
            ->get()
            ->keyBy('route');

        if (!$permissions->has('pagebuilder') || !$permissions->has('frontend_cms')) {
            $this->error('Cannot repair sidebars — core permissions missing.');
            return;
        }

        $frontendCmsId = $permissions['frontend_cms']->id;
        $pagebuilderId = $permissions['pagebuilder']->id;

        // Users who already have Frontend CMS in sidebar should also have Aora Pagebuilder
        $parents = Sidebar::where('permission_id', $frontendCmsId)
            ->where('active_status', 1)
            ->get();

        $created = 0;
        $reactivated = 0;

        foreach ($parents as $parent) {
            $existing = Sidebar::where('permission_id', $pagebuilderId)
                ->where('role_id', $parent->role_id)
                ->when($parent->user_id, fn ($q) => $q->where('user_id', $parent->user_id), fn ($q) => $q->whereNull('user_id'))
                ->first();

            if ($existing) {
                if ((int) $existing->active_status !== 1 || (int) $existing->parent !== (int) $parent->permission_id && (int) $existing->parent !== (int) $parent->id) {
                    // Keep parent pointer as permission id of frontend_cms (Infix convention in this DB)
                    if (!$dry) {
                        $existing->active_status = 1;
                        if (!$existing->parent) {
                            $existing->parent = $frontendCmsId;
                        }
                        $existing->save();
                    }
                    $reactivated++;
                }
                continue;
            }

            $created++;
            if ($dry) {
                continue;
            }

            Sidebar::create([
                'permission_id' => $pagebuilderId,
                'user_id' => $parent->user_id,
                'role_id' => $parent->role_id,
                'parent' => $frontendCmsId,
                'position' => 2,
                'active_status' => 1,
                'ignore' => 0,
            ]);
        }

        // Also reactivate any inactive pagebuilder sidebars
        $inactive = Sidebar::where('permission_id', $pagebuilderId)->where('active_status', '!=', 1)->count();
        if ($inactive && !$dry) {
            Sidebar::where('permission_id', $pagebuilderId)->update(['active_status' => 1]);
            $reactivated += $inactive;
        }

        $this->line("Sidebars: created {$created}, reactivated {$reactivated}");
    }

    protected function ensurePagesTable(bool $dry): void
    {
        $table = config('pagebuilder.db_prefix', 'infixedu__') . 'pages';
        if (Schema::hasTable($table)) {
            $count = DB::table($table)->count();
            $this->line("Pages table OK: {$table} ({$count} row(s))");
            return;
        }

        $this->warn("Missing table {$table}. Publishing/migrating pagebuilder…");
        if ($dry) {
            return;
        }

        try {
            Artisan::call('vendor:publish', [
                '--provider' => 'Larabuild\\Pagebuilder\\ServiceProvider',
                '--force' => true,
            ]);
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            $this->error('Could not create pages table: ' . $e->getMessage());
        }
    }

    protected function clearCaches(): void
    {
        foreach (['config:clear', 'cache:clear', 'route:clear', 'view:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
                $this->line("Ran {$cmd}");
            } catch (\Throwable $e) {
                $this->warn("{$cmd} failed: " . $e->getMessage());
            }
        }

        // Drop sidebar forever-caches for known admin users
        if (Schema::hasTable('users')) {
            User::query()->whereIn('role_id', [1, 5])->limit(200)->pluck('id')->each(function ($id) {
                Cache::forget('sidebars' . $id);
            });
        }
        Cache::forget('generalSetting');
        $this->line('Sidebar / generalSetting caches cleared');
    }

    protected function diagnose(): void
    {
        $this->info('==> Diagnosis');

        $theme = SmGeneralSettings::query()
            ->select('school_id', 'active_theme')
            ->orderBy('school_id')
            ->get();
        foreach ($theme as $row) {
            $ok = $row->active_theme === 'edulia' ? 'OK' : 'FIX';
            $this->line("  [{$ok}] school {$row->school_id} theme={$row->active_theme}");
        }

        foreach (['frontend_cms', 'pagebuilder', 'pagebuilder.header', 'pagebuilder.login', 'pagebuilder.footer'] as $route) {
            $p = Permission::where('route', $route)->first();
            if (!$p) {
                $this->line("  [MISSING] permission {$route}");
                continue;
            }
            $ok = ((int) $p->status === 1 && (int) $p->menu_status === 1) ? 'OK' : 'OFF';
            $this->line("  [{$ok}] {$route} status={$p->status} menu_status={$p->menu_status}");
        }

        if (Schema::hasTable('sidebars')) {
            $pbId = Permission::where('route', 'pagebuilder')->value('id');
            $active = Sidebar::where('permission_id', $pbId)->where('active_status', 1)->count();
            $this->line("  Active pagebuilder sidebar rows: {$active}");
        }

        $providerLoaded = in_array(
            \Larabuild\Pagebuilder\ServiceProvider::class,
            array_keys(app()->getLoadedProviders()),
            true
        ) || app()->providerIsLoaded(\Larabuild\Pagebuilder\ServiceProvider::class);

        $this->line('  ServiceProvider loaded: ' . ($providerLoaded ? 'yes' : 'no'));
    }
}
