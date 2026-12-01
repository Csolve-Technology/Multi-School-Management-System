<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CityExportPagebuilderPages extends Command
{
    protected $signature = 'city:export-pagebuilder-pages
        {--school=1 : School id to export from}
        {--file= : Output JSON path (default: database/data/city_pagebuilder_pages.json)}';

    protected $description = 'Export Frontend CMS page layouts/content to JSON for live sync via city:sync-pagebuilder-pages';

    public function handle(): int
    {
        $schoolId = (int) $this->option('school');
        $file = $this->option('file') ?: base_path('database/data/city_pagebuilder_pages.json');

        $slugs = [
            'home',
            'aboutus-page',
            'contact-us',
            'frontend-header',
            'frontend-footer',
            'frontend-login',
        ];

        $pages = DB::table('infixedu__pages')
            ->where('school_id', $schoolId)
            ->whereIn('slug', $slugs)
            ->orderBy('id')
            ->get();

        if ($pages->isEmpty()) {
            $this->error("No pages found for school {$schoolId} with slugs: " . implode(', ', $slugs));
            return 1;
        }

        $out = [
            'exported_at' => now()->toIso8601String(),
            'source_school_id' => $schoolId,
            'pages' => [],
        ];

        foreach ($pages as $page) {
            $out['pages'][] = [
                'slug' => $page->slug,
                'name' => $page->name,
                'title' => $page->title,
                'description' => $page->description,
                'settings' => json_decode($page->settings, true),
                'home_page' => (int) $page->home_page,
                'status' => $page->status,
                'source_school_id' => (int) $page->school_id,
            ];
        }

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }

        file_put_contents(
            $file,
            json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $this->info('Exported ' . count($out['pages']) . " page(s) → {$file}");
        $this->warn('Do NOT auto-run sync on every deploy — it overwrites live CMS content.');
        $this->line('On production only when intentional: php artisan city:sync-pagebuilder-pages --force');
        $this->line('Restore if needed: php artisan city:restore-pagebuilder-pages --latest');

        return 0;
    }
}
