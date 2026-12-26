<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\Formatter\Formatter;
use Flarum\User\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use TryHackX\AdvancedPages\FormatterConfigurator;
use TryHackX\AdvancedPages\Page;

abstract class FormattedRenderer implements RendererInterface
{
    protected const CACHE_TTL = 604800;

    public function __construct(
        protected Formatter $formatter,
        protected TranslatorInterface $translator,
        protected Cache $cache,
        protected SpoilerGate $spoilers
    ) {
    }

    protected function html(Page $page, ?User $actor, ?ServerRequestInterface $request): string
    {
        $content = str_replace(["\r\n", "\r"], "\n", (string) $page->content);
        $xml = $page->exists
            ? $this->cache->remember($this->cacheKey($content), self::CACHE_TTL, fn (): string => $this->formatter->parse($content))
            : $this->formatter->parse($content);

        if ($actor?->hasPermission('advancedPages.viewSpoilers')) {
            return $this->formatter->render($this->spoilers->prepare($xml), null, $request);
        }

        $token = 'ap'.bin2hex(random_bytes(12));

        return str_replace($token, $this->lockedSpoiler(), $this->formatter->render($this->spoilers->prepare($xml, $token), null, $request));
    }

    protected function cacheKey(string $content): string
    {
        $this->formatter->render('<t></t>');

        return 'tryhackx-advanced-pages.xml.'.sha1($this->cache->get(FormatterConfigurator::STAMP).'|'.$content);
    }

    protected function lockedSpoiler(): string
    {
        return '<span class="AdvancedPages-spoilerLocked"><i class="fas fa-lock" aria-hidden="true"></i> '
            .htmlspecialchars($this->translator->trans('tryhackx-advanced-pages.forum.spoiler.locked'), ENT_QUOTES, 'UTF-8')
            .'</span>';
    }
}
