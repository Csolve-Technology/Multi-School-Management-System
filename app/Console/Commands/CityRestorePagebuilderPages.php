<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Larabuild\Pagebuilder\Models\Page;

class CityRestorePagebuilderPages extends Command
{
    protected $signature = 'city:restore-pagebuilder-pages
        {--file= : Backup JSON path}
        {--latest : Use the newest storage/app/backups/pagebuilder/pages-pre-sync-*.json}
        {--dry-run : Show actions without writing}';

    protected $description = 'Restore Frontend CMS page layouts from a pre-sync backup JSON';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $file = $this->option('file');

        if (!$file && $this->option('latest')) {
            $file = $this->latestBackup();
        }

        if (!$file) {
            $this->error('Provide --file=path or --latest');
            $this->line('Backups live in: storage/app/backups/pagebuilder/');
            return 1;
        }

        if (!is_file($file)) {
            $this->error("Backup not found: {$file}");
            return 1;
        }

        if (!Schema::hasTable('infixedu__pages')) {
            $this->error('Pagebuilder pages table not found.');
            return 1;
        }

        $payload = json_decode(file_get_contents($file), true);
        if (!is_array($payload) || empty($payload['pages']) || !is_array($payload['pages'])) {
            $this->error('Invalid backup JSON.');
            return 1;
        }

        $this->info('Restoring from: ' . $file);
        if (!empty($payload['backed_up_at'])) {
            $this->line('Backup time: ' . $payload['backed_up_at']);
        }

        $restored = 0;
        foreach ($payload['pages'] as $pageData) {
            $schoolId = (int) ($pageData['school_id'] ?? 0);
            $slug = $pageData['slug'] ?? null;
            if (!$schoolId || !$slug) {
                continue;
            }

            $settings = $pageData['settings'] ?? [];
            if (is_string($settings)) {
                $settings = json_decode($settings, true) ?: [];
            }

            $existing = Page::where('school_id', $schoolId)->where('slug', $slug)->first();
            if ($dry) {
                $this->line(($existing ? '[restore]' : '[missing-skip]') . " school={$schoolId} slug={$slug}");
                continue;
            }

            if (!$existing) {
                $this->warn("No live page for school={$schoolId} slug={$slug} — skipped (will not invent rows from backup ids)");
                continue;
            }

            $existing->fill([
                'name' => $pageData['name'] ?? $existing->name,
                'title' => $pageData['title'] ?? $existing->title,
                'description' => $pageData['description'] ?? $existing->description,
                'settings' => $settings,
                'home_page' => (int) ($pageData['home_page'] ?? $existing->home_page),
                'status' => $pageData['status'] ?? $existing->status,
                'updated_at' => now(),
            ]);
            $existing->save();
            Cache::forget('pagebuilder__pageData_' . $existing->id);
            $restored++;
            $this->line("Restored school={$schoolId} slug={$slug} id={$existing->id}");
        }

        if (!$dry) {
            $this->callSilent('cache:clear');
            $this->callSilent('view:clear');
        }

        $this->info(($dry ? 'Dry-run complete.' : 'Restore complete.') . " restored={$restored}");

        return 0;
    }

    protected function latestBackup(): ?string
    {
        $dir = storage_path('app/backups/pagebuilder');
        if (!File::isDirectory($dir)) {
            return null;
        }

        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'pages-pre-sync-') && $f->getExtension() === 'json')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        return $files->isEmpty() ? null : $files->first()->getPathname();
    }
}
