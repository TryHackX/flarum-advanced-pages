<?php

namespace TryHackX\AdvancedPages\Tests\integration;

use Flarum\Group\Group;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\Page;

class ReadingTest extends PagesTestCase
{
    protected const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/143.0 Safari/537.36';

    #[Test]
    public function spoilers_are_closed_for_people_without_the_permission(): void
    {
        $this->app();
        $this->database()->table('group_permission')->where('permission', 'advancedPages.viewSpoilers')->delete();
        $this->database()->table('group_permission')->insert(['group_id' => Group::MEMBER_ID, 'permission' => 'advancedPages.viewSpoilers']);
        $this->page('md', ['content' => "Open\n\n[spoiler=Title]secret1[/spoiler]\n\n>! secret2\n\nWord >!secret3!< end"]);
        $this->page('bb', ['content_type' => 'bbcode', 'content' => "[spoiler=Title]secret1 [spoiler]secret2[/spoiler][/spoiler] ||secret3||"]);

        foreach (['md', 'bb'] as $slug) {
            $guest = $this->show($slug)['contentHtml'];
            $this->assertStringNotContainsString('secret', $guest);
            $this->assertStringContainsString('Title', $guest);
            $this->assertStringContainsString('AdvancedPages-spoilerLocked', $guest);
            $this->assertStringContainsString('secret1', $this->show($slug, self::MEMBER)['contentHtml']);
        }
    }

    #[Test]
    public function keeping_blank_lines_breaks_nothing(): void
    {
        $this->page('lines', ['content_type' => 'bbcode', 'newline_mode' => 'preserve', 'content' => "https://example.com/b\nhttps://example.com/c\n\n\n\nNext\n\n[table][tr][td]one\ntwo[/td][/tr][/table]"]);
        $html = $this->show('lines')['contentHtml'];

        $this->assertStringContainsString('href="https://example.com/b"', $html);
        $this->assertStringContainsString('href="https://example.com/c"', $html);
        $this->assertStringNotContainsString('onetwo', $html);
        $this->assertStringContainsString('<br>', $html);
    }

    #[Test]
    public function a_php_page_keeps_silence_errors_and_open_buffers_in_order(): void
    {
        $this->page('buffers', ['content_type' => 'php', 'content' => 'start <?php ob_start(); echo "middle "; @file_get_contents("/nowhere"); ?>end']);
        $this->page('broken', ['content_type' => 'php', 'content' => 'before <?php ob_start(); throw new Exception("secret path"); ?>']);

        $this->assertStringContainsString('start middle end', $this->show('buffers')['contentHtml']);
        $broken = $this->show('broken')['contentHtml'];
        $this->assertStringContainsString('AdvancedPages-renderError', $broken);
        $this->assertStringNotContainsString('secret path', $broken);
        $this->assertStringNotContainsString('before', $broken);
    }

    #[Test]
    public function parents_children_and_neighbours_show_only_visible_pages(): void
    {
        $top = $this->page('top', ['title' => 'Secret plans', 'is_hidden' => true]);
        $one = $this->page('one', ['parent_id' => $top->id, 'position' => 1, 'show_navigation' => true]);
        $this->page('two', ['parent_id' => $top->id, 'position' => 2, 'is_published' => false]);
        $this->page('three', ['parent_id' => $top->id, 'position' => 3]);
        $this->page('child', ['parent_id' => $one->id]);

        $guest = $this->show('one');
        $this->assertSame([], $guest['ancestors']);
        $this->assertSame([['child'], null, 'three'], [array_column($guest['navigation']['children'], 'slug'), $guest['navigation']['previous'], $guest['navigation']['next']['slug']]);
        $this->assertSame('two', $this->show('one', self::ADMIN)['navigation']['next']['slug']);
        $this->assertSame('Secret plans', $this->show('one', self::ADMIN)['ancestors'][0]['title']);
        $this->assertNull($this->show('three')['navigation']);
    }

    #[Test]
    public function an_old_address_leads_to_the_new_one_for_those_who_can_see_it(): void
    {
        $page = $this->page('old-place');
        $this->assertStatus(200, $this->save($page->id, ['slug' => 'new-place']));

        $response = $this->send($this->request('GET', '/p/old-place')->withUri(new \Laminas\Diactoros\Uri('http://localhost/p/old-place?x=1')));
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('http://localhost/p/new-place?x=1', $response->getHeaderLine('Location'));
        $this->assertStringContainsString('max-age=3600', $response->getHeaderLine('Cache-Control'));
        $this->assertSame('new-place', $this->show('old-place')['slug']);
        $this->assertSame(['old-place'], $this->show('new-place', self::ADMIN)['oldSlugs']);
        $this->assertArrayNotHasKey('oldSlugs', $this->show('new-place'));

        $this->assertStatus(422, $this->save(null, ['title' => 'Other', 'slug' => 'old-place', 'content' => 'x', 'contentType' => 'text']));
        $this->assertStatus(200, $this->save($page->id, ['isHidden' => true]));
        $this->assertSame(404, $this->send($this->request('GET', '/p/old-place'))->getStatusCode());

        $this->assertStatus(200, $this->save($page->id, ['isHidden' => false, 'slug' => 'old-place']));
        $this->assertSame(200, $this->send($this->request('GET', '/p/old-place'))->getStatusCode());
        $this->assertStatus(200, $this->save($page->id, ['oldSlugs' => []]));
        $this->show('new-place', null, 404);
    }

    #[Test]
    public function earlier_versions_are_kept_for_those_who_can_edit(): void
    {
        $page = $this->page('story', ['content' => 'Version 0']);

        for ($i = 1; $i <= 22; $i++) {
            $this->assertStatus(200, $this->save($page->id, ['content' => "Version $i"]));
        }

        $this->assertStatus(200, $this->save($page->id, ['title' => 'Only the title']));
        $list = fn (int $asUser, string $more = '') => $this->send($this->request('GET', "/api/advanced-pages/$page->id/revisions$more", ['authenticatedAs' => $asUser]));
        $rows = $this->json($list(self::ADMIN))['data'];
        $this->assertCount(20, $rows);
        $this->assertSame('Version 21', $this->json($list(self::ADMIN, '/'.$rows[0]['id']))['content']);
        $this->assertStatus(403, $list(self::MEMBER));
        $this->assertStatus(404, $list(self::ADMIN, '/999999'));
    }

    #[Test]
    public function the_search_never_tells_what_is_hidden(): void
    {
        $this->setting('tryhackx-advanced-pages.search', '1');
        $this->app();
        $this->database()->table('group_permission')->where('permission', 'advancedPages.viewSpoilers')->delete();
        $this->page('guide', ['title' => 'Guide', 'content' => str_repeat('word ', 60).'**orange** lamp [spoiler]purple[/spoiler]']);
        $this->page('draft', ['title' => 'Orange draft', 'is_published' => false]);
        $this->page('code', ['title' => 'Program', 'content_type' => 'php', 'content' => '<?php $orange = 1;']);
        $found = fn (string $q): array => $this->json($this->send($this->request('GET', '/api/advanced-pages-search')->withQueryParams(['q' => $q])))['data'];

        $this->assertSame(['guide'], array_column($found('orange'), 'slug'));
        $this->assertStringContainsString('orange lamp', $found('orange')[0]['excerpt']);
        $this->assertSame([], $found('purple'));
        $this->assertSame([], $found('%'));
        $this->assertSame(['code'], array_column($found('Progr'), 'slug'));
    }

    #[Test]
    public function the_page_describes_itself_to_search_engines(): void
    {
        $this->page('about', ['title' => 'About "us"', 'content' => 'Hello **there**', 'meta_description' => 'Short', 'og_image' => '/assets/a.png']);
        $this->page('raw', ['content_type' => 'html', 'content' => 'Raw </noscript><script>alert(1)</script> text', 'no_index' => true]);
        $about = (string) $this->send($this->request('GET', '/p/about'))->getBody();
        $raw = (string) $this->send($this->request('GET', '/p/raw'))->getBody();

        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/p/about">', $about);
        $this->assertStringContainsString('<meta property="og:title" content="About &quot;us&quot;">', $about);
        $this->assertStringContainsString('<meta property="og:image" content="http://localhost/assets/a.png">', $about);
        $this->assertMatchesRegularExpression('#<noscript id="flarum-content">.*<strong>there</strong>.*</noscript>#s', $about);
        $this->assertMatchesRegularExpression('#<noscript id="flarum-content">[^<]*(<[^/s][^>]*>[^<]*)*Raw text#s', $raw);
        $this->assertStringContainsString('noindex', $raw);
    }

    /**
     * @return array{array<int, string>, string} the queries that read pages, and the answer
     */
    protected function asked(string $address, ?int $asUser = null): array
    {
        $this->app();
        $asked = [];
        $this->database()->listen(function ($query) use (&$asked): void {
            if (preg_match('/from .?\w*advanced_pages\b/', $query->sql)) {
                $asked[] = $query->sql;
            }
        });
        $response = $this->send($this->request('GET', $address, $asUser ? ['authenticatedAs' => $asUser] : []));
        $this->assertStatus(200, $response);

        return [$asked, (string) $response->getBody()];
    }

    #[Test]
    public function pinned_pages_cost_one_query_until_their_order_matters(): void
    {
        $nav = function (?int $asUser = null): array {
            [$asked, $body] = $this->asked('/api', $asUser);

            return [array_column(json_decode($body, true)['data']['attributes']['advancedPagesPinned'], 'slug'), count($asked)];
        };

        $this->page('ordinary');
        $this->assertSame([[], 1], $nav());
        $this->page('staff', ['is_pinned' => true, 'visible_groups' => [10]]);
        $this->assertSame([[], 1], $nav(), 'a page for one group costs the others nothing more');
        $this->assertSame([['staff'], 1], $nav(self::MANAGER));

        $top = $this->page('top', ['is_pinned' => true, 'position' => 5]);
        $this->assertSame([['top'], 1], $nav());

        $this->page('inner', ['is_pinned' => true, 'parent_id' => $top->id, 'position' => 1]);
        $this->page('first', ['is_pinned' => true, 'position' => 2]);
        $this->assertSame([['first', 'top', 'inner'], 1], $nav(), 'the page above is pinned too');

        $secret = $this->page('secret', ['is_hidden' => true]);
        $this->page('orphan', ['is_pinned' => true, 'parent_id' => $secret->id]);
        $this->assertSame([['first', 'top', 'inner', 'orphan'], 2], $nav());
    }

    #[Test]
    public function the_order_of_pinned_pages_reads_only_the_pages_above_them(): void
    {
        $nav = function (): array {
            [$asked, $body] = $this->asked('/api');

            foreach ($asked as $sql) {
                $this->assertMatchesRegularExpression('/(.is_pinned. = |.id. in \()/', $sql, 'nothing reads every page');
            }

            return [array_column(json_decode($body, true)['data']['attributes']['advancedPagesPinned'], 'slug'), count($asked)];
        };

        $this->page('other');
        $last = $this->page('last', ['position' => 9]);
        $branch = $this->page('branch', ['parent_id' => $last->id]);
        $this->page('leaf', ['is_pinned' => true, 'parent_id' => $branch->id]);
        $this->page('late', ['is_pinned' => true, 'position' => 10]);
        $this->page('early', ['is_pinned' => true, 'position' => 8]);
        $this->assertSame([['early', 'leaf', 'late'], 2], $nav());

        $deep = $branch;

        foreach (range(1, 5) as $level) {
            $deep = $this->page("deep-$level", ['parent_id' => $deep->id]);
        }

        $bud = $this->page('bud', ['is_pinned' => true, 'parent_id' => $deep->id]);
        $this->assertSame([['early', 'bud', 'leaf', 'late'], 2], $nav(), 'a deeper tree costs the same');

        $this->database()->table('advanced_pages')->where('id', $branch->id)->update(['is_hidden' => true]);
        $this->assertSame([['early', 'late', 'bud', 'leaf'], 2], $nav(), 'under a hidden page the place in the tree is not known');

        $this->database()->table('advanced_pages')->where('id', $branch->id)->update(['is_hidden' => false]);
        $this->database()->table('advanced_pages')->where('id', $bud->id)->delete();
        $this->database()->table('advanced_pages')->where('id', $last->id)->update(['parent_id' => $branch->id]);
        $this->assertSame([['early', 'late', 'leaf'], 2], $nav(), 'a loop in old data does not hang');
    }

    #[Test]
    public function pinned_pages_keep_their_order_in_a_tree_deeper_than_one_query_reads(): void
    {
        $this->page('last', ['is_pinned' => true, 'position' => 9]);
        $deep = $this->page('level-1', ['position' => 5]);

        foreach (range(2, 2 * Page::LEVELS_PER_QUERY + 3) as $level) {
            $deep = $this->page("level-$level", ['parent_id' => $deep->id]);
        }

        $this->database()->table('advanced_pages')->where('id', $deep->id)->update(['is_pinned' => true]);
        $this->page('early', ['is_pinned' => true, 'position' => 1]);
        [$asked, $body] = $this->asked('/api');

        $this->assertSame(['early', $deep->slug, 'last'], array_column(json_decode($body, true)['data']['attributes']['advancedPagesPinned'], 'slug'));
        $this->assertLessThan(6, count($asked));
    }

    #[Test]
    public function the_way_up_reads_only_the_pages_above(): void
    {
        $a = $this->page('a', ['breadcrumbs_css' => 'nav{color:red}']);
        $b = $this->page('b', ['parent_id' => $a->id]);
        $c = $this->page('c', ['parent_id' => $b->id]);
        $this->page('d', ['parent_id' => $c->id]);
        [$asked, $body] = $this->asked('/api/advanced-pages-by-slug/d');
        $page = json_decode($body, true)['data']['attributes'];

        $this->assertSame(['a', 'b', 'c'], array_column($page['ancestors'], 'slug'));
        $this->assertSame('nav{color:red}', $page['treeBreadcrumbsCss']);

        foreach ($asked as $sql) {
            $this->assertStringContainsString(' where ', $sql, 'nothing reads every page');
        }

        $this->assertCount(count($this->asked('/api/advanced-pages-by-slug/b')[0]), $asked, 'three pages above cost as much as one');

        $this->database()->table('advanced_pages')->where('id', $a->id)->update(['parent_id' => $c->id]);
        $this->assertSame(['a', 'b', 'c'], array_column($this->show('d')['ancestors'], 'slug'), 'a loop in old data does not hang');
        $this->assertSame(['b', 'c'], array_column($this->show('a')['ancestors'], 'slug'));
    }

    #[Test]
    public function every_page_above_is_known_in_a_tree_deeper_than_one_query_reads(): void
    {
        $slugs = array_map(fn (int $level): string => "level-$level", range(1, 2 * Page::LEVELS_PER_QUERY + 3));
        $parent = null;

        foreach ($slugs as $slug) {
            $parent = $this->page($slug, ['parent_id' => $parent?->id, 'breadcrumbs_css' => $parent ? null : 'nav{color:red}']);
        }

        foreach ([1, 2, Page::LEVELS_PER_QUERY, Page::LEVELS_PER_QUERY + 1, Page::LEVELS_PER_QUERY + 2, count($slugs)] as $level) {
            $page = $this->show("level-$level");
            $this->assertSame(array_slice($slugs, 0, $level - 1), array_column($page['ancestors'], 'slug'));
            $this->assertSame('nav{color:red}', $page['treeBreadcrumbsCss']);
        }
    }

    #[Test]
    public function search_engines_get_the_words_without_a_second_reading(): void
    {
        $GLOBALS['advanced_pages_runs'] = 0;
        $this->page('plain');
        $this->page('raw', ['content_type' => 'html', 'content' => '<b>Raw</b> text']);
        $this->page('program', ['content_type' => 'php', 'content' => '<b>Run <?php echo ++$GLOBALS["advanced_pages_runs"]; ?></b><script>var hush = 1;</script>']);
        $this->page('leave', ['content_type' => 'redirect', 'content' => '/p/plain', 'redirect_immediate' => false]);
        $words = fn (string $body): string => preg_match('#<noscript id="flarum-content">(.*?)</noscript>#s', $body, $found) ? trim(preg_replace('/\s+/', ' ', strip_tags($found[1]))) : '';

        [$plain] = $this->asked('/p/plain');
        [$raw, $body] = $this->asked('/p/raw');
        $this->assertStringContainsString('Raw text', $words($body));
        $this->assertCount(count($plain), $raw);

        [$program, $body] = $this->asked('/p/program');
        $this->assertStringContainsString('Run 1', $words($body));
        $this->assertStringNotContainsString('hush', $words($body));
        $this->assertSame(1, $GLOBALS['advanced_pages_runs']);
        $this->assertCount(count($plain), $program);

        $this->assertStringNotContainsString('/p/plain', $words($this->asked('/p/leave')[1]));
    }

    #[Test]
    public function people_are_counted_once_and_robots_never(): void
    {
        $page = $this->page('counted');
        $visit = fn (string $agent, ?int $asUser = null) => $this->send($this->request('GET', '/api/advanced-pages-by-slug/counted', $asUser ? ['authenticatedAs' => $asUser] : [])->withHeader('User-Agent', $agent));

        $visit('Googlebot/2.1 (+http://www.google.com/bot.html)');
        $visit(self::BROWSER, self::ADMIN);
        $visit('');
        $this->assertSame(0, $page->refresh()->view_count);

        $visit(self::BROWSER);
        $this->assertSame(1, $page->refresh()->view_count);
        $list = $this->json($this->send($this->request('GET', '/api/advanced-pages', ['authenticatedAs' => self::ADMIN])));
        $this->assertSame(1, $list['data'][0]['attributes']['recentViews']);
    }

    #[Test]
    public function the_preview_draws_like_the_page_and_saves_nothing(): void
    {
        $preview = fn (int $asUser, string $type = 'markdown') => $this->send($this->request('POST', '/api/advanced-pages-preview', ['authenticatedAs' => $asUser, 'json' => ['contentType' => $type, 'content' => '**bold**']]));

        $this->assertStringContainsString('<strong>bold</strong>', $this->json($preview(self::AUTHOR))['html']);
        $this->assertStatus(403, $preview(self::MEMBER));
        $this->assertStatus(403, $preview(self::AUTHOR, 'bbcode'));
        $this->assertStringNotContainsString('<strong>', $this->json($preview(self::ADMIN, 'php'))['html']);
        $this->assertSame(0, Page::query()->count());
    }

    #[Test]
    public function a_redirect_goes_to_its_target_and_never_to_itself(): void
    {
        $this->page('go', ['content_type' => 'redirect', 'content' => '/tags', 'redirect_immediate' => true]);
        $this->assertSame('/tags', $this->send($this->request('GET', '/p/go'))->getHeaderLine('Location'));

        foreach (['/p/loop', 'http://localhost/p/loop/', 'https://', 'javascript:alert(1)'] as $target) {
            $this->assertStatus(422, $this->save(null, ['title' => 'Loop', 'slug' => 'loop', 'content' => $target, 'contentType' => 'redirect']));
        }

        $this->page('later', ['content_type' => 'redirect', 'content' => 'https://example.com/', 'redirect_immediate' => false]);
        $this->assertStringContainsString('<noscript><meta http-equiv="refresh"', (string) $this->send($this->request('GET', '/p/later'))->getBody());
    }

    #[Test]
    public function a_spoiler_has_the_look_of_pages_on_pages_and_of_the_forum_in_posts(): void
    {
        $this->page('bb', ['content_type' => 'bbcode', 'content' => '[spoiler]text[/spoiler]']);
        $this->assertStringContainsString('<details class="AdvancedPages-spoiler"', $this->show('bb', self::ADMIN)['contentHtml']);

        $formatter = $this->app()->getContainer()->make('flarum.formatter');
        $this->assertStringContainsString('<details class="spoiler"', $formatter->render($formatter->parse('[spoiler page=1]text[/spoiler]')));
    }
}
