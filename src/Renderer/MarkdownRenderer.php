<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

class MarkdownRenderer extends FormattedRenderer
{
    public function supports(string $contentType): bool
    {
        return $contentType === 'markdown';
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        return '<div class="AdvancedPages-markdownContent">'.$this->html($page, $actor, $request).'</div>';
    }
}
