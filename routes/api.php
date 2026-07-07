<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ImageController;
use App\Http\Controllers\Api\UserController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::resource('users', UserController::class)
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->names('api.user');

Route::post('users/{user}/images', [ImageController::class, 'store'])
    ->name('api.users.images.store');

Route::delete('images/{image}', [ImageController::class, 'destroy'])
    ->name('api.images.destroy');
