<?php

namespace TryHackX\AdvancedPages\Api\Resource;

use Carbon\Carbon;
use Flarum\Api\Context as FlarumContext;
use Flarum\Api\Endpoint;
use Flarum\Api\JsonApi;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Foundation\Config;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\QueryException;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobyz\JsonApiServer\Context;
use TryHackX\AdvancedPages\Api\PageGuard;
use TryHackX\AdvancedPages\Api\PageSurroundings;
use TryHackX\AdvancedPages\Event;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PageHistory;
use TryHackX\AdvancedPages\RedirectTarget;
use TryHackX\AdvancedPages\Renderer\PageRenderer;

/**
 * @extends AbstractDatabaseResource<Page>
 */
class PageResource extends AbstractDatabaseResource
{
    public const CONTENT_TYPES = ['text', 'bbcode', 'markdown', 'html', 'php', 'redirect'];

    public const SLUG_REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/i';

    protected PageRenderer $renderer;
    protected PageGuard $guard;
    protected PageHistory $history;
    protected PageSurroundings $surroundings;
    protected TranslatorInterface $translator;
    protected LoggerInterface $logger;
    protected string $basePath;

    /**
     * @var \WeakMap<Page, array<string, mixed>>
     */
    protected \WeakMap $before;

    public function boot(JsonApi $api): static
    {
        parent::boot($api);

        $container = $api->getContainer();
        $this->renderer = $container->make(PageRenderer::class);
        $this->guard = $container->make(PageGuard::class);
        $this->history = $container->make(PageHistory::class);
        $this->surroundings = $container->make(PageSurroundings::class);
        $this->translator = $container->make(TranslatorInterface::class);
        $this->logger = $container->make(LoggerInterface::class);
        $this->basePath = $container->make(Config::class)->url()->getPath();
        $this->before = new \WeakMap();

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public static function creatableTypes(User $actor): array
    {
        return $actor->id ? array_values(array_filter(self::CONTENT_TYPES, fn (string $type): bool => $actor->hasPermission("advancedPages.create.$type"))) : [];
    }

    public function type(): string
    {
        return 'advanced-pages';
    }

    public function model(): string
    {
        return Page::class;
    }

    public function scope(Builder $query, Context $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function find(string $id, Context $context): ?object
    {
        return (is_numeric($id) ? $this->query($context)->find($id) : null) ?? $this->query($context)->where('slug', $id)->first();
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->defaultSort('-createdAt')
                ->paginate(20, 50),
            Endpoint\Show::make(),
            Endpoint\Create::make()
                ->authenticated(),
            Endpoint\Update::make()
                ->authenticated()
                ->can('edit'),
            Endpoint\Delete::make()
                ->authenticated()
                ->can('delete'),
        ];
    }

    public function fields(): array
    {
        $editor = fn (Page $page, FlarumContext $context): bool => $context->getActor()->can('edit', $page);
        $single = fn (Page $page, FlarumContext $context): bool => ! $context->listing();

        return [
            Schema\Str::make('title')
                ->requiredOnCreate()
                ->writable()
                ->maxLength(200)
                ->validationAttributes($this->labels()),
            Schema\Str::make('slug')
                ->requiredOnCreate()
                ->writable()
                ->unique('advanced_pages', 'slug', true)
                ->regex(self::SLUG_REGEX)
                ->maxLength(200),
            Schema\Str::make('icon')
                ->writable()
                ->nullable()
                ->maxLength(100),
            Schema\Str::make('content')
                ->writable()
                ->visible($editor),
            Schema\Str::make('contentType')
                ->requiredOnCreate()
                ->writable()
                ->property('content_type')
                ->in(self::CONTENT_TYPES),
            Schema\Str::make('contentHtml')
                ->get(fn (Page $page, FlarumContext $context) => $context->listing() || $context->request->getMethod() !== 'GET'
                    ? null
                    : $this->renderer->render($page, $context->getActor(), $context->request->getAttribute('session')?->token(), $context->request)),
            Schema\Str::make('newlineMode')
                ->writable()
                ->property('newline_mode')
                ->in(['flarum', 'preserve']),
            ...array_map(fn (string $name, string $column) => Schema\Boolean::make($name)->writable()->property($column), ...$this->pairs([
                'isPublished' => 'is_published',
                'isHidden' => 'is_hidden',
                'isRestricted' => 'is_restricted',
                'allowScripts' => 'allow_scripts',
                'isPinned' => 'is_pinned',
                'redirectImmediate' => 'redirect_immediate',
                'showNavigation' => 'show_navigation',
                'noIndex' => 'no_index',
            ])),
            ...array_map(fn (string $name, array $field) => Schema\Str::make($name)->writable()->nullable()->property($field[0])->maxLength($field[1]), ...$this->pairs([
                'metaDescription' => ['meta_description', 500],
                'breadcrumbsCss' => ['breadcrumbs_css', 20000],
                'pinnedIcon' => ['pinned_icon', 100],
                'pinnedLabel' => ['pinned_label', 100],
                'ogImage' => ['og_image', 500],
            ])),
            Schema\Arr::make('visibleGroups')
                ->writable()
                ->nullable()
                ->property('visible_groups'),
            Schema\Integer::make('parentId')
                ->writable()
                ->nullable()
                ->property('parent_id'),
            Schema\Integer::make('position')
                ->writable(),
            Schema\Str::make('baseUpdatedAt')
                ->nullable()
                ->visible(false)
                ->writable()
                ->set(fn () => null),
            Schema\Boolean::make('applyToDescendants')
                ->visible(false)
                ->writable()
                ->set(fn () => null),
            Schema\Arr::make('oldSlugs')
                ->visible(fn (Page $page, FlarumContext $context) => $single($page, $context) && $editor($page, $context))
                ->writable()
                ->get(fn (Page $page) => $this->history->oldSlugs($page))
                ->set(fn () => null),
            Schema\Boolean::make('canEdit')
                ->get($editor),
            Schema\Integer::make('viewCount')
                ->property('view_count'),
            Schema\Integer::make('recentViews')
                ->visible(fn (Page $page, FlarumContext $context) => $context->getActor()->hasPermission('advancedPages.manage'))
                ->get(fn (Page $page) => (int) $page->getAttribute('recent_views')),
            Schema\Str::make('redirectUrl')
                ->get(fn (Page $page) => $page->content_type === 'redirect' ? RedirectTarget::resolve($page->content, $this->basePath) : null),
            Schema\Str::make('treeBreadcrumbsCss')
                ->get(fn (Page $page, FlarumContext $context) => $context->listing() ? null : $page->rootPage()->breadcrumbs_css),
            Schema\Arr::make('ancestors')
                ->get(fn (Page $page, FlarumContext $context) => $context->listing() ? null : $this->surroundings->ancestors($page, $context->getActor())),
            Schema\Arr::make('navigation')
                ->nullable()
                ->visible($single)
                ->get(fn (Page $page, FlarumContext $context) => $page->show_navigation ? $this->surroundings->navigation($page, $context->getActor()) : null),
            Schema\DateTime::make('createdAt')
                ->property('created_at'),
            Schema\DateTime::make('updatedAt')
                ->property('updated_at'),
            Schema\Relationship\ToOne::make('user')
                ->type('users')
                ->includable(),
            Schema\Relationship\ToOne::make('editUser')
                ->type('users')
                ->includable(),
        ];
    }

    public function sorts(): array
    {
        return [
            SortColumn::make('createdAt'),
            SortColumn::make('title'),
            SortColumn::make('position'),
        ];
    }

    public function results(object $query, Context $context): iterable
    {
        if ($context->getActor()->hasPermission('advancedPages.manage')) {
            $sum = fn (QueryBuilder $sum) => $sum->from('advanced_page_views')
                ->selectRaw('coalesce(sum(views), 0)')
                ->whereColumn('page_id', 'advanced_pages.id')
                ->where('day', '>=', Carbon::now()->subDays(30)->toDateString());

            try {
                return parent::results((clone $query)->select('advanced_pages.*')->selectSub($sum, 'recent_views'), $context);
            } catch (QueryException $e) {
                $this->logger->warning('AdvancedPages: the views of the last 30 days could not be counted', ['exception' => $e]);
            }
        }

        return parent::results($query, $context);
    }

    public function creating(object $model, Context $context): ?object
    {
        $model->user_id = $context->getActor()->id;

        return $model;
    }

    public function saving(object $model, Context $context): ?object
    {
        $this->guard->check($model, $context->getActor(), $this->input($context), $context->creating(self::class));

        if ($model->exists) {
            $model->edit_user_id = $context->getActor()->id;
        }

        $this->before[$model] = $model->exists ? $model->getRawOriginal() : [];

        return $model;
    }

    public function created(object $model, Context $context): ?object
    {
        $this->events->dispatch(new Event\PageCreated($model, $context->getActor()));

        return $model;
    }

    public function saved(object $model, Context $context): ?object
    {
        $before = $this->before[$model] ?? [];
        $input = $this->input($context);

        if (! $before) {
            return $model;
        }

        if ($before['content'] !== $model->content || $before['content_type'] !== $model->content_type) {
            $this->history->remember($model, $before);
        }

        if (is_array($input['oldSlugs'] ?? null)) {
            $this->history->keepOnly($model, array_filter($input['oldSlugs'], 'is_string'));
        }

        if ($before['slug'] !== $model->slug && $before['is_published']) {
            $this->history->moved($model, $before['slug']);
        }

        if (($input['applyToDescendants'] ?? false) === true && $context->getActor()->hasPermission('advancedPages.manage')) {
            Page::query()->whereIn('id', $model->descendantIds())->toBase()->update([
                ...array_intersect_key($model->getAttributes(), array_flip(['is_published', 'is_hidden', 'is_restricted', 'visible_groups', 'updated_at'])),
                'edit_user_id' => $context->getActor()->id,
            ]);
        }

        $this->events->dispatch(new Event\PageUpdated($model, $context->getActor()));

        return $model;
    }

    public function deleting(object $model, Context $context): void
    {
        $this->events->dispatch(new Event\PageDeleted($model, $context->getActor()));
    }

    /**
     * @return array<string, string>
     */
    protected function labels(): array
    {
        return array_map(fn (string $key): string => $this->translator->trans("tryhackx-advanced-pages.admin.edit_page.{$key}_label"), [
            'title' => 'title',
            'slug' => 'slug',
            'icon' => 'icon',
            'contentType' => 'content_type',
            'metaDescription' => 'meta_description',
            'ogImage' => 'og_image',
            'pinnedIcon' => 'pin_icon',
            'pinnedLabel' => 'pin_short_name',
            'breadcrumbsCss' => 'custom_breadcrumbs_css',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function input(Context $context): array
    {
        return (array) (((array) $context->body())['data']['attributes'] ?? []);
    }

    /**
     * @param array<string, mixed> $map
     * @return array{array<int, string>, array<int, mixed>}
     */
    protected function pairs(array $map): array
    {
        return [array_keys($map), array_values($map)];
    }
}
