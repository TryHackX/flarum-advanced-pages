<?php

namespace TryHackX\AdvancedPages;

use Carbon\Carbon;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

class PageHistory
{
    public const KEEP = 20;

    public function __construct(protected ConnectionInterface $db)
    {
    }

    /**
     * @param array<string, mixed> $before the attributes from before the change
     */
    public function remember(Page $page, array $before): void
    {
        $this->quietly(function () use ($page, $before): void {
            $this->db->table('advanced_page_revisions')->insert([
                'page_id' => $page->id,
                'title' => $before['title'],
                'content_type' => $before['content_type'],
                'content' => $before['content'],
                'user_id' => $before['edit_user_id'] ?? $before['user_id'] ?? null,
                'created_at' => $before['updated_at'] ?? $before['created_at'] ?? Carbon::now(),
            ]);

            $keep = $this->db->table('advanced_page_revisions')->where('page_id', $page->id)->orderByDesc('id')->limit(self::KEEP)->pluck('id');
            $this->db->table('advanced_page_revisions')->where('page_id', $page->id)->where('id', '<', $keep->last())->delete();
        });
    }

    public function moved(Page $page, string $oldSlug): void
    {
        $this->quietly(function () use ($page, $oldSlug): void {
            $this->db->table('advanced_page_redirects')->where('slug', $page->slug)->delete();
            $this->db->table('advanced_page_redirects')->updateOrInsert(['slug' => $oldSlug], ['page_id' => $page->id, 'created_at' => Carbon::now()]);
        });
    }

    public function pageIdOf(string $oldSlug): ?int
    {
        return $this->quietly(fn () => $this->db->table('advanced_page_redirects')->where('slug', $oldSlug)->value('page_id'));
    }

    /**
     * @return array<int, string>
     */
    public function oldSlugs(Page $page): array
    {
        return $this->quietly(fn () => $this->db->table('advanced_page_redirects')->where('page_id', $page->id)->orderByDesc('id')->pluck('slug')->all()) ?? [];
    }

    /**
     * @param array<int, string> $slugs
     */
    public function keepOnly(Page $page, array $slugs): void
    {
        $this->quietly(fn () => $this->db->table('advanced_page_redirects')->where('page_id', $page->id)->whereNotIn('slug', $slugs)->delete());
    }

    protected function quietly(callable $work): mixed
    {
        try {
            return $work();
        } catch (QueryException) {
            return null;
        }
    }
}
