<?php

namespace TryHackX\AdvancedPages\Event;

use Flarum\User\User;

class PagesReordered
{
    /**
     * @param array<int, int> $pageIds
     */
    public function __construct(public array $pageIds, public User $actor)
    {
    }
}
