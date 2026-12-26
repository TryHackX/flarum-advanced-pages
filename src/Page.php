<?php

namespace TryHackX\AdvancedPages;

use Flarum\Database\AbstractModel;
use Flarum\Database\ScopeVisibilityTrait;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @return Page[]
     */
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
     * @return Page[]
     */
    protected function ancestorChain(): array
    {
        if ($this->ancestorChainCache !== null) {
            return $this->ancestorChainCache;
        }

        if ($this->parent_id === null) {
            return $this->ancestorChainCache = [];
        }

        $parentOf = static::query()->pluck('parent_id', 'id')->all();

        $ids = [];
        $seen = [(int) $this->id => true];
        $cursor = (int) $this->parent_id;

        while (! isset($seen[$cursor])) {
            $seen[$cursor] = true;
            array_unshift($ids, $cursor);

            $next = $parentOf[$cursor] ?? null;
            if ($next === null) {
                break;
            }
            $cursor = (int) $next;
        }

        if (! $ids) {
            return $this->ancestorChainCache = [];
        }

        $byId = static::query()->findMany($ids)->keyBy('id');

        $chain = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $chain[] = $byId[$id];
            }
        }

        return $this->ancestorChainCache = $chain;
    }
}
