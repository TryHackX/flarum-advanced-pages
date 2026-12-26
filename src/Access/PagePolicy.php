<?php

namespace TryHackX\AdvancedPages\Access;

use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use TryHackX\AdvancedPages\Page;

class PagePolicy extends AbstractPolicy
{
    public function view(User $actor, Page $page): string
    {
        if ($this->manages($actor) || $this->owns($actor, $page)) {
            return $this->allow();
        }

        $groups = array_map('intval', $page->visible_groups ?: []);
        $visible = $page->is_published
            && ! $page->is_hidden
            && ! ($page->is_restricted && $actor->isGuest())
            && (! $groups || array_intersect($groups, VisibilityGroups::of($actor)));

        return $visible ? $this->allow() : $this->deny();
    }

    public function edit(User $actor, Page $page): string
    {
        return $this->manages($actor) || ($this->owns($actor, $page) && $actor->hasPermission("advancedPages.create.$page->content_type"))
            ? $this->allow()
            : $this->deny();
    }

    public function delete(User $actor, Page $page): string
    {
        return $this->manages($actor) ? $this->allow() : $this->deny();
    }

    protected function manages(User $actor): bool
    {
        return $actor->hasPermission('advancedPages.manage');
    }

    protected function owns(User $actor, Page $page): bool
    {
        return $actor->id && $page->user_id === $actor->id && ! $actor->isGuest();
    }
}
