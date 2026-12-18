<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class CityPrepareInstall extends Command
{
    protected $signature = 'city:prepare-install';

    protected $description = 'Run pending migrations before the web installer Admin Setup step';

    public function handle()
    {
        @set_time_limit(0);
        $this->info('Running pending migrations...');
        $exitCode = Artisan::call('migrate', ['--force' => true]);
        $this->output->write(Artisan::output());

        if ($exitCode !== 0) {
            $this->error('Migration failed.');
            return 1;
        }

        if (!Schema::hasTable('users') || !Schema::hasTable('permissions')) {
            $this->error('Required tables are still missing.');
            return 1;
        }

        $this->info('Database is ready. Open /install/user and finish Admin Setup.');
        return 0;
    }
}
