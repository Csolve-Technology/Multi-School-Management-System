<?php

declare(strict_types=1);

use EducationBridge\Inbox;
use EducationBridge\Synchronizer;
use Illuminate\Database\SQLiteConnection;
use Zone\Office;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../../zone-platfrom/server/bootstrap.php';
require __DIR__ . '/../../scripts/zone/connector/Inbox.php';
require __DIR__ . '/../../scripts/zone/connector/Synchronizer.php';

function verify(bool $ok, string $label): void
{
    if (!$ok) {
        throw new LogicException($label);
    }
}

function rejected(callable $fn): void
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new LogicException('Invalid request accepted');
}

function simulate(string $tmp): void
{
    $db = new SQLiteConnection(new PDO('sqlite::memory:'));
    $office = new Office($db);
    $office->migrate();
    $office->migrate();
    $zone = $office->connections;
    $admin = ['id' => 1, 'role' => 'admin', 'name' => 'Test Director'];
    $year = '2025/2026';
    $date = '2025-10-01';
    $source = fn () => [
        'year' => $year, 'date' => $date, 'semester' => 'Semester 1',
        'schools' => [
            ['id' => '7', 'name' => 'Central', 'level' => 'Primary',
                'metrics' => ['students' => 100, 'present' => 90, 'possible' => 100]],
            ['id' => '8', 'name' => 'South', 'level' => 'Secondary', 'metrics' => null],
        ],
    ];
    $drop = false;
    $register = ['action' => 'register', 'code' => 'C1', 'name' => 'City 1'];
    rejected(fn () => $zone->manage($register, ['role' => 'officer']));
    rejected(fn () => (new Office($db, true))->connections->manage($register, $admin));
    rejected(fn () => Synchronizer::https('http://example.invalid', str_repeat('a', 64)));
    rejected(fn () => Synchronizer::https('http://127.0.0.1:8788', str_repeat('a', 64)));
    for ($n = 1; $n <= 37; ++$n) {
        $code = "C$n";
        $issued = $zone->manage(['action' => 'register', 'code' => $code, 'name' => "City $n"], $admin);
        $credentials[$n] = $issued['credential'];
        $identity[$n] = ['uuid' => $issued['uuid'], 'code' => $code, 'version' => 1];
        $config = $identity[$n] + [
            'levels' => [7 => 'Primary', 8 => 'Secondary'], 'modules' => ['planning', 'resources', 'exams', 'announcements', 'interventions'],
            'start_date' => $date, 'approved_daily_reporting' => true,
            'terms' => [['year' => $year, 'semester' => 'Semester 1', 'from' => $date, 'to' => $date]],
        ];
        mkdir("$tmp/$n", 0700);
        $inboxes[$n] = new Inbox("$tmp/$n", $issued['uuid']);
        $send = static function ($input) use ($zone, $n, &$credentials, &$drop) {
            $reply = $zone->exchange($credentials[$n], $input);
            if ($drop) {
                $drop = false;
                throw new RuntimeException('Simulated lost response');
            }
            return json_decode(json_encode($reply, JSON_THROW_ON_ERROR), true, 20, JSON_THROW_ON_ERROR);
        };
        $clients[$n] = new Synchronizer($inboxes[$n], $config, $send);
        $clients[$n]->daily($source);
    }
    rejected(fn () => $zone->manage($register, $admin));
    verify($zone->exchange($credentials[1], $identity[2]) === null, 'Credential binding');
    $dashboard = $office->reports->dashboard([]);
    verify(count($dashboard['cities']) === 37 && $dashboard['coverage']['expected'] === 74
        && $dashboard['coverage']['reported'] === 37 && $dashboard['totals']['students'] === 3700, 'Coverage');
    $snapshot = $source();
    $snapshot['schools'][0]['metrics']['students'] = 120;
    $drop = true;
    try {
        $clients[1]->daily(fn () => $snapshot, $date);
        throw new LogicException('Expected simulated outage');
    } catch (RuntimeException $e) {
        verify($inboxes[1]->queuedReport()['revision'] === 2, 'Pending correction lost');
    }
    $clients[1]->upload();
    verify($office->reports->dashboard([])['totals']['students'] === 3720, 'Idempotent correction');
    foreach ([1, 2, 4] as $revision) {
        rejected(fn () => $zone->exchange($credentials[1], $identity[1] + ['report' => $source() + ['revision' => $revision]]));
    }
    rejected(fn () => $office->import(['city' => ['code' => 'C1']]));
    rejected(fn () => $zone->exchange($credentials[1], $identity[1] + [
        'report' => ['revision' => 3, 'schools' => [$snapshot['schools'][0]]] + $snapshot,
    ]));
    echo "PASS: 37 isolated registries, overlapping school IDs, reporting, correction and replay\n";

    $notice = ['action' => 'notice.publish', 'year' => $year, 'title' => 'Register review',
        'body' => 'Review the September register.', 'audience' => 'zone'];
    $office->saveWorkflow($notice, $admin);
    verify($db->table('deliveries')->count() === 111, 'Frozen broadcast audience');
    foreach ($clients as $client) {
        $client->poll();
    }
    $overview = $zone->overview();
    verify(count($overview['cities']) === 37 && array_sum(array_column($overview['cities'], 'pending')) === 0
        && count($overview['deliveries']) === 100, 'Bounded health overview');
    foreach ($inboxes as $inbox) {
        foreach ([null, '7', '8'] as $recipient) {
            verify(count($inbox->page($recipient, 1)['items']) === 1, 'Missing broadcast');
        }
    }
    $office->saveWorkflow(['audience' => 'schools', 'targets' => ['C1:7']] + $notice, $admin);
    $clients[1]->poll();
    $clients[2]->poll();
    $local = new Inbox("$tmp/1");
    verify(count($local->page('7', 1)['items']) === 2 && count($local->page('8', 1)['items']) === 1
        && count($inboxes[2]->page('7', 1)['items']) === 1, 'Delivery leaked to excluded recipient');
    $id = $local->page('7', 1)['items'][0]['id'];
    rejected(fn () => $local->respond($id, null, 1, 'Acknowledged', ''));
    rejected(fn () => $local->respond($id, '8', 1, 'Acknowledged', ''));
    $local->respond($id, '7', 1, 'Acknowledged', '');
    $local->respond($id, '7', 1, 'In progress', 'Reviewing');
    $local->respond($id, '7', 1, 'Completed', 'Verified');
    $events = $local->pending();
    rejected(fn () => $zone->exchange($credentials[2], $identity[2] + ['events' => $events]));
    rejected(fn () => $zone->exchange($credentials[1], $identity[1] + ['events' => [$events[2]]]));
    $drop = true;
    try {
        $clients[1]->attempt('poll', $clients[1]->poll(...));
        throw new LogicException('Response loss was not simulated');
    } catch (RuntimeException $e) {
        verify(count($local->pending()) === 3 && (int) $local->get('poll.next') > time(), 'No durable retry');
    }
    $clients[1]->poll();
    $zone->manage(['action' => 'replay', 'code' => 'C1', 'id' => $id], $admin);
    $clients[1]->poll();
    verify($db->table('deliveries')->find($id)->status === 'Completed'
        && $db->table('bridge_history')->where('delivery', $id)->whereNotNull('seq')->count() === 4
        && count($local->page('7', 1)['items']) === 2, 'Replay duplicated or regressed progress');
    echo "PASS: broadcast, targeted routing, durable receipts, offline retry and scoped operator replies\n";

    $shared = ['year' => $year, 'school' => 'C2:8', 'deadline' => '2026-06-30', 'title' => 'Review'];
    $office->saveWorkflow(['action' => 'plan.add', 'target' => '95% attendance'] + $shared, $admin);
    $office->saveWorkflow(['action' => 'intervention.assign', 'owner' => 'City office'] + $shared, $admin);
    $office->saveWorkflow(['action' => 'book.allocate', 'grade' => 4, 'quantity' => 20, 'reference' => 'PO1'] + $shared, $admin);
    $office->saveWorkflow(['action' => 'exam.schedule', 'starts_at' => '2026-06-09T10:00', 'duration' => 60,
        'grade' => 4, 'audience' => 'cities', 'targets' => ['City 2']] + $shared, $admin);
    $office->saveWorkflow(['action' => 'exam.question', 'question' => 'Private content', 'marks' => 2,
        'id' => 1, 'version' => 1], $admin);
    $clients[2]->poll();
    $items = $inboxes[2]->page('8', 1)['items'];
    verify(count($items) === 5 && !str_contains(json_encode($items), 'Private content'), 'Workflow filtering');
    $old = $credentials[2];
    $credentials[2] = $zone->manage(['action' => 'rotate', 'code' => 'C2'], $admin)['credential'];
    verify($zone->exchange($old, $identity[2]) === null, 'Old key still enabled');
    $clients[2]->poll();
    $zone->manage(['action' => 'revoke', 'code' => 'C2'], $admin);
    verify($zone->exchange($credentials[2], $identity[2]) === null, 'Revocation failed');
    echo "PASS: planning, interventions, books, exam scheduling, rotation and revocation\n";

    for ($i = 0; $i < 35; $i++) {
        $office->saveWorkflow(['audience' => 'cities', 'targets' => ['City 3'], 'title' => "Instruction $i"] + $notice, $admin);
    }
    $clients[3]->poll();
    verify(count($inboxes[3]->pending()) === 50, 'Expected a second 50-item page awaiting receipt');
    $clients[3]->poll();
    verify(!$inboxes[3]->pending() && $db->table('deliveries')->where(['code' => 'C3', 'pending' => 1])->count() === 0,
        'Backlog failed to drain');
    verify($inboxes[3]->page('7', 1)['more'] && count($inboxes[3]->page('7', 2)['items']) === 16, 'Incorrect inbox pagination');
    $inboxes[4]->stage($snapshot);
    $snapshot['schools'][0]['metrics']['students'] = 105;
    $inboxes[4]->repair($snapshot);
    $clients[4]->upload();
    verify($office->reports->dashboard(['city' => 'City 4'])['totals']['students'] === 105, 'Pending repair failed');
    $limited = false;
    for ($i = 0; $i < 62 && !$limited; ++$i) {
        $limited = $zone->exchange($credentials[5], $identity[5])['limited'] ?? false;
    }
    verify($limited && !isset($zone->exchange($credentials[6], $identity[6])['limited']), 'Rate limit not per installation');
    echo "PASS: bounded multi-page backlog, report repair and isolated rate limits\n";

    verify($zone->exchange($credentials[7], $identity[7]) !== null
        && $zone->exchange($credentials[7], $identity[7]) !== null, 'Same-second exchange rejected');
    $before = $db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->count();
    $clients[7]->hourly($source);
    verify($db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->count() === $before,
        'Unchanged hourly sync resent a full snapshot');
    $changed = $source();
    $changed['schools'][0]['metrics']['students'] = 130;
    $inboxes[7]->set('hourly.next', '0');
    $clients[7]->hourly(fn () => $changed);
    $city = $office->reports->dashboard(['city' => 'City 7']);
    verify($city['totals']['students'] === 130
        && $db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->max('revision') === 2
        && $inboxes[7]->schoolHash($date, '8') !== '', 'Incremental school update failed');
    $inboxes[7]->set('hourly.next', '0');
    $clients[7]->hourly(fn () => $changed);
    verify($db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->max('revision') === 2,
        'Duplicate hourly sync created another revision');
    $hashes = new PDO('sqlite:' . $tmp . '/7/inbox.sqlite');
    $hashes->exec('DELETE FROM school_hashes');
    $inboxes[7]->set('hourly.next', '0');
    $clients[7]->hourly(fn () => $changed);
    verify($db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->max('revision') === 2
        && $inboxes[7]->hasSchoolHashes($date), 'Upgrade adopted the stored Zone checksum');
    $empty = $changed;
    $empty['schools'][0]['metrics'] = null;
    $empty['schools'][1]['metrics'] = null;
    $inboxes[7]->set('hourly.next', '0');
    $blocked = false;
    try {
        $clients[7]->hourly(fn () => $empty);
    } catch (RuntimeException $e) {
        $blocked = true;
    }
    verify($blocked && $db->table('report_revisions')->where(['code' => 'C7', 'date' => $date])->max('revision') === 2
        && $office->reports->dashboard(['city' => 'City 7'])['totals']['students'] === 130,
        'Missing city aggregates overwrote a stored Zone day');
    echo "PASS: hourly incremental sync, verification and duplicate suppression\n";
}

$tmp = sys_get_temp_dir() . '/office-' . bin2hex(random_bytes(12));
mkdir($tmp, 0700);
try {
    simulate($tmp);
} finally {
    foreach (glob("$tmp/*", GLOB_ONLYDIR) as $dir) {
        foreach (glob("$dir/inbox.sqlite*") as $file) {
            unlink($file);
        }
        rmdir($dir);
    }
    rmdir($tmp);
}
