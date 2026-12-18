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
        return UserResource::collection(User::with($this->turtleRelations())->withCount('turtles')->orderBy('id')->get());
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load($this->turtleRelations())->loadCount('turtles'));
    }

    public function store(UserRequest $request): JsonResponse
    {
        // Только проверенные поля; роль всегда остаётся обычной.
        $user = User::create($request->safe()->only(['name', 'username', 'email', 'password']));

        event(new Registered($user));

        return (new UserResource($user->refresh()->load($this->turtleRelations())->loadCount('turtles')))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.users.show', $user));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $fields = ['name', 'username', 'email'];

        if ($request->user('api')->is($user)) {
            $fields[] = 'password';
        }

        $user->fill($request->safe()->only($fields));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return new UserResource($user->refresh()->load($this->turtleRelations())->loadCount('turtles'));
    }
    private function turtleRelations(): array
    {
        // Вложенный каталог показывает активные записи, как и GET /api/turtles.
        // Владелец каждой черепахи загружается заранее, без N+1 запросов.
        return [
            'turtles' => fn ($query) => $query->with('user')->orderBy('id'),
        ];
    }
}
