<?php

namespace App\Console\Commands;

use App\Support\Badges;
use Illuminate\Console\Command;

class MonthlyAwards extends Command
{
    protected $signature = 'zirak:monthly-awards';

    protected $description = "Name last month's three outstanding students";

    public function handle(): int
    {
        $this->info('Students of the month: '.count(Badges::awardMonth()).' awarded.');

        return self::SUCCESS;
    }
}
