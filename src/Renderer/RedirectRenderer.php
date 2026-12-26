<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\Foundation\Config;
use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\RedirectTarget;

class RedirectRenderer implements RendererInterface
{
    public const COUNTDOWN_SECONDS = 5;

    public function __construct(protected TranslatorInterface $translator, protected Config $config)
    {
    }

    public function supports(string $contentType): bool
    {
        return $contentType === 'redirect';
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        $target = RedirectTarget::resolve($page->content, $this->config->url()->getPath());

        if ($target === null) {
            return '<div class="AdvancedPages-redirect AdvancedPages-redirect--invalid"><p>'.$this->text('invalid').'</p></div>';
        }

        $escaped = htmlspecialchars($target, ENT_QUOTES, 'UTF-8');
        $link = '<a class="AdvancedPages-redirectLink" href="'.$escaped.'" rel="noopener noreferrer">'.$escaped.'</a>';

        if ($page->redirect_immediate) {
            return '<div class="AdvancedPages-redirect">'.$link.'</div>';
        }

        $seconds = '<span class="AdvancedPages-redirectSeconds">'.self::COUNTDOWN_SECONDS.'</span>';

        return '<div class="AdvancedPages-redirect" data-redirect-seconds="'.self::COUNTDOWN_SECONDS.'">'
            .'<p class="AdvancedPages-redirectCountdown">'.str_replace('__SECONDS__', $seconds, $this->text('countdown', ['{seconds}' => '__SECONDS__'])).'</p>'
            .$link
            .'</div>';
    }

    /**
     * @param array<string, string> $parameters
     */
    protected function text(string $key, array $parameters = []): string
    {
        return htmlspecialchars($this->translator->trans("tryhackx-advanced-pages.forum.redirect.$key", $parameters), ENT_QUOTES, 'UTF-8');
    }
}
