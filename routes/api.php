<?php

use App\Http\Controllers\DesktopSyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Desktop Offline/Online Bidirectional Sync API (Motonardo Desktop App)
Route::prefix('desktop-sync')->group(function () {
    Route::get('/ping', [DesktopSyncController::class, 'ping']);
    Route::post('/login', [DesktopSyncController::class, 'login']);
    Route::get('/bootstrap', [DesktopSyncController::class, 'bootstrap']);
    Route::post('/sync', [DesktopSyncController::class, 'sync']);
});
