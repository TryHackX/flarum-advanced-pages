<?php

namespace TryHackX\AdvancedPages\Tests\integration;

use Carbon\Carbon;
use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Psr\Http\Message\ResponseInterface;
use TryHackX\AdvancedPages\Page;

/**
 * Users: 1 admin, 2 an ordinary member, 3 a manager of pages, 4 an author of Markdown pages.
 */
abstract class PagesTestCase extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected const ADMIN = 1;
    protected const MEMBER = 2;
    protected const MANAGER = 3;
    protected const AUTHOR = 4;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-bbcode', 'flarum-markdown', 'tryhackx-advanced-pages');
        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => self::MANAGER, 'username' => 'manager', 'email' => 'manager@machine.local', 'is_email_confirmed' => 1],
                ['id' => self::AUTHOR, 'username' => 'author', 'email' => 'author@machine.local', 'is_email_confirmed' => 1],
            ],
            Group::class => [
                ['id' => 10, 'name_singular' => 'Manager', 'name_plural' => 'Managers'],
                ['id' => 11, 'name_singular' => 'Author', 'name_plural' => 'Authors'],
            ],
            'group_user' => [['user_id' => self::MANAGER, 'group_id' => 10], ['user_id' => self::AUTHOR, 'group_id' => 11]],
            'group_permission' => [
                ['group_id' => 10, 'permission' => 'advancedPages.manage'],
                ['group_id' => 10, 'permission' => 'advancedPages.create.markdown'],
                ['group_id' => 11, 'permission' => 'advancedPages.create.markdown'],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function page(string $slug, array $attributes = []): Page
    {
        $this->app();
        $page = new Page();

        foreach ($attributes + ['title' => ucfirst($slug), 'content' => 'Text', 'content_type' => 'markdown', 'is_published' => true, 'user_id' => 1, 'slug' => $slug] as $column => $value) {
            $page->$column = $value;
        }

        $page->save();

        return $page->refresh();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function save(?int $id, array $attributes, int $asUser = self::ADMIN): ResponseInterface
    {
        return $this->send($this->request($id ? 'PATCH' : 'POST', '/api/advanced-pages'.($id ? "/$id" : ''), [
            'authenticatedAs' => $asUser,
            'json' => ['data' => array_filter(['type' => 'advanced-pages', 'id' => $id ? (string) $id : null]) + ['attributes' => $attributes]],
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function show(string $slug, ?int $asUser = null, int $status = 200): array
    {
        $response = $this->send($this->request('GET', "/api/advanced-pages-by-slug/$slug", $asUser ? ['authenticatedAs' => $asUser] : []));
        $this->assertSame($status, $response->getStatusCode(), (string) $response->getBody());

        return $this->json($response)['data']['attributes'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true) ?? [];
    }

    protected function assertStatus(int $status, ResponseInterface $response): void
    {
        $this->assertSame($status, $response->getStatusCode(), substr((string) $response->getBody(), 0, 600));
    }
}
