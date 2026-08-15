<?php

use App\Http\Controllers\Api\FleetController;
use App\Http\Controllers\Webhook\Tile38HookController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/fleet', [FleetController::class, 'index']);
Route::post('/fleet/search', [FleetController::class, 'search']);

Route::post('/hooks/tile38', Tile38HookController::class)
    ->withoutMiddleware(VerifyCsrfToken::class);
