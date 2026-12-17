<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TurtleRequest;
use App\Http\Resources\TurtleResource;
use App\Models\Turtle;
use App\Services\TurtleImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TurtleController extends Controller
{
    // Общий каталог, как и веб-версия, содержит только активные записи.
    public function index(): AnonymousResourceCollection
    {
        $turtles = Turtle::with('user')->orderBy('id')->get();

        return TurtleResource::collection($turtles);
    }

    public function show(Turtle $turtle): TurtleResource
    {
        // Удалённая запись доступна по ID только администратору.
        if ($turtle->trashed()) {
            abort_unless(Gate::allows('turtles.view-deleted'), 404);
        }

        return new TurtleResource($turtle->load('user'));
    }
    public function store(TurtleRequest $request, TurtleImageService $images): JsonResponse
    {
        // Владелец определяется по OAuth2-токену, а не по телу запроса.
        $turtle = $request->user()->turtles()->create($this->validatedData($request, $images));

        return (new TurtleResource($turtle->refresh()->load('user')))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.turtles.show', $turtle));
    }

    public function update(TurtleRequest $request, Turtle $turtle, TurtleImageService $images): TurtleResource
    {
        // TurtleRequest проверяет право редактирования до обработки файла.
        $turtle->update($this->validatedData($request, $images));

        return new TurtleResource($turtle->refresh()->load('user'));
    }

    private function validatedData(TurtleRequest $request, TurtleImageService $images): array
    {
        $data = $request->validated();
        unset($data['image']);

        // Если новое изображение не передано, существующий путь не меняется.
        if ($request->hasFile('image')) {
            $data['image_path'] = $images->store($request->file('image'));
        }

        return $data;
    }
}
