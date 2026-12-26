<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('advanced_page_redirects', function (Blueprint $table) {
    $table->increments('id');
    $table->string('slug', 200)->unique();
    $table->unsignedInteger('page_id');
    $table->dateTime('created_at')->nullable();

    $table->foreign('page_id')->references('id')->on('advanced_pages')->cascadeOnDelete();
});
