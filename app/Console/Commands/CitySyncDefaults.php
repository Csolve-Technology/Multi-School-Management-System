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
                    ->first()
            )->id;

            $rows = $provisioner->cloneDefaults($template, (int) $schoolId, $academicId);
            if ($rows === 0) {
                $this->line('  already provisioned');
            }
        }

        $this->info('Done.');
        return 0;
    }
}
