<?php

namespace TryHackX\AdvancedPages\Http;

use Flarum\Http\RouteHandlerFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Content\PageContent;

class PageFormController implements RequestHandlerInterface
{
    public function __construct(
        protected RouteHandlerFactory $routeHandlerFactory
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return ($this->routeHandlerFactory->toForum(PageContent::class))($request, []);
    }
}
