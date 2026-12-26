<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

interface RendererInterface
{
    public function supports(string $contentType): bool;

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string;
}
