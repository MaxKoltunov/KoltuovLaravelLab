<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Проверка аутентификации с OAuth2-токеном.
Route::get('/user', function (Request $request) {
    return $request->user()->only(['id', 'name', 'username']);
})->middleware('auth:api');
