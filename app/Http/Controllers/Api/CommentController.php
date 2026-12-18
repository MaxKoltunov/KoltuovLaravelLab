<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CommentStoreRequest;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Turtle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'turtle_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);

        // Как и каталог черепах, список содержит только комментарии к активным записям.
        $comments = Comment::query()
            ->whereHas('turtle', fn ($query) => $query->whereNull('turtles.deleted_at'))
            ->with('user')
            ->when(isset($filters['turtle_id']), fn ($query) => $query->where('turtle_id', $filters['turtle_id']))
            ->orderBy('id')
            ->get();

        return CommentResource::collection($comments);
    }

    public function show(Comment $comment): CommentResource
    {
        // Комментарии мягко удалённой черепахи по ID видит только администратор.
        abort_if($comment->turtle === null, 404);
        if ($comment->turtle->trashed()) {
            abort_unless(Gate::allows('turtles.view-deleted'), 404);
        }

        return new CommentResource($comment->load('user'));
    }

    public function store(CommentStoreRequest $request): JsonResponse
    {
        $turtle = Turtle::findOrFail($request->validated('turtle_id'));
        Gate::authorize('comments.create', $turtle);

        // Автор определяется по токену, не по телу запроса.
        $comment = new Comment($request->safe()->only(['text']));
        $comment->user()->associate($request->user('api'));
        $turtle->comments()->save($comment);

        return (new CommentResource($comment->refresh()->load('user')))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.comments.show', $comment));
    }

    public function update(CommentRequest $request, Comment $comment): CommentResource
    {
        // Общий с веб-интерфейсом FormRequest проверяет право и текст.
        $comment->update($request->safe()->only(['text']));

        return new CommentResource($comment->refresh()->load('user'));
    }

    public function destroy(Comment $comment): Response
    {
        Gate::authorize('comments.delete', $comment);
        $comment->delete();

        return response()->noContent();
    }
}
