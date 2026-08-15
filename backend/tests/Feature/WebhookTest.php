<?php

declare(strict_types=1);

use App\Events\FenceEvent;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Event;

test('the Tile38 webhook receives a fence event and broadcasts it', function () {
    Event::fake([FenceEvent::class]);

    $this->postJson('/api/hooks/tile38', [
        [
            'command' => 'within',
            'hook' => 'fence-delivery',
            'key' => 'fleet',
            'detect' => 'enter',
            'id' => 'courier-01',
            'object' => ['type' => 'Point', 'coordinates' => [-104.981, 39.731]],
            'fields' => ['type' => 'courier'],
        ],
    ])->assertOk()->assertJson(['ok' => true]);

    Event::assertDispatched(FenceEvent::class, function (FenceEvent $event) {
        return $event->device === 'courier-01'
            && $event->fence === 'fence-delivery'
            && $event->action === 'enter'
            && $event->coordinates === [-104.981, 39.731];
    });
});

test('the webhook ignores payloads without an id', function () {
    Event::fake([FenceEvent::class]);

    $this->postJson('/api/hooks/tile38', [
        ['command' => 'sethook', 'hook' => 'fence-depot'],
    ])->assertOk();

    Event::assertNotDispatched(FenceEvent::class);
});

test('the webhook is exempt from CSRF verification', function () {
    $this->withoutMiddleware(VerifyCsrfToken::class)
        ->postJson('/api/hooks/tile38', [])
        ->assertOk();
});
