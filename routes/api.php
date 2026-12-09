<?php

use App\Http\Controllers\Api\Auth\EmailLoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\SocialLoginController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('email/code', [EmailLoginController::class, 'store'])
        ->middleware('throttle:email-login-code')
        ->name('email.code');
    Route::post('email/verify', [EmailLoginController::class, 'verify'])
        ->middleware('throttle:email-login-verify')
        ->name('email.verify');

    Route::get('{provider}/redirect', [SocialLoginController::class, 'redirect'])->name('social.redirect');
    Route::get('{provider}/callback', [SocialLoginController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('social.callback');

    Route::post('logout', LogoutController::class)->middleware('auth:sanctum')->name('logout');
});

Route::get('/user', fn (Request $request) => UserResource::make($request->user()))
    ->middleware('auth:sanctum')
    ->name('user');
