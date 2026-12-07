<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\CameraController;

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
});
