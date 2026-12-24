<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\OnlineExamNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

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

        $payload = json_decode((string) file_get_contents($payloadPath), true);
        @unlink($payloadPath);

        if (!is_array($payload) || empty($payload['school_id']) || empty($payload['event'])) {
            $this->error('Notification payload is invalid.');
            return 1;
        }

        $actor = null;
        if (!empty($payload['actor_id'])) {
            $actor = User::withoutGlobalScopes()->find($payload['actor_id']);
        }
        if (!$actor) {
            $actor = User::withoutGlobalScopes()
                ->where('school_id', $payload['school_id'])
                ->where('role_id', 1)
                ->orderBy('id')
                ->first();
        }
        if (!$actor) {
            Log::error('Online exam outbound notification skipped: school user not found', [
                'school_id' => $payload['school_id'],
            ]);
            return 1;
        }

        Auth::login($actor);
        if (!empty($payload['academic_id'])) {
            session(['sessionId' => (int) $payload['academic_id']]);
        }

        try {
            $notifier->sendOutbound(
                $payload['event'],
                $payload['user_ids'] ?? [],
                $payload['data'] ?? [],
                $payload['roles'] ?? ['Student', 'Parent'],
                $payload['channels'] ?? []
            );
        } catch (\Throwable $e) {
            Log::error('Online exam outbound notification failed', [
                'event' => $payload['event'],
                'error' => $e->getMessage(),
            ]);
            return 1;
        }

        return 0;
    }
}
