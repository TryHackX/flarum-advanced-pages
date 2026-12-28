<?php

namespace TryHackX\AdvancedPages\Api;

use Carbon\Carbon;
use Flarum\Foundation\Config;
use Flarum\Foundation\ValidationException;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Exception\PermissionDeniedException;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobyz\JsonApiServer\Exception\ConflictException;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PageHistory;
use TryHackX\AdvancedPages\PhpPagesLock;
use TryHackX\AdvancedPages\RedirectTarget;

class PageGuard
{
    protected const WITH_CODE = ['html', 'php'];

    protected const FOR_MANAGERS = ['is_pinned' => false, 'pinned_icon' => null, 'pinned_label' => null, 'breadcrumbs_css' => null, 'position' => 0];

    public function __construct(
        protected PhpPagesLock $lock,
        protected PageHistory $history,
        protected SettingsRepositoryInterface $settings,
        protected TranslatorInterface $translator,
        protected Config $config
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public function check(Page $page, User $actor, array $input, bool $creating): void
    {
        $this->assertCurrent($page, $input);

        $page->content_type = $page->content_type ?: 'text';
        $page->content ??= '';
        $page->visible_groups = $this->groups($page->visible_groups);

        $this->assertType($page, $actor, $creating);
        $this->assertTarget($page);

        if (! in_array($page->content_type, self::WITH_CODE, true)) {
            $page->allow_scripts = false;
        }

        if (! $actor->hasPermission('advancedPages.manage')) {
            $this->limitAuthor($page);
        }

        $this->assertParent($page, $actor);
        $this->assertFreeAddress($page);

        if (! array_key_exists('position', $input) && ($creating || $page->isDirty('parent_id'))) {
            $page->position = 1 + (int) Page::query()->where('parent_id', $page->parent_id)->whereKeyNot($page->id ?? 0)->max('position');
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    protected function assertCurrent(Page $page, array $input): void
    {
        $base = $input['baseUpdatedAt'] ?? null;

        if (! $page->exists || ! is_string($base) || $base === '') {
            return;
        }

        $saved = $page->getOriginal('updated_at');

        if ($saved && (strtotime($base) ?: 0) !== $saved->getTimestamp()) {
            throw new ConflictException($this->text('changed_elsewhere', ['{time}' => Carbon::parse($saved)->toIso8601String()]));
        }
    }

    protected function assertType(Page $page, User $actor, bool $creating): void
    {
        $changed = $creating || $page->isDirty(['content', 'content_type']);

        if ($changed && ! $this->lock->canEdit() && in_array('php', [$page->content_type, $page->getOriginal('content_type')], true)) {
            throw new ValidationException(['content' => $this->text('php_locked')]);
        }

        if (($creating || $page->isDirty('content_type') || in_array($page->content_type, self::WITH_CODE, true))
            && ! $actor->hasPermission("advancedPages.create.$page->content_type")) {
            throw new PermissionDeniedException();
        }
    }

    protected function assertTarget(Page $page): void
    {
        if ($page->content_type !== 'redirect') {
            return;
        }

        $target = RedirectTarget::resolve($page->content, $this->config->url()->getPath());

        if ($target === null) {
            throw new ValidationException(['content' => $this->text('redirect_invalid')]);
        }

        $own = rtrim((string) $this->config->url(), '/')."/p/$page->slug";
        $full = $target[0] === '/' ? preg_replace('#^(https?://[^/]+).*$#', '$1', $own).$target : $target;

        if (rtrim((string) preg_replace('/[?\#].*$/', '', $full), '/') === $own) {
            throw new ValidationException(['content' => $this->text('redirect_to_itself')]);
        }
    }

    protected function limitAuthor(Page $page): void
    {
        foreach (self::FOR_MANAGERS as $column => $ordinary) {
            if (($page->$column ?: $ordinary) !== $ordinary && $page->isDirty($column)) {
                throw new PermissionDeniedException();
            }
        }

        if ($this->settings->get('tryhackx-advanced-pages.authors_need_approval')) {
            $page->is_published = false;
        }
    }

    protected function assertParent(Page $page, User $actor): void
    {
        if ($page->parent_id === null || ($page->exists && ! $page->isDirty('parent_id'))) {
            return;
        }

        $parent = Page::query()->whereVisibleTo($actor)->find($page->parent_id, ['id', 'parent_id']);

        if ($parent === null) {
            throw new ValidationException(['parentId' => $this->text('parent_missing')]);
        }

        if ($page->exists && (new Collection([$parent, ...$parent->ancestors()]))->contains($page)) {
            throw new ValidationException(['parentId' => $this->text('parent_below')]);
        }
    }

    protected function assertFreeAddress(Page $page): void
    {
        $owner = $page->isDirty('slug') ? $this->history->pageIdOf($page->slug) : null;

        if ($owner !== null && $owner !== $page->id) {
            throw new ValidationException(['slug' => $this->text('old_address', ['{title}' => (string) Page::query()->whereKey($owner)->value('title')])]);
        }
    }

    /**
     * @return array<int, int>|null null means everyone
     */
    protected function groups(mixed $groups): ?array
    {
        if (! is_array($groups) || ! $groups) {
            return null;
        }

        foreach ($groups as $id) {
            if (! (is_int($id) || (is_string($id) && ctype_digit($id))) || (int) $id < 1) {
                throw new ValidationException(['visibleGroups' => $this->text('groups_invalid')]);
            }
        }

        return array_values(array_unique(array_map('intval', $groups)));
    }

    /**
     * @param array<string, string> $parameters
     */
    protected function text(string $key, array $parameters = []): string
    {
        return $this->translator->trans("tryhackx-advanced-pages.api.$key", $parameters);
    }
}
