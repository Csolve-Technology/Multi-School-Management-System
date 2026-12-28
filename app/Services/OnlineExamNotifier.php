<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\Models\SmNotificationSetting;
use App\Models\User;
use App\SmOnlineExam;
use App\SmParent;
use App\SmStudent;
use App\Traits\NotificationSend;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OnlineExamNotifier
{
    use NotificationSend;

    public function notifyClassSections(string $event, array $data, int $classId, array $sectionIds, array $roles = ['Student', 'Parent']): void
    {
        $userIds = $this->studentUserIdsForClassSections($classId, $sectionIds);
        $this->notifyUserIds($event, $userIds, $data, $roles);
    }

    public function notifyUniversitySections(string $event, array $data, $semesterLabelId, array $sectionIds, array $roles = ['Student', 'Parent']): void
    {
        $userIds = $this->studentUserIdsForUniversitySections($semesterLabelId, $sectionIds);
        $this->notifyUserIds($event, $userIds, $data, $roles);
    }

    public function notifyUserIds(string $event, array $userIds, array $data, array $roles = ['Student', 'Parent']): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($userIds === [] || !Auth::check()) {
            return;
        }

        try {
            $setting = SmNotificationSetting::where('event', $event)
                ->where('school_id', Auth::user()->school_id)
                ->first();
            if (!$setting) {
                return;
            }

            $recipients = $this->buildRecipients($setting, $userIds, $data, $roles);
            if (!empty($setting->destination['Web'])) {
                $this->insertWebNotifications($setting, $recipients);
            }

            $outbound = [];
            foreach (['Email', 'SMS', 'App'] as $channel) {
                if (!empty($setting->destination[$channel])) {
                    $outbound[] = $channel;
                }
            }
            if ($outbound !== []) {
                $this->dispatchOutbound($event, $userIds, $data, $roles, $outbound);
            }
        } catch (\Throwable $e) {
            Log::error('Online exam notification failed', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function notifyPublishedExam(SmOnlineExam $exam): void
    {
        if (!Auth::check()) {
            return;
        }

        $studentIds = StudentRecord::where('class_id', $exam->class_id)
            ->whereIn('section_id', $exam->sectionIds() ?: [0])
            ->where('is_promote', 0)
            ->where('academic_id', getAcademicId())
            ->where('school_id', Auth::user()->school_id)
            ->pluck('student_id')
            ->unique()
            ->filter()
            ->values();

        if ($studentIds->isEmpty()) {
            return;
        }

        $students = SmStudent::whereIn('id', $studentIds)
            ->where('school_id', Auth::user()->school_id)
            ->get(['id', 'user_id', 'parent_id']);

        $parents = SmParent::whereIn('id', $students->pluck('parent_id')->filter()->unique())
            ->get(['id', 'user_id'])
            ->keyBy('id');

        $now = now();
        $rows = [];
        $academicId = getAcademicId();
        $schoolId = Auth::user()->school_id;
        $date = date('Y-m-d');

        foreach ($students as $student) {
            if ($student->user_id) {
                $rows[] = $this->notificationRow($student->user_id, 2, 'New online exam published', 'student-online-exam', $date, $schoolId, $academicId, $now);
            }
            $parent = $student->parent_id ? $parents->get($student->parent_id) : null;
            if ($parent && $parent->user_id) {
                $rows[] = $this->notificationRow($parent->user_id, 3, 'New online exam published for your child', null, $date, $schoolId, $academicId, $now);
            }
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('sm_notifications')->insert($chunk);
        }
    }

    public function sendOutbound(string $event, array $userIds, array $data, array $roles, array $channels): void
    {
        $setting = SmNotificationSetting::where('event', $event)
            ->where('school_id', Auth::user()->school_id)
            ->first();
        if (!$setting) {
            return;
        }

        $recipients = $this->buildRecipients($setting, $userIds, $data, $roles);
        foreach ($recipients as $recipient) {
            $payload = $recipient['data'];
            foreach ($channels as $channel) {
                if (empty($setting->destination[$channel])) {
                    continue;
                }
                $method = 'send_' . strtolower($channel);
                if (method_exists($this, $method)) {
                    $this->$method($setting, $recipient['role'], $payload);
                }
            }
        }
    }

    private function studentUserIdsForClassSections(int $classId, array $sectionIds): array
    {
        $sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
        if ($sectionIds === []) {
            return [];
        }

        $studentIds = StudentRecord::where('class_id', $classId)
            ->whereIn('section_id', $sectionIds)
            ->where('is_promote', 0)
            ->where('active_status', 1)
            ->where('school_id', Auth::user()->school_id)
            ->where('academic_id', getAcademicId())
            ->pluck('student_id')
            ->unique()
            ->filter();

        return SmStudent::whereIn('id', $studentIds)
            ->where('school_id', Auth::user()->school_id)
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function studentUserIdsForUniversitySections($semesterLabelId, array $sectionIds): array
    {
        $sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
        if ($sectionIds === []) {
            return [];
        }

        $studentIds = StudentRecord::where('un_semester_label_id', $semesterLabelId)
            ->whereIn('un_section_id', $sectionIds)
            ->where('is_promote', 0)
            ->where('active_status', 1)
            ->where('school_id', Auth::user()->school_id)
            ->where('academic_id', getAcademicId())
            ->pluck('student_id')
            ->unique()
            ->filter();

        return SmStudent::whereIn('id', $studentIds)
            ->where('school_id', Auth::user()->school_id)
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function buildRecipients(SmNotificationSetting $setting, array $userIds, array $data, array $roles): array
    {
        $enabledRoles = [];
        foreach ($roles as $role) {
            if (!empty($setting->recipient[$role])) {
                $enabledRoles[] = $role;
            }
        }
        if ($enabledRoles === []) {
            return [];
        }

        $users = User::whereIn('id', $userIds)
            ->get(['id', 'full_name', 'email', 'phone_number', 'role_id'])
            ->keyBy('id');

        $students = collect();
        $parents = collect();
        if (in_array('Parent', $enabledRoles, true)) {
            $students = SmStudent::whereIn('user_id', $userIds)
                ->get(['id', 'user_id', 'parent_id', 'full_name'])
                ->keyBy('user_id');
            $parents = SmParent::whereIn('id', $students->pluck('parent_id')->filter()->unique())
                ->get(['id', 'user_id', 'guardians_name', 'guardians_email', 'guardians_mobile'])
                ->keyBy('id');
        }

        $recipients = [];
        foreach ($enabledRoles as $role) {
            foreach ($userIds as $userId) {
                $user = $users->get($userId);
                if (!$user) {
                    continue;
                }

                $payload = $data;
                if ($role === 'Student' || $role === 'Alumni' || $role === 'Teacher') {
                    $payload['user_id'] = $user->id;
                    $payload['role_id'] = $user->role_id;
                    $payload['receiver_name'] = $user->full_name;
                    $payload['receiver_email'] = $user->email;
                    $payload['receiver_phone_number'] = $user->phone_number;
                    if ($role === 'Student') {
                        $payload['student_name'] = $user->full_name;
                    } elseif ($role === 'Alumni') {
                        $payload['alumni_name'] = $user->full_name;
                    }
                } elseif ($role === 'Parent') {
                    $payload['role_id'] = 3;
                    if ((int) $user->role_id === 3) {
                        $payload['user_id'] = $user->id;
                        $payload['receiver_name'] = $user->full_name;
                        $payload['receiver_email'] = $user->email;
                        $payload['receiver_phone_number'] = $user->phone_number;
                        $payload['parent_name'] = $user->full_name;
                    } else {
                        $student = $students->get($user->id);
                        $parent = $student && $student->parent_id ? $parents->get($student->parent_id) : null;
                        if (!$parent) {
                            continue;
                        }
                        $payload['user_id'] = $parent->user_id;
                        $payload['receiver_name'] = $parent->guardians_name;
                        $payload['receiver_email'] = $parent->guardians_email;
                        $payload['receiver_phone_number'] = $parent->guardians_mobile;
                        $payload['parent_name'] = $parent->guardians_name;
                        $payload['student_name'] = $user->full_name;
                    }
                } else {
                    continue;
                }

                $recipients[] = [
                    'role' => $role,
                    'data' => $payload,
                ];
            }
        }

        return $recipients;
    }

    private function insertWebNotifications(SmNotificationSetting $setting, array $recipients): void
    {
        $now = now();
        $rows = [];
        $schoolId = Auth::user()->school_id;
        $academicId = getAcademicId();
        $university = moduleStatusCheck('University') && Schema::hasColumn('sm_notifications', 'un_academic_id');

        foreach ($recipients as $recipient) {
            $template = $setting->template[$recipient['role']]['Web'] ?? '';
            $row = $this->notificationRow(
                $recipient['data']['user_id'] ?? null,
                $recipient['data']['role_id'] ?? 0,
                SmNotificationSetting::templeteData($template, $recipient['data']),
                $recipient['data']['url'] ?? null,
                date('Y-m-d'),
                $schoolId,
                $academicId,
                $now
            );
            if ($university) {
                $row['un_academic_id'] = $academicId;
                unset($row['academic_id']);
            }
            $rows[] = $row;
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            if ($chunk !== []) {
                DB::table('sm_notifications')->insert($chunk);
            }
        }
    }

    private function notificationRow($userId, $roleId, string $message, $url, string $date, int $schoolId, int $academicId, $now): array
    {
        return [
            'user_id' => $userId,
            'role_id' => $roleId,
            'date' => $date,
            'message' => $message,
            'url' => $url,
            'is_read' => 0,
            'active_status' => 1,
            'school_id' => $schoolId,
            'academic_id' => $academicId,
            'created_by' => Auth::id() ?: 1,
            'updated_by' => Auth::id() ?: 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function dispatchOutbound(string $event, array $userIds, array $data, array $roles, array $channels): void
    {
        $directory = storage_path('app/online-exam-notify');
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $file = $directory . DIRECTORY_SEPARATOR . uniqid('notify_', true) . '.json';
        file_put_contents($file, json_encode([
            'event' => $event,
            'school_id' => (int) Auth::user()->school_id,
            'academic_id' => (int) getAcademicId(),
            'actor_id' => (int) Auth::id(),
            'user_ids' => array_values($userIds),
            'data' => $data,
            'roles' => array_values($roles),
            'channels' => array_values($channels),
        ]));

        if ($this->spawnOutbound($file)) {
            return;
        }

        Log::warning('Online exam outbound notification spawn failed; sending after the response.', [
            'event' => $event,
            'file' => $file,
        ]);

        dispatch(function () use ($file) {
            app(self::class)->sendQueuedOutbound($file);
        })->afterResponse();
    }

    public function sendQueuedOutbound(string $payloadPath): void
    {
        if (!is_file($payloadPath)) {
            return;
        }

        $payload = json_decode((string) file_get_contents($payloadPath), true);
        @unlink($payloadPath);

        if (!is_array($payload) || empty($payload['school_id']) || empty($payload['event'])) {
            Log::error('Online exam outbound notification payload is invalid.');
            return;
        }

        $actor = null;
        if (!empty($payload['actor_id'])) {
            $actor = \App\Models\User::withoutGlobalScopes()->find($payload['actor_id']);
        }
        if (!$actor) {
            $actor = \App\Models\User::withoutGlobalScopes()
                ->where('school_id', $payload['school_id'])
                ->where('role_id', 1)
                ->orderBy('id')
                ->first();
        }
        if (!$actor) {
            Log::error('Online exam outbound notification skipped: school user not found', [
                'school_id' => $payload['school_id'],
            ]);
            return;
        }

        // setUser keeps the current browser session intact. Auth::login() regenerates
        // the session id after the response is sent, which logs the admin out.
        Auth::setUser($actor);
        if (!empty($payload['academic_id']) && app()->runningInConsole()) {
            session(['sessionId' => (int) $payload['academic_id']]);
        }

        try {
            $this->sendOutbound(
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
        }
    }

    private function spawnOutbound(string $file): bool
    {
        $php = $this->phpBinary();
        $artisan = base_path('artisan');
        if (!$php || !is_file($artisan) || !is_file($file)) {
            return false;
        }

        $command = escapeshellarg($php) . ' ' . escapeshellarg($artisan) . ' online-exam:notify-outbound ' . escapeshellarg($file);

        try {
            if (strncasecmp(PHP_OS, 'WIN', 3) === 0) {
                $handle = popen('cmd /C start /B "" ' . $command . ' > NUL 2>&1', 'r');
                if ($handle === false) {
                    return false;
                }
                pclose($handle);
                return true;
            }

            exec($command . ' > /dev/null 2>&1 &');
            return true;
        } catch (\Throwable $e) {
            Log::error('Online exam notification process failed to start', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function phpBinary(): ?string
    {
        $binary = PHP_BINARY;
        if ($binary && preg_match('/php(\.exe)?$/i', $binary)) {
            return $binary;
        }

        $candidate = rtrim(PHP_BINDIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . (strncasecmp(PHP_OS, 'WIN', 3) === 0 ? 'php.exe' : 'php');
        return is_file($candidate) ? $candidate : null;
    }
}
