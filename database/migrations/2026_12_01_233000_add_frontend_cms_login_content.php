<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

return new class extends Migration
{
    /**
     * Additive only: Frontend CMS "Login Content" menu + login_page rows.
     * Does not modify existing speech/pagebuilder content or drop data.
     */
    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            $exists = Permission::where('route', 'pagebuilder.login')->exists();
            if (!$exists) {
                $permission = Permission::create([
                    'module' => null,
                    'sidebar_menu' => 'front_setting',
                    'name' => 'Login Content',
                    'lang_name' => 'front_settings.Login Content',
                    'icon' => null,
                    'route' => 'pagebuilder.login',
                    'parent_route' => 'frontend_cms',
                    'is_admin' => 1,
                    'is_teacher' => 0,
                    'is_student' => 0,
                    'is_parent' => 0,
                    'position' => 5,
                    'is_saas' => 0,
                    'is_menu' => 1,
                    'status' => 1,
                    'menu_status' => 1,
                    'permission_section' => 0,
                    'type' => 2,
                    'school_id' => 1,
                ]);

                // Grant to roles/schools that already can edit Header Content.
                if (Schema::hasTable('assign_permissions')) {
                    $headerPermId = Permission::where('route', 'pagebuilder.header')->value('id');
                    if ($headerPermId) {
                        $assignments = DB::table('assign_permissions')
                            ->where('permission_id', $headerPermId)
                            ->get(['role_id', 'school_id']);
                        foreach ($assignments as $row) {
                            $already = DB::table('assign_permissions')
                                ->where('permission_id', $permission->id)
                                ->where('role_id', $row->role_id)
                                ->where('school_id', $row->school_id)
                                ->exists();
                            if (!$already) {
                                DB::table('assign_permissions')->insert([
                                    'permission_id' => $permission->id,
                                    'role_id' => $row->role_id,
                                    'school_id' => $row->school_id,
                                    'status' => 1,
                                    'menu_status' => 1,
                                    'created_by' => 1,
                                    'updated_by' => 1,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }
        }

        if (!Schema::hasTable('infixedu__pages')) {
            return;
        }

        $schoolIds = DB::table('infixedu__pages')
            ->whereIn('slug', ['frontend-header', 'home', 'frontend-footer'])
            ->orWhereIn('name', ['header_menu', 'footer_menu'])
            ->distinct()
            ->pluck('school_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!$schoolIds) {
            $schoolIds = [1];
        }

        $defaultSettings = [
            'grids' => [[
                'grid' => '12x1',
                'position' => '0',
                'grid_id' => 'login_grid_01',
                'data' => [[[
                    'id' => 'login_sec_01',
                    'section_id' => 'login-content',
                    'position' => '0',
                ]]],
            ]],
            'section_data' => [
                'login_sec_01' => [
                    'settings' => [
                        'login_brand_name' => [
                            'value' => 'Mechara-Micheta City Education Office',
                            'is_array' => '0',
                        ],
                        'login_page_title' => [
                            'value' => 'Login',
                            'is_array' => '0',
                        ],
                        'login_button_text' => [
                            'value' => 'Sign In',
                            'is_array' => '0',
                        ],
                        'login_home_link_label' => [
                            'value' => 'Back to website',
                            'is_array' => '0',
                        ],
                    ],
                    'styles' => [],
                ],
            ],
        ];

        foreach ($schoolIds as $schoolId) {
            $exists = DB::table('infixedu__pages')
                ->where('school_id', $schoolId)
                ->where(function ($q) {
                    $q->where('name', 'login_page')->orWhere('slug', 'frontend-login');
                })
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('infixedu__pages')->insert([
                'name' => 'login_page',
                'title' => 'Login Page',
                'description' => 'Login page content managed from Frontend CMS',
                'slug' => 'frontend-login',
                'settings' => json_encode($defaultSettings),
                'home_page' => 0,
                'status' => 'published',
                'school_id' => $schoolId,
                'created_by' => 1,
                'published_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep login pages/content; only remove the menu permission on rollback.
        if (Schema::hasTable('permissions')) {
            $perm = Permission::where('route', 'pagebuilder.login')->first();
            if ($perm) {
                if (Schema::hasTable('assign_permissions')) {
                    DB::table('assign_permissions')->where('permission_id', $perm->id)->delete();
                }
                $perm->delete();
            }
        }
    }
};
