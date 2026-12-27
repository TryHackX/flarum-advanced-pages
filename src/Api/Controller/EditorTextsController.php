<?php

namespace TryHackX\AdvancedPages\Api\Controller;

use Flarum\Http\RequestUtil;
use Flarum\Locale\TranslatorInterface;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TryHackX\AdvancedPages\Api\Resource\PageResource;

class EditorTextsController implements RequestHandlerInterface
{
    protected const WANTED = '/^tryhackx-advanced-pages\.admin\.(edit_page|toolbar)\./';

    public function __construct(protected TranslatorInterface $translator)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertPermission($actor->hasPermission('advancedPages.manage') || PageResource::creatableTypes($actor) !== []);

        $texts = [];

        for ($catalogue = $this->translator->getCatalogue(); $catalogue !== null; $catalogue = $catalogue->getFallbackCatalogue()) {
            $texts += $catalogue->all('messages');
        }

        return new JsonResponse(array_filter($texts, fn (string $key): bool => preg_match(self::WANTED, $key) === 1, ARRAY_FILTER_USE_KEY));
    }
}
