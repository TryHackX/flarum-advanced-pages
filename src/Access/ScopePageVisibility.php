<?php

namespace TryHackX\AdvancedPages\Access;

use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

class ScopePageVisibility
{
    public function __invoke(User $actor, Builder $query): void
    {
        if ($actor->hasPermission('advancedPages.manage')) {
            return;
        }

        $query->where(function (Builder $query) use ($actor): void {
            $query->where(function (Builder $query) use ($actor): void {
                $query->where('is_published', true)
                    ->where('is_hidden', false)
                    ->when($actor->isGuest(), fn (Builder $query) => $query->where('is_restricted', false))
                    ->where(function (Builder $query) use ($actor): void {
                        $query->whereNull('visible_groups')->orWhere('visible_groups', '[]');

                        foreach (VisibilityGroups::of($actor) as $groupId) {
                            $query->orWhereJsonContains('visible_groups', (int) $groupId);
                        }
                    });
            });

            if ($actor->id) {
                $query->orWhere('user_id', $actor->id);
            }
        });
    }
}
