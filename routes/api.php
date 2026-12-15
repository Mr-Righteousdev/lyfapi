<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ActionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\NiaController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::get('/meta', fn () => [
    ...Arr::only(config('lifeos'), ['currency', 'timezone']),
    'app_name' => app_setting('app_name'),
    'assistant_name' => app_setting('assistant_name'),
]);

Route::middleware(['auth:sanctum', 'throttle:240,1'])->group(function () {
    Route::get('/user', fn () => request()->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/actions/{name}', ActionController::class);
    Route::post('/sync/push', [SyncController::class, 'push']);
    Route::get('/sync/pull', [SyncController::class, 'pull']);

    Route::get('/export', [AccountController::class, 'export']);
    Route::get('/export/transactions.csv', [AccountController::class, 'transactionsCsv']);
    Route::put('/settings', [AccountController::class, 'rename']);
    Route::post('/tokens/rotate', [AccountController::class, 'rotateToken']);
    Route::post('/devices', [DeviceController::class, 'store']);
    Route::delete('/devices', [DeviceController::class, 'destroy']);

    Route::prefix('nia')->controller(NiaController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/conversations/{conversation}', 'show');
        Route::delete('/conversations/{conversation}', 'destroy');
        Route::post('/messages', 'send')->middleware('throttle:30,1');
        Route::post('/actions/{log}/confirm', 'confirm');
        Route::post('/actions/{log}/undo', 'undo');
        Route::get('/log', 'log');
        Route::put('/settings', 'settings');
        Route::post('/settings/test', 'test')->middleware('throttle:10,1');
    });
});
