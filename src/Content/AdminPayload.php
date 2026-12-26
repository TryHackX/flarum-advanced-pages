<?php

namespace TryHackX\AdvancedPages\Content;

use Flarum\Frontend\Document;
use Illuminate\Contracts\Container\Container;
use TryHackX\AdvancedPages\EditorTools;
use TryHackX\AdvancedPages\PhpPagesLock;
use TryHackX\AdvancedPages\Renderer\RedirectRenderer;

class AdminPayload
{
    public function __construct(protected PhpPagesLock $lock, protected EditorTools $tools, protected Container $container)
    {
    }

    public function __invoke(Document $document): void
    {
        $document->payload['advancedPages'] = [
            'phpPages' => $this->lock->mode(),
            'tools' => $this->tools->available(),
            'redirectSeconds' => RedirectRenderer::COUNTDOWN_SECONDS,
            'forumCss' => $this->container->make('flarum.assets.forum')->makeCss()->getUrl(),
        ];
    }
}
