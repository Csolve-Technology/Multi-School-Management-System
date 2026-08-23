<?php

namespace App\Console\Commands;

use App\SmSchool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixRole;

class CitySyncPermissions extends Command
{
    protected $signature = 'city:sync-permissions
        {--school= : Target school id (default: every non-platform school)}
        {--from= : Template school id to copy role permissions from}
        {--include-custom : Also copy User Defined roles, not just System roles}
        {--replace : Delete existing assignments for the target school first}';

    protected $description = 'Copy role permission assignments to school tenants so their roles and menus work';

    public function handle()
    {
        if (!Schema::hasTable('assign_permissions')) {
            $this->error('assign_permissions table missing. Is the RolePermission module installed?');
            return 1;
        }

        $template = (int) ($this->option('from') ?: cityTemplateSchoolId());

        $roleQuery = InfixRole::query();
        if (!$this->option('include-custom')) {
            $roleQuery->where('type', 'System');
        }
        $cityRoleId = function_exists('cityRoleId') ? cityRoleId() : null;
        if ($cityRoleId) {
            $roleQuery->where('id', '!=', $cityRoleId);
        }
        $roleIds = $roleQuery->where('is_saas', 0)->pluck('id')->all();

        $source = DB::table('assign_permissions')
            ->where('school_id', $template)
            ->whereIn('role_id', $roleIds)
            ->get();

        if ($source->isEmpty()) {
            $this->error("No permission assignments found for template school #{$template}.");
            return 1;
        }

        $targets = SmSchool::where('active_status', 1)
            ->when($this->option('school'), function ($q) {
                $q->where('id', (int) $this->option('school'));
            }, function ($q) use ($template) {
                $q->whereIn('id', cityManagedSchoolIds() ?: [0])->where('id', '!=', $template);
            })
            ->pluck('school_name', 'id');

        if ($targets->isEmpty()) {
            $this->warn('No target schools matched.');
            return 0;
        }

        $this->info("Template school #{$template}: {$source->count()} assignment(s) across " . count($roleIds) . ' role(s)');

        foreach ($targets as $schoolId => $schoolName) {
            $schoolId = (int) $schoolId;
            if ($schoolId === $template) {
                continue;
            }

            if ($this->option('replace')) {
                DB::table('assign_permissions')->where('school_id', $schoolId)->delete();
            }

            $existing = DB::table('assign_permissions')
                ->where('school_id', $schoolId)
                ->get()
                ->map(function ($row) {
                    return $row->role_id . ':' . $row->permission_id;
                })
                ->all();

            $rows = [];
            foreach ($source as $row) {
                if (in_array($row->role_id . ':' . $row->permission_id, $existing, true)) {
                    continue;
                }
                $rows[] = [
                    'permission_id' => $row->permission_id,
                    'role_id' => $row->role_id,
                    'status' => $row->status,
                    'menu_status' => $row->menu_status,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'school_id' => $schoolId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('assign_permissions')->insert($chunk);
            }

            $this->line("  School #{$schoolId} {$schoolName}: +" . count($rows) . ' assignment(s)');
        }

        $this->info('Done. Ask affected users to re-login so permissions refresh.');
        return 0;
    }
}
