<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Larabuild\Pagebuilder\Models\Page;

class CitySyncPagebuilderPages extends Command
{
    protected $signature = 'city:sync-pagebuilder-pages
        {--school= : Target school id (default: public website school + any school that already has matching slugs)}
        {--file= : JSON file path (default: database/data/city_pagebuilder_pages.json)}
        {--dry-run : Show actions without writing}';

    protected $description = 'Sync public Frontend CMS page layouts/content from committed JSON (fixes live missing sections after git pull)';

    public function handle(): int
    {
        $file = $this->option('file') ?: base_path('database/data/city_pagebuilder_pages.json');
        $dry = (bool) $this->option('dry-run');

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

        $this->info('Syncing ' . count($payload['pages']) . ' page(s) → school(s): ' . implode(', ', $schoolIds));
        if (!empty($payload['exported_at'])) {
            $this->line('Export timestamp: ' . $payload['exported_at']);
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
            // Clear any leftover forever page caches / app cache that may keep old grids
            try {
                $ids = Page::whereIn('slug', collect($payload['pages'])->pluck('slug')->filter()->all())
                    ->pluck('id');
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
        $this->line('Hard-refresh the public site. If a CDN caches HTML, purge it too.');

        return 0;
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

        // Also sync every school that already has these public pages
        $existing = DB::table('infixedu__pages')
            ->whereIn('slug', ['home', 'aboutus-page', 'frontend-header', 'frontend-footer', 'contact-us'])
            ->distinct()
            ->pluck('school_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ids = array_values(array_unique(array_filter(array_merge($ids, $existing))));

        return $ids ?: [1];
    }
}
