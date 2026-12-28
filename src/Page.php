<?php

namespace TryHackX\AdvancedPages;

use Flarum\Database\AbstractModel;
use Flarum\Database\ScopeVisibilityTrait;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $icon
 * @property string $content
 * @property string $content_type
 * @property bool $is_published
 * @property bool $is_hidden
 * @property bool $is_restricted
 * @property bool $allow_scripts
 * @property string|null $meta_description
 * @property string $newline_mode
 * @property array|null $visible_groups
 * @property int|null $parent_id
 * @property int $position
 * @property string|null $breadcrumbs_css
 * @property bool $is_pinned
 * @property string|null $pinned_icon
 * @property string|null $pinned_label
 * @property int $view_count
 * @property bool $redirect_immediate
 * @property int|null $user_id
 * @property int|null $edit_user_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class Page extends AbstractModel
{
    use ScopeVisibilityTrait;

    public const LEVELS_PER_QUERY = 5;

    protected $table = 'advanced_pages';

    public $timestamps = true;

    protected $casts = [
        'is_published' => 'boolean',
        'is_hidden' => 'boolean',
        'is_restricted' => 'boolean',
        'allow_scripts' => 'boolean',
        'visible_groups' => 'array',
        'position' => 'integer',
        'is_pinned' => 'boolean',
        'view_count' => 'integer',
        'redirect_immediate' => 'boolean',
        'show_navigation' => 'boolean',
        'no_index' => 'boolean',
        'user_id' => 'integer',
        'parent_id' => 'integer',
    ];

    protected ?array $ancestorChainCache = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function editUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edit_user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    /**
     * @return array<int, int> the ids of every page below this one
     */
    public function descendantIds(): array
    {
        $childrenOf = static::query()->whereNotNull('parent_id')->pluck('parent_id', 'id')->mapToGroups(fn ($parent, $id): array => [(int) $parent => (int) $id]);
        $found = [];
        $next = [(int) $this->id];

        while ($next) {
            $next = array_diff($childrenOf->only($next)->flatten()->all(), $found, [(int) $this->id]);
            array_push($found, ...$next);
        }

        return $found;
    }

    /**
     * Reads these pages together with the pages above them, LEVELS_PER_QUERY levels in one query: every join climbs one level
     * by the primary key. It is not a recursive query, because MySQL 5.7, which Flarum still supports, does not know them.
     *
     * @param Builder<self> $query
     * @param array<int, int> $ids
     */
    public function scopeWithPagesAbove(Builder $query, array $ids): void
    {
        $base = $query->getQuery();
        $way = $base->newQuery()->from('advanced_pages as level_1')->whereIn('level_1.id', $ids)->select('level_1.id as step_1');

        for ($level = 2; $level <= self::LEVELS_PER_QUERY; $level++) {
            $way->leftJoin("advanced_pages as level_$level", "level_$level.id", '=', 'level_'.($level - 1).'.parent_id')->addSelect("level_$level.id as step_$level");
        }

        $steps = array_map(fn (int $level) => $base->raw($base->getGrammar()->wrap("way.step_$level")), range(1, self::LEVELS_PER_QUERY));
        $query->joinSub($way, 'way', fn (JoinClause $join) => $join->whereIn('advanced_pages.id', $steps));
    }

    /**
     * @return Page[] from the top of the tree down to the parent
     */
    public function ancestors(): array
    {
        return $this->ancestorChain();
    }

    public function rootPage(): Page
    {
        $chain = $this->ancestorChain();

        return $chain[0] ?? $this;
    }

    /**
     * One query is enough here: the loop asks again only when the tree is deeper than LEVELS_PER_QUERY levels.
     *
     * @return Page[]
     */
    protected function ancestorChain(): array
    {
        if ($this->ancestorChainCache !== null) {
            return $this->ancestorChainCache;
        }

        $chain = [];
        $seen = [(int) $this->id => true];
        $read = new Collection();
        $parentId = $this->parent_id;

        while ($parentId !== null && ! isset($seen[$parentId])) {
            $read = $read->has($parentId) ? $read : static::query()->withPagesAbove([$parentId])->get(['advanced_pages.*'])->keyBy('id');

            if (! $parent = $read->get($parentId)) {
                break;
            }

            $seen[$parentId] = true;
            array_unshift($chain, $parent);
            $parentId = $parent->parent_id;
        }

        return $this->ancestorChainCache = $chain;
    }
}
