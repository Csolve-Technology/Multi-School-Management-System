<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CityConfigureSaas extends Command
{
    protected $signature = 'city:configure-saas';

    protected $description = 'Configure Saas for government city use (disable subscription gating)';

    public function handle()
    {
        if (!moduleStatusCheck('Saas')) {
            $this->warn('Saas module is not active. Run city:check-saas and complete docs/CITY_SAAS_INSTALL.md first.');
            return 1;
        }

        if (!Schema::hasTable('saas_settings')) {
            $this->error('saas_settings table missing. Run: php artisan module:migrate Saas');
            return 1;
        }

        if (!config('city.disable_subscription_gating', true)) {
            $this->info('CITY_DISABLE_SUBSCRIPTION is false — leaving subscription settings unchanged.');
            return 0;
        }

        $updated = 0;
        if (Schema::hasColumn('saas_settings', 'lang_name') && Schema::hasColumn('saas_settings', 'saas_status')) {
            $updated = DB::table('saas_settings')
                ->where('lang_name', 'manage_subscription')
                ->update(['saas_status' => 0]);

            // Some Saas builds use route/name columns
            if ($updated === 0 && Schema::hasColumn('saas_settings', 'route')) {
                $updated = DB::table('saas_settings')
                    ->where('route', 'like', '%subscription%')
                    ->orWhere('lang_name', 'like', '%subscription%')
                    ->update(['saas_status' => 0]);
            }
        }

        Cache::forget('saas_settings');
        $this->info("Subscription gating disabled (rows updated: {$updated}).");
        $this->info('All schools will receive full menus/modules without commercial packages.');
        $this->line('Platform tenant school_id = ' . config('city.platform_school_id', 1));

        return 0;
    }
}
