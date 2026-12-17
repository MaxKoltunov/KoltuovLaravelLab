<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::withCount('turtles')->orderBy('id')->get());
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->loadCount('turtles'));
    }

    public function store(UserRequest $request): JsonResponse
    {
        // Только проверенные поля; роль всегда остаётся обычной.
        $user = User::create($request->safe()->only(['name', 'username', 'email', 'password']));

        event(new Registered($user));

        return (new UserResource($user->refresh()->loadCount('turtles')))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.users.show', $user));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $user->fill($request->safe()->only(['name', 'username', 'email', 'password']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return new UserResource($user->refresh()->loadCount('turtles'));
    }
}
