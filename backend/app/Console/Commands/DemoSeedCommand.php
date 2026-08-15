<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Tile38Service;
use Illuminate\Console\Command;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed {--force : Reset before seeding}';

    protected $description = 'Create the demo geofences, webhooks and seed the fleet.';

    public function handle(Tile38Service $tile38): int
    {
        if ($this->option('force')) {
            $tile38->reset();
        }

        $tile38->seed();

        $fences = $tile38->hooks();
        $this->info(sprintf('Created %d geofence webhooks.', count($fences)));

        foreach ($fences as $fence) {
            $endpoint = $fence['endpoints'][0] ?? $fence['endpoint'] ?? '?';
            $this->line(sprintf('  <fg=cyan>%s</> -> <fg=gray>%s</>', $fence['name'] ?? '?', $endpoint));
        }

        $this->info(sprintf('Seeded %d devices into key "fleet".', $tile38->count()));

        return self::SUCCESS;
    }
}
