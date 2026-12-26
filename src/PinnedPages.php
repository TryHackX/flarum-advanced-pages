<?php

namespace TryHackX\AdvancedPages;

use Flarum\User\Guest;
use Flarum\User\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class PinnedPages
{
    protected const COLUMNS = ['id', 'parent_id', 'position', 'title', 'slug', 'icon', 'is_pinned', 'pinned_icon', 'pinned_label'];

    public function __construct(protected ?User $actor = null)
    {
    }

    /**
     * @return array<int, array{title: string, slug: string, icon: string|null}>
     */
    public function forNav(): array
    {
        if (! Page::query()->where('is_pinned', true)->exists()) {
            return [];
        }

        $nav = [];

        foreach ($this->inTreeOrder($this->rows()) as $page) {
            if ($page->is_pinned) {
                $nav[] = [
                    'title' => (string) ($page->pinned_label ?? '') !== '' ? $page->pinned_label : $page->title,
                    'slug' => $page->slug,
                    'icon' => $page->pinned_icon ?: ($page->icon ?? null) ?: null,
                ];
            }
        }

        return $nav;
    }

    /**
     * @return Collection<int, object>
     */
    protected function rows(): Collection
    {
        $query = Page::query()->whereVisibleTo($this->actor ?? new Guest())->orderBy('position')->orderBy('title')->toBase();

        try {
            return (clone $query)->get(self::COLUMNS);
        } catch (QueryException) {
            return $query->get(array_diff(self::COLUMNS, ['icon']));
        }
    }

    /**
     * @param Collection<int, object> $pages
     * @return array<int, object>
     */
    protected function inTreeOrder(Collection $pages): array
    {
        $childrenOf = $pages->groupBy(fn (object $page): int => (int) $page->parent_id);
        $ordered = [];
        $walk = function (int $parentId) use (&$walk, &$ordered, $childrenOf): void {
            foreach ($childrenOf->get($parentId, []) as $page) {
                if (! isset($ordered[$page->id])) {
                    $ordered[$page->id] = $page;
                    $walk((int) $page->id);
                }
            }
        };

        $walk(0);

        return array_values($ordered + $pages->keyBy('id')->all());
    }
}
