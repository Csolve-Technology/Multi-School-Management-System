<?php

use Illuminate\Database\SQLiteConnection;
use ZoneBaseline\CityBaseline;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../scripts/zone/CityBaseline.php';

// Do not bootstrap Laravel or resolve its configured database, even for the fresh case.
function fixture(array $schools = [], array $metrics = []): SQLiteConnection
{
    $db = new SQLiteConnection(new PDO('sqlite::memory:'));
    if ($schools) {
        $db->statement('CREATE TABLE sm_schools (id INTEGER PRIMARY KEY, active_status INTEGER, organization_id INTEGER)');
        foreach ($schools as $school) {
            $db->insert('INSERT INTO sm_schools VALUES (?, ?, ?)', $school);
        }
    }
    if ($metrics) {
        $db->statement('CREATE TABLE school_daily_metrics (
            school_id INTEGER, metric_date TEXT, students_active INTEGER,
            attendance_present INTEGER, attendance_total INTEGER
        )');
        foreach ($metrics as $row) {
            $db->insert('INSERT INTO school_daily_metrics VALUES (?, ?, ?, ?, ?)', $row);
        }
    }
    $db->statement('PRAGMA query_only = ON');
    return $db;
}

function expectSame($expected, $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
    echo "PASS: $label\n";
}

$date = '2026-12-17';
$schools = [[4, 1, 1], [5, 1, 1], [6, 1, 1], [7, 0, 1]];
$cityA = fixture($schools, [
    [4, $date, 700, 700, 700], // Office, even though assigned to an organization.
    [5, $date, 100, 90, 100],
    [6, $date, 10, 5, 10],
    [7, '2026-12-18', 200, 200, 200], // Inactive.
    [5, '2026-12-16', 90, 90, 90],
]);
$cityB = fixture([[1, 1, null], [5, 1, 2], [6, 1, null]], [
    [5, $date, 80, 0, 0],
]);
$a = CityBaseline::collect($cityA, 4, $date);
$b = CityBaseline::collect($cityB, 1, $date);
expectSame(2, $a['active_schools'], 'Office and inactive schools excluded');
expectSame(110, $a['snapshot']['students_active'], 'Only the requested date contributes enrollment');
expectSame(86.36, $a['snapshot']['attendance_percent'], 'Attendance is 95 / 110, not the mean of percentages');
expectSame([], $a['review'], 'Complete fixture has no data warnings');
expectSame(80, $b['snapshot']['students_active'], 'Overlapping local ID 5 is isolated by city database');
expectSame(1, $b['snapshot']['missing_schools'], 'Unassigned school remains in expected coverage');
expectSame(null, $b['snapshot']['attendance_percent'], 'Missing denominator is not zero percent');
expectSame(['unassigned_schools', 'partial_coverage', 'no_recorded_attendance'], $b['review'], 'Incomplete data flagged');

$missing = CityBaseline::collect($cityA, 4, '2026-12-19');
expectSame($date, $missing['latest_metric_date'], 'Latest available date excludes inactive schools');
expectSame(null, $missing['snapshot'], 'Missing date never falls back to older data');
expectSame(['no_snapshot_for_date'], $missing['review'], 'Missing snapshot flagged');
expectSame(['platform_school_missing_or_inactive'], CityBaseline::collect($cityA, 99, $date)['review'], 'Unknown office stops reporting');
expectSame(['school_roster_unavailable'], CityBaseline::collect(fixture(), 1, $date)['review'], 'Empty database stays empty');
expectSame(['no_active_schools'], CityBaseline::collect(fixture([[1, 1, null]]), 1, $date)['review'], 'Office-only installation');
expectSame(['daily_metrics_unavailable'], CityBaseline::collect(fixture($schools), 4, $date)['review'], 'Missing metrics table');

$invalid = fixture($schools, [[5, $date, 10, 11, 10]]);
$duplicate = fixture($schools, [[5, $date, 10, 7, 10], [5, $date, 10, 7, 10]]);
expectSame(['invalid_snapshot_counts'], CityBaseline::collect($invalid, 4, $date)['review'], 'Invalid attendance not published');
expectSame(['duplicate_school_snapshots'], CityBaseline::collect($duplicate, 4, $date)['review'], 'Duplicate enrollment not counted twice');
