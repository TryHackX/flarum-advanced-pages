<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Api\Client;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PageHistory;
use TryHackX\AdvancedPages\ViewCounter;

class ShowPageBySlugController implements RequestHandlerInterface
{
    public function __construct(protected Client $api, protected PageHistory $history, protected ViewCounter $views)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $slug = (string) ($request->getQueryParams()['slug'] ?? '');
        $visible = Page::query()->whereVisibleTo(RequestUtil::getActor($request));
        $page = (clone $visible)->where('slug', $slug)->first() ?? (clone $visible)->find($this->history->pageIdOf($slug));

        if (! $page) {
            throw (new ModelNotFoundException())->setModel(Page::class);
        }

        $this->views->count($page, $request);

        return $this->api->withParentRequest($request)->get("/advanced-pages/$page->id");
    }
}
