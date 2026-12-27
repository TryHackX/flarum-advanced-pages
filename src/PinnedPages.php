<?php

namespace TryHackX\AdvancedPages;

use Flarum\User\Guest;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class PinnedPages
{
    protected const COLUMNS = ['id', 'title', 'slug', 'icon', 'pinned_icon', 'pinned_label'];

    public function __construct(protected ?User $actor = null)
    {
    }

    /**
     * @return array<int, array{title: string, slug: string, icon: string|null}>
     */
    public function forNav(): array
    {
        $pinned = $this->pinned();
        $places = $pinned->count() > 1 ? $this->placesInTree() : [];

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
        $query = $this->visible()->where('is_pinned', true)->toBase();

        try {
            return (clone $query)->get(self::COLUMNS);
        } catch (QueryException) {
            return $query->get(array_diff(self::COLUMNS, ['icon']));
        }
    }

    /**
     * @return array<int, int> page id => its place when the tree is read from top to bottom
     */
    protected function placesInTree(): array
    {
        $parentOf = $this->visible()->orderBy('position')->orderBy('title')->toBase()->pluck('parent_id', 'id');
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
    protected function visible(): Builder
    {
        return Page::query()->whereVisibleTo($this->actor ?? new Guest());
    }
}
