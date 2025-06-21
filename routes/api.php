<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\RoleSelectionController;

Route::prefix('auth')->group(function () {
    Route::get('/redirect/google', [GoogleLoginController::class, 'redirect']);
    Route::get('/callback/google', [GoogleLoginController::class, 'callback']);
    Route::post('/select-role', [RoleSelectionController::class, 'loginWithRole']);
});
