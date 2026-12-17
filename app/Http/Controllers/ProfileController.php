<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->profileResponse($request);
    }

    public function storeToken(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        // Passport хранит данные токена, но не его исходное значение.
        $result = $request->user()->createToken($data['name']);

        // Не сохраняем исходный токен в сессии и не передаём его в URL.
        return $this->profileResponse($request, $result->accessToken);
    }

    public function destroyToken(Request $request, string $token): RedirectResponse
    {
        // Даже администратор может отзывать здесь только собственные токены.
        $request->user()->tokens()->findOrFail($token)->revoke();

        return redirect()->route('profile.show')->with('success', 'Токен отозван.');
    }

    private function profileResponse(Request $request, ?string $plainToken = null): Response
    {
        $user = $request->user();

        return response()->view('profile.show', [
            'user' => $user,
            'tokens' => $user->tokens()->where('revoked', false)->latest()->get(),
            'plainToken' => $plainToken,
        ])->header('Cache-Control', 'no-store, private');
    }
}
