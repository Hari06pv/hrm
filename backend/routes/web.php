<?php

use App\Http\Controllers\Auth\OAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'status' => 'ok',
    ]);
});

Route::middleware('web')->group(function () {
    Route::get('/auth/google/redirect', [OAuthController::class, 'redirectGoogle']);
    Route::get('/auth/google/callback', [OAuthController::class, 'callbackGoogle']);
    Route::get('/auth/oidc/redirect', [OAuthController::class, 'redirectOidc']);
    Route::get('/auth/oidc/callback', [OAuthController::class, 'callbackOidc']);
});
