<?php

declare(strict_types=1);

namespace EducationBridge;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\JoinClause;
use InvalidArgumentException;
use UnexpectedValueException;

/** Read only the current city roster and stored daily aggregates, without booting either application. */
final class CityReports
{
    private const COUNTS = [
        'students_active' => 'students',
        'attendance_present' => 'present',
        'attendance_total' => 'possible',
        'students_male' => 'male',
        'students_female' => 'female',
        'teachers_total' => 'teachers',
        'staff_total' => 'staff',
        'sections_total' => 'sections',
    ];

    /**
     * @param array<int, string> $levels Exact active school roster, excluding the platform office.
     * @param array<int, string> $aliases Reviewed official names for schools needing a display override.
     */
    public function __construct(
        private Connection $db,
        private int $platformId,
        private array $levels,
        private array $aliases = []
    ) {
        if ($platformId < 1 || !$levels || count($levels) > 1000) {
            throw new InvalidArgumentException('Supply a positive platform ID and 1 to 1000 school mappings.');
        }
        foreach ($levels as $id => $level) {
            if (!is_int($id) || $id < 1 || $id === $platformId
                || !in_array($level, ['Preprimary', 'Primary', 'Secondary', 'Preparatory'], true)) {
                throw new InvalidArgumentException('Invalid school ID or level in the reporting roster.');
            }
        }
        foreach ($aliases as $id => $name) {
            if (!isset($levels[$id]) || !self::validName($name)) {
                throw new InvalidArgumentException('Aliases require a mapped school ID and an official institution name.');
            }
        }
    }

    public function snapshot(string $date, string $year, string $semester): array
    {
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException('Supply a real Gregorian reporting date (YYYY-MM-DD).');
        }
        $start = (int) $parts[1] - ((int) $parts[2] < 9 ? 1 : 0);
        if ($start < 1000 || $start > 9998 || $year !== $start . '/' . ($start + 1)
            || !in_array($semester, ['Semester 1', 'Semester 2'], true)) {
            throw new InvalidArgumentException('Supply the matching September–August year and Semester 1 or Semester 2.');
        }

        // Older daily tables lack the later gender, teacher and section counts. Never substitute zero.
        $columns = $this->db->getSchemaBuilder()->getColumnListing('school_daily_metrics');
        $required = ['school_id', 'metric_date', 'students_active', 'attendance_present', 'attendance_total'];
        if (array_diff($required, $columns)
            || in_array('students_male', $columns, true) !== in_array('students_female', $columns, true)) {
            throw new UnexpectedValueException('Missing or incomplete city daily metrics schema.');
        }
        $counts = array_intersect_key(self::COUNTS, array_flip($columns));
        $select = ['s.id', 's.school_name', 's.is_enabled', 'm.school_id'];
        foreach ($counts as $column => $field) {
            $select[] = "m.$column as $field";
        }

        // One statement keeps the roster and reports together. A missing day must not drop a school.
        $rows = $this->db->table('sm_schools as s')
            ->leftJoin('school_daily_metrics as m', function (JoinClause $join) use ($date) {
                $join->on('m.school_id', '=', 's.id')
                    ->where('m.metric_date', $date)
                    ->whereIntegerInRaw('m.school_id', array_keys($this->levels));
            })
            ->where('s.active_status', 1)
            ->orderBy('s.id')
            ->limit(count($this->levels) + 2) // Allow the office plus one row to detect overflow.
            ->get($select);

        $schools = $seen = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            if ($id < 1 || (string) $id !== (string) $row->id || isset($seen[$id])) {
                throw new UnexpectedValueException('Invalid school ID, duplicate school or duplicate daily report.');
            }
            $seen[$id] = true;
            if ($row->is_enabled !== 'yes') {
                throw new UnexpectedValueException("Active school #$id is not enabled.");
            }
            if ($id === $this->platformId) {
                continue;
            }
            if (!isset($this->levels[$id])) {
                throw new UnexpectedValueException("Active school #$id has no reporting level.");
            }
            $name = $this->aliases[$id] ?? $row->school_name;
            if (!self::validName($name)) {
                throw new UnexpectedValueException("School #$id requires a valid official name or alias.");
            }
            $schools[] = [
                'id' => (string) $id,
                'name' => $name,
                'level' => $this->levels[$id],
                'metrics' => $row->school_id === null ? null : self::metrics($row, $counts),
            ];
        }
        if (!isset($seen[$this->platformId]) || array_diff_key($this->levels, $seen)) {
            throw new UnexpectedValueException('The platform or a mapped school is missing or inactive.');
        }

        return compact('year', 'semester', 'date', 'schools');
    }

    private static function validName(mixed $name): bool
    {
        return is_string($name) && trim($name) === $name
            && preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N} .,'’&()\\/-]{0,119}$/uD", $name) === 1;
    }

    private static function metrics(object $row, array $counts): array
    {
        $metrics = [];
        foreach ($counts as $field) {
            $value = $row->$field;
            // PDO can return integer columns as strings. Reject lossy casts and out-of-range counts.
            if ((!is_int($value) && !(is_string($value) && ctype_digit($value)))
                || $value < 0 || $value > 100_000_000) {
                throw new UnexpectedValueException("Invalid $field count for school #{$row->id}.");
            }
            $metrics[$field] = (int) $value;
        }
        if ($metrics['present'] > $metrics['possible']) {
            throw new UnexpectedValueException("Inconsistent attendance or enrollment for school #{$row->id}.");
        }
        // Unspecified genders stay in enrollment. Omit an incomplete breakdown instead of inventing counts.
        if (isset($metrics['male']) && $metrics['male'] + $metrics['female'] !== $metrics['students']) {
            unset($metrics['male'], $metrics['female']);
        }

        return $metrics;
    }
}
