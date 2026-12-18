<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\TurtleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Проверка аутентификации с OAuth2-токеном.
Route::get('/user', function (Request $request) {
    return $request->user()->only(['id', 'name', 'username']);
})->middleware('auth:api');

Route::middleware('auth:api')->group(function () {
    Route::get('/turtles', [TurtleController::class, 'index']);
    Route::get('/turtles/{turtle}', [TurtleController::class, 'show'])->withTrashed()->name('api.turtles.show');
    Route::post('/turtles', [TurtleController::class, 'store']);
    Route::put('/turtles/{turtle}', [TurtleController::class, 'update']);

    Route::get('/comments', [CommentController::class, 'index']);
    Route::get('/comments/{comment}', [CommentController::class, 'show'])->name('api.comments.show');
    Route::post('/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user:username}', [UserController::class, 'show'])->name('api.users.show');
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user:username}', [UserController::class, 'update']);
});
