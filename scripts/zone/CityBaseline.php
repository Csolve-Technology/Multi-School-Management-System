<?php

namespace ZoneBaseline;

use Illuminate\Database\Connection;

/**
 * Local inventory only. No application providers, model scopes or tenant sessions.
 */
final class CityBaseline
{
    private const TABLES = [
        'migrations', 'sm_schools', 'organizations', 'organization_user',
        'sm_academic_years', 'school_daily_metrics', 'school_exam_metrics',
        'school_promotion_metrics', 'sm_online_exams', 'sm_notice_boards', 'sm_items',
    ];

    public static function collect(Connection $db, int $platformId, string $date): array
    {
        $schema = $db->getSchemaBuilder();
        $tables = [];
        foreach (self::TABLES as $table) {
            $tables[$table] = $schema->hasTable($table);
        }

        $report = [
            'tables_present' => $tables,
            'migration_count' => $tables['migrations'] ? $db->table('migrations')->count() : null,
            'platform_school_id' => $platformId,
            'active_schools' => null,
            'unassigned_schools' => null,
            'metric_date' => $date,
            'latest_metric_date' => null,
            'snapshot' => null,
            'review' => [],
        ];

        if (!$tables['sm_schools'] || !$schema->hasColumns('sm_schools', ['id', 'active_status'])) {
            $report['review'][] = 'school_roster_unavailable';
            return $report;
        }

        $schools = $db->table('sm_schools')->where('active_status', 1);
        if ($platformId < 1 || !(clone $schools)->where('id', $platformId)->exists()) {
            $report['review'][] = 'platform_school_missing_or_inactive';
            return $report;
        }

        // Count the full active roster, including schools still awaiting organization mapping.
        $schools->where('id', '<>', $platformId);
        $report['active_schools'] = $schools->count();
        if ($schema->hasColumn('sm_schools', 'organization_id')) {
            $report['unassigned_schools'] = (clone $schools)->whereNull('organization_id')->count();
            if ($report['unassigned_schools'] > 0) {
                $report['review'][] = 'unassigned_schools';
            }
        } else {
            $report['review'][] = 'organization_column_missing';
        }

        if (!$report['active_schools']) {
            $report['review'][] = 'no_active_schools';
            return $report;
        }

        $columns = ['school_id', 'metric_date', 'students_active', 'attendance_present', 'attendance_total'];
        if (!$tables['school_daily_metrics'] || !$schema->hasColumns('school_daily_metrics', $columns)) {
            $report['review'][] = 'daily_metrics_unavailable';
            return $report;
        }

        $metrics = $db->table('school_daily_metrics')->whereIn('school_id', $schools->select('id'));
        $report['latest_metric_date'] = (clone $metrics)->max('metric_date');
        $rows = $metrics->where('metric_date', $date)->get($columns);

        if ($rows->isEmpty()) {
            $report['review'][] = 'no_snapshot_for_date';
            return $report;
        }
        if ($rows->pluck('school_id')->unique()->count() !== $rows->count()) {
            $report['review'][] = 'duplicate_school_snapshots';
            return $report;
        }

        foreach ($rows as $row) {
            foreach (['students_active', 'attendance_present', 'attendance_total'] as $field) {
                if (!ctype_digit((string) $row->$field)) {
                    $report['review'][] = 'invalid_snapshot_counts';
                    return $report;
                }
            }
            if ($row->attendance_present > $row->attendance_total) {
                $report['review'][] = 'invalid_snapshot_counts';
                return $report;
            }
        }

        $present = $rows->sum('attendance_present');
        $total = $rows->sum('attendance_total');
        $report['snapshot'] = [
            'reporting_schools' => $rows->count(),
            'missing_schools' => $report['active_schools'] - $rows->count(),
            'students_active' => $rows->sum('students_active'),
            'attendance_present' => $present,
            'attendance_total' => $total,
            'attendance_percent' => $total ? round(100 * $present / $total, 2) : null,
        ];
        if ($report['snapshot']['missing_schools']) {
            $report['review'][] = 'partial_coverage';
        }
        if (!$total) {
            $report['review'][] = 'no_recorded_attendance';
        }

        return $report;
    }
}
