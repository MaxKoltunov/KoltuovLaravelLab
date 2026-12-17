<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TurtleResource;
use App\Models\Turtle;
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
}
