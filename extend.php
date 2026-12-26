<?php

namespace TryHackX\AdvancedPages;

use Flarum\Api\Context;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Schema;
use Flarum\Extend;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use TryHackX\AdvancedPages\Access\PagePolicy;
use TryHackX\AdvancedPages\Access\ScopePageVisibility;
use TryHackX\AdvancedPages\Api\Controller;
use TryHackX\AdvancedPages\Api\ForumPagesFields;
use TryHackX\AdvancedPages\Api\Resource\PageResource;
use TryHackX\AdvancedPages\Console;
use TryHackX\AdvancedPages\Content\AdminPayload;
use TryHackX\AdvancedPages\Http\PageFormController;
use TryHackX\AdvancedPages\Http\PageViewController;
use TryHackX\AdvancedPages\Listener\RefreshFormatter;
use TryHackX\AdvancedPages\Provider\AdvancedPagesServiceProvider;

return [
    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/resources/less/admin.less')
        ->content(AdminPayload::class),

    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/resources/less/forum.less'),

    (new Extend\Frontend('common'))
        ->jsDirectory(__DIR__.'/js/dist/common'),

    new Extend\Locales(__DIR__.'/resources/locale'),

    new Extend\ApiResource(PageResource::class),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(ForumPagesFields::class),

    (new Extend\Routes('api'))
        ->get('/advanced-pages-by-slug/{slug:.+}', 'tryhackx-advanced-pages.by-slug', Controller\ShowPageBySlugController::class)
        ->get('/advanced-pages-texts', 'tryhackx-advanced-pages.texts', Controller\EditorTextsController::class)
        ->get('/advanced-pages-search', 'tryhackx-advanced-pages.search', Controller\SearchPagesController::class)
        ->post('/advanced-pages-order', 'tryhackx-advanced-pages.order', Controller\OrderPagesController::class)
        ->post('/advanced-pages-preview', 'tryhackx-advanced-pages.preview', Controller\PreviewPageController::class)
        ->get('/advanced-pages/{id:[0-9]+}/revisions[/{revision:[0-9]+}]', 'tryhackx-advanced-pages.revisions', Controller\PageRevisionsController::class),

    (new Extend\Routes('forum'))
        ->get('/p/{slug:.+}', 'tryhackx-advanced-pages.page', PageViewController::class)
        ->post('/p/{slug:.+}', 'tryhackx-advanced-pages.page.post', PageFormController::class),

    (new Extend\ModelVisibility(Page::class))
        ->scope(ScopePageVisibility::class),

    (new Extend\Policy())
        ->modelPolicy(Page::class, PagePolicy::class),

    (new Extend\ServiceProvider())
        ->register(AdvancedPagesServiceProvider::class),

    (new Extend\Event())
        ->subscribe(RefreshFormatter::class),

    (new Extend\Console())
        ->command(Console\PermissionCommand::class)
        ->command(Console\ExportCommand::class)
        ->command(Console\ImportCommand::class)
        ->command(Console\TidyCommand::class)
        ->schedule(Console\TidyCommand::class, fn (ScheduledEvent $event) => $event->dailyAt('04:20')),

    (new Extend\Formatter())
        ->configure(FormatterConfigurator::class),

    (new Extend\Settings())
        ->default('tryhackx-advanced-pages.bbcode_table', true)
        ->default('tryhackx-advanced-pages.bbcode_spoiler', true)
        ->default('tryhackx-advanced-pages.bbcode_center', true)
        ->default('tryhackx-advanced-pages.replace_forum_spoiler', false)
        ->default('tryhackx-advanced-pages.code_buttons_in_posts', false)
        ->default('tryhackx-advanced-pages.toc', false)
        ->default('tryhackx-advanced-pages.search', false)
        ->default('tryhackx-advanced-pages.seo', true)
        ->default('tryhackx-advanced-pages.authors_need_approval', true)
        ->default('tryhackx-advanced-pages.edit_bar', 'button')
        ->serializeToForum('tryhackx-advanced-pages.replace_forum_spoiler', 'tryhackx-advanced-pages.replace_forum_spoiler', 'boolval')
        ->serializeToForum('tryhackx-advanced-pages.code_buttons_in_posts', 'tryhackx-advanced-pages.code_buttons_in_posts', 'boolval')
        ->serializeToForum('advancedPagesToc', 'tryhackx-advanced-pages.toc', 'boolval')
        ->serializeToForum('advancedPagesEditBar', 'tryhackx-advanced-pages.edit_bar', fn ($kind): string => in_array($kind, ['bar', 'off'], true) ? $kind : 'button')
        ->serializeToForum('advancedPagesSearch', 'tryhackx-advanced-pages.search', 'boolval'),
];
