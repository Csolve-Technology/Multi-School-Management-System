<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Larabuild\Pagebuilder\Models\Page;

class CitySyncPagebuilderPages extends Command
{
    protected $signature = 'city:sync-pagebuilder-pages
        {--school= : Target school id (default: public website school + any school that already has matching slugs)}
        {--file= : JSON file path (default: database/data/city_pagebuilder_pages.json)}
        {--force : Required in production; acknowledges overwrite of live pagebuilder content}
        {--dry-run : Show actions without writing}
        {--no-backup : Skip writing a pre-sync backup (not recommended)}';

    protected $description = 'OVERWRITES Frontend CMS page layouts from JSON. Production requires --force. Always backs up first.';

    public function handle(): int
    {
        $file = $this->option('file') ?: base_path('database/data/city_pagebuilder_pages.json');
        $dry = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if (app()->environment('production') && !$force && !$dry) {
            $this->error('Refusing to overwrite production pagebuilder pages without --force.');
            $this->line('This command replaces live Frontend CMS layouts with the JSON export.');
            $this->line('If you really intend to push local layouts: php artisan city:sync-pagebuilder-pages --force');
            $this->line('To restore a previous backup: php artisan city:restore-pagebuilder-pages --latest');
            return 1;
        }

        if (!is_file($file)) {
            $this->error("Missing export file: {$file}");
            $this->line('On local, rebuild it after pagebuilder edits, then commit the JSON.');
            return 1;
        }

        if (!Schema::hasTable(config('pagebuilder.db_prefix', 'infixedu__') . 'pages') && !Schema::hasTable('infixedu__pages')) {
            $this->error('Pagebuilder pages table not found.');
            return 1;
        }

        $payload = json_decode(file_get_contents($file), true);
        if (!is_array($payload) || empty($payload['pages']) || !is_array($payload['pages'])) {
            $this->error('Invalid pagebuilder export JSON.');
            return 1;
        }

        $schoolIds = $this->resolveSchoolIds();
        if (!$schoolIds) {
            $this->error('No target school ids resolved.');
            return 1;
        }

        $slugs = collect($payload['pages'])->pluck('slug')->filter()->values()->all();

        $this->warn('This will OVERWRITE page settings for: ' . implode(', ', $slugs));
        $this->info('Target school(s): ' . implode(', ', $schoolIds));
        if (!empty($payload['exported_at'])) {
            $this->line('Export timestamp: ' . $payload['exported_at']);
        }

        if (!$dry && !$this->option('no-backup')) {
            $backupPath = $this->writePreSyncBackup($schoolIds, $slugs);
            if ($backupPath) {
                $this->info("Pre-sync backup saved: {$backupPath}");
            } else {
                $this->warn('Could not write pre-sync backup (continuing).');
            }
        }

        $updated = 0;
        $created = 0;

        foreach ($payload['pages'] as $pageData) {
            $slug = $pageData['slug'] ?? null;
            if (!$slug) {
                continue;
            }

            foreach ($schoolIds as $schoolId) {
                $existing = Page::where('slug', $slug)->where('school_id', $schoolId)->first();

                $settings = $pageData['settings'] ?? [];
                if (is_string($settings)) {
                    $settings = json_decode($settings, true) ?: [];
                }

                $attrs = [
                    'name' => $pageData['name'] ?? $slug,
                    'title' => $pageData['title'] ?? ($pageData['name'] ?? $slug),
                    'description' => $pageData['description'] ?? null,
                    'settings' => $settings,
                    'home_page' => (int) ($pageData['home_page'] ?? 0),
                    'status' => $pageData['status'] ?? 'published',
                    'updated_at' => now(),
                ];

                if ($dry) {
                    $this->line(($existing ? '[update]' : '[create]') . " school={$schoolId} slug={$slug}");
                    continue;
                }

                if ($existing) {
                    $existing->fill($attrs);
                    $existing->save();
                    Cache::forget('pagebuilder__pageData_' . $existing->id);
                    $updated++;
                    $this->line("Updated school={$schoolId} slug={$slug} id={$existing->id}");
                } else {
                    $page = new Page();
                    $page->slug = $slug;
                    $page->school_id = $schoolId;
                    $page->fill($attrs);
                    $page->created_at = now();
                    $page->save();
                    Cache::forget('pagebuilder__pageData_' . $page->id);
                    $created++;
                    $this->line("Created school={$schoolId} slug={$slug} id={$page->id}");
                }
            }
        }

        if (!$dry) {
            try {
                $ids = Page::whereIn('slug', $slugs)->pluck('id');
                foreach ($ids as $id) {
                    Cache::forget('pagebuilder__pageData_' . $id);
                }
            } catch (\Throwable $e) {
                // ignore
            }
            $this->callSilent('cache:clear');
            $this->callSilent('view:clear');
        }

        $this->info(($dry ? 'Dry-run complete.' : 'Sync complete.') . " updated={$updated} created={$created}");
        if (!$dry) {
            $this->line('Hard-refresh the public site. Restore with: php artisan city:restore-pagebuilder-pages --latest');
        }

        return 0;
    }

    /**
     * Snapshot current live pages before overwrite.
     */
    protected function writePreSyncBackup(array $schoolIds, array $slugs): ?string
    {
        $dir = storage_path('app/backups/pagebuilder');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0775, true);
        }

        $pages = DB::table('infixedu__pages')
            ->whereIn('school_id', $schoolIds)
            ->whereIn('slug', $slugs)
            ->orderBy('school_id')
            ->orderBy('id')
            ->get();

        $out = [
            'backed_up_at' => now()->toIso8601String(),
            'reason' => 'pre-sync backup before city:sync-pagebuilder-pages',
            'school_ids' => $schoolIds,
            'slugs' => $slugs,
            'pages' => [],
        ];

        foreach ($pages as $page) {
            $settings = $page->settings;
            if (is_string($settings)) {
                $decoded = json_decode($settings, true);
                $settings = is_array($decoded) ? $decoded : $settings;
            }
            $out['pages'][] = [
                'id' => (int) $page->id,
                'school_id' => (int) $page->school_id,
                'slug' => $page->slug,
                'name' => $page->name,
                'title' => $page->title,
                'description' => $page->description,
                'settings' => $settings,
                'home_page' => (int) $page->home_page,
                'status' => $page->status,
            ];
        }

        $path = $dir . '/pages-pre-sync-' . now()->format('Ymd-His') . '.json';
        if (file_put_contents($path, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) {
            return null;
        }

        return $path;
    }

    /**
     * @return int[]
     */
    protected function resolveSchoolIds(): array
    {
        if ($this->option('school') !== null) {
            return [(int) $this->option('school')];
        }

        $ids = [];

        if (function_exists('cityPublicWebsiteSchoolId')) {
            $ids[] = (int) cityPublicWebsiteSchoolId();
        }

        $existing = DB::table('infixedu__pages')
            ->whereIn('slug', ['home', 'aboutus-page', 'frontend-header', 'frontend-footer', 'frontend-login', 'contact-us'])
            ->distinct()
            ->pluck('school_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ids = array_values(array_unique(array_filter(array_merge($ids, $existing))));

        return $ids ?: [1];
    }
}
