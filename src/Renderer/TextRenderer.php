<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

class TextRenderer implements RendererInterface
{
    public function supports(string $contentType): bool
    {
        return $contentType === 'text';
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        $text = nl2br(htmlspecialchars((string) $page->content, ENT_QUOTES, 'UTF-8'));

        return '<div class="AdvancedPages-textContent">'.preg_replace_callback('~https?://(?:[^\s<&]|&amp;)+~i', $this->link(...), $text).'</div>';
    }

    /**
     * @param array<int, string> $match
     */
    protected function link(array $match): string
    {
        $url = $match[0];
        $after = '';

        while (preg_match('/(?:&amp;|[.,;:!?])$/', $url, $end) || (str_ends_with($url, ')') && substr_count($url, ')') > substr_count($url, '('))) {
            $cut = $end[0] ?? ')';
            $url = substr($url, 0, -strlen($cut));
            $after = $cut.$after;
            $end = [];
        }

        return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer">'.$url.'</a>'.$after;
    }
}
