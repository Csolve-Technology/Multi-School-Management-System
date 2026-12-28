<?php

namespace App\Console\Commands;

use App\Services\OnlineExamNotifier;
use Illuminate\Console\Command;

class SendOnlineExamOutboundNotifications extends Command
{
    protected $signature = 'online-exam:notify-outbound {payload : Absolute path to the notification payload}';

    protected $description = 'Send online exam email, SMS, and app notifications outside the web request';

    public function handle(OnlineExamNotifier $notifier): int
    {
        set_time_limit(0);

        $payloadPath = (string) $this->argument('payload');
        if (!is_file($payloadPath)) {
            $this->error('Notification payload not found.');
            return 1;
        }

        $notifier->sendQueuedOutbound($payloadPath);

        return 0;
    }
}
