<?php

namespace TryHackX\AdvancedPages;

use Carbon\Carbon;
use Flarum\Http\RequestUtil;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\QueryException;
use Jaybizzle\CrawlerDetect\CrawlerDetect;
use Psr\Http\Message\ServerRequestInterface;

class ViewCounter
{
    protected const AGAIN_AFTER = 1800;
    protected const SESSION_KEY = 'advancedPages.viewed';
    public const KEEP_DAYS = 90;

    public function __construct(protected ConnectionInterface $db, protected CrawlerDetect $robots)
    {
    }

    public function count(Page $page, ServerRequestInterface $request): void
    {
        $agent = $request->getHeaderLine('User-Agent');

        if ($request->getMethod() !== 'GET' || RequestUtil::getActor($request)->isAdmin() || $agent === '' || $this->robots->isCrawler($agent)) {
            return;
        }

        $session = $request->getAttribute('session');
        $now = time();
        $seen = array_filter((array) $session?->get(self::SESSION_KEY, []), fn ($at): bool => is_int($at) && $now - $at < self::AGAIN_AFTER);

        if (isset($seen[$page->id])) {
            return;
        }

        $session?->put(self::SESSION_KEY, array_slice($seen, -50, null, true) + [$page->id => $now]);

        $this->db->table('advanced_pages')->where('id', $page->id)->update(['view_count' => new Expression('view_count + 1')]);

        try {
            $this->db->table('advanced_page_views')->upsert(
                [['page_id' => $page->id, 'day' => Carbon::now()->toDateString(), 'views' => 1]],
                ['page_id', 'day'],
                ['views' => new Expression($this->db->getQueryGrammar()->wrapTable('advanced_page_views').'.views + 1')]
            );
        } catch (QueryException) {
        }
    }

    public function forgetOldDays(): int
    {
        return $this->db->table('advanced_page_views')->where('day', '<', Carbon::now()->subDays(self::KEEP_DAYS)->toDateString())->delete();
    }
}
