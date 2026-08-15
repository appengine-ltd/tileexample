<?php

declare(strict_types=1);

use App\Services\Tile38Service;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeTile38Service;

beforeEach(function () {
    $this->app->singleton(Tile38Service::class, fn () => new FakeTile38Service);
});

test('the showcase page renders the console with initial fleet data', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Showcase')
            ->has('initial.devices', 2)
            ->has('initial.fences', 1)
            ->where('initial.ok', true)
            ->where('initial.count', 10)
            ->where('initial.tile38_version', '1.38.0'));
});

test('the showcase page resolves through the API namespace', function () {
    $this->getJson('/api/fleet')
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'count' => 10,
        ])
        ->assertJsonPath('devices.0.id', 'truck-01');
});
