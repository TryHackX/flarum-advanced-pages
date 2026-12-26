<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use TryHackX\AdvancedPages\Page;

class BbcodeRenderer extends FormattedRenderer
{
    public function supports(string $contentType): bool
    {
        return $contentType === 'bbcode';
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        $html = $this->html($page, $actor, $request);

        if ($page->newline_mode === 'preserve') {
            $html = $this->keepBlankLines($html);
        }

        return '<div class="AdvancedPages-bbcodeContent">'.$html.'</div>';
    }

    protected function keepBlankLines(string $html): string
    {
        return (string) preg_replace_callback(
            '#(</(?:p|div|blockquote|pre|details|ul|ol|table|h[1-6])>|<hr>)(\n{3,})(?=<)#',
            fn (array $match): string => $match[1].str_repeat('<br>', strlen($match[2]) - 2)."\n",
            $html
        );
    }
}
