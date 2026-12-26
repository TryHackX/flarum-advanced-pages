<?php

namespace TryHackX\AdvancedPages\Console;

use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Arr;
use TryHackX\AdvancedPages\Api\Resource\PageResource;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PhpPagesLock;

class ImportCommand extends Command
{
    protected $signature = 'advancedpages:import
        {source : "fof-pages", or a file written by advancedpages:export}
        {--dry-run : Only show what would be created}
        {--force : Do not ask}';

    protected $description = 'Create pages from FoF Pages or from an exported file';

    public function handle(ConnectionInterface $db, PhpPagesLock $lock): int
    {
        $source = (string) $this->argument('source');
        $pages = $source === 'fof-pages' ? $this->fromFof($db) : $this->fromFile($source);

        if ($pages === null) {
            return self::FAILURE;
        }

        [$ready, $skipped] = $this->sort($pages, $lock);

        $this->table(['Title', 'Address', 'Type', 'Published'], array_map(fn (array $page): array => [$page['title'], '/p/'.$page['slug'], $page['content_type'], $page['is_published'] ? 'yes' : 'no'], $ready));

        foreach ($skipped as [$page, $reason]) {
            $this->warn("Skipped \"{$page['title']}\" ({$page['slug']}): $reason");
        }

        if (! $ready || $this->option('dry-run')) {
            $this->line('Nothing was created.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Create '.count($ready).' pages?')) {
            return self::SUCCESS;
        }

        $db->transaction(fn () => $this->create($ready));
        $this->info('Created: '.count($ready).'.');

        return self::SUCCESS;
    }

    /**
     * @param array<int, array<string, mixed>> $pages
     */
    protected function create(array $pages): void
    {
        $newIds = [];

        foreach ($pages as $data) {
            $page = new Page();

            foreach (Arr::except($data, ['id', 'parent_id']) as $column => $value) {
                $page->$column = $value;
            }

            $page->save();
            $newIds[$data['id'] ?? ''] = $page->id;
        }

        foreach ($pages as $data) {
            if (isset($data['parent_id'], $newIds[$data['parent_id']])) {
                Page::query()->whereKey($newIds[$data['id']])->update(['parent_id' => $newIds[$data['parent_id']]]);
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $pages
     * @return array{array<int, array<string, mixed>>, array<int, array{array<string, mixed>, string}>}
     */
    protected function sort(array $pages, PhpPagesLock $lock): array
    {
        $ready = $skipped = [];
        $taken = Page::query()->pluck('slug')->flip()->all();

        foreach ($pages as $page) {
            $page = Arr::only($page, ExportCommand::COLUMNS) + ['title' => '', 'slug' => '', 'content' => '', 'content_type' => 'text', 'is_published' => false];
            $reason = match (true) {
                isset($taken[$page['slug']]) => 'this address is taken',
                ! preg_match(PageResource::SLUG_REGEX, (string) $page['slug']) => 'this address is not allowed',
                ! in_array($page['content_type'], PageResource::CONTENT_TYPES, true) => 'unknown type',
                $page['content_type'] === 'php' && ! $lock->canEdit() => 'PHP pages are locked in config.php',
                default => null,
            };

            if ($reason) {
                $skipped[] = [$page, $reason];

                continue;
            }

            if ($page['content_type'] === 'php') {
                $page['is_published'] = false;
            }

            $taken[$page['slug']] = true;
            $ready[] = $page;
        }

        return [$ready, $skipped];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function fromFile(string $file): ?array
    {
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data['pages'] ?? null)) {
            $this->error('This is not a file written by advancedpages:export.');

            return null;
        }

        return $data['pages'];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function fromFof(ConnectionInterface $db): ?array
    {
        if (! $db->getSchemaBuilder()->hasTable('pages')) {
            $this->error('FoF Pages has no table in this database.');

            return null;
        }

        return $db->table('pages')->orderBy('id')->get()->map(fn (object $row): array => [
            'id' => (int) $row->id,
            'title' => $row->title,
            'slug' => strtolower((string) $row->slug),
            'content' => $row->content,
            'content_type' => match (true) {
                (bool) ($row->is_html ?? false) => 'html',
                str_starts_with((string) $row->content, '<') => 'bbcode',
                default => 'markdown',
            },
            'is_published' => ! ($row->is_hidden ?? false),
            'is_restricted' => (bool) ($row->is_restricted ?? false),
        ])->all();
    }
}
