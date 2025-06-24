<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\RoleSelectionController;
use App\Http\Controllers\Api\UserReportController;
use App\Http\Controllers\UserController;

Route::prefix('auth')->group(function () {
    Route::get('/redirect/google', [GoogleLoginController::class, 'redirect']);
    Route::get('/callback/google', [GoogleLoginController::class, 'callback']);
    Route::post('/select-role', [RoleSelectionController::class, 'loginWithRole']);
});


Route::get('/user-reports', [UserReportController::class, 'index']);  // For admin
Route::post('/user-reports', [UserReportController::class, 'store']); // For user submission
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/employees', [UserController::class, 'createEmployee']);
    Route::get('/employees', [UserController::class, 'getEmployees']);
});