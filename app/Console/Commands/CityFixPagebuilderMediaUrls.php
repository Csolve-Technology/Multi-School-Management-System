<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Larabuild\Pagebuilder\Models\Page;

class CityFixPagebuilderMediaUrls extends Command
{
    protected $signature = 'city:fix-pagebuilder-media-urls
                            {--school= : Limit to one school_id}
                            {--dry-run : Show what would change without saving}';

    protected $description = 'Rewrite pagebuilder media thumbnails to current APP_URL /public/storage paths and sync files into the public mirror.';

    private int $pagesUpdated = 0;
    private int $mediaFixed = 0;
    private int $filesSynced = 0;

    public function handle(): int
    {
        if (!class_exists(Page::class)) {
            $this->error('Pagebuilder Page model not found.');
            return self::FAILURE;
        }

        $query = Page::query();
        if ($this->option('school') !== null && $this->option('school') !== '') {
            $query->where('school_id', (int) $this->option('school'));
        }

        $dry = (bool) $this->option('dry-run');
        $pages = $query->orderBy('id')->get();
        $this->info('Scanning ' . $pages->count() . ' page(s)...');

        foreach ($pages as $page) {
            $settings = $page->settings;
            if (!is_array($settings) || empty($settings)) {
                continue;
            }

            $changed = false;
            $this->walk($settings, $changed);

            if ($changed) {
                $this->pagesUpdated++;
                $this->line(" - page #{$page->id} {$page->name} ({$page->slug})");
                if (!$dry) {
                    $page->settings = $settings;
                    $page->save();
                    Cache::forget('pagebuilder__pageData_' . $page->id);
                }
            }
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Pages updated: {$this->pagesUpdated}");
        $this->info("Media entries fixed: {$this->mediaFixed}");
        $this->info("Files synced to public/storage: {$this->filesSynced}");

        if (!$dry) {
            $this->call('city:ensure-public-storage', ['--copy' => true]);
        }

        return self::SUCCESS;
    }

    private function walk(&$node, bool &$changed): void
    {
        if (!is_array($node)) {
            return;
        }

        // Media object: has path (and usually thumbnail/type)
        if ($this->isMediaItem($node)) {
            $before = $node['thumbnail'] ?? null;
            $path = ltrim(str_replace('\\', '/', (string) ($node['path'] ?? '')), '/');
            if ($path !== '' && function_exists('pbSyncPublicStorageFile') && pbSyncPublicStorageFile($path)) {
                $this->filesSynced++;
            }
            $url = function_exists('pbMediaUrl') ? pbMediaUrl($node) : null;
            if ($url && $url !== $before) {
                $node['thumbnail'] = $url;
                $this->mediaFixed++;
                $changed = true;
            } elseif ($before && function_exists('pbNormalizeMediaUrl')) {
                $normalized = pbNormalizeMediaUrl((string) $before);
                if ($normalized !== $before) {
                    $node['thumbnail'] = $normalized;
                    $this->mediaFixed++;
                    $changed = true;
                }
            }
            return;
        }

        // JSON string media inside arrays
        foreach ($node as $key => &$value) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (is_array($decoded) && $this->isMediaItem($decoded)) {
                    $innerChanged = false;
                    $this->walk($decoded, $innerChanged);
                    if ($innerChanged) {
                        $value = $decoded;
                        $changed = true;
                    }
                }
            } elseif (is_array($value)) {
                $this->walk($value, $changed);
            }
        }
        unset($value);
    }

    private function isMediaItem(array $item): bool
    {
        return !empty($item['path']) && (
            array_key_exists('thumbnail', $item)
            || array_key_exists('type', $item)
            || array_key_exists('mime', $item)
        );
    }
}
