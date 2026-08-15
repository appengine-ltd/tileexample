<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Tile38Service;
use Composer\InstalledVersions;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;

class ShowcaseController
{
    public function __invoke(Request $request, Tile38Service $tile38, ResponseFactory $inertia): Response
    {
        $info = $tile38->info();

        return $inertia->render('Showcase', [
            'initial' => [
                'ok' => $tile38->health(),
                'devices' => $tile38->fleetObjects(),
                'fences' => $tile38->fenceGeojson(),
                'hooks' => $tile38->hooks(),
                'center' => $tile38->center(),
                'count' => $tile38->count(),
                'client_version' => InstalledVersions::getPrettyVersion('ronappleton/tile38-php-client'),
                'tile38_version' => $info['tile38_version'] ?? 'unknown',
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
