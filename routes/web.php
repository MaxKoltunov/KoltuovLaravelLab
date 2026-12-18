<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TurtleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Общий каталог остаётся доступен посетителям.
Route::get('/', [TurtleController::class, 'index']);

Route::resource('turtles', TurtleController::class)
    ->only(['index']);

Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('profile/tokens', [ProfileController::class, 'storeToken'])
        ->middleware('throttle:10,1')->name('profile.tokens.store');
    Route::delete('profile/tokens/{token}', [ProfileController::class, 'destroyToken'])
        ->name('profile.tokens.destroy');

    Route::post('turtles/{turtle}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::get('comments/{comment}/edit', [CommentController::class, 'edit'])->name('comments.edit');
    Route::put('comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('friends', [UserController::class, 'friends'])->name('friends.index');
    Route::get('feed', [FeedController::class, 'index'])->name('feed.index');
    Route::post('users/{user:username}/friendship', [FriendshipController::class, 'store'])->name('friends.store');
    Route::delete('users/{user:username}/friendship', [FriendshipController::class, 'destroy'])->name('friends.destroy');
    Route::get('users/{user:username}/turtles', [UserController::class, 'turtles'])->name('users.turtles');

    Route::get('admin/turtles/trash', [TurtleController::class, 'trash'])->name('turtles.trash');
    Route::post('admin/turtles/trash/bulk', [TurtleController::class, 'bulkTrash'])
        ->name('turtles.trash.bulk');
    Route::patch('turtles/{turtle}/restore', [TurtleController::class, 'restore'])
        ->withTrashed()->name('turtles.restore');
    Route::delete('turtles/{turtle}/force', [TurtleController::class, 'forceDelete'])
        ->withTrashed()->name('turtles.force-delete');

    // AJAX-проверка латинского названия до отправки формы.
    // Доступна только авторизованным пользователям; редактирование проверяется через Gate.
    Route::get('turtles/check-scientific-name/{turtle?}', [TurtleController::class, 'checkScientificName'])
        ->name('turtles.check-scientific-name');

    // Статический /turtles/create должен быть объявлен до /turtles/{turtle}.
    Route::resource('turtles', TurtleController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy']);
});

Route::resource('turtles', TurtleController::class)
    ->only(['show'])->withTrashed(['show']);

require __DIR__.'/auth.php';
