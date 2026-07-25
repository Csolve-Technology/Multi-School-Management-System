<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the per-school configuration a fresh tenant needs in order to boot.
 * Shared by city:onboard-school (new tenants) and city:sync-defaults (repairing
 * tenants that were created before a table was added to the clone list).
 */
class CityTenantProvisioner
{
    /** @var callable|null */
    private $logger;

    public function onLog(callable $logger): self
    {
        $this->logger = $logger;
        return $this;
    }

    private function log(string $message): void
    {
        if ($this->logger) {
            call_user_func($this->logger, $message);
        }
    }

    /**
     * @return int Number of rows inserted across all tables.
     */
    public function cloneDefaults(int $template, int $schoolId, ?int $academicId = null): int
    {
        if ($template === $schoolId) {
            return 0;
        }

        $inserted = 0;
        foreach ((array) config('city.onboarding_clone_tables', []) as $table) {
            $inserted += $this->cloneTable($table, $template, $schoolId, $academicId);
        }

        $inserted += $this->cloneTheme($template, $schoolId);

        return $inserted;
    }

    private function cloneTable(string $table, int $template, int $schoolId, ?int $academicId): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'school_id')) {
            return 0;
        }

        // Idempotent: never duplicate rows for a tenant that already has them.
        if (DB::table($table)->where('school_id', $schoolId)->exists()) {
            return 0;
        }

        $rows = DB::table($table)->where('school_id', $template)->get();
        if ($rows->isEmpty()) {
            return 0;
        }

        $hasAcademic = Schema::hasColumn($table, 'academic_id');
        $payload = [];
        foreach ($rows as $row) {
            $data = (array) $row;
            unset($data['id']);
            $data['school_id'] = $schoolId;
            if ($hasAcademic && $academicId) {
                $data['academic_id'] = $academicId;
            }
            $payload[] = $data;
        }

        foreach (array_chunk($payload, 200) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        $this->log('cloned ' . count($payload) . ' row(s) into ' . $table);

        return count($payload);
    }

    /**
     * Themes are school scoped and carry their colour values in a pivot table,
     * so they need the new theme id wired through rather than a flat row copy.
     */
    public function cloneTheme(int $template, int $schoolId): int
    {
        if (!Schema::hasTable('themes') || !Schema::hasTable('color_theme')) {
            return 0;
        }

        if (DB::table('themes')->where('school_id', $schoolId)->exists()) {
            return 0;
        }

        $source = DB::table('themes')
            ->where('school_id', $template)
            ->orderByDesc('is_default')
            ->first();

        if (!$source) {
            $source = DB::table('themes')->orderByDesc('is_default')->first();
        }

        if (!$source) {
            return 0;
        }

        $data = (array) $source;
        $sourceId = $data['id'];
        unset($data['id']);
        $data['school_id'] = $schoolId;
        $data['is_default'] = 1;

        $themeId = DB::table('themes')->insertGetId($data);

        $pivots = DB::table('color_theme')->where('theme_id', $sourceId)->get();
        $payload = [];
        foreach ($pivots as $pivot) {
            $row = (array) $pivot;
            unset($row['id']);
            $row['theme_id'] = $themeId;
            $payload[] = $row;
        }

        if ($payload) {
            DB::table('color_theme')->insert($payload);
        }

        Cache::forget('active_theme_school_' . $schoolId);

        $this->log('cloned theme #' . $sourceId . ' as #' . $themeId . ' with ' . count($payload) . ' colour(s)');

        return 1 + count($payload);
    }
}
