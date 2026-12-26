<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

return Migration::createTable('advanced_page_revisions', function (Blueprint $table) {
    $table->increments('id');
    $table->unsignedInteger('page_id');
    $table->string('title', 200);
    $table->string('content_type', 20);
    $table->mediumText('content');
    $table->unsignedInteger('user_id')->nullable();
    $table->dateTime('created_at')->nullable();

    $table->foreign('page_id')->references('id')->on('advanced_pages')->cascadeOnDelete();
});
