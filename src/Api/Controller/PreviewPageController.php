<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Http\RequestUtil;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\Renderer\PageRenderer;

class PreviewPageController implements RequestHandlerInterface
{
    protected const TYPES = ['text', 'bbcode', 'markdown'];

    public function __construct(protected PageRenderer $renderer)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $input = (array) $request->getParsedBody();
        $type = in_array($input['contentType'] ?? null, self::TYPES, true) ? $input['contentType'] : 'text';

        $actor->assertPermission($actor->hasPermission('advancedPages.manage') || $actor->hasPermission("advancedPages.create.$type"));

        $page = new Page();
        $page->content_type = $type;
        $page->content = (string) ($input['content'] ?? '');
        $page->newline_mode = ($input['newlineMode'] ?? null) === 'preserve' ? 'preserve' : 'flarum';

        return new JsonResponse(['html' => $this->renderer->render($page, $actor, null, $request)]);
    }
}
