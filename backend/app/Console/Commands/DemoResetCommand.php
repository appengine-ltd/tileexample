<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Tile38Service;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Reset Tile38 demo data and reseed everything.';

    public function handle(Tile38Service $tile38): int
    {
        $tile38->seed();

        $this->info('Demo reset complete: geofences, webhooks and fleet recreated.');

        return self::SUCCESS;
    }
}
