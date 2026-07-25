<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class CityCheckSaas extends Command
{
    protected $signature = 'city:check-saas';

    protected $description = 'Verify InfixEdu Saas module readiness for the city multi-school platform';

    public function handle()
    {
        $ok = true;

        $provider = base_path('Modules/Saas/Providers/SaasServiceProvider.php');
        if (!File::exists($provider)) {
            $this->error('Modules/Saas is missing. See docs/CITY_SAAS_INSTALL.md');
            $ok = false;
        } else {
            $this->info('Modules/Saas found on disk.');
        }

        $statuses = json_decode(File::get(base_path('modules_statuses.json')), true);
        if (empty($statuses['Saas'])) {
            $this->warn('modules_statuses.json has Saas=false. Enable via Module Manager after install.');
            $ok = false;
        } else {
            $this->info('Saas enabled in modules_statuses.json.');
        }

        if (class_exists(\App\InfixModuleManager::class)) {
            $row = \App\InfixModuleManager::where('name', 'Saas')->first();
            if (!$row || empty($row->purchase_code)) {
                $this->warn('Saas has no purchase_code in infix_module_managers. Activate in Module Manager.');
                $ok = false;
            } else {
                $this->info('Saas purchase_code present.');
            }
        }

        if (Schema::hasTable('saas_settings')) {
            $this->info('saas_settings table exists.');
        } else {
            $this->warn('saas_settings table missing. Run: php artisan module:migrate Saas');
            $ok = false;
        }

        $this->line('Platform school_id (config): ' . config('city.platform_school_id', 1));
        $this->line('Custom domains allowed: ' . (config('app.allow_custom_domain') ? 'yes' : 'no (recommended for city)'));

        if ($ok) {
            $this->info('Saas readiness: OK');
            return 0;
        }

        $this->error('Saas readiness: INCOMPLETE — complete Phase 0 from docs/CITY_SAAS_INSTALL.md');
        return 1;
    }
}
