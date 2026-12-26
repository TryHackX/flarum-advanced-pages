<?php

namespace TryHackX\AdvancedPages\Tests\integration;

use Flarum\Testing\integration\ConsoleTestCase;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\Page;

class ConsoleTest extends ConsoleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('tryhackx-advanced-pages');
    }

    #[Test]
    public function pages_go_to_a_file_and_back(): void
    {
        $this->app();
        $file = tempnam(sys_get_temp_dir(), 'pages');

        foreach ([['docs', null, 'text'], ['docs/start', 'docs', 'bbcode'], ['tool', null, 'php']] as [$slug, $parent, $type]) {
            $page = new Page();
            $page->title = "Page $slug";
            $page->slug = $slug;
            $page->content = 'Żółw';
            $page->content_type = $type;
            $page->is_published = true;
            $page->visible_groups = $type === 'bbcode' ? [3] : null;
            $page->parent_id = $parent ? Page::query()->where('slug', $parent)->value('id') : null;
            $page->save();
        }

        $this->assertStringContainsString('Pages written: 3', $this->runCommand(['command' => 'advancedpages:export', 'file' => $file]));
        Page::query()->where('slug', '!=', 'tool')->delete();
        $this->assertStringContainsString('Nothing was created', $this->runCommand(['command' => 'advancedpages:import', 'source' => $file, '--dry-run' => true]));
        $this->assertStringContainsString('Created: 2', $this->runCommand(['command' => 'advancedpages:import', 'source' => $file, '--force' => true]));
        unlink($file);

        $child = Page::query()->where('slug', 'docs/start')->firstOrFail();
        $this->assertSame(['docs', [3], 'Żółw'], [$child->parent->slug, $child->visible_groups, $child->content]);
        $this->assertStringContainsString('Deleted: 0', $this->runCommand(['command' => 'advancedpages:tidy']));
    }
}
