<?php

declare(strict_types=1);

use App\Services\Tile38Service;
use Ronappleton\Tile38PhpClient\Clients\Tile38;

/**
 * Real round-trips against the compose Tile38 instance. Skips when no server
 * is reachable (e.g. when the suite is run outside Docker).
 */
beforeEach(function () {
    $host = (string) config('tile38.host');
    $port = (int) config('tile38.port');

    if (! @fsockopen($host, $port, $errno, $errstr, 1.0)) {
        $this->markTestSkipped("Tile38 at {$host}:{$port} is not reachable.");
    }

    $this->service = app(Tile38Service::class);
    $this->prefix = 'it'.substr(md5((string) random_int(0, PHP_INT_MAX)), 0, 8);
});

test('health and info round-trip', function () {
    expect($this->service->health())->toBeTrue();

    $info = $this->service->info();

    expect($info)->toHaveKey('tile38_version');
});

test('a device can be written and found by nearby search', function () {
    $id = $this->prefix.'-drone';

    $this->service->setDevice($id, 39.7465, -104.996, ['type' => 'drone', 'battery' => 80]);

    $found = $this->service->searchNearby(39.7465, -104.996, 250);

    expect($found['ok'])->toBeTrue()
        ->and(collect($found['results'])->pluck('id'))->toContain($id);
});

test('scan returns written objects with telemetry fields', function () {
    $id = $this->prefix.'-truck';

    $this->service->setDevice($id, 39.74, -104.99, ['type' => 'truck', 'speed_kmh' => 55]);

    $objects = collect($this->service->fleetObjects());

    $match = $objects->firstWhere('id', $id);

    expect($match)->not->toBeNull()
        ->and($match['fields']['type'])->toBe('truck')
        ->and((float) $match['fields']['speed_kmh'])->toBe(55.0);
});

test('geofence webhook can be created and listed, then cleaned up', function () {
    $fence = [
        'name' => $this->prefix.'-fence',
        'ring' => [
            [39.7488, -105.0000], [39.7488, -104.9905],
            [39.7445, -104.9890], [39.7422, -104.9960], [39.7488, -105.0000],
        ],
    ];

    $this->service->setFence($fence);

    $hooks = collect($this->service->hooks());
    $hook = $hooks->firstWhere('name', "fence-{$fence['name']}");

    expect($hook)->not->toBeNull()
        ->and($hook['endpoints'])->toContain(config('tile38.webhook_url'));

    // Cleanup so the suite is idempotent.
    app(Tile38::class)->delhook("fence-{$fence['name']}")->execute();
});
