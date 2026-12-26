<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'show_navigation' => ['boolean', 'default' => false],
    'og_image' => ['string', 'length' => 500, 'nullable' => true],
    'no_index' => ['boolean', 'default' => false],
]);
