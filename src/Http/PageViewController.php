<?php

namespace TryHackX\AdvancedPages\Http;

use Flarum\Foundation\Config;
use Flarum\Http\RequestUtil;
use Flarum\Http\RouteHandlerFactory;
use Flarum\Http\UrlGenerator;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Content\PageContent;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PageHistory;
use TryHackX\AdvancedPages\RedirectTarget;
use TryHackX\AdvancedPages\ViewCounter;

class PageViewController implements RequestHandlerInterface
{
    public function __construct(
        protected RouteHandlerFactory $routeHandlerFactory,
        protected PageHistory $history,
        protected ViewCounter $views,
        protected UrlGenerator $url,
        protected Config $config
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $slug = (string) ($request->getQueryParams()['slug'] ?? '');
        $visible = Page::query()->whereVisibleTo(RequestUtil::getActor($request));
        $page = (clone $visible)->where('slug', $slug)->first(['id', 'content_type', 'redirect_immediate', 'content']);

        if ($page?->content_type === 'redirect' && $page->redirect_immediate) {
            $target = RedirectTarget::resolve($page->content, $this->config->url()->getPath());

            if ($target !== null) {
                $this->views->count($page, $request);

                return new RedirectResponse($target, 302);
            }
        }

        if (! $page) {
            $moved = (clone $visible)->find($this->history->pageIdOf($slug), ['id', 'slug']);

            if ($moved) {
                $query = $request->getUri()->getQuery();

                return new RedirectResponse(
                    $this->url->to('forum')->path('p/'.$moved->slug).($query === '' ? '' : "?$query"),
                    301,
                    ['Cache-Control' => 'private, max-age=3600']
                );
            }
        }

        return ($this->routeHandlerFactory->toForum(PageContent::class))($request, []);
    }
}
