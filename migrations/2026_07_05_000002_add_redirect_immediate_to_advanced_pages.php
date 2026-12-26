<?php

use Flarum\Database\Migration;

return Migration::addColumns('advanced_pages', [
    'redirect_immediate' => ['boolean', 'default' => true],
]);
