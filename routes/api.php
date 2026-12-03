<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;
use Laravel\Passport\Http\Middleware\CheckTokenForAnyScope;

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware('auth:api')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/blogs', [BlogController::class, 'index'])
        ->middleware(CheckToken::using('blogs:read'));

    Route::post('/blogs', [BlogController::class, 'store'])
        ->middleware(CheckToken::using('blogs:create'));

    Route::get('/blog/{blog}', [BlogController::class, 'show'])
        ->middleware(CheckToken::using('blogs:read'));

    Route::put('/blog/{blog}', [BlogController::class, 'update'])
        ->middleware(CheckTokenForAnyScope::using('blogs:update', 'blogs:update:own'));

    Route::delete('/blog/{blog}', [BlogController::class, 'destroy'])
        ->middleware(CheckTokenForAnyScope::using('blogs:delete', 'blogs:delete:own'));
});
