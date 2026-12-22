<?php

declare(strict_types=1);

namespace Zone;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use InvalidArgumentException;
use PDO;

final class Reporting
{
    private const LEVELS = ['Preprimary', 'Primary', 'Secondary', 'Preparatory'];
    private const SEMESTERS = ['Semester 1', 'Semester 2'];
    private const STOCKS = [
        'students', 'male', 'female', 'teachers', 'staff', 'gap', 'rooms', 'sections',
        'books', 'allocated', 'dispatched', 'received', 'distributed',
    ];
    private const EVENTS = ['present', 'possible', 'passed', 'examined'];
    private const DEFAULTS = [
        'year' => '', 'semester' => 'All semesters', 'city' => 'All cities',
        'school' => 'All schools', 'level' => 'All levels', 'grade' => 'All grades',
        'section' => 'All sections', 'subject' => 'All subjects', 'gender' => 'All genders',
        'start' => '', 'end' => '',
    ];

    public function __construct(private Connection $db)
    {
        if (!in_array($db->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME), ['sqlite', 'mysql'], true)) {
            throw new InvalidArgumentException('Reporting requires the dedicated Zone database.');
        }
    }

    public function migrate(): void
    {
        $schema = $this->db->getSchemaBuilder();
        if (!$schema->hasTable('reporting_cities')) {
            $schema->create('reporting_cities', function (Blueprint $table) {
                $table->string('code')->primary();
                $table->string('name')->unique();
            });
        }
        if (!$schema->hasTable('reporting_schools')) {
            $schema->create('reporting_schools', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('city_code')->index();
                $table->foreign('city_code')->references('code')->on('reporting_cities');
                $table->string('name');
                $table->string('level');
            });
        }
        if (!$schema->hasTable('reporting_snapshots')) {
            $schema->create('reporting_snapshots', function (Blueprint $table) {
                $table->string('school_id');
                $table->foreign('school_id')->references('id')->on('reporting_schools');
                $table->date('date');
                $table->primary(['school_id', 'date']);
                $table->string('year');
                $table->string('semester');
                $table->index(['year', 'school_id', 'date']);
                foreach ([...self::STOCKS, ...self::EVENTS] as $field) {
                    $table->integer($field)->nullable($field !== 'students');
                }
            });
        }
    }

    public function seedDemo(): void
    {
        if (PHP_SAPI !== 'cli') {
            throw new InvalidArgumentException('Demo data can only be installed from the CLI.');
        }
        $this->db->transaction(function () {
            if ($this->db->table('reporting_cities')->exists()) {
                throw new InvalidArgumentException('Demo data requires an empty reporting directory.');
            }
            require_once __DIR__ . '/ReportingDemo.php';
            // The fixture has a fixed roster. Register it once and batch the validated dates.
            $registered = $pending = [];
            foreach (ReportingDemo::batches() as $batch) {
                [$city, $directory, $snapshots] = self::validatedBatch($batch);
                if (!isset($registered[$city['code']])) {
                    $this->db->table('reporting_cities')->insert($city);
                    $this->db->table('reporting_schools')->insert(array_values($directory));
                    $registered[$city['code']] = true;
                }
                array_push($pending, ...$snapshots);
                while (count($pending) >= 40) {
                    $this->db->table('reporting_snapshots')->insert(array_splice($pending, 0, 40));
                }
            }
            if ($pending) {
                $this->db->table('reporting_snapshots')->insert($pending);
            }
        });
    }

    private static function check(bool $valid, string $message): void
    {
        if (!$valid) {
            throw new InvalidArgumentException($message);
        }
    }

    private static function fields(mixed $object, array $allowed, string $context): void
    {
        self::check(is_array($object) && !array_diff_key($object, array_flip($allowed)),
            "Invalid $context. Only the documented reporting fields are allowed.");
    }

    private static function validDate(mixed $date): bool
    {
        return is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private static function validName(mixed $name): bool
    {
        return is_string($name) && trim($name) === $name
            && preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N} .,'’&()\\/-]{0,119}$/uD", $name) === 1;
    }

    private static function metrics(mixed $metrics, string $context): array
    {
        $fields = [...self::STOCKS, ...self::EVENTS];
        self::fields($metrics, $fields, "$context metrics");
        $metrics += array_fill_keys($fields, null);
        self::check($metrics['students'] !== null, "$context requires an enrollment count.");
        foreach ($metrics as $field => $value) {
            self::check($value === null || (is_int($value) && $value >= 0 && $value <= 100_000_000),
                "$context: $field must be a whole count from 0 to 100000000 or null.");
        }
        if ($metrics['male'] !== null || $metrics['female'] !== null) {
            self::check(isset($metrics['male'], $metrics['female'])
                && $metrics['male'] + $metrics['female'] === $metrics['students'],
                "$context: male and female counts must both be supplied and add up to enrollment.");
        }
        foreach (['present' => 'possible', 'passed' => 'examined'] as $part => $total) {
            self::check(($metrics[$part] === null && $metrics[$total] === null)
                || (isset($metrics[$part], $metrics[$total]) && $metrics[$part] <= $metrics[$total]),
                "$context: supply both $part and $total, with $part no greater than $total.");
        }
        $previous = null;
        foreach (['allocated', 'dispatched', 'received', 'distributed'] as $stage) {
            if ($metrics[$stage] !== null) {
                self::check($previous === null || $metrics[$stage] <= $previous,
                    "$context: textbook quantities cannot increase along the delivery chain.");
                $previous = $metrics[$stage];
            }
        }
        return $metrics;
    }

    private static function validatedBatch(array $batch): array
    {
        self::fields($batch, ['version', 'approved', 'city', 'year', 'semester', 'date', 'schools'], 'batch');
        self::check(($batch['version'] ?? null) === 1 && ($batch['approved'] ?? null) === true,
            'Only approved version 1 reporting batches are accepted.');
        $city = $batch['city'] ?? null;
        self::fields($city, ['code', 'name'], 'city');
        $code = $city['code'] ?? null;
        self::check(is_string($code) && preg_match('/^[A-Z][A-Z0-9_-]{0,31}$/D', $code)
            && self::validName($city['name'] ?? null) && strcasecmp($city['name'], 'All cities') !== 0,
            'Supply a valid, unique city code and display name.');
        $date = $batch['date'] ?? null;
        self::check(self::validDate($date), 'Supply a valid reporting date (YYYY-MM-DD).');
        $start = (int) substr($date, 0, 4) - ((int) substr($date, 5, 2) < 9 ? 1 : 0);
        self::check($start >= 1000 && $start <= 9998 && ($batch['year'] ?? null) === $start . '/' . ($start + 1),
            'Academic year must match the reporting date (September to August, YYYY/YYYY).');
        self::check(in_array($batch['semester'] ?? null, self::SEMESTERS, true), 'Choose Semester 1 or Semester 2.');
        $schools = $batch['schools'] ?? null;
        self::check(is_array($schools) && array_is_list($schools) && count($schools) >= 1 && count($schools) <= 1000,
            'Supply a list of 1 to 1000 schools.');

        $directory = $snapshots = [];
        foreach ($schools as $index => $school) {
            $context = 'School ' . ($index + 1);
            self::fields($school, ['id', 'name', 'level', 'metrics'], $context);
            self::check(is_string($school['id'] ?? null) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $school['id'])
                && self::validName($school['name'] ?? null) && in_array($school['level'] ?? null, self::LEVELS, true)
                && array_key_exists('metrics', $school), "$context requires a local ID, name, level and metrics or null.");
            $id = $code . ':' . $school['id'];
            self::check(!isset($directory[$id]), "$context repeats a local school ID.");
            $directory[$id] = ['id' => $id, 'city_code' => $code, 'name' => $school['name'], 'level' => $school['level']];
            if ($school['metrics'] !== null) {
                $snapshots[] = [
                    'school_id' => $id, 'date' => $date, 'year' => $batch['year'], 'semester' => $batch['semester'],
                ] + self::metrics($school['metrics'], $context);
            }
        }
        return [$city, $directory, $snapshots];
    }

    public function import(array $batch): void
    {
        [$city, $directory, $snapshots] = self::validatedBatch($batch);
        $this->db->transaction(function () use ($city, $directory, $snapshots) {
            $code = $city['code'];
            $cities = $this->db->table('reporting_cities');
            $existing = $cities->where('code', $code)->orWhere('name', $city['name'])->first();
            if ($existing === null) {
                $cities->insert($city);
            } else {
                self::check($existing->code === $code && $existing->name === $city['name'],
                    'The city code or name conflicts with the reporting directory.');
            }
            $known = $this->db->table('reporting_schools')->where('city_code', $code)->get();
            foreach ($known as $school) {
                if (isset($directory[$school->id])) {
                    self::check($directory[$school->id]['name'] === $school->name
                        && $directory[$school->id]['level'] === $school->level,
                        'A school ID conflicts with its registered name or level.');
                    unset($directory[$school->id]);
                }
            }
            foreach (array_chunk($directory, 200) as $chunk) {
                $this->db->table('reporting_schools')->insert($chunk);
            }
            // Stay below the 999 parameter limit of older SQLite builds.
            foreach (array_chunk($snapshots, 40) as $chunk) {
                $this->db->table('reporting_snapshots')->upsert($chunk, ['school_id', 'date'],
                    ['semester', ...self::STOCKS, ...self::EVENTS]);
            }
        });
    }

    private static function filters(array $filters): array
    {
        self::fields($filters, array_keys(self::DEFAULTS), 'filters');
        foreach ($filters as $key => $value) {
            self::check(is_string($value) && strlen($value) <= 480, 'Invalid filter value.');
            if ($value === '') {
                $filters[$key] = self::DEFAULTS[$key];
            }
        }
        $filters += self::DEFAULTS;
        foreach (['grade', 'section', 'subject'] as $key) {
            self::check($filters[$key] === self::DEFAULTS[$key], "No $key breakdown is available.");
        }
        self::check(in_array($filters['gender'], ['All genders', 'Female', 'Male'], true), 'Invalid gender filter.');
        self::check(($filters['start'] === '' || self::validDate($filters['start']))
            && ($filters['end'] === '' || self::validDate($filters['end']))
            && ($filters['end'] === '' || $filters['start'] <= $filters['end']), 'Invalid reporting date range.');
        return $filters;
    }

    /**
     * Return one row per school/month, including schools with no matching reports.
     * Sum event counts, but join back to the most recent stock counts per month.
     */
    private function monthly(array $filters): iterable
    {
        $months = $this->db->table('reporting_schools as s')
            ->join('reporting_cities as c', 'c.code', '=', 's.city_code')
            ->leftJoin('reporting_snapshots as r', function (JoinClause $join) use ($filters) {
                $join->on('r.school_id', '=', 's.id')->where('r.year', $filters['year']);
                if ($filters['semester'] !== self::DEFAULTS['semester']) {
                    $join->where('r.semester', $filters['semester']);
                }
                if ($filters['start'] !== '') {
                    $join->where('r.date', '>=', $filters['start']);
                }
                if ($filters['end'] !== '') {
                    $join->where('r.date', '<=', $filters['end']);
                }
            })
            ->select('s.id', 's.city_code')
            ->selectRaw('substr(r.date, 1, 7) as month, max(r.date) as latest')
            ->groupBy('s.id', 's.city_code', 'month');
        foreach (self::EVENTS as $event) {
            $months->selectRaw("sum(r.$event) as $event");
        }
        foreach (['city' => 'c.name', 'level' => 's.level', 'school' => 's.id'] as $key => $column) {
            if ($filters[$key] !== self::DEFAULTS[$key]) {
                $months->where($column, $filters[$key]);
            }
        }
        return $this->db->query()->fromSub($months, 'm')
            ->leftJoin('reporting_snapshots as latest', function (JoinClause $join) {
                $join->on('latest.school_id', '=', 'm.id')->on('latest.date', '=', 'm.latest');
            })
            ->select('m.*', ...array_map(fn ($key) => "latest.$key", self::STOCKS))
            ->orderBy('m.city_code')->orderBy('m.id')->orderBy('m.month')->cursor();
    }

    private static function row(array $identity): array
    {
        return $identity + ['schools' => 0] + array_fill_keys([...self::STOCKS, ...self::EVENTS], null);
    }

    private static function add(array &$row, array $values, array $keys): void
    {
        foreach ($keys as $key) {
            if ($values[$key] !== null) {
                $row[$key] += $values[$key];
            }
        }
    }

    private static function rate(?int $part, ?int $total): ?float
    {
        return $total ? round(100 * $part / $total, 2) : null;
    }

    private static function finish(array $row): array
    {
        $row['attendance'] = self::rate($row['present'], $row['possible']);
        $row['pass'] = self::rate($row['passed'], $row['examined']);
        return array_diff_key($row, array_flip(self::EVENTS));
    }

    public function dashboard(array $filters): array
    {
        $filters = self::filters($filters);
        // Keep the roster and metrics consistent if an import commits during a read.
        return $this->db->transaction(fn () => $this->readDashboard($filters));
    }

    private function readDashboard(array $filters): array
    {
        $years = $this->db->table('reporting_snapshots')->distinct()->orderByDesc('year')->pluck('year')->all();
        if ($filters['year'] === '') {
            $filters['year'] = $years[0] ?? '';
        }
        $directory = $this->db->table('reporting_schools as s')
            ->join('reporting_cities as c', 'c.code', '=', 's.city_code')
            ->select('s.id', 's.name', 'c.name as city', 's.level')->orderBy('c.name')->orderBy('s.name')
            ->get()->mapWithKeys(fn ($school) => [$school->id => (array) $school])->all();
        $options = [
            'year' => $years, 'semester' => ['All semesters', ...self::SEMESTERS],
            'city' => ['All cities', ...array_unique(array_column($directory, 'city'))],
            'level' => ['All levels', ...array_values(array_intersect(self::LEVELS, array_column($directory, 'level')))],
            'grade' => ['All grades'], 'section' => ['All sections'], 'subject' => ['All subjects'],
            'gender' => ['All genders', 'Female', 'Male'],
        ];
        $gender = $filters['gender'] === self::DEFAULTS['gender'] ? null : strtolower($filters['gender']);
        $schools = $cities = $trend = [];
        $totals = self::row(['id' => 'zone', 'name' => 'Zone']);
        $reported = 0;
        $asOf = null;
        foreach ($this->monthly($filters) as $record) {
            foreach ([...self::STOCKS, ...self::EVENTS] as $field) {
                if ($record->$field !== null) {
                    $record->$field = (int) $record->$field;
                }
            }
            $id = $record->id;
            $code = $record->city_code;
            $cities[$code] ??= self::row(['id' => $code, 'name' => $directory[$id]['city']]);
            if (!isset($schools[$id])) {
                $schools[$id] = self::row($directory[$id]);
                $schools[$id]['schools'] = 1;
                $cities[$code]['schools']++;
                $totals['schools']++;
                $reported += (int) ($record->latest !== null);
            }
            if ($record->latest === null) {
                continue;
            }
            $asOf = max($asOf, $record->latest);
            $point = $record->month;
            $trend[$point] ??= ['label' => $point, 'students' => null, 'present' => null, 'possible' => null];
            // Chronological order: replace stocks, never add across months.
            if ($gender === null) {
                foreach (self::STOCKS as $key) {
                    $schools[$id][$key] = $record->$key;
                }
                self::add($schools[$id], (array) $record, self::EVENTS);
                self::add($trend[$point], (array) $record, ['students', 'present', 'possible']);
            } else {
                // Only enrollment has a gender breakdown; school-wide rates do not apply.
                $schools[$id]['students'] = $schools[$id][$gender] = $record->$gender;
                self::add($trend[$point], $schools[$id], ['students']);
            }
        }
        foreach ($schools as $id => $school) {
            $code = explode(':', $id, 2)[0];
            self::add($cities[$code], $school, [...self::STOCKS, ...self::EVENTS]);
            self::add($totals, $school, [...self::STOCKS, ...self::EVENTS]);
        }
        ksort($trend);
        return [
            'year' => $filters['year'], 'options' => $options, 'directory' => array_values($directory),
            'schools' => array_map(self::finish(...), array_values($schools)),
            'cities' => array_map(self::finish(...), array_values($cities)),
            'totals' => self::finish($totals),
            'trend' => array_map(fn ($point) => [
                'label' => $point['label'], 'students' => $point['students'],
                'attendance' => self::rate($point['present'], $point['possible']),
            ], array_values($trend)),
            'coverage' => ['expected' => $totals['schools'], 'reported' => $reported, 'asOf' => $asOf],
        ];
    }
}
