<?php

namespace TryHackX\AdvancedPages;

use Flarum\User\Guest;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class PinnedPages
{
    protected const COLUMNS = ['id', 'parent_id', 'title', 'slug', 'icon', 'pinned_icon', 'pinned_label'];

    public function __construct(protected ?User $actor = null)
    {
    }

    /**
     * @return array<int, array{title: string, slug: string, icon: string|null}>
     */
    public function forNav(): array
    {
        $pinned = $this->pinned();
        $places = $this->placesInTree($this->withPagesAbove($pinned->pluck('parent_id', 'id')));

        return $pinned
            ->sortBy(fn (object $page): int => $places[$page->id] ?? 0)
            ->map(fn (object $page): array => [
                'title' => (string) $page->pinned_label !== '' ? $page->pinned_label : $page->title,
                'slug' => $page->slug,
                'icon' => $page->pinned_icon ?: ($page->icon ?? null) ?: null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, object>
     */
    protected function pinned(): Collection
    {
        $query = $this->inOrder()->where('is_pinned', true)->toBase();

        try {
            return (clone $query)->get(self::COLUMNS);
        } catch (QueryException) {
            return $query->get(array_diff(self::COLUMNS, ['icon']));
        }
    }

    /**
     * One query is enough here: the loop asks again only about a hidden page higher up or in a tree deeper than
     * Page::LEVELS_PER_QUERY levels.
     *
     * @param Collection<int, int|null> $parentOf page id => the page above it
     * @return Collection<int, int|null> the same with all the pages on the way to the top
     */
    protected function withPagesAbove(Collection $parentOf): Collection
    {
        $asked = $parentOf->keys();

        while ($parentOf->count() > 1 && ($above = $parentOf->filter()->diff($asked)->diff($parentOf->keys()))->isNotEmpty()) {
            $asked = $asked->merge($above)->unique();
            $parentOf = $this->inOrder()->withPagesAbove($asked->all())->toBase()->pluck('parent_id', 'id');
        }

        return $parentOf;
    }

    /**
     * @param Collection<int, int|null> $parentOf page id => the page above it, in the order of the panel
     * @return array<int, int> page id => its place when the tree is read from top to bottom
     */
    protected function placesInTree(Collection $parentOf): array
    {
        $childrenOf = $parentOf->keys()->groupBy(fn (int $id): int => (int) $parentOf[$id]);
        $places = [];
        $walk = function (int $parentId) use (&$walk, &$places, $childrenOf): void {
            foreach ($childrenOf->get($parentId, []) as $id) {
                if (! isset($places[$id])) {
                    $places[$id] = count($places);
                    $walk($id);
                }
            }
        };

        $walk(0);

        foreach ($parentOf->keys() as $id) {
            $places[$id] ??= count($places);
        }

        return $places;
    }

    /**
     * @return Builder<Page>
     */
    protected function inOrder(): Builder
    {
        return Page::query()->whereVisibleTo($this->actor ?? new Guest())->orderBy('position')->orderBy('title');
    }
}
