<?php

namespace TryHackX\AdvancedPages;

use Flarum\User\Guest;
use Flarum\User\User;
use Illuminate\Support\Collection;

class PageTree
{
    /**
     * @var Collection<int, Page>|null
     */
    protected ?Collection $cache = null;

    public function __construct(protected ?User $actor = null)
    {
    }

    /**
     * @return Collection<int, Page>
     */
    public function all(): Collection
    {
        return $this->cache ??= Page::query()->whereVisibleTo($this->actor ?? new Guest())->orderBy('position')->orderBy('title')->get();
    }

    /**
     * @return Collection<int, Page>
     */
    public function roots(): Collection
    {
        return $this->all()->filter($this->isRoot(...))->values();
    }

    /**
     * @return Collection<int, Page>
     */
    public function children(Page|int|string|null $parent): Collection
    {
        $id = $this->idOf($parent);

        return $this->all()->filter(fn (Page $page): bool => $id !== null && (int) $page->parent_id === $id)->values();
    }

    public function find(int|string $slugOrId): ?Page
    {
        return $this->all()->first(fn (Page $page): bool => $page->slug === (string) $slugOrId || (string) $page->id === (string) $slugOrId);
    }

    /**
     * @return array<int, array{page: Page, children: array<int, mixed>}>
     */
    public function tree(Page|int|string|null $root = null): array
    {
        $id = $this->idOf($root);

        return $root !== null && $id === null ? [] : $this->build($id);
    }

    /**
     * @return array<int, Page> from the top down to the parent of the page
     */
    public function ancestors(Page|int|string $page): array
    {
        $page = $page instanceof Page ? $page : $this->find($page);
        $chain = [];

        while ($page && $page->parent_id !== null && ! isset($chain[$page->parent_id])) {
            $page = $this->all()->firstWhere('id', $page->parent_id);

            if ($page) {
                $chain = [$page->id => $page] + $chain;
            }
        }

        return array_values($chain);
    }

    /**
     * @return array<int, array{page: Page, children: array<int, mixed>}>
     */
    protected function build(?int $parentId): array
    {
        return $this->all()
            ->filter(fn (Page $page): bool => $parentId === null ? $this->isRoot($page) : (int) $page->parent_id === $parentId)
            ->map(fn (Page $page): array => ['page' => $page, 'children' => $this->build((int) $page->id)])
            ->values()
            ->all();
    }

    protected function isRoot(Page $page): bool
    {
        return $page->parent_id === null || ! $this->all()->contains('id', $page->parent_id);
    }

    protected function idOf(Page|int|string|null $value): ?int
    {
        $page = $value === null || $value instanceof Page ? $value : $this->find($value);

        return $page ? (int) $page->id : null;
    }
}
