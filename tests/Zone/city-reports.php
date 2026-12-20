<?php

declare(strict_types=1);

use EducationBridge\CityReports;
use Illuminate\Database\SQLiteConnection;
use Zone\Reporting;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../../zone-platfrom/server/bootstrap.php';
require __DIR__ . '/../../scripts/zone/connector/CityReports.php';

// No Laravel bootstrap, configured connection or filesystem database. Leave out unique constraints
// so the reader is also exercised against malformed or partially migrated sources.
function cityFixture(array $schools, array $reports = [], bool $extended = true): SQLiteConnection
{
    $db = new SQLiteConnection(new PDO('sqlite::memory:'));
    $db->statement("CREATE TABLE sm_schools (
        id INTEGER, school_name TEXT, active_status INTEGER, is_enabled TEXT,
        organization_id INTEGER, email TEXT DEFAULT 'private@example.invalid'
    )");
    foreach ($schools as $school) {
        $db->insert('INSERT INTO sm_schools (id, school_name, active_status, is_enabled, organization_id)
            VALUES (?, ?, ?, ?, ?)', $school);
    }
    $extra = $extended ? ', students_male INTEGER, students_female INTEGER,
        teachers_total INTEGER, sections_total INTEGER' : '';
    $db->statement("CREATE TABLE school_daily_metrics (
        school_id INTEGER, metric_date TEXT, students_active INTEGER, attendance_present INTEGER,
        attendance_total INTEGER, staff_total INTEGER, students_total INTEGER DEFAULT 500,
        classes_total INTEGER DEFAULT 50, attendance_7d_total INTEGER DEFAULT 700,
        exams_pass_rate REAL DEFAULT 90.5, fees_collected REAL DEFAULT 78.5 $extra
    )");
    if ($reports) {
        $db->table('school_daily_metrics')->insert($reports);
    }
    $db->statement('PRAGMA query_only = ON');
    $db->enableQueryLog();
    return $db;
}

function verify(bool $ok, string $description): void
{
    if (!$ok) {
        throw new RuntimeException($description);
    }
    echo "PASS: $description\n";
}

function rejects(string $description, callable $attempt): void
{
    try {
        $attempt();
    } catch (InvalidArgumentException | UnexpectedValueException $error) {
        echo "PASS: $description\n";
        return;
    }
    throw new RuntimeException("Expected rejection: $description");
}

$date = '2026-09-01';
$period = [$date, '2026/2027', 'Semester 1'];
$office = [4, 'Office', 1, 'yes', 7];
$school = [5, 'ትምህርት ቤት (A/B)', 1, 'yes', 7];
$roster = [
    [8, 'School #8', 1, 'yes', null],
    [7, 'Inactive', 0, 'no', 7],
    $school, $office, [6, 'Dawn & River', 1, 'yes', 8],
];
$levels = [8 => 'Preparatory', 6 => 'Secondary', 5 => 'Primary'];
$aliases = [8 => 'Oda’a School'];
$daily = [
    'school_id' => 5, 'metric_date' => $date, 'students_active' => 12,
    'attendance_present' => 7, 'attendance_total' => 10, 'staff_total' => 3,
    'students_male' => 4, 'students_female' => 8, 'teachers_total' => 2, 'sections_total' => 1,
];
$zero = array_replace(array_fill_keys(array_keys($daily), 0), ['school_id' => 6, 'metric_date' => $date]);
$source = cityFixture($roster, [
    $daily, $zero,
    ['school_id' => 4, 'attendance_present' => 999] + $daily,
    ['school_id' => 7] + $daily,
    ['school_id' => 8, 'metric_date' => '2026-08-31'] + $daily,
    ['metric_date' => '2026-09-02'] + $daily,
]);
$reader = new CityReports($source, 4, $levels, $aliases);
$batch = $reader->snapshot(...$period);
$expected = [
    'year' => '2026/2027', 'semester' => 'Semester 1', 'date' => $date,
    'schools' => [
        ['id' => '5', 'name' => $school[1], 'level' => 'Primary', 'metrics' => [
            'students' => 12, 'present' => 7, 'possible' => 10, 'male' => 4,
            'female' => 8, 'teachers' => 2, 'staff' => 3, 'sections' => 1,
        ]],
        ['id' => '6', 'name' => 'Dawn & River', 'level' => 'Secondary', 'metrics' => [
            'students' => 0, 'present' => 0, 'possible' => 0, 'male' => 0,
            'female' => 0, 'teachers' => 0, 'staff' => 0, 'sections' => 0,
        ]],
        ['id' => '8', 'name' => $aliases[8], 'level' => 'Preparatory', 'metrics' => null],
    ],
];
verify($batch === $expected, 'Exact daily aggregates, zero vs missing, unassigned schools, official names and no extra fields');
verify(count($source->getQueryLog()) <= 3, 'Bounded schema and bulk reads, no per-school queries');
$empty = $reader->snapshot('2027-08-31', '2026/2027', 'Semester 2');
verify(array_column($empty['schools'], 'metrics') === [null, null, null], 'No fallback or live counts for unreported days');

// Verify interoperability against the actual v1 importer on a distinct, disposable in-memory target.
$target = new SQLiteConnection(new PDO('sqlite::memory:'));
$reporting = new Reporting($target);
$reporting->migrate();
$reporting->import(['version' => 1, 'approved' => true, 'city' => ['code' => 'TEST', 'name' => 'Fixture City']] + $batch);
verify($target->table('reporting_schools')->count() === 3 && $target->table('reporting_snapshots')->count() === 2,
    'Reporting accepts the wrapped snapshot, including a non-reporter');

$basic = array_slice($daily, 0, 6);
$legacy = cityFixture([$office, $school], [$basic], false);
$legacy->getPdo()->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
$single = [5 => 'Primary'];
$partial = (new CityReports($legacy, 4, $single))->snapshot(...$period);
verify($partial['schools'][0]['metrics'] === ['students' => 12, 'present' => 7, 'possible' => 10, 'staff' => 3],
    'Integer strings become counts; pre-extension schema omits unavailable metrics');
$incomplete = (new CityReports(cityFixture([$office, $school], [['students_female' => 7] + $daily]), 4, $single))
    ->snapshot(...$period);
verify(!isset($incomplete['schools'][0]['metrics']['male'], $incomplete['schools'][0]['metrics']['female'])
    && $incomplete['schools'][0]['metrics']['students'] === 12,
    'Incomplete gender counts stay in enrollment and are omitted from the breakdown');

foreach ([
    'Empty allowlist' => [], 'Unknown level' => [5 => 'primary'], 'Noncanonical ID' => ['05' => 'Primary'],
    'Office included' => $single + [4 => 'Primary'], 'Inactive mapping' => $levels + [7 => 'Primary'],
    'Stale mapping' => $levels + [99 => 'Primary'], 'Unmapped active school' => $single,
    'Oversized roster' => array_fill(10, 1001, 'Primary'),
] as $label => $map) {
    rejects($label, fn () => (new CityReports($source, 4, $map, $map === $single ? [] : $aliases))->snapshot(...$period));
}
rejects('Invalid name without reviewed alias', fn () => (new CityReports($source, 4, $levels))->snapshot(...$period));
rejects('Alias outside mapping', fn () => new CityReports($source, 4, $levels, [7 => 'Unknown']));
rejects('Invalid display alias', fn () => new CityReports($source, 4, $levels, [8 => 'private@example.invalid']));

foreach ([
    'Missing office' => [$school], 'Inactive office' => [[4, 'Office', 0, 'yes', null], $school],
    'Disabled office' => [[4, 'Office', 1, 'no', null], $school],
    'Disabled active school' => [$office, [5, 'School', 1, 'no', 7]],
    'Duplicate school' => [$office, $school, $school], 'Duplicate office' => [$office, $office, $school],
] as $label => $schools) {
    rejects($label, fn () => (new CityReports(cityFixture($schools), 4, $single))->snapshot(...$period));
}
foreach ([
    'Impossible date' => ['2026-02-29', '2025/2026', 'Semester 2'],
    'Unpadded date' => ['2026-9-01', '2026/2027', 'Semester 1'],
    'Year boundary' => ['2026-08-31', '2026/2027', 'Semester 1'],
    'Nonconsecutive year' => [$date, '2026/2028', 'Semester 1'],
    'Unknown semester' => [$date, '2026/2027', 'First'],
] as $label => $invalid) {
    rejects($label, fn () => $reader->snapshot(...$invalid));
}
foreach ([
    'Duplicate day' => [$daily, $daily],
    'Missing enrollment' => [['students_active' => null] + $daily],
    'Attendance exceeds recorded count' => [['attendance_present' => 11] + $daily],
    'Incomplete attendance' => [['attendance_total' => null] + $daily],
    'Negative count' => [['teachers_total' => -1] + $daily],
    'Fractional count' => [['staff_total' => 1.5] + $daily],
    'Malformed count' => [['sections_total' => '1a'] + $daily],
    'Oversized count' => [['staff_total' => 100_000_001] + $daily],
] as $label => $reports) {
    rejects($label, fn () => (new CityReports(cityFixture([$office, $school], $reports), 4, $single))->snapshot(...$period));
}
