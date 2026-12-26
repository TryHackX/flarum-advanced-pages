<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->table('advanced_pages', function (Blueprint $table) {
            $table->boolean('allow_scripts')->default(false);
        });

        $schema->getConnection()
            ->table('advanced_pages')
            ->whereIn('content_type', ['html', 'php'])
            ->update(['allow_scripts' => true]);
    },
    'down' => function (Builder $schema) {
        $schema->table('advanced_pages', function (Blueprint $table) {
            $table->dropColumn('allow_scripts');
        });
    },
];
