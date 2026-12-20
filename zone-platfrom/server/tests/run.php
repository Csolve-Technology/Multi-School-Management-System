<?php

declare(strict_types=1);

use Illuminate\Database\SQLiteConnection;
use Zone\Office;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/bootstrap.php';

// Run with php tests/run.php. Never open the configured office or demo database.
$tests = $failures = 0;

function test(string $name, Closure $run): void
{
    global $tests, $failures;
    ++$tests;
    try {
        $run();
        echo "PASS  $name\n";
    } catch (Throwable $error) {
        ++$failures;
        fwrite(STDERR, "FAIL  $name\n$error\n");
    }
}

function same(mixed $expected, mixed $actual, string $label = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ' expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

function fields(array $expected, array|object $row): void
{
    $row = (array) $row;
    foreach ($expected as $key => $value) {
        same(true, array_key_exists($key, $row), "Presence of $key");
        same($value, $row[$key], $key);
    }
}

function rejects(Closure $run, string $type = InvalidArgumentException::class): void
{
    try {
        $run();
    } catch (Throwable $error) {
        if ($error instanceof $type) {
            return;
        }
        throw $error;
    }
    throw new RuntimeException("Expected $type, but the operation succeeded.");
}

function office(bool $demo = false): Office
{
    $office = new Office(new SQLiteConnection(new PDO('sqlite::memory:')), $demo);
    $office->migrate();
    return $office;
}

function batch(): array
{
    return json_decode(file_get_contents(dirname(__DIR__) . '/examples/reporting-v1.json'), true, 512, JSON_THROW_ON_ERROR);
}

function populated(): Office
{
    $office = office();
    $office->import(batch());
    return $office;
}

const OFFICER = ['id' => 1, 'name' => 'Test Officer', 'role' => 'officer'];
const ADMIN = ['id' => 2, 'name' => 'Test Admin', 'role' => 'admin'];
const SCHOOL = 'EX01:001';
const YEAR = '2026/2027';

// A rejected command must leave the record, version, child rows and audit trail intact.
function refused(Office $office, array $command, array $user = OFFICER): void
{
    $before = $office->workflows->read($user);
    rejects(fn () => $office->saveWorkflow($command, $user));
    same(json_encode($before, JSON_THROW_ON_ERROR),
        json_encode($office->workflows->read($user), JSON_THROW_ON_ERROR), $command['action']);
}

test('Empty migrations are repeatable and never populate the office', function () {
    $office = office();
    $office->migrate();
    same(null, $office->user(1));
    $data = $office->reports->dashboard([]);
    fields(['year' => '', 'directory' => [], 'schools' => [], 'cities' => [], 'trend' => []], $data);
    same([], $data['options']['year']);
    fields(['expected' => 0, 'reported' => 0, 'asOf' => null], $data['coverage']);
    fields(['schools' => 0, 'students' => null, 'attendance' => null, 'pass' => null], $data['totals']);
    fields(['plans' => [], 'notices' => [], 'interventions' => [], 'exams' => [], 'books' => [], 'audit' => []],
        $office->workflows->read(OFFICER));
    refused($office, ['action' => 'plan.add', 'school' => SCHOOL, 'year' => YEAR,
        'target' => 'Improve attendance', 'deadline' => '2027-01-01']);
});

test('Roster-only, zero enrollment and missing denominators remain distinct', function () {
    $office = office();
    $batch = batch();
    foreach (array_keys($batch['schools']) as $i) {
        $batch['schools'][$i]['metrics'] = null;
    }
    $office->import($batch);
    $data = $office->reports->dashboard([]);
    fields(['expected' => 3, 'reported' => 0, 'asOf' => null], $data['coverage']);
    same('', $data['year']);
    same(null, $data['totals']['students']);
    $batch['schools'][0]['metrics'] = ['students' => 0, 'present' => 0, 'possible' => 0, 'passed' => 0, 'examined' => 0];
    $office->import($batch);
    $data = $office->reports->dashboard([]);
    same(1, $data['coverage']['reported']);
    fields(['students' => 0, 'attendance' => null, 'pass' => null, 'teachers' => null], $data['totals']);
    same([0, null, null], array_column($data['schools'], 'students'));
});

test('Example import, retries, roster updates and full snapshot corrections', function () {
    $office = populated();
    $data = $office->reports->dashboard([]);
    fields(['expected' => 3, 'reported' => 2, 'asOf' => '2026-10-30'], $data['coverage']);
    fields(['students' => 200, 'attendance' => 89.0, 'pass' => 75.0, 'teachers' => 10,
        'allocated' => 750, 'distributed' => 680], $data['totals']);
    fields(['id' => 'EX01', 'students' => 200, 'schools' => 3], $data['cities'][0]);
    fields(['id' => 'EX01:003', 'students' => null], $data['schools'][2]);
    $batch = batch();
    $office->import($batch);
    same($data, $office->reports->dashboard([]));
    $batch['schools'] = [$batch['schools'][0]];
    $batch['schools'][0]['metrics'] = null;
    $office->import($batch);
    same($data, $office->reports->dashboard([]));
    $batch['schools'][0]['metrics'] = ['students' => 100];
    $office->import($batch);
    $corrected = $office->reports->dashboard([]);
    fields(['students' => 180, 'teachers' => 4, 'attendance' => 80.0, 'pass' => 50.0], $corrected['totals']);
    fields(['students' => 100, 'teachers' => null, 'female' => null], $corrected['schools'][0]);
});

test('Invalid batches and conflicting directory records are rejected atomically', function () {
    $office = populated();
    $before = $office->reports->dashboard([]);
    $batch = batch();
    $batch['schools'][0]['metrics'] = ['students' => 999];
    foreach ([
        ['approved' => false], ['version' => 2], ['date' => '2026-11-31'], ['year' => '2025/2026'],
        ['city' => ['code' => 'EX01', 'name' => 'Other City']], ['unknown' => true],
        ['schools' => [$batch['schools'][0], $batch['schools'][0]]],
    ] as $invalid) {
        rejects(fn () => $office->import($invalid + $batch));
    }
    foreach ([
        [], ['students' => '1'], ['students' => -1], ['students' => 10, 'male' => 4, 'female' => 5],
        ['students' => 10, 'present' => 11, 'possible' => 10], ['students' => 10, 'passed' => 1],
        ['students' => 10, 'allocated' => 10, 'received' => 11], ['students' => 10, 'names' => []],
    ] as $metrics) {
        $batch['schools'][1]['metrics'] = $metrics;
        rejects(fn () => $office->import($batch));
    }
    $batch['schools'][1]['metrics'] = null;
    $batch['schools'][1]['level'] = 'Primary';
    rejects(fn () => $office->import($batch));
    same($before, $office->reports->dashboard([]));
});

test('Filters intersect across cities, local IDs, levels, dates and academic years', function () {
    $office = populated();
    $other = batch();
    $other['city'] = ['code' => 'EX02', 'name' => 'Second City'];
    $other['schools'] = [$other['schools'][0]];
    $office->import($other);
    $office->import(['year' => '2025/2026', 'date' => '2026-08-31', 'semester' => 'Semester 2'] + $other);
    $reports = $office->reports;
    $all = $reports->dashboard([]);
    same(YEAR, $all['year']);
    same([YEAR, '2025/2026'], $all['options']['year']);
    same(320, $all['totals']['students']);
    $one = $reports->dashboard(['city' => 'Second City', 'level' => 'Primary', 'school' => 'EX02:001',
        'year' => '2025/2026', 'semester' => 'Semester 2', 'start' => '2026-08-31', 'end' => '2026-08-31']);
    same(4, count($one['directory']));
    same(['EX02:001'], array_column($one['schools'], 'id'));
    same(120, $one['totals']['students']);
    same([], $reports->dashboard(['city' => 'Example City', 'school' => 'EX02:001'])['schools']);
    same(['EX01:002'], array_column($reports->dashboard(['level' => 'Secondary'])['schools'], 'id'));
    foreach ([['year' => '2024/2025'], ['semester' => 'Semester 2'], ['start' => '2026-10-31'], ['end' => '2026-10-29']] as $filter) {
        $missing = $reports->dashboard($filter);
        fields(['expected' => 4, 'reported' => 0, 'asOf' => null], $missing['coverage']);
        same(null, $missing['totals']['students']);
        same([], $missing['trend']);
    }
});

test('Gender filters suppress school-wide metrics; unsupported breakdowns fail', function () {
    $reports = populated()->reports;
    $female = $reports->dashboard(['gender' => 'Female']);
    fields(['students' => 102, 'female' => 102, 'male' => null, 'attendance' => null, 'pass' => null,
        'teachers' => null], $female['totals']);
    fields(['students' => 102, 'attendance' => null], $female['trend'][0]);
    same(98, $reports->dashboard(['gender' => 'Male'])['totals']['students']);
    foreach ([['grade' => '1'], ['section' => 'A'], ['subject' => 'Math'], ['gender' => 'Unknown'],
        ['start' => '2026-12-01', 'end' => '2026-10-01'], ['start' => '2026-02-30'], ['extra' => 'x']] as $filter) {
        rejects(fn () => $reports->dashboard($filter));
    }
});

test('Trends use latest monthly stocks and pooled events even for out-of-order imports', function () {
    $office = populated();
    $batch = batch();
    $batch['schools'] = [$batch['schools'][0]];
    $batch['schools'][0]['metrics'] = ['students' => 140, 'present' => 900, 'possible' => 1000];
    $office->import(['date' => '2026-11-15'] + $batch);
    $batch['schools'][0]['metrics'] = ['students' => 100, 'present' => 440, 'possible' => 1000,
        'passed' => 10, 'examined' => 20];
    $office->import(['date' => '2026-10-10'] + $batch);
    $data = $office->reports->dashboard([]);
    fields(['students' => 220, 'attendance' => 81.67, 'pass' => 70.0], $data['totals']);
    fields(['reported' => 2, 'asOf' => '2026-11-15'], $data['coverage']);
    same([
        ['label' => '2026-10', 'students' => 200, 'attendance' => 80.0],
        ['label' => '2026-11', 'students' => 140, 'attendance' => 90.0],
    ], $data['trend']);
});

test('Demo seed is explicit, repeatable and isolated from ordinary imports', function () {
    $normal = office();
    rejects(fn () => $normal->seed(), RuntimeException::class);
    $demo = office(true);
    rejects(fn () => $demo->import(batch()));
    $demo->seed();
    $demo->seed();
    $data = $demo->reports->dashboard([]);
    same(37, count($data['cities']));
    same(4, count($data['options']['year']));
    same(true, $data['coverage']['reported'] > 0);
    same('admin', $demo->user(1)['role']);
    same(null, $demo->user(2));
    same(null, $normal->user(1));
    same([], $normal->reports->dashboard([])['directory']);
});

test('Accounts normalize identity, validate credentials and expose only profile data', function () {
    $office = office();
    $password = 'test-only-passphrase';
    $office->addUser('  Test Officer  ', ' Staff@example.test ', 'officer', $password);
    rejects(fn () => $office->addUser('Other', 'staff@example.test', 'admin', $password));
    rejects(fn () => $office->addUser('Other', 'other@example.test', 'unknown', $password));
    rejects(fn () => $office->addUser('Other', 'other@example.test', 'viewer', 'short'));
    rejects(fn () => $office->addUser('Other', 'invalid', 'viewer', $password));
    same(null, $office->authenticate('staff@example.test', 'incorrect', 'test-client'));
    same(1, $office->authenticate(' STAFF@example.test ', $password, 'test-client'));
    $profile = $office->user(1);
    fields(OFFICER, $profile);
    same(false, array_key_exists('password', $profile));
});

test('Preferences and alert acknowledgements persist per user, including viewers', function () {
    $office = office();
    $office->addUser('Reader', 'reader@example.test', 'viewer', 'test-only-passphrase');
    $office->addUser('Admin', 'admin@example.test', 'admin', 'test-only-passphrase');
    $preferences = ['language' => 'Afaan Oromoo', 'bounds' => ['pass' => 80, 'attendance' => 90, 'amber' => 0]];
    $office->savePreferences(1, $preferences);
    rejects(fn () => $office->savePreferences(1, ['language' => 'Unknown'] + $preferences));
    rejects(fn () => $office->savePreferences(1, array_replace_recursive($preferences, ['bounds' => ['pass' => 101]])));
    $office->acknowledge(1, 'missing-report');
    $office->acknowledge(1, 'missing-report');
    rejects(fn () => $office->acknowledge(1, ''));
    $viewer = $office->user(1);
    same($preferences['language'], $viewer['preferences']->language);
    same($preferences['bounds'], (array) $viewer['preferences']->bounds);
    same(['missing-report'], $viewer['ack']);
    same([], (array) $office->user(2)['preferences']);
    same([], $office->user(2)['ack']);
    $notice = ['action' => 'notice.publish', 'year' => YEAR, 'title' => 'Update', 'body' => 'Read this', 'audience' => 'zone'];
    refused($office, $notice, $viewer);
    $office->saveWorkflow($notice, $office->user(2));
    same('Update', $office->workflows->read($viewer)['notices'][0]->title);
    rejects(fn () => $office->workflows->read(['role' => 'unknown']));
});

test('Plan submission, return, approval, stale edits and audit persist across Office instances', function () {
    $db = new SQLiteConnection(new PDO('sqlite::memory:'));
    $office = new Office($db);
    $office->migrate();
    $office->import(batch());
    $office->saveWorkflow(['action' => 'plan.add', 'year' => YEAR, 'school' => SCHOOL,
        'target' => 'Raise attendance', 'deadline' => '2027-03-01'], OFFICER);
    $submit = ['action' => 'plan.submit', 'id' => 1, 'progress' => 75, 'evidence' => 'Monthly report'];
    $review = ['action' => 'plan.review', 'id' => 1, 'status' => 'Approved', 'review' => 'Verified'];
    refused($office, $review + ['version' => 1], ADMIN);
    $office->saveWorkflow($submit + ['version' => 1], OFFICER);
    refused($office, $review + ['version' => 1], ADMIN);
    $office->saveWorkflow(['version' => 2, 'status' => 'Returned', 'review' => 'Update evidence'] + $review, ADMIN);
    $office->saveWorkflow(['version' => 3, 'progress' => 100, 'evidence' => 'Final report'] + $submit, OFFICER);
    fields(['status' => 'Submitted', 'review' => null], $office->workflows->read(ADMIN)['plans'][0]);
    $office->saveWorkflow($review + ['version' => 4], ADMIN);
    refused($office, $submit + ['version' => 5]);
    $state = (new Office($db))->workflows->read(OFFICER);
    fields(['version' => 5, 'city' => 'Example City', 'status' => 'Approved', 'progress' => 100,
        'evidence' => 'Final report', 'review' => 'Verified'], $state['plans'][0]);
    same(['plan.review', 'plan.submit', 'plan.review', 'plan.submit', 'plan.add'], array_column($state['audit'], 'action'));
    fields(['actor' => ADMIN['name'], 'actor_id' => ADMIN['id'], 'record_id' => 1], $state['audit'][0]);
    fields(['status' => 'Returned', 'review' => 'Update evidence'], $state['audit'][2]->details);
});

test('Notice audience validation and read receipts are scoped to each actor', function () {
    $office = populated();
    $publish = ['action' => 'notice.publish', 'year' => YEAR, 'audience' => 'schools',
        'targets' => [SCHOOL], 'title' => 'Review', 'body' => 'Submit the report'];
    refused($office, ['targets' => [SCHOOL, SCHOOL]] + $publish);
    refused($office, ['targets' => ['EX01:999']] + $publish);
    $office->saveWorkflow($publish, ADMIN);
    $read = ['action' => 'notice.read', 'id' => 1];
    $office->saveWorkflow($read, OFFICER);
    refused($office, $read);
    $notice = $office->workflows->read(OFFICER)['notices'][0];
    fields(['targets' => [SCHOOL], 'author' => ADMIN['name']], $notice);
    same(true, !empty($notice->read_at));
    same(null, $office->workflows->read(ADMIN)['notices'][0]->read_at);
    $office->saveWorkflow($read, ADMIN);
    same(3, count($office->workflows->read(ADMIN)['audit']));
});

test('City interventions progress once and retain resolution notes', function () {
    $office = populated();
    $assign = ['action' => 'intervention.assign', 'year' => YEAR, 'city' => 'Example City',
        'title' => 'Visit schools', 'owner' => 'Field team', 'deadline' => '2027-01-01'];
    refused($office, ['city' => 'Unknown'] + $assign);
    refused($office, ['deadline' => '2027-02-29'] + $assign);
    $office->saveWorkflow($assign, ADMIN);
    $start = ['action' => 'intervention.start', 'id' => 1];
    $office->saveWorkflow($start + ['version' => 1], OFFICER);
    refused($office, $start + ['version' => 2]);
    $resolve = ['action' => 'intervention.resolve', 'id' => 1, 'note' => 'Visits completed'];
    $office->saveWorkflow($resolve + ['version' => 2], OFFICER);
    refused($office, $resolve + ['version' => 3]);
    fields(['status' => 'Resolved', 'note' => 'Visits completed', 'version' => 3, 'school' => null],
        $office->workflows->read(ADMIN)['interventions'][0]);
});

test('Book movements enforce available balances and roll back missing references', function () {
    $office = populated();
    $office->saveWorkflow(['action' => 'book.allocate', 'year' => YEAR, 'title' => 'Math', 'school' => SCHOOL,
        'grade' => 5, 'quantity' => 100, 'reference' => 'A1'], ADMIN);
    $move = ['id' => 1, 'reference' => 'D1'];
    refused($office, ['action' => 'book.receive', 'version' => 1, 'quantity' => 1] + $move);
    refused($office, ['action' => 'book.dispatch', 'version' => 1, 'id' => 1, 'quantity' => 80]);
    $office->saveWorkflow(['action' => 'book.dispatch', 'version' => 1, 'quantity' => 80] + $move, OFFICER);
    refused($office, ['action' => 'book.dispatch', 'version' => 2, 'quantity' => 21] + $move);
    $office->saveWorkflow(['action' => 'book.receive', 'version' => 2, 'quantity' => 75] + $move, OFFICER);
    refused($office, ['action' => 'book.distribute', 'version' => 3, 'quantity' => 76] + $move);
    $office->saveWorkflow(['action' => 'book.distribute', 'version' => 3, 'quantity' => 60] + $move, OFFICER);
    $state = $office->workflows->read(ADMIN);
    fields(['allocated' => 100, 'dispatched' => 80, 'received' => 75, 'distributed' => 60, 'version' => 4], $state['books'][0]);
    fields(['reference' => 'D1', 'quantity' => 60], $state['audit'][0]->details);
    same(680, $office->reports->dashboard([])['totals']['distributed']);
});

test('Exams lock questions, enforce site stages and counts, and persist final results', function () {
    $office = populated();
    $office->saveWorkflow(['action' => 'exam.schedule', 'year' => '2020/2021', 'title' => 'Math',
        'grade' => 5, 'duration' => 90, 'starts_at' => '2021-01-20T09:00',
        'audience' => 'cities', 'targets' => ['Example City']], ADMIN);
    $site = ['id' => 1, 'school' => SCHOOL];
    $question = ['action' => 'exam.question', 'id' => 1, 'question' => 'What is 2 + 2?', 'marks' => 5];
    $office->saveWorkflow($question + ['version' => 1], ADMIN);
    refused($office, $question + ['version' => 2]);
    $ready = ['action' => 'exam.ready', 'expected' => 30, 'rooms' => 2, 'invigilators' => 3,
        'arrangements' => 'Seats assigned'] + $site;
    refused($office, $ready + ['version' => 2]);
    $office->saveWorkflow(['action' => 'exam.packet', 'packet' => 'P1', 'version' => 2] + $site, OFFICER);
    refused($office, ['question' => 'What is 3 + 3?', 'version' => 3] + $question);
    $office->saveWorkflow($ready + ['version' => 3], OFFICER);
    refused($office, ['action' => 'exam.attendance', 'attended' => 31, 'version' => 4] + $site);
    $office->saveWorkflow(['action' => 'exam.attendance', 'attended' => 28, 'version' => 4] + $site, OFFICER);
    $office->saveWorkflow(['action' => 'exam.submit', 'submitted' => 27, 'version' => 5] + $site, OFFICER);
    $office->saveWorkflow(['action' => 'exam.mark', 'quantity' => 20, 'version' => 6] + $site, OFFICER);
    $results = ['action' => 'exam.results', 'passed' => 19] + $site;
    refused($office, $results + ['version' => 7]);
    refused($office, ['action' => 'exam.mark', 'quantity' => 8, 'version' => 7] + $site);
    $office->saveWorkflow(['action' => 'exam.mark', 'quantity' => 7, 'version' => 7] + $site, OFFICER);
    $office->saveWorkflow($results + ['version' => 8], OFFICER);
    refused($office, $results + ['version' => 9]);
    $exam = $office->workflows->read(ADMIN)['exams'][0];
    same(9, $exam->version);
    same([$question['question']], array_column($exam->questions, 'question'));
    $viewer = ['id' => 77, 'name' => 'Reader', 'role' => 'viewer'];
    same([], $office->workflows->read($viewer)['exams'][0]->questions);
    same([SCHOOL, 'EX01:002', 'EX01:003'], array_column($exam->sites, 'school'));
    fields(['packet' => 'P1', 'expected' => 30, 'attended' => 28, 'submitted' => 27,
        'marked' => 27, 'passed' => 19], $exam->sites[0]);
    fields(['packet' => null, 'attended' => null, 'marked' => 0, 'passed' => null], $exam->sites[1]);
});

echo "\n" . ($tests - $failures) . "/$tests tests passed; $failures failed.\n";
exit($failures === 0 ? 0 : 1);
