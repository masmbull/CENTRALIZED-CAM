<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\CameraController;
use App\Http\Controllers\Api\StreamController;
use App\Http\Controllers\Api\PlaybackController;
use App\Http\Controllers\Api\RecordingController;
use App\Http\Controllers\Api\UserController;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth.api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth.api');
});

Route::middleware('auth.api')->group(function () {
    Route::apiResource('users', UserController::class);

    Route::apiResource('locations', LocationController::class)->except(['show']);
    Route::get('locations/tree', [LocationController::class, 'tree']);
    Route::get('locations/{location}', [LocationController::class, 'show'])->middleware('can:view,location');

    Route::get('devices/manufacturers', [DeviceController::class, 'manufacturers']);
    Route::apiResource('devices', DeviceController::class);
    Route::post('devices/{device}/credentials', [DeviceController::class, 'credentials'])->middleware('can:manage-credentials,device');
    Route::post('devices/{device}/test-connection', [DeviceController::class, 'testConnection'])->middleware('can:test-connection,device');
    Route::post('devices/{device}/discover-channels', [DeviceController::class, 'discoverChannels'])->middleware('can:discover-channels,device');

    Route::apiResource('cameras', CameraController::class);

    // Stream lifecycle (WebRTC/HLS via MediaMTX)
    Route::post('cameras/{camera}/stream/start', [StreamController::class, 'start'])->middleware('can:stream,camera');
    Route::post('cameras/{camera}/stream/stop', [StreamController::class, 'stop'])->middleware('can:stream,camera');
    Route::get('cameras/{camera}/stream/status', [StreamController::class, 'status'])->middleware('can:view,camera');
    Route::get('cameras/{camera}/stream/validate', [StreamController::class, 'validateRtsp'])->middleware('can:stream,camera');

    // Recording & playback (Phase 3)
    Route::get('cameras/{camera}/recordings', [RecordingController::class, 'search'])->middleware('can:view,camera');
    Route::get('cameras/{camera}/playback-url', [PlaybackController::class, 'getUrl'])->middleware('can:view,camera');
    Route::post('playback/sessions', [PlaybackController::class, 'createSession']);
    Route::get('playback/sessions/{session}', [PlaybackController::class, 'show']);

    Route::get('streams/active', [StreamController::class, 'active'])->middleware('can:stream.any');
});
