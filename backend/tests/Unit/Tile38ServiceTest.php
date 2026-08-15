<?php

declare(strict_types=1);

use App\Services\Tile38Service;
use Ronappleton\Tile38PhpClient\Clients\Tile38;
use Tests\Support\RedisStub;

function service(RedisStub $redis): Tile38Service
{
    $client = new Tile38('', 0, null, 0.0, null, 0, 0.0, $redis);

    return new Tile38Service($client, config('scenario'));
}

test('setDevice writes a SET with telemetry fields', function () {
    $redis = new RedisStub;
    $tile38 = service($redis);

    $tile38->setDevice('drone-01', 39.7465, -104.996, ['battery' => 68.4, 'type' => 'drone']);

    expect($redis->recordedCommands)->toHaveCount(1);
    $recorded = $redis->recordedCommands[0];
    $command = array_shift($recorded);
    $key = array_shift($recorded);
    $id = array_shift($recorded);
    $rest = $recorded;

    expect($command)->toBe('SET')
        ->and($key)->toBe('fleet')
        ->and($id)->toBe('drone-01')
        ->and($rest)->toContain('FIELD', 'battery', '68.4')
        ->and($rest)->toContain('FIELD', 'type', 'drone')
        ->and($rest)->toContain('POINT', '39.7465', '-104.996');
});

test('count parses the SCAN COUNT JSON response', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":true,"count":7,"cursor":0}';

    expect(service($redis)->count())->toBe(7);
});

test('health resolves a healthy response', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":true}';

    expect(service($redis)->health())->toBeTrue();
});

test('health reports an unhealthy response', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":false,"err":"internal server error"}';

    expect(service($redis)->health())->toBeFalse();
});

test('fleetObjects zips the fields header onto each object', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":true,"fields":["battery","type"],"objects":['
        .'{"id":"drone-01","object":{"type":"Point","coordinates":[-104.996,39.7465]},"fields":[68,"drone"]}'
        .']}';

    $objects = service($redis)->fleetObjects();

    expect($objects)->toHaveCount(1)
        ->and($objects[0]['id'])->toBe('drone-01')
        ->and($objects[0]['coordinates'])->toBe([-104.996, 39.7465])
        ->and($objects[0]['fields'])->toBe(['battery' => 68, 'type' => 'drone']);
});

test('searchNearby normalises the POINTS reply into lng/lat with distance', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":true,"fields":["type"],"points":['
        .'{"id":"courier-01","point":{"lat":39.7415,"lon":-104.991},"distance":262.65,"fields":["courier"]}'
        .']}';

    $result = service($redis)->searchNearby(39.7392, -104.9903, 1000);

    expect($result['command'])->toBe('NEARBY')
        ->and($result['results'][0]['coordinates'])->toBe([-104.991, 39.7415])
        ->and($result['results'][0]['distance'])->toBe(262.65)
        ->and($result['results'][0]['fields'])->toBe(['type' => 'courier']);
});

test('fenceGeojson converts lat/lng rings to GeoJSON polygons', function () {
    $redis = new RedisStub;
    $fences = service($redis)->fenceGeojson();

    expect($fences)->toHaveCount(3);
    $depot = $fences[0];

    expect($depot['name'])->toBe('depot')
        ->and($depot['geojson']['geometry']['type'])->toBe('Polygon')
        ->and($depot['geojson']['geometry']['coordinates'][0][0])->toBe([-105.0, 39.7488]);
});

test('hooks returns the parsed hook list', function () {
    $redis = new RedisStub;
    $redis->response = '{"ok":true,"hooks":[{"name":"fence-depot","key":"fleet","endpoints":["http://app:8000/api/hooks/tile38"]}]}';

    $hooks = service($redis)->hooks();

    expect($hooks)->toHaveCount(1)
        ->and($hooks[0]['name'])->toBe('fence-depot');
});
