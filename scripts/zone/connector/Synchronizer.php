<?php

declare(strict_types=1);

namespace EducationBridge;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

final class Synchronizer
{
    private const MODULES = [
        'announcements' => ['notice.publish'],
        'planning' => ['plan.add', 'plan.review'],
        'resources' => ['book.allocate', 'book.dispatch'],
        'interventions' => ['intervention.assign'],
        'exams' => ['exam.schedule', 'exam.online'],
    ];
    private array $kinds = [];
    private array $identity;

    public function __construct(private Inbox $inbox, private array $config, private Closure $send)
    {
        $this->identity = ['version' => 1, 'uuid' => $config['uuid'], 'code' => $config['code']];
        if ($inbox->get('installation') !== $config['uuid']) {
            throw new RuntimeException('Wrong connector installation.');
        }
        foreach ($config['modules'] as $module) {
            foreach (self::MODULES[$module] ?? throw new RuntimeException('Unknown connector module.') as $kind) {
                $this->kinds[] = $kind;
            }
        }
        $this->kinds = array_values(array_unique($this->kinds));
    }

    public static function https(string $origin, string $credential): Closure
    {
        $local = getenv('ZONE_LOCAL_SYNC') === '1'
            && preg_match('~^http://127\.0\.0\.1(?::[0-9]{1,5})?$~D', $origin);
        if ((!$local && !preg_match('~^https://[a-z0-9][a-z0-9.-]*(?::[0-9]{1,5})?$~iD', $origin))
            || !preg_match('/^[a-f0-9]{64}$/D', $credential)) {
            throw new \InvalidArgumentException('A valid HTTPS origin and connector credential are required.');
        }
        return static function (array $message) use ($origin, $credential, $local): array {
            $body = json_encode($message, JSON_THROW_ON_ERROR);
            if (strlen($body) > 4194304) {
                throw new RuntimeException('Connector page exceeds 4 MiB.');
            }
            $reply = '';
            $ch = curl_init($origin . '/api/v1/exchange');
            curl_setopt_array($ch, [
                CURLOPT_PROTOCOLS => $local ? CURLPROTO_HTTP : CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => !$local, CURLOPT_SSL_VERIFYHOST => $local ? 0 : 2,
                CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 12,
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $credential],
                CURLOPT_WRITEFUNCTION => static function ($handle, string $part) use (&$reply): int {
                    if (strlen($reply) + strlen($part) > 4194304) {
                        return 0;
                    }
                    $reply .= $part;
                    return strlen($part);
                },
            ]);
            $ok = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if (!$ok || $status !== 200) {
                throw new RuntimeException("Zone exchange failed (HTTP $status).", $status);
            }
            return json_decode($reply, true, 20, JSON_THROW_ON_ERROR);
        };
    }

    private function request(array $data): array
    {
        $reply = ($this->send)($this->identity + $data);
        foreach ($this->identity as $key => $value) {
            if (($reply[$key] ?? null) !== $value) {
                throw new RuntimeException('Invalid Zone confirmation.');
            }
        }
        return $reply;
    }

    public function poll(): void
    {
        // At most two pages per scheduled tick; do not starve the city application's workers.
        for ($page = 0; $page < 2; ++$page) {
            $pending = $this->inbox->pending();
            $events = array_map(static function ($item) {
                unset($item['serial']);
                return $item;
            }, $pending);
            $reply = $this->request(['events' => $events, 'kinds' => $this->kinds]);
            $commands = $reply['commands'] ?? null;
            if (($reply['accepted'] ?? null) !== count($events) || !is_array($commands)
                || !array_is_list($commands) || count($commands) > 50) {
                throw new RuntimeException('Incomplete exchange confirmation.');
            }
            $this->inbox->commitPage($pending, $commands, $this->config['levels'], $this->kinds);
            if (!$commands && count($pending) < 50) {
                break;
            }
        }
    }

    public function sendCatalog(array $catalog): void
    {
        $reply = $this->request(['catalog' => $catalog]);
        if (($reply['accepted'] ?? null) !== true) {
            throw new RuntimeException('Zone did not accept the school catalog.');
        }
    }

    public function sendExamSync(array $rows): void
    {
        foreach (array_chunk($rows, 50) as $chunk) {
            $reply = $this->request(['exam_sync' => $chunk]);
            if (($reply['accepted'] ?? null) !== true) {
                throw new RuntimeException('Zone did not accept the exam sync status.');
            }
        }
    }

    public function sendExamResults(array $rows): void
    {
        foreach (array_chunk($rows, 50) as $chunk) {
            $reply = $this->request(['exam_results' => $chunk]);
            if (($reply['accepted'] ?? null) !== true) {
                throw new RuntimeException('Zone did not accept the exam results.');
            }
        }
    }

    public function upload(?array $fullSnapshot = null): void
    {
        $report = $this->inbox->queuedReport();
        if (!$report) {
            return;
        }
        $reply = $this->request(['report' => $report]);
        if (($reply['date'] ?? null) !== $report['date'] || ($reply['revision'] ?? null) !== $report['revision']) {
            throw new RuntimeException('Wrong snapshot confirmation.');
        }
        if ($fullSnapshot !== null) {
            $this->verify($fullSnapshot);
            $this->inbox->rememberSchools($fullSnapshot['date'], $fullSnapshot['schools']);
        }
        $this->inbox->confirmReport($report['date'], $report['revision']);
        $this->inbox->log('report', 'info', 'Stored ' . $report['date'] . ' revision ' . $report['revision']);
    }

    public function verify(array $snapshot, ?int $revision = null): void
    {
        $checksum = Inbox::dayChecksum($snapshot['schools']);
        $revision ??= $this->inbox->queuedReport()['revision'] ?? null;
        if (!is_int($revision)) {
            throw new RuntimeException('No staged revision is available for verification.');
        }
        $reply = $this->request(['verify' => [
            'date' => $snapshot['date'], 'revision' => $revision, 'checksum' => $checksum,
        ]]);
        if (($reply['verified'] ?? null) !== true || ($reply['checksum'] ?? null) !== $checksum
            || ($reply['date'] ?? null) !== $snapshot['date'] || ($reply['revision'] ?? null) !== $revision) {
            throw new RuntimeException('Zone verification did not match the city snapshot.');
        }
        $students = 0;
        $reported = 0;
        foreach ($snapshot['schools'] as $school) {
            if (is_array($school['metrics'])) {
                $reported++;
                $students += $school['metrics']['students'];
            }
        }
        if (($reply['reported'] ?? null) !== $reported || ($reply['students'] ?? null) !== ($reported ? $students : null)) {
            throw new RuntimeException('Zone city totals do not match the city snapshot.');
        }
    }

    /** Publish only closed days in the city's explicitly approved reporting calendar. */
    public function daily(Closure $reader, ?string $correction = null): void
    {
        if (($this->config['approved_daily_reporting'] ?? false) !== true) {
            throw new RuntimeException('Daily reporting not authorized.');
        }
        $this->upload();
        $start = $this->config['start_date'] ?? '';
        $previous = $this->inbox->get('through');
        $date = $correction ?? ($previous ? (new DateTimeImmutable($previous))->modify('+1 day')->format('Y-m-d') : $start);
        $today = (new DateTimeImmutable('now', new DateTimeZone('Africa/Addis_Ababa')))->format('Y-m-d');
        if (!preg_match('/^\d{4}-\d\d-\d\d$/D', $start) || $date < $start || ($correction && $date > $previous)) {
            throw new RuntimeException('Review start date or correction date.');
        }
        if ($date >= $today) {
            return;
        }
        $matches = array_filter($this->config['terms'] ?? [], fn ($t) => $date >= $t['from'] && $date <= $t['to']);
        if (count($matches) !== 1) {
            throw new RuntimeException('Missing or overlapping approved calendar mapping.');
        }
        $term = reset($matches);
        $snapshot = $reader($date, $term['year'], $term['semester']);
        $this->guardCorrection($snapshot);
        $this->inbox->stage($snapshot);
        $this->upload($snapshot);
        if (!$correction) {
            $this->inbox->set('through', $date);
        }
    }

    /** Hourly incremental publication: send only new or changed schools, then verify Zone storage. */
    public function hourly(Closure $reader): void
    {
        if (($this->config['approved_daily_reporting'] ?? false) !== true) {
            throw new RuntimeException('Daily reporting not authorized.');
        }
        $pending = $this->inbox->queuedReport();
        if ($pending) {
            $matches = array_filter($this->config['terms'] ?? [], fn ($t) => $pending['date'] >= $t['from'] && $pending['date'] <= $t['to']);
            $term = reset($matches);
            $snapshot = $reader($pending['date'], $term['year'], $term['semester']);
            $this->guardCorrection($snapshot, $pending);
            $this->upload($snapshot);
            $this->inbox->set('through', max($this->inbox->get('through'), $pending['date']));
        }
        if ((int) $this->inbox->get('hourly.next') > time()) {
            return;
        }
        $start = $this->config['start_date'] ?? '';
        $today = (new DateTimeImmutable('now', new DateTimeZone('Africa/Addis_Ababa')))->format('Y-m-d');
        if (!preg_match('/^\d{4}-\d\d-\d\d$/D', $start)) {
            throw new RuntimeException('Review start date or correction date.');
        }
        $sent = 0;
        $blocked = false;
        for ($date = $start; $date < $today && $sent < 14; $date = (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d')) {
            $matches = array_filter($this->config['terms'] ?? [], fn ($t) => $date >= $t['from'] && $date <= $t['to']);
            if (count($matches) === 0) {
                continue;
            }
            if (count($matches) !== 1) {
                throw new RuntimeException('Missing or overlapping approved calendar mapping.');
            }
            $term = reset($matches);
            $snapshot = $reader($date, $term['year'], $term['semester']);
            $reported = $this->reportedCount($snapshot['schools']);
            $confirmed = $this->inbox->confirmedRevision($date);
            if ($reported === 0) {
                if ($confirmed) {
                    $this->inbox->log('hourly', 'error', "City aggregates missing for confirmed date $date.");
                    $blocked = true;
                } else {
                    $this->inbox->log('hourly', 'info', "Waiting for city aggregates on $date.");
                }
                continue;
            }
            if ($confirmed && !$this->inbox->hasSchoolHashes($date)) {
                try {
                    $this->verify($snapshot, $confirmed);
                    $this->inbox->rememberSchools($date, $snapshot['schools']);
                    $this->inbox->log('hourly', 'info', "Adopted stored Zone checksum for $date.");
                    $this->inbox->set('through', max($this->inbox->get('through'), $date));
                    continue;
                } catch (Throwable $e) {
                    $this->inbox->log('hourly', 'info', "Stored Zone day $date needs a city correction.");
                }
            }
            $changed = [];
            $known = 0;
            foreach ($snapshot['schools'] as $school) {
                $hash = Inbox::schoolFingerprint($school);
                $prior = $this->inbox->schoolHash($date, $school['id']);
                if ($prior !== '') {
                    $known++;
                }
                if ($prior !== '' && $prior !== $hash && !is_array($school['metrics'])) {
                    $this->inbox->log('hourly', 'error', "School {$school['id']} lost metrics on $date.");
                    $blocked = true;
                    continue 2;
                }
                if ($prior !== $hash) {
                    $changed[] = $school;
                }
            }
            if (!$changed) {
                $this->inbox->set('through', max($this->inbox->get('through'), $date));
                continue;
            }
            $payload = $snapshot;
            if ($known > 0) {
                $payload['mode'] = 'delta';
                $payload['schools'] = $changed;
            }
            $this->guardCorrection($snapshot, $payload);
            $this->inbox->stage($payload);
            $this->upload($snapshot);
            $sent++;
            $this->inbox->set('through', max($this->inbox->get('through'), $date));
        }
        if ($blocked) {
            throw new RuntimeException('Hourly sync stopped for a data inconsistency. Check the sync log.');
        }
        $this->inbox->set('hourly.next', (string) (time() + 3600));
        $this->inbox->set('hourly.success', gmdate('c'));
        $this->inbox->log('hourly', 'info', $sent ? "Synced $sent changed day(s)." : 'No city or school changes.');
    }

    private function reportedCount(array $schools): int
    {
        return count(array_filter(array_column($schools, 'metrics'), 'is_array'));
    }

    /** Do not publish an empty or shrinking correction over a day the Zone already stored. */
    private function guardCorrection(array $snapshot, ?array $payload = null): void
    {
        $confirmed = $this->inbox->confirmedRevision($snapshot['date']);
        $current = $this->reportedCount($snapshot['schools']);
        if ($confirmed && $current === 0) {
            throw new RuntimeException('City aggregates are missing for a previously synchronized date.');
        }
        if ($payload && ($payload['mode'] ?? 'full') === 'full'
            && $this->reportedCount($payload['schools'] ?? []) < $current) {
            throw new RuntimeException('Pending upload is incomplete. Repair the pending date.');
        }
        if ($payload && ($payload['mode'] ?? 'full') === 'delta') {
            foreach ($payload['schools'] as $school) {
                if (!is_array($school['metrics'] ?? null)
                    && $this->inbox->schoolHash($snapshot['date'], (string) $school['id']) !== '') {
                    throw new RuntimeException('A delta cannot clear previously synchronized school metrics.');
                }
            }
        }
    }

    /** Independent retry clocks keep a report error from stopping workflow deliveries. */
    public function attempt(string $channel, Closure $work): bool
    {
        if ((int) $this->inbox->get("$channel.next") > time()) {
            return false;
        }
        try {
            $work();
            $this->inbox->set("$channel.failures", '0');
            $this->inbox->set("$channel.success", gmdate('c'));
            $this->inbox->set("$channel.next", '0');
            return true;
        } catch (Throwable $e) {
            $failures = min(9, 1 + (int) $this->inbox->get("$channel.failures"));
            $delay = in_array($e->getCode(), [401, 403, 422], true) ? 1800 : min(1800, 30 * 2 ** $failures);
            $this->inbox->set("$channel.next", (string) (time() + $delay + random_int(1, 45)));
            $this->inbox->set("$channel.failures", (string) $failures);
            $this->inbox->log($channel, 'error', $e->getMessage());
            throw $e;
        }
    }
}
