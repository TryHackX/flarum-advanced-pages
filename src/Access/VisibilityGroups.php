<?php

namespace TryHackX\AdvancedPages\Access;

use Flarum\Group\Group;
use Flarum\User\User;

final class VisibilityGroups
{
    /**
     * @return list<int>
     */
    public static function of(User $actor): array
    {
        if ($actor->isGuest()) {
            return [Group::GUEST_ID];
        }

        $ids = array_map('intval', $actor->permissionGroupIds());

        if (! in_array(Group::MEMBER_ID, $ids, true)) {
            return [Group::GUEST_ID];
        }

        return array_values(array_unique(array_diff($ids, [Group::GUEST_ID])));
    }
}
