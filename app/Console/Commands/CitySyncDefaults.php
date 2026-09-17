<?php

namespace App\Console\Commands;

use App\Services\CityTenantProvisioner;
use App\SmSchool;
use Illuminate\Console\Command;

class CitySyncDefaults extends Command
{
    protected $signature = 'city:sync-defaults
        {--school= : Target school id (default: every active tenant)}
        {--from= : Template school id to copy settings from}';

    protected $description = 'Backfill per-school settings and themes for tenants that are missing them';

    public function handle()
    {
        $template = (int) ($this->option('from') ?: cityTemplateSchoolId());

        $targets = SmSchool::where('active_status', 1)
            ->when($this->option('school'), function ($q) {
                $q->where('id', (int) $this->option('school'));
            })
            ->where('id', '!=', $template)
            ->pluck('school_name', 'id');

        if ($targets->isEmpty()) {
            $this->warn('No target tenants matched.');
            return 0;
        }

        $this->info("Template school #{$template}");

        $provisioner = new CityTenantProvisioner();

        foreach ($targets as $schoolId => $schoolName) {
            $this->line("School #{$schoolId} {$schoolName}");

            $provisioner->onLog(function ($message) {
                $this->line('  ' . $message);
            });

            $academicId = optional(
                \App\SmAcademicYear::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('active_status', 1)
                    ->orderByDesc('id')
                    ->first()
            )->id;

            $rows = $provisioner->cloneDefaults($template, (int) $schoolId, $academicId ? (int) $academicId : null);

            // Always repair academic pointers and base setups even when tables
            // were partially provisioned (e.g. only Orthodox was seeded).
            $provisioner->repairTenantAcademic((int) $schoolId, $academicId ? (int) $academicId : null);
            $base = $provisioner->ensureBaseSetups($template, (int) $schoolId);
            $fields = $provisioner->ensureRegistrationFields($template, (int) $schoolId, $academicId ? (int) $academicId : null);

            if ($rows === 0 && $base === 0 && $fields === 0) {
                $this->line('  already provisioned');
            }
        }

        $this->info('Done.');
        return 0;
    }
}
