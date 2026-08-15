<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Tile38Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

use function round;

class FleetController
{
    public function index(Tile38Service $tile38): JsonResponse
    {
        $info = $tile38->info();

        return response()->json([
            'ok' => $tile38->health(),
            'generated_at' => now()->toIso8601String(),
            'count' => $tile38->count(),
            'devices' => $tile38->fleetObjects(),
            'fences' => $tile38->fenceGeojson(),
            'hooks' => $tile38->hooks(),
            'center' => $tile38->center(),
            'server' => [
                'version' => $info['tile38_version'] ?? null,
                'uptime_seconds' => $info['uptime_in_seconds'] ?? null,
                'cpu' => $info['connected_clients'] ?? null,
                'memory' => $info['used_memory'] ?? null,
            ],
        ]);
    }

    public function search(Request $request, Tile38Service $tile38): JsonResponse
    {
        $data = $request->json()->all();

        $validated = Validator::make($data, [
            'type' => ['required', 'string', 'in:nearby,within,intersects,scan'],
            'lat' => ['required_without:type', 'numeric'],
            'lng' => ['required_without:type', 'numeric'],
            'radius' => ['nullable', 'numeric'],
            'bounds' => ['nullable', 'array'],
        ])->validate();

        $command = $validated['type'];

        try {
            /** @var array{ok: bool, command: string, results: array<int, array<string, mixed>>} $result */
            $result = match ($command) {
                'nearby' => $tile38->searchNearby(
                    (float) $validated['lat'],
                    (float) $validated['lng'],
                    (float) ($validated['radius'] ?? 1000),
                ),
                'within' => $tile38->searchWithin(
                    (float) $validated['bounds']['south'],
                    (float) $validated['bounds']['west'],
                    (float) $validated['bounds']['north'],
                    (float) $validated['bounds']['east'],
                ),
                'intersects' => $tile38->searchIntersects(
                    (float) $validated['lat'],
                    (float) $validated['lng'],
                    (float) ($validated['radius'] ?? 1000),
                ),
                'scan' => [
                    'ok' => true,
                    'command' => 'SCAN',
                    'results' => $tile38->fleetObjects(),
                ],
                default => ['ok' => false, 'command' => 'SCAN', 'results' => []],
            };

            return response()->json([
                'ok' => $result['ok'],
                'command' => $result['command'],
                'results' => $result['results'],
                'elapsed' => round((microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : microtime(true))) * 1000, 2),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
