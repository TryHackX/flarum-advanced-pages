<?php

namespace TryHackX\AdvancedPages\Console;

use Illuminate\Console\Command;
use TryHackX\AdvancedPages\ViewCounter;

class TidyCommand extends Command
{
    protected $signature = 'advancedpages:tidy';

    protected $description = 'Delete daily page views older than 90 days';

    public function handle(ViewCounter $views): int
    {
        $this->info('Deleted: '.$views->forgetOldDays().'.');

        return self::SUCCESS;
    }
}
