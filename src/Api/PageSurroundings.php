<?php

namespace TryHackX\AdvancedPages\Api;

use Flarum\User\User;
use Illuminate\Support\Collection;
use TryHackX\AdvancedPages\Page;

class PageSurroundings
{
    protected const COLUMNS = ['id', 'title', 'slug', 'icon'];

    /**
     * @return array<int, array{title: string, slug: string}>
     */
    public function ancestors(Page $page, User $actor): array
    {
        $ancestors = $page->ancestors();

        if (! $ancestors) {
            return [];
        }

        $visible = Page::query()->whereVisibleTo($actor)->whereKey(array_column($ancestors, 'id'))->pluck('id')->all();

        return array_map(
            fn (Page $ancestor): array => ['title' => $ancestor->title, 'slug' => $ancestor->slug],
            array_values(array_filter($ancestors, fn (Page $ancestor): bool => in_array($ancestor->id, $visible, true)))
        );
    }

    /**
     * @return array{children: array<int, array<string, string|null>>, previous: array<string, string|null>|null, next: array<string, string|null>|null}
     */
    public function navigation(Page $page, User $actor): array
    {
        $around = $page->parent_id === null ? new Collection() : $this->level($page->parent_id, $actor);
        $place = $around->search(fn (Page $other): bool => $other->id === $page->id);

        return [
            'children' => $this->level($page->id, $actor)->map($this->link(...))->all(),
            'previous' => $place ? $this->link($around[$place - 1]) : null,
            'next' => $place !== false && isset($around[$place + 1]) ? $this->link($around[$place + 1]) : null,
        ];
    }

    /**
     * @return Collection<int, Page>
     */
    protected function level(int $parentId, User $actor): Collection
    {
        return Page::query()->whereVisibleTo($actor)->where('parent_id', $parentId)->orderBy('position')->orderBy('title')->get(self::COLUMNS);
    }

    /**
     * @return array{title: string, slug: string, icon: string|null}
     */
    protected function link(Page $page): array
    {
        return ['title' => $page->title, 'slug' => $page->slug, 'icon' => $page->icon ?: null];
    }
}
