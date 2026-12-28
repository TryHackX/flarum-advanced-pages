<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

class HtmlRenderer implements RendererInterface
{
    public function supports(string $contentType): bool
    {
        return $contentType === 'html';
    }

    /**
     * Gives the HTML of the page as it was written, without cleaning. This is by design: it is what the HTML page type is for
     * (own styles, forms, embeds, SVG, inline handlers), and cleaning would break pages that work. Untrusted people get Markdown
     * or BBCode, which are safe. Only administrators write HTML pages, unless an administrator gives the permission
     * `advancedPages.create.html` to another group: the panel says that its members will be able to run scripts in the browser of
     * every reader and asks to confirm it (CodePermissionDropdown.js), the console needs --force (PermissionCommand).
     * `allow_scripts` decides only whether <script> tags run. It is not a security boundary, and the editor says so next to it.
     */
    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        return '<div class="AdvancedPages-htmlContent">'.$page->content.'</div>';
    }
}
