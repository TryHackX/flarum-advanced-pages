<?php

namespace TryHackX\AdvancedPages\Content;

use Flarum\Api\Client;
use Flarum\Extension\ExtensionManager;
use Flarum\Frontend\Document;
use Flarum\Http\UrlGenerator;
use Flarum\Settings\SettingsRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use TryHackX\AdvancedPages\Renderer\PageRenderer;
use TryHackX\AdvancedPages\Renderer\RedirectRenderer;

class PageContent
{
    protected const SAFE = ['text', 'bbcode', 'markdown'];

    public function __construct(
        protected Client $api,
        protected UrlGenerator $url,
        protected SettingsRepositoryInterface $settings,
        protected ExtensionManager $extensions,
        protected PageRenderer $renderer
    ) {
    }

    public function __invoke(Document $document, Request $request): Document
    {
        $slug = (string) ($request->getQueryParams()['slug'] ?? '');
        $response = $this->api->withoutErrorHandling()->withParentRequest($request)->get('/advanced-pages-by-slug/'.$slug);
        $apiDocument = json_decode((string) $response->getBody());
        $page = $apiDocument->data->attributes ?? null;

        if ($page) {
            $document->title = $page->title;

            if ($page->metaDescription) {
                $document->meta['description'] = $page->metaDescription;
            }

            if ($page->redirectUrl && ! $page->redirectImmediate) {
                $target = htmlspecialchars($page->redirectUrl, ENT_QUOTES, 'UTF-8');
                $document->head[] = '<noscript><meta http-equiv="refresh" content="'.RedirectRenderer::COUNTDOWN_SECONDS.'; url='.$target.'"></noscript>';
            }

            if ($page->noIndex) {
                $document->meta['robots'] = 'noindex';
            }

            if ($this->settings->get('tryhackx-advanced-pages.seo') && ! $this->extensions->isEnabled('fof-seo')) {
                $this->describe($document, $page);
            }
        }

        $document->payload['apiDocument'] = $apiDocument;

        return $document;
    }

    protected function describe(Document $document, object $page): void
    {
        $address = $this->url->to('forum')->path('p/'.$page->slug);
        $document->canonicalUrl = $address;
        $document->content = match (true) {
            in_array($page->contentType, self::SAFE, true) => $page->contentHtml,
            $page->contentType === 'redirect' => '',
            default => htmlspecialchars($this->renderer->plain((string) $page->contentHtml), ENT_QUOTES, 'UTF-8'),
        };

        $tags = array_filter([
            'og:type' => 'article',
            'og:site_name' => $this->settings->get('forum_title'),
            'og:title' => $page->title,
            'og:description' => $page->metaDescription,
            'og:url' => $address,
            'og:image' => $page->ogImage ? $this->absolute($page->ogImage) : null,
        ]);

        foreach ($tags as $name => $value) {
            $document->head[$name] = '<meta property="'.$name.'" content="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'">';
        }

        $document->head['twitter:card'] = '<meta name="twitter:card" content="'.($page->ogImage ? 'summary_large_image' : 'summary').'">';
    }

    protected function absolute(string $url): string
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? preg_replace('~^(https?://[^/]+).*$~', '$1', $this->url->to('forum')->base()).$url
            : $url;
    }
}
