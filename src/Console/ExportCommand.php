<?php

namespace TryHackX\AdvancedPages\Console;

use Illuminate\Console\Command;
use TryHackX\AdvancedPages\Page;

class ExportCommand extends Command
{
    public const COLUMNS = [
        'id', 'parent_id', 'title', 'slug', 'icon', 'content', 'content_type', 'newline_mode', 'is_published', 'is_hidden', 'is_restricted', 'allow_scripts',
        'visible_groups', 'meta_description', 'position', 'breadcrumbs_css', 'is_pinned', 'pinned_icon', 'pinned_label', 'redirect_immediate', 'show_navigation',
        'og_image', 'no_index',
    ];

    protected $signature = 'advancedpages:export {file : Where to write the JSON file}';

    protected $description = 'Write every page to one file';

    public function handle(): int
    {
        $pages = Page::query()->orderBy('id')->get(self::COLUMNS)->map(fn (Page $page): array => $page->only(self::COLUMNS))->all();
        $written = file_put_contents((string) $this->argument('file'), json_encode(['advancedPages' => 1, 'pages' => $pages], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        if ($written === false) {
            $this->error('The file could not be written.');

            return self::FAILURE;
        }

        $this->info('Pages written: '.count($pages).'.');

        return self::SUCCESS;
    }
}
