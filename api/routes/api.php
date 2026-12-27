<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuoteRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/cars', [CarController::class, 'index']);

    Route::get('/quote-requests', [QuoteRequestController::class, 'index']);
    Route::post('/quote-requests', [QuoteRequestController::class, 'store']);
    Route::get('/quote-requests/{quoteRequest}', [QuoteRequestController::class, 'show']);

    Route::post('/quote-requests/{quoteRequest}/quotes', [QuoteController::class, 'store']);
});
