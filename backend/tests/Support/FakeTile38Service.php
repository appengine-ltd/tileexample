<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Tile38Service;
use Ronappleton\Tile38PhpClient\Clients\Tile38;

/**
 * Deterministic stand-in for Tile38Service used by feature tests.
 *
 * Returns canned fleet/fence/search data without touching a server.
 */
class FakeTile38Service extends Tile38Service
{
    public function __construct()
    {
        // Intentionally do not construct the parent; the overrides below never
        // touch the real Tile38 client.
    }

    public function health(): bool
    {
        return true;
    }

    public function info(): array
    {
        return [
            'tile38_version' => '1.38.0',
            'uptime_in_seconds' => 1234,
            'used_memory' => 1_234_567,
            'connected_clients' => 3,
        ];
    }

    public function stats(): array
    {
        return ['num_objects' => 10];
    }

    public function hooks(): array
    {
        return [
            [
                'name' => 'fence-depot',
                'key' => 'fleet',
                'endpoints' => ['http://app:8000/api/hooks/tile38'],
            ],
        ];
    }

    public function count(): int
    {
        return 10;
    }

    public function center(): array
    {
        return ['lat' => 39.7392, 'lng' => -104.9903];
    }

    public function fleetObjects(): array
    {
        return [
            ['id' => 'truck-01', 'coordinates' => [-104.996, 39.7465], 'fields' => ['battery' => 84, 'type' => 'truck', 'speed_kmh' => 40, 'heading' => 90]],
            ['id' => 'drone-01', 'coordinates' => [-104.988, 39.744], 'fields' => ['battery' => 68, 'type' => 'drone', 'speed_kmh' => 80, 'heading' => 10]],
        ];
    }

    public function fenceGeojson(): array
    {
        return [
            [
                'name' => 'depot',
                'label' => 'Depot',
                'color' => '#2dd4bf',
                'geojson' => [
                    'type' => 'Feature',
                    'properties' => ['name' => 'depot'],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[[-104.99, 39.74], [-104.98, 39.74], [-104.98, 39.75], [-104.99, 39.75], [-104.99, 39.74]]],
                    ],
                ],
            ],
        ];
    }

    public function searchNearby(float $lat, float $lng, float $radius): array
    {
        return [
            'ok' => true,
            'command' => 'NEARBY',
            'results' => [
                ['id' => 'drone-01', 'coordinates' => [-104.988, 39.744], 'distance' => 120.5, 'fields' => []],
            ],
        ];
    }

    public function searchWithin(float $south, float $west, float $north, float $east): array
    {
        return [
            'ok' => true,
            'command' => 'WITHIN',
            'results' => [
                ['id' => 'truck-01', 'coordinates' => [-104.99, 39.745], 'distance' => 90.0, 'fields' => []],
            ],
        ];
    }

    public function searchIntersects(float $lat, float $lng, float $radius): array
    {
        return [
            'ok' => true,
            'command' => 'INTERSECTS',
            'results' => [
                ['id' => 'drone-01', 'coordinates' => [-104.988, 39.744], 'distance' => 50.0, 'fields' => []],
            ],
        ];
    }
}
