<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CityEnsureRuntimeStorage extends Command
{
    protected $signature = 'city:ensure-runtime-storage';

    protected $description = 'Create missing runtime files such as chat defaults and branding assets without overwriting existing production data';

    public function handle(): int
    {
        $path = ensureChatSettingsFile();
        $this->info('Chat defaults ready: ' . $path);

        if (function_exists('ensureDefaultSettingAssets')) {
            ensureDefaultSettingAssets();
            $this->info('Default logo/favicon ready under public/uploads/settings (existing files left unchanged).');
        }

        return 0;
    }
}
