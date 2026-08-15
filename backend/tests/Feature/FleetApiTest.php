<?php

declare(strict_types=1);

use App\Services\Tile38Service;
use Tests\Support\FakeTile38Service;

beforeEach(function () {
    $this->app->singleton(Tile38Service::class, fn () => new FakeTile38Service);
});

test('fleet index returns live devices, fences and server stats', function () {
    $this->getJson('/api/fleet')
        ->assertOk()
        ->assertJsonStructure([
            'ok', 'count', 'devices', 'fences', 'hooks', 'center', 'server' => ['version'],
        ])
        ->assertJsonPath('server.version', '1.38.0');
});

test('nearby search returns ordered results', function () {
    $this->postJson('/api/fleet/search', [
        'type' => 'nearby',
        'lat' => 39.7392,
        'lng' => -104.9903,
        'radius' => 1500,
    ])->assertOk()
        ->assertJsonPath('command', 'NEARBY')
        ->assertJsonPath('results.0.id', 'drone-01')
        ->assertJsonPath('results.0.distance', 120.5);
});

test('within search requires a bounds array', function () {
    $this->postJson('/api/fleet/search', [
        'type' => 'within',
    ])->assertUnprocessable();
});

test('intersects search returns results', function () {
    $this->postJson('/api/fleet/search', [
        'type' => 'intersects',
        'lat' => 39.7392,
        'lng' => -104.9903,
        'radius' => 800,
    ])->assertOk()
        ->assertJsonPath('command', 'INTERSECTS');
});

test('scan search returns the whole fleet', function () {
    $this->postJson('/api/fleet/search', [
        'type' => 'scan',
    ])->assertOk()
        ->assertJsonPath('command', 'SCAN')
        ->assertJsonCount(2, 'results');
});
