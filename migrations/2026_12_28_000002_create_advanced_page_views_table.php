<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('advanced_page_views', function (Blueprint $table) {
    $table->unsignedInteger('page_id');
    $table->date('day');
    $table->unsignedInteger('views')->default(0);

    $table->primary(['page_id', 'day']);
    $table->foreign('page_id')->references('id')->on('advanced_pages')->cascadeOnDelete();
});
