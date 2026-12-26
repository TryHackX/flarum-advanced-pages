<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use TryHackX\AdvancedPages\Event\PagesReordered;
use TryHackX\AdvancedPages\Page;

class OrderPagesController implements RequestHandlerInterface
{
    protected const MOST = 500;

    public function __construct(protected ConnectionInterface $db, protected Dispatcher $events, protected TranslatorInterface $translator)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertCan('advancedPages.manage');

        $items = (array) (((array) $request->getParsedBody())['items'] ?? []);

        if (! $items || count($items) > self::MOST) {
            $this->refuse('order_invalid');
        }

        $this->db->transaction(function () use ($items): void {
            $places = [];

            foreach ($items as $item) {
                $parent = $item['parentId'] ?? null;
                $places[(int) ($item['id'] ?? 0)] = ['parent_id' => $parent === null ? null : (int) $parent, 'position' => max(0, (int) ($item['position'] ?? 0))];
            }

            $known = Page::query()->whereKey(array_keys($places))->lockForUpdate()->pluck('id')->all();
            $parentOf = array_replace(Page::query()->pluck('parent_id', 'id')->all(), array_map(fn (array $place) => $place['parent_id'], $places));

            if (count($known) !== count($places)) {
                $this->refuse('order_invalid');
            }

            foreach (array_keys($places) as $id) {
                $this->assertNoLoop($id, $parentOf);
            }

            foreach ($places as $id => $place) {
                $this->db->table('advanced_pages')->where('id', $id)->update($place);
            }
        });

        $this->events->dispatch(new PagesReordered(array_map('intval', array_column($items, 'id')), $actor));

        return new JsonResponse(['saved' => count($items)]);
    }

    /**
     * @param array<int, int|null> $parentOf
     */
    protected function assertNoLoop(int $id, array $parentOf): void
    {
        $seen = [$id => true];

        for ($next = $parentOf[$id] ?? null; $next !== null; $next = $parentOf[$next] ?? null) {
            if (isset($seen[$next]) || ! array_key_exists($next, $parentOf)) {
                $this->refuse('parent_below');
            }

            $seen[$next] = true;
        }
    }

    protected function refuse(string $key): never
    {
        throw new ValidationException(['items' => $this->translator->trans("tryhackx-advanced-pages.api.$key")]);
    }
}
