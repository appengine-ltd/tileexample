<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Tile38Service;
use Illuminate\Console\Command;
use Throwable;

use function count;
use function pcntl_signal;
use function usleep;

class DemoSimulateCommand extends Command
{
    protected $signature = 'demo:simulate
        {--tick=750 : Milliseconds between fleet updates}
        {--once : Run a single tick and exit (for tests)}
        {--count=100000 : Maximum ticks before exiting}';

    protected $description = 'Move the simulated fleet through Tile38 in real time.';

    private bool $stopping = false;

    public function handle(Tile38Service $tile38): int
    {
        $this->installSignalHandlers();

        $tile38->ensureReady();

        $state = $this->hydrate($tile38);

        $this->line(sprintf('Simulating %d devices against Tile38 at <fg=cyan>%s:%s</>.', count($state['devices']), config('tile38.host'), config('tile38.port')));
        $this->line('Fences: '.implode(', ', array_map(static fn (array $f): string => $f['name'], config('scenario.fences'))));

        $tick = (int) $this->option('tick');
        $limit = $this->option('once') ? 1 : (int) $this->option('count');

        for ($tickNo = 1; $tickNo <= $limit && ! $this->stopping; $tickNo++) {
            $started = microtime(true);

            try {
                $moved = $tile38->moveFleet($state);
            } catch (Throwable $e) {
                $this->error('Tile38 unavailable: '.$e->getMessage());

                return self::FAILURE;
            }

            $elapsedMs = (int) round((microtime(true) - $started) * 1000);
            $sleep = max(0, $tick - $elapsedMs);

            if (! $this->option('once')) {
                $this->line(sprintf(
                    'tick %d | moved %d | %dms',
                    $tickNo,
                    $moved,
                    $elapsedMs,
                ));
            }

            if ($sleep > 0) {
                usleep($sleep * 1000);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Build the in-memory fleet state, resuming from Tile38 where possible.
     *
     * @return array{devices: array<int, array<string, mixed>>}
     */
    private function hydrate(Tile38Service $tile38): array
    {
        $live = $tile38->fleetObjects();
        $byId = [];

        foreach ($live as $object) {
            $byId[$object['id']] = [$object['coordinates'][1], $object['coordinates'][0]];
        }

        $devices = [];

        foreach (config('scenario.devices') as $device) {
            $route = $device['route'];
            $position = $byId[$device['id']] ?? $route[0];

            $index = 0;
            $nearest = PHP_FLOAT_MAX;

            foreach ($route as $i => $waypoint) {
                $distance = hypot($waypoint[0] - $position[0], $waypoint[1] - $position[1]);

                if ($distance < $nearest) {
                    $nearest = $distance;
                    $index = $i;
                }
            }

            $devices[] = [
                'id' => $device['id'],
                'type' => $device['type'],
                'route' => $route,
                'index' => $index,
                'dir' => 1,
                'speed' => $device['speed'],
                'battery' => $device['battery'],
                'lat' => $position[0],
                'lng' => $position[1],
                'heading' => 0,
            ];
        }

        return ['devices' => $devices];
    }

    private function installSignalHandlers(): void
    {
        if (! function_exists('pcntl_signal')) {
            return;
        }

        pcntl_signal(SIGINT, fn (): bool => $this->requestStop());
        pcntl_signal(SIGTERM, fn (): bool => $this->requestStop());
    }

    private function requestStop(): bool
    {
        $this->stopping = true;

        return true;
    }
}
