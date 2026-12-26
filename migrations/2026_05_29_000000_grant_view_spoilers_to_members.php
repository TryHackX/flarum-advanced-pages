<?php

use Flarum\Database\Migration;
use Flarum\Group\Group;

return Migration::addPermissions([
    'advancedPages.viewSpoilers' => Group::MEMBER_ID,
]);
