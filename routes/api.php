<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\CameraController;
use App\Http\Controllers\Api\StreamController;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth.api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth.api');
});

Route::middleware('auth.api')->group(function () {
    Route::apiResource('locations', LocationController::class)->except(['show']);
    Route::get('locations/tree', [LocationController::class, 'tree']);
    Route::get('locations/{location}', [LocationController::class, 'show'])->middleware('can:view,location');

    Route::apiResource('devices', DeviceController::class);
    Route::post('devices/{device}/credentials', [DeviceController::class, 'credentials'])->middleware('can:manage-credentials,device');
    Route::post('devices/{device}/test-connection', [DeviceController::class, 'testConnection'])->middleware('can:test-connection,device');

    Route::apiResource('cameras', CameraController::class);

    // Stream lifecycle (WebRTC/HLS via MediaMTX)
    Route::post('cameras/{camera}/stream/start', [StreamController::class, 'start'])->middleware('can:stream,camera');
    Route::post('cameras/{camera}/stream/stop', [StreamController::class, 'stop'])->middleware('can:stream,camera');
    Route::get('cameras/{camera}/stream/status', [StreamController::class, 'status'])->middleware('can:view,camera');
    Route::get('cameras/{camera}/stream/validate', [StreamController::class, 'validateRtsp'])->middleware('can:stream,camera');
    Route::get('streams/active', [StreamController::class, 'active'])->middleware('can:stream.any');
});
