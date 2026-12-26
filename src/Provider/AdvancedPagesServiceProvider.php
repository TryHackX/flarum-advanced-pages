<?php

namespace TryHackX\AdvancedPages\Provider;

use Flarum\Foundation\AbstractServiceProvider;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Container\Container;
use TryHackX\AdvancedPages\PhpPagesLock;
use TryHackX\AdvancedPages\Renderer\BbcodeRenderer;
use TryHackX\AdvancedPages\Renderer\MarkdownRenderer;
use TryHackX\AdvancedPages\Renderer\PageRenderer;

class AdvancedPagesServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(PhpPagesLock::class);
        $this->container->singleton(PageRenderer::class);

        $this->container->when([BbcodeRenderer::class, MarkdownRenderer::class])
            ->needs(Cache::class)
            ->give(fn (Container $container) => new Repository($container->make('cache.filestore')));
    }
}
