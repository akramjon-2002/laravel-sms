<?php

use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Controllers\Api\SmsHistoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('projects')->group(function (): void {
    Route::get('/', [ProjectController::class, 'index']);
    Route::post('/', [ProjectController::class, 'store']);
    Route::patch('/{project}', [ProjectController::class, 'update']);
});

Route::middleware('project.api_key')->group(function (): void {
    Route::post('/sms/send', [SmsController::class, 'send']);

    Route::prefix('sms/history')->group(function (): void {
        Route::get('/', [SmsHistoryController::class, 'index']);
        Route::get('/{smsMessage}', [SmsHistoryController::class, 'show']);
    });
});
