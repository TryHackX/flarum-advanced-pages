<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'icon' => ['string', 'length' => 100, 'nullable' => true],
]);
