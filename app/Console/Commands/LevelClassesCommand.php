<?php

namespace App\Console\Commands;

use App\Services\LevelClasses;
use Illuminate\Console\Command;

class LevelClassesCommand extends Command
{
    protected $signature = 'zirak:level-classes';

    protected $description = 'Give every AI level its own class and enrol the people who were waiting for it';

    public function handle(LevelClasses $classes): int
    {
        $this->info('Level classes: '.$classes->ensure().' created.');

        return self::SUCCESS;
    }
}
