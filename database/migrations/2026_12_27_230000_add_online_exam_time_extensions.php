<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sm_online_exam_time_extensions')) {
            Schema::create('sm_online_exam_time_extensions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('city_online_exam_id')->nullable();
                $table->unsignedInteger('online_exam_id')->nullable();
                $table->unsignedInteger('school_id')->nullable();
                $table->unsignedInteger('academic_id')->nullable();
                $table->dateTime('previous_end');
                $table->dateTime('new_end');
                $table->unsignedSmallInteger('minutes');
                $table->longText('marks_snapshot')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $this->addPermission(
            'online-exam-add-time',
            'Add Time',
            'online-exam',
            'online-exam-edit'
        );
        $this->addPermission(
            'city.online-exam.add-time',
            'Add Time',
            'city.online-exam',
            'city.online-exam.show'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_online_exam_time_extensions');
    }

    private function addPermission(string $route, string $name, string $parent, string $grantFromRoute): void
    {
        if (!Schema::hasTable('permissions') || Permission::where('route', $route)->exists()) {
            return;
        }

        $permission = Permission::create([
            'module' => null,
            'sidebar_menu' => null,
            'name' => $name,
            'route' => $route,
            'parent_route' => $parent,
            'is_admin' => 1,
            'is_teacher' => 1,
            'is_student' => 0,
            'is_parent' => 0,
            'position' => 1,
            'is_saas' => 0,
            'is_menu' => 0,
            'status' => 1,
            'menu_status' => 1,
            'permission_section' => 0,
            'type' => 3,
            'school_id' => 1,
        ]);

        if (!Schema::hasTable('assign_permissions')) {
            return;
        }

        $sourceId = Permission::where('route', $grantFromRoute)->value('id');
        if (!$sourceId) {
            return;
        }

        $rows = DB::table('assign_permissions')->where('permission_id', $sourceId)->get(['role_id', 'school_id']);
        foreach ($rows as $row) {
            $exists = DB::table('assign_permissions')
                ->where('permission_id', $permission->id)
                ->where('role_id', $row->role_id)
                ->where('school_id', $row->school_id)
                ->exists();
            if ($exists) {
                continue;
            }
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
};
