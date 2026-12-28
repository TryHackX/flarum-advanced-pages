<?php

namespace TryHackX\AdvancedPages\Tests\integration;

use Flarum\Foundation\Config;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PhpPagesLock;

class RightsTest extends PagesTestCase
{
    /**
     * @return array<string, mixed>
     */
    protected function text(array $more = []): array
    {
        return $more + ['title' => 'A page', 'slug' => 'a-page', 'content' => 'Text', 'contentType' => 'markdown', 'isPublished' => true];
    }

    #[Test]
    public function drafts_hidden_pages_and_pages_for_groups_are_seen_by_the_right_people(): void
    {
        $this->page('open');
        $this->page('draft', ['is_published' => false]);
        $this->page('hidden', ['is_hidden' => true]);
        $this->page('members', ['is_restricted' => true]);
        $this->page('managers', ['visible_groups' => [10]]);

        foreach ([[null, ['open']], [self::MEMBER, ['open', 'members']], [self::MANAGER, ['open', 'draft', 'hidden', 'members', 'managers']], [self::ADMIN, ['open', 'draft', 'hidden', 'members', 'managers']]] as [$who, $sees]) {
            foreach (['open', 'draft', 'hidden', 'members', 'managers'] as $slug) {
                $this->show($slug, $who, in_array($slug, $sees, true) ? 200 : 404);
            }
        }
    }

    #[Test]
    public function an_author_writes_only_allowed_types_and_waits_for_approval(): void
    {
        $this->assertStatus(403, $this->save(null, $this->text(), self::MEMBER));
        $this->assertStatus(403, $this->save(null, $this->text(['contentType' => 'html']), self::AUTHOR));

        $response = $this->save(null, $this->text(), self::AUTHOR);
        $this->assertStatus(201, $response);
        $this->assertFalse($this->json($response)['data']['attributes']['isPublished']);
        $id = (int) $this->json($response)['data']['id'];

        $this->show('a-page', self::MEMBER, 404);
        $this->assertTrue($this->show('a-page', self::AUTHOR)['canEdit']);
        $this->assertStatus(200, $this->save($id, ['isPublished' => true], self::MANAGER));
        $this->show('a-page', self::MEMBER);

        $this->assertStatus(200, $this->save($id, ['content' => 'Changed'], self::AUTHOR));
        $this->show('a-page', self::MEMBER, 404);
        $this->assertStatus(403, $this->save($this->page('foreign')->id, ['content' => 'x'], self::AUTHOR));
    }

    #[Test]
    public function an_author_does_not_change_the_menu_or_other_pages(): void
    {
        foreach ([['isPinned' => true], ['breadcrumbsCss' => 'body{}'], ['position' => 5], ['pinnedLabel' => 'x']] as $more) {
            $this->assertStatus(403, $this->save(null, $this->text($more), self::AUTHOR));
        }
    }

    #[Test]
    public function without_approval_the_page_of_an_author_is_public_at_once(): void
    {
        $this->setting('tryhackx-advanced-pages.authors_need_approval', '0');

        $this->assertStatus(201, $this->save(null, $this->text(), self::AUTHOR));
        $this->show('a-page');
    }

    #[Test]
    public function an_administrator_chooses_in_the_panel_who_writes_html_and_php_pages(): void
    {
        $give = fn (string $type, array $groups, int $asUser = self::ADMIN) => $this->send($this->request('POST', '/api/permission', ['authenticatedAs' => $asUser, 'json' => ['permission' => "advancedPages.create.$type", 'groupIds' => $groups]]));

        foreach (['html', 'php'] as $type) {
            $page = $this->text(['slug' => "new-$type", 'contentType' => $type, 'content' => '<b>Hello</b>']);

            $this->assertStatus(403, $this->save(null, $page, self::AUTHOR));
            $this->assertStatus(403, $give($type, ['11'], self::MANAGER));
            $this->assertStatus(204, $give($type, ['11']));
            $this->assertStatus(201, $this->save(null, $page, self::AUTHOR));
            $this->assertStatus(204, $give($type, []));
            $this->assertStatus(403, $this->save(null, ['slug' => "second-$type"] + $page, self::AUTHOR));
        }
    }

    #[Test]
    public function the_lock_in_config_php_stops_new_and_changed_php_pages(): void
    {
        $page = $this->page('program', ['content_type' => 'php', 'content' => '<?= 6 * 7 ?>']);
        $this->app()->getContainer()->instance(PhpPagesLock::class, $this->lock('locked'));

        $this->assertStringContainsString('42', $this->show('program')['contentHtml'], 'a page made earlier still works');
        $this->assertStatus(422, $this->save(null, $this->text(['contentType' => 'php', 'content' => '<?php'])));
        $this->assertStatus(422, $this->save($page->id, ['content' => '<?php phpinfo();']));
        $this->assertStatus(422, $this->save($page->id, ['contentType' => 'html']));
        $this->assertStatus(200, $this->save($page->id, ['title' => 'New title']));
    }

    #[Test]
    public function php_pages_can_be_turned_off_and_a_typing_mistake_closes_the_lock(): void
    {
        $this->page('program', ['content_type' => 'php', 'content' => '<?= 6 * 7 ?>']);
        $this->app()->getContainer()->instance(PhpPagesLock::class, $this->lock('off'));

        $this->assertStringNotContainsString('42', $this->show('program')['contentHtml']);
        $this->assertSame(['locked', 'on'], [$this->lock('lokced')->mode(), (new PhpPagesLock(new Config(['url' => 'http://localhost'])))->mode()]);
    }

    protected function lock(string $mode): PhpPagesLock
    {
        return new PhpPagesLock(new Config(['url' => 'http://localhost', 'advancedPages' => ['php' => $mode]]));
    }

    #[Test]
    public function an_older_copy_does_not_overwrite_a_newer_page(): void
    {
        $page = $this->page('shared', ['updated_at' => '2026-01-01 10:00:00']);
        Page::query()->whereKey($page->id)->toBase()->update(['updated_at' => '2026-01-01 10:00:00']);

        $this->assertStatus(409, $this->save($page->id, ['content' => 'Mine', 'baseUpdatedAt' => '2026-01-01T09:59:59+00:00']));
        $this->assertStatus(200, $this->save($page->id, ['content' => 'Mine', 'baseUpdatedAt' => '2026-01-01T10:00:00+00:00']));
    }

    #[Test]
    public function visibility_can_be_given_to_every_page_below(): void
    {
        $top = $this->page('top');
        $middle = $this->page('middle', ['parent_id' => $top->id]);
        $low = $this->page('low', ['parent_id' => $middle->id]);
        $this->page('aside');

        $this->assertStatus(200, $this->save($top->id, ['isHidden' => true]));
        $this->show('low');
        $this->assertStatus(200, $this->save($top->id, ['isHidden' => true, 'visibleGroups' => [10], 'applyToDescendants' => true]));
        $this->assertSame([[true, [10]], [true, [10]]], array_map(fn (Page $page): array => [$page->refresh()->is_hidden, $page->visible_groups], [$middle, $low]));
        $this->show('aside');
    }

    #[Test]
    public function the_order_is_saved_as_a_whole(): void
    {
        $a = $this->page('a');
        $b = $this->page('b');
        $order = fn (array $items, int $asUser = self::MANAGER) => $this->send($this->request('POST', '/api/advanced-pages-order', ['authenticatedAs' => $asUser, 'json' => ['items' => $items]]));

        $this->assertStatus(403, $order([['id' => $a->id, 'parentId' => null, 'position' => 1]], self::AUTHOR));
        $this->assertStatus(422, $order([['id' => $a->id, 'parentId' => $b->id, 'position' => 1], ['id' => $b->id, 'parentId' => $a->id, 'position' => 1]]));
        $this->assertStatus(422, $order([['id' => $a->id, 'parentId' => null, 'position' => 9], ['id' => 999, 'parentId' => null, 'position' => 1]]));
        $this->assertNotSame(9, $a->refresh()->position);

        $before = $b->updated_at;
        $this->assertStatus(200, $order([['id' => $b->id, 'parentId' => $a->id, 'position' => 3]]));
        $b->refresh();
        $this->assertSame([$a->id, 3], [$b->parent_id, $b->position]);
        $this->assertEquals($before, $b->updated_at);
    }

    #[Test]
    public function a_new_page_stands_last_and_a_loop_of_parents_is_refused(): void
    {
        $first = $this->page('first', ['position' => 7]);
        $response = $this->save(null, $this->text());
        $this->assertStatus(201, $response);
        $id = (int) $this->json($response)['data']['id'];
        $this->assertSame(8, Page::query()->findOrFail($id)->position);

        $this->assertStatus(200, $this->save($id, ['parentId' => $first->id]));
        $this->assertStatus(422, $this->save($first->id, ['parentId' => $id]));
        $this->assertStatus(422, $this->save($first->id, ['parentId' => $first->id]));
        $this->assertStatus(422, $this->save($first->id, ['parentId' => 999]));
    }

    #[Test]
    public function a_loop_is_refused_in_a_deep_tree_and_other_moves_are_not(): void
    {
        $pages = [$this->page('level-1')];

        for ($level = 2; $level <= 8; $level++) {
            $pages[] = $this->page("level-$level", ['parent_id' => end($pages)->id]);
        }

        $aside = $this->page('aside', ['parent_id' => $pages[0]->id]);

        $this->assertStatus(422, $this->save($pages[0]->id, ['parentId' => $pages[7]->id]));
        $this->assertStatus(422, $this->save($pages[2]->id, ['parentId' => $pages[5]->id]));
        $this->assertStatus(200, $this->save($pages[2]->id, ['parentId' => $aside->id]));
        $this->assertStatus(200, $this->save($pages[7]->id, ['parentId' => $pages[0]->id]));
    }

    #[Test]
    public function the_editor_gets_what_it_needs_and_readers_get_nothing(): void
    {
        $forum = fn (?int $asUser): mixed => $this->json($this->send($this->request('GET', '/api', $asUser ? ['authenticatedAs' => $asUser] : [])))['data']['attributes']['advancedPagesEditor'];

        $this->assertNull($forum(null));
        $this->assertNull($forum(self::MEMBER));
        $this->assertSame(['markdown'], $forum(self::AUTHOR)['types']);
        $this->assertSame(['bbcode', 'table', 'spoiler', 'center'], $forum(self::AUTHOR)['tools']);

        $answer = fn (?int $asUser) => $this->send($this->request('GET', '/api/advanced-pages-texts', $asUser ? ['authenticatedAs' => $asUser] : []));

        foreach ([[null, 403], [self::MEMBER, 403], [self::AUTHOR, 200], [self::MANAGER, 200], [self::ADMIN, 200]] as [$who, $status]) {
            $this->assertStatus($status, $answer($who));
        }

        $texts = $this->json($answer(self::AUTHOR));
        $this->assertSame('Bold', $texts['tryhackx-advanced-pages.admin.toolbar.bold']);
        $this->assertSame([], preg_grep('/^tryhackx-advanced-pages\.admin\.(edit_page|toolbar)\./', array_keys($texts), PREG_GREP_INVERT));
    }

    #[Test]
    public function an_empty_page_is_allowed_and_a_wrong_field_is_named_as_in_the_editor(): void
    {
        $this->assertStatus(201, $this->save(null, $this->text(['content' => ''])));

        $response = $this->save(null, $this->text(['slug' => 'not an address']));
        $this->assertStatus(422, $response);
        $this->assertSame(['/data/attributes/slug'], array_column(array_column($this->json($response)['errors'], 'source'), 'pointer'));
        $this->assertStringContainsString('URL Slug', $this->json($response)['errors'][0]['detail']);
    }
}
