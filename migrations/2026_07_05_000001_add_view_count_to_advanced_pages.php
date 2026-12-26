<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'view_count' => ['integer', 'unsigned' => true, 'default' => 0],
]);
