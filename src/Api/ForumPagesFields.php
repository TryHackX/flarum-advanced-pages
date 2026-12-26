<?php

namespace TryHackX\AdvancedPages\Api;

use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use TryHackX\AdvancedPages\Api\Resource\PageResource;
use TryHackX\AdvancedPages\EditorTools;
use TryHackX\AdvancedPages\PhpPagesLock;
use TryHackX\AdvancedPages\PinnedPages;
use TryHackX\AdvancedPages\Renderer\RedirectRenderer;

class ForumPagesFields
{
    public function __construct(
        protected PhpPagesLock $lock,
        protected EditorTools $tools,
        protected SettingsRepositoryInterface $settings
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Arr::make('advancedPagesPinned')
                ->get(fn ($forum, Context $context) => (new PinnedPages($context->getActor()))->forNav()),
            Schema\Arr::make('advancedPagesEditor')
                ->nullable()
                ->get(fn ($forum, Context $context) => $this->editor($context->getActor())),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function editor(User $actor): ?array
    {
        $types = $actor->id ? array_values(array_filter(PageResource::CONTENT_TYPES, fn (string $type): bool => $actor->hasPermission("advancedPages.create.$type"))) : [];
        $manages = $actor->hasPermission('advancedPages.manage');

        if (! $manages && ! $types) {
            return null;
        }

        return [
            'manages' => $manages,
            'types' => $types,
            'phpPages' => $this->lock->mode(),
            'tools' => $this->tools->available(),
            'redirectSeconds' => RedirectRenderer::COUNTDOWN_SECONDS,
            'needsApproval' => ! $manages && $this->settings->get('tryhackx-advanced-pages.authors_need_approval'),
        ];
    }
}
