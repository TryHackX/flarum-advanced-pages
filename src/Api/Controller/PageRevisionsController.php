<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Http\RequestUtil;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Page;

class PageRevisionsController implements RequestHandlerInterface
{
    public function __construct(protected ConnectionInterface $db)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getAttribute('routeParameters');
        $actor = RequestUtil::getActor($request);
        $actor->assertCan('edit', $page = Page::query()->whereVisibleTo($actor)->findOrFail((int) $params['id']));

        $query = $this->db->table('advanced_page_revisions')->where('page_id', $page->id);

        if (isset($params['revision'])) {
            $row = $query->find((int) $params['revision']) ?? throw (new ModelNotFoundException())->setModel(Page::class);

            return new JsonResponse(['title' => $row->title, 'contentType' => $row->content_type, 'content' => $row->content]);
        }

        $length = $this->db->getDriverName() === 'sqlite' ? 'length' : 'char_length';
        $rows = $query->orderByDesc('id')->selectRaw("id, title, content_type, user_id, created_at, $length(content) as size")->get();
        $names = User::query()->findMany($rows->pluck('user_id')->filter()->unique())->mapWithKeys(fn (User $user): array => [$user->id => $user->display_name]);

        return new JsonResponse(['data' => $rows->map(fn (object $row): array => [
            'id' => (int) $row->id,
            'title' => $row->title,
            'contentType' => $row->content_type,
            'size' => (int) $row->size,
            'user' => $names[$row->user_id] ?? null,
            'createdAt' => $row->created_at ? str_replace(' ', 'T', (string) $row->created_at).'Z' : null,
        ])]);
    }
}
