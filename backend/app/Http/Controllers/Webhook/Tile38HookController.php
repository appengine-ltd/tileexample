<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Events\FenceEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use function array_is_list;
use function is_array;
use function is_string;

class Tile38HookController
{
    public function __invoke(Request $request): JsonResponse
    {
        $decoded = json_decode((string) $request->getContent(), true);

        /** @var array<int, mixed> $events */
        $events = is_array($decoded) && array_is_list($decoded) ? $decoded : [$decoded];

        foreach ($events as $event) {
            if (! is_array($event) || ! isset($event['id'])) {
                continue;
            }

            /** @var array{
             *     id: string,
             *     hook?: string,
             *     detect?: string,
             *     object?: array{coordinates?: array<int, float>},
             *     fields?: array<string, mixed>
             * } $event
             */
            $coords = $event['object']['coordinates'] ?? null;
            $type = $event['fields']['type'] ?? 'device';

            FenceEvent::dispatch(
                device: (string) $event['id'],
                fence: (string) ($event['hook'] ?? 'unknown'),
                action: (string) ($event['detect'] ?? 'unknown'),
                coordinates: $coords ?? [0.0, 0.0],
                type: is_string($type) ? $type : 'device',
            );
        }

        return response()->json(['ok' => true]);
    }
}
