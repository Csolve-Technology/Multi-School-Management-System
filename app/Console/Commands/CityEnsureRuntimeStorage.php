<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CityEnsureRuntimeStorage extends Command
{
    protected $signature = 'city:ensure-runtime-storage';

    protected $description = 'Create missing runtime files such as chat default settings without overwriting existing production data';

    public function handle(): int
    {
        $path = ensureChatSettingsFile();
        $this->info('Chat defaults ready: ' . $path);

        return 0;
    }
}
