<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'is_pinned' => ['boolean', 'default' => false],
    'pinned_icon' => ['string', 'length' => 100, 'nullable' => true],
    'pinned_label' => ['string', 'length' => 100, 'nullable' => true],
]);
