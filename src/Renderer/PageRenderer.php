<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

class PageRenderer
{
    /**
     * @var array<int, RendererInterface>
     */
    protected array $renderers;

    public function __construct(
        TextRenderer $text,
        HtmlRenderer $html,
        PhpRenderer $php,
        BbcodeRenderer $bbcode,
        MarkdownRenderer $markdown,
        RedirectRenderer $redirect
    ) {
        $this->renderers = [$text, $html, $php, $bbcode, $markdown, $redirect];
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        foreach ($this->renderers as $renderer) {
            if ($renderer->supports($page->content_type)) {
                return $renderer->render($page, $actor, $csrfToken, $request);
            }
        }

        return '<div class="AdvancedPages-textContent">'.htmlspecialchars((string) $page->content, ENT_QUOTES, 'UTF-8').'</div>';
    }

    public function words(Page $page): string
    {
        return in_array($page->content_type, ['php', 'redirect'], true) ? '' : $this->plain($this->render($page));
    }

    public function plain(string $html): string
    {
        $html = preg_replace('#<(script|style|pre|template|noscript)\b.*?</\1>#is', ' ', $html) ?? '';
        $html = preg_replace('#<span class="AdvancedPages-spoilerLocked">.*?</span>#s', ' ', $html) ?? '';
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
