<?php

use App\Http\Controllers\Api\V1\PrinterController;
use App\Http\Controllers\Api\V1\AgentConnectController;
use App\Http\Controllers\Api\V1\ReadingController;
use Illuminate\Support\Facades\Route;

// Prefix "api" otomatis dari bootstrap/app.php -> /api/v1/...
Route::prefix('v1')->group(function () {
    Route::post('agent/connect', [AgentConnectController::class, 'connect'])->middleware('throttle:agent-connect');
    Route::middleware(['auth:sanctum', 'throttle:agent'])->group(function () {
        Route::post('readings', [ReadingController::class, 'store']);

        Route::get('printers', [PrinterController::class, 'index']);
        Route::get('printers/{printer}', [PrinterController::class, 'show']);
        Route::get('printers/{printer}/usage', [PrinterController::class, 'usage']);
    });
});
