<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Http\RequestUtil;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\Renderer\PageRenderer;

class SearchPagesController implements RequestHandlerInterface
{
    protected const MOST = 10;
    protected const AROUND = 80;

    public function __construct(protected PageRenderer $renderer, protected SettingsRepositoryInterface $settings)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();
        $text = trim(mb_substr((string) ($params['q'] ?? ''), 0, 100));

        if (mb_strlen($text) < 2 || ! $this->settings->get('tryhackx-advanced-pages.search')) {
            return new JsonResponse(['data' => []]);
        }

        $like = '%'.addcslashes($text, '\\%_').'%';
        $pages = Page::query()
            ->whereVisibleTo(RequestUtil::getActor($request))
            ->where('content_type', '!=', 'redirect')
            ->where(fn (Builder $query) => $query
                ->whereLike('title', $like)
                ->orWhereLike('meta_description', $like)
                ->orWhere(fn (Builder $query) => $query->where('content_type', '!=', 'php')->whereLike('content', $like)))
            ->orderByRaw('case when title like ? then 0 else 1 end', [$like])
            ->orderBy('title')
            ->limit(self::MOST * 2)
            ->get();

        $found = [];

        foreach ($pages as $page) {
            $words = $this->renderer->words($page);
            $at = mb_stripos($words, $text);

            if ($at === false && mb_stripos($page->title.' '.$page->meta_description, $text) === false) {
                continue;
            }

            $found[] = ['title' => $page->title, 'slug' => $page->slug, 'icon' => $page->icon ?: null, 'excerpt' => $this->excerpt($words, $at) ?: (string) $page->meta_description];
        }

        return new JsonResponse(['data' => array_slice($found, 0, max(1, min(self::MOST, (int) ($params['limit'] ?? self::MOST))))]);
    }

    protected function excerpt(string $words, int|false $at): string
    {
        $from = max(0, (int) $at - self::AROUND);
        $part = mb_substr($words, $from, 2 * self::AROUND + 40);

        return ($from > 0 ? '…' : '').$part.($from + mb_strlen($part) < mb_strlen($words) ? '…' : '');
    }
}
