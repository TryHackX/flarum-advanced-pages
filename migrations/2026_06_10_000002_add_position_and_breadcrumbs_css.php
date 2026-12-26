<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'position' => ['integer', 'default' => 0],
    'breadcrumbs_css' => ['text', 'nullable' => true],
]);
