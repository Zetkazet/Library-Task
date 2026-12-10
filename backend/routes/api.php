<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuthorController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\PublisherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (all served under the /api prefix)
|--------------------------------------------------------------------------
|
| Every CRUD endpoint requires a valid JWT (auth:api guard).
|
*/

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Authenticated CRUD resources.
Route::middleware('auth:api')->group(function () {
    Route::apiResource('publishers', PublisherController::class);
    Route::apiResource('authors', AuthorController::class);
    Route::apiResource('books', BookController::class);
});
