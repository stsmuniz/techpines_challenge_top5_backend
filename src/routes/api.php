<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SongController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\SongController as AdminSongController;

Route::apiResource('/songs', SongController::class)
    ->only(['index', 'show', 'store']);

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')
    ->prefix('admin')
    ->group(function () {
        Route::apiResource('/songs', AdminSongController::class);
    });


