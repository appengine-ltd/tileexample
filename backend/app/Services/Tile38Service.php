<?php

declare(strict_types=1);

namespace App\Services;

use const JSON_THROW_ON_ERROR;

use RonAppleton\GeoJson\Enums\GeoJsonType;
use RonAppleton\GeoJson\Objects\Factory;
use RonAppleton\GeoJson\Objects\Point as GeoPoint;
use RonAppleton\GeoJson\Objects\Polygon as GeoPolygon;
use Ronappleton\Tile38PhpClient\Clients\Tile38;
use Ronappleton\Tile38PhpClient\Commands\Objects\Bounds;
use Ronappleton\Tile38PhpClient\Commands\Objects\Circle;
use Ronappleton\Tile38PhpClient\Commands\Objects\GeoJson;
use Ronappleton\Tile38PhpClient\Commands\Objects\Point;

use function array_map;
use function count;
use function hypot;
use function json_decode;
use function max;
use function round;

class Tile38Service
{
    /**
     * @param array{
     *     key: string,
     *     center: array{lat: float, lng: float},
     *     fences: array<int, array{name: string, label: string, color: string, ring: array<int, array{0: float, 1: float}>}>,
     *     devices: array<int, array{id: string, type: string, speed: float, battery: float, route: array<int, array{0: float, 1: float}>}>
     * } $scenario
     */
    public function __construct(
        private readonly Tile38 $client,
        private readonly array $scenario,
    ) {}

    public function client(): Tile38
    {
        return $this->client;
    }

    /**
     * @return array{
     *     key: string,
     *     center: array{lat: float, lng: float},
     *     fences: array<int, array{name: string, label: string, color: string, ring: array<int, array{0: float, 1: float}>}>,
     *     devices: array<int, array{id: string, type: string, speed: float, battery: float, route: array<int, array{0: float, 1: float}>}>
     * }
     */
    public function scenario(): array
    {
        return $this->scenario;
    }

    /**
     * @return array{lat: float, lng: float}
     */
    public function center(): array
    {
        return $this->scenario['center'];
    }

    public function key(): string
    {
        return $this->scenario['key'];
    }

    /**
     * Fence polygons as GeoJSON (coordinates are [lng, lat]).
     *
     * @return array<int, array{name: string, label: string, color: string, geojson: array<string, mixed>}>
     */
    public function fenceGeojson(): array
    {
        return array_map(
            static fn (array $fence): array => [
                'name' => $fence['name'],
                'label' => $fence['label'],
                'color' => $fence['color'],
                'geojson' => [
                    'type' => 'Feature',
                    'properties' => ['name' => $fence['name'], 'label' => $fence['label'], 'color' => $fence['color']],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [
                            array_map(
                                static fn (array $p): array => [$p[1], $p[0]],
                                $fence['ring'],
                            ),
                        ],
                    ],
                ],
            ],
            $this->scenario['fences'],
        );
    }

    public function health(): bool
    {
        try {
            return (bool) ($this->decode((string) $this->client->healthz()->execute())['ok'] ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function info(): array
    {
        try {
            $result = $this->decode((string) $this->client->info()->execute());

            return $result['info'] ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        try {
            $result = $this->decode((string) $this->client->stats($this->key())->execute());
        } catch (\Throwable) {
            return [];
        }

        return $result['stats'][0] ?? [];
    }

    /**
     * @return array<int, mixed>
     */
    public function hooks(): array
    {
        try {
            return $this->decode((string) $this->client->hooks('*')->execute())['hooks'] ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function count(): int
    {
        try {
            $result = $this->decode((string) $this->client->scan($this->key())->count()->execute());

            return (int) ($result['count'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Reset the demo: drop the key and every demo webhook.
     */
    public function reset(): void
    {
        try {
            $this->client->drop($this->key())->execute();
        } catch (\Throwable) {
            // key may not exist yet
        }

        foreach ($this->hooks() as $hook) {
            $name = $hook['name'] ?? null;

            if (is_string($name)) {
                try {
                    $this->client->delhook($name)->execute();
                } catch (\Throwable) {
                    // ignore
                }
            }
        }
    }

    /**
     * Idempotently create the fences (as geofence webhooks) and seed the fleet.
     */
    public function seed(): void
    {
        $this->reset();

        foreach ($this->scenario['fences'] as $fence) {
            $this->setFence($fence);
        }

        $this->seedDevices();
    }

    /**
     * Make sure fences and fleet exist without wiping anything that is already there.
     */
    public function ensureReady(): void
    {
        if (count($this->hooks()) === 0) {
            foreach ($this->scenario['fences'] as $fence) {
                $this->setFence($fence);
            }
        }

        if ($this->count() === 0) {
            $this->seedDevices();
        }
    }

    /**
     * Create a geofenced webhook for a fence. Every enter/exit/cross POSTs to Laravel.
     *
     * @param  array{name: string, ring: array<int, array{0: float, 1: float}>}  $fence
     */
    public function setFence(array $fence): void
    {
        $polygon = Factory::make(GeoJsonType::Polygon);

        if (! $polygon instanceof GeoPolygon) {
            throw new \RuntimeException('GeoJSON factory did not produce a Polygon.');
        }

        $ring = array_map(
            static function (array $p): GeoPoint {
                $point = Factory::make(GeoJsonType::Point);

                if (! $point instanceof GeoPoint) {
                    throw new \RuntimeException('GeoJSON factory did not produce a Point.');
                }

                return $point->setPoints($p[1], $p[0]);
            },
            $fence['ring'],
        );
        $polygon->setExteriorRing(...$ring);

        $this->client->sethook(
            "fence-{$fence['name']}",
            config('tile38.webhook_url'),
            'WITHIN',
            $this->key(),
            GeoJson::make($polygon),
        )
            ->fence()
            ->detect('enter,exit,cross')
            ->execute();
    }

    /**
     * Place every device at the start of its route.
     */
    public function seedDevices(): void
    {
        foreach ($this->scenario['devices'] as $device) {
            [$lat, $lng] = $device['route'][0];

            $this->setDevice($device['id'], $lat, $lng, [
                'type' => $device['type'],
                'speed_kmh' => 0,
                'battery' => $device['battery'],
                'heading' => 0,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function setDevice(string $id, float $lat, float $lng, array $fields): void
    {
        $command = $this->client->set($this->key(), $id, Point::make($lat, $lng));

        foreach ($fields as $name => $value) {
            $command->field($name, $value);
        }

        $command->execute();
    }

    /**
     * Advance the in-memory fleet state by one tick and write positions to Tile38.
     *
     * @param  array{devices: array<int, array<string, mixed>>}  $state
     */
    public function moveFleet(array &$state): int
    {
        foreach ($state['devices'] as $index => &$device) {
            $route = $device['route'];
            $target = $route[$device['index']];

            $dx = $target[0] - $device['lat'];
            $dy = $target[1] - $device['lng'];
            $distance = hypot($dx, $dy);
            $step = $device['speed'];

            if ($distance <= $step) {
                $device['lat'] = $target[0];
                $device['lng'] = $target[1];

                $device['index'] += $device['dir'];

                if ($device['index'] >= count($route)) {
                    $device['dir'] = -1;
                    $device['index'] = count($route) - 2;
                } elseif ($device['index'] < 0) {
                    $device['dir'] = 1;
                    $device['index'] = 1;
                }
            } else {
                $device['lat'] += $dx / $distance * $step;
                $device['lng'] += $dy / $distance * $step;
            }

            $device['battery'] = max(0.0, $device['battery'] - 0.0015);
            $device['heading'] = (float) rad2deg(atan2($dy, $dx)) + 180.0;

            $this->setDevice($device['id'], (float) $device['lat'], (float) $device['lng'], [
                'type' => $device['type'],
                'speed_kmh' => (float) round($step * 111_320.0 / 0.75),
                'battery' => round((float) $device['battery'], 1),
                'heading' => round((float) $device['heading'], 1),
            ]);
        }

        return count($state['devices']);
    }

    /**
     * Read the current fleet positions straight back out of Tile38.
     *
     * @return array<int, array{id: string, coordinates: array{0: float, 1: float}, fields: array<string, mixed>}>
     */
    public function fleetObjects(): array
    {
        $result = $this->decode((string) $this->client->scan($this->key())->objects()->execute());
        $header = $result['fields'] ?? [];

        return array_map(static function (array $object) use ($header): array {
            $geometry = $object['object'] ?? [];
            $coordinates = $geometry['coordinates'] ?? [0.0, 0.0];
            $values = $object['fields'] ?? [];

            return [
                'id' => (string) ($object['id'] ?? ''),
                'coordinates' => [$coordinates[0] ?? 0.0, $coordinates[1] ?? 0.0],
                'fields' => array_combine($header, $values) ?: [],
            ];
        }, $result['objects'] ?? []);
    }

    /**
     * @return array{ok: bool, results: array<int, array<string, mixed>>, command: string}
     */
    public function searchNearby(float $lat, float $lng, float $radius): array
    {
        $result = $this->decode((string) $this->client->nearby($this->key(), Point::make($lat, $lng, $radius))
            ->limit(100)
            ->distance()
            ->points()
            ->execute());

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'command' => 'NEARBY',
            'results' => $this->normalisePoints($result),
        ];
    }

    /**
     * @return array{ok: bool, results: array<int, array<string, mixed>>, command: string}
     */
    public function searchWithin(float $southLat, float $westLng, float $northLat, float $eastLng): array
    {
        $result = $this->decode((string) $this->client->within($this->key(), Bounds::make($southLat, $westLng, $northLat, $eastLng))
            ->limit(100)
            ->distance()
            ->points()
            ->execute());

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'command' => 'WITHIN',
            'results' => $this->normalisePoints($result),
        ];
    }

    /**
     * @return array{ok: bool, results: array<int, array<string, mixed>>, command: string}
     */
    public function searchIntersects(float $lat, float $lng, float $radius): array
    {
        $result = $this->decode((string) $this->client->intersects($this->key(), Circle::make($lat, $lng, $radius))
            ->limit(100)
            ->distance()
            ->points()
            ->execute());

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'command' => 'INTERSECTS',
            'results' => $this->normalisePoints($result),
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<int, array<string, mixed>>
     */
    private function normalisePoints(array $result): array
    {
        $points = $result['points'] ?? [];
        $header = $result['fields'] ?? [];

        return array_map(static function (array $point) use ($header): array {
            $coords = $point['point'] ?? [];
            $values = $point['fields'] ?? [];

            return [
                'id' => (string) ($point['id'] ?? ''),
                'coordinates' => [(float) ($coords['lon'] ?? 0.0), (float) ($coords['lat'] ?? 0.0)],
                'distance' => $point['distance'] ?? null,
                'fields' => array_combine($header, $values) ?: [],
            ];
        }, $points);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(mixed $payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }

        if (! is_string($payload)) {
            return [];
        }

        $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
