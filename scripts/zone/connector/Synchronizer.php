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
        'exams' => ['exam.schedule'],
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

    public function upload(): void
    {
        $report = $this->inbox->queuedReport();
        if ($report) {
            $reply = $this->request(['report' => $report]);
            if (($reply['date'] ?? null) !== $report['date'] || ($reply['revision'] ?? null) !== $report['revision']) {
                throw new RuntimeException('Wrong snapshot confirmation.');
            }
            $this->inbox->confirmReport($report['date'], $report['revision']);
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
        $this->inbox->stage($snapshot);
        $this->upload();
        if (!$correction) {
            $this->inbox->set('through', $date);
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
            throw $e;
        }
    }
}
