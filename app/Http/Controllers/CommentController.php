<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Turtle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function edit(Comment $comment): View
    {
        Gate::authorize('comments.update', $comment);

        return view('comments.edit', ['comment' => $comment, 'turtle' => $comment->turtle]);
    }

    public function update(CommentRequest $request, Comment $comment): RedirectResponse
    {
        $comment->update($request->safe()->only(['text']));

        return redirect()
            ->to(route('turtles.show', $comment->turtle).'#comment-'.$comment->id)
            ->with('success', 'Комментарий обновлён.');
    }

    /**
     * Автор может удалить свой комментарий, администратор — любой.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('comments.delete', $comment);

        $turtle = $comment->turtle;
        $comment->delete();

        // Мягко удалённая черепаха не видна обычному пользователю.
        if ($turtle->trashed() && ! Gate::allows('turtles.view-deleted')) {
            return redirect()->route('turtles.index')
                ->with('success', 'Комментарий удалён.');
        }

        return redirect()
            ->to(route('turtles.show', $turtle).'#comments')
            ->with('success', 'Комментарий удалён.');
    }

    public function store(CommentRequest $request, Turtle $turtle): RedirectResponse
    {
        // Валидация и проверка прав выполнены в CommentRequest.
        $comment = new Comment($request->validated());

        // Автор определяется сессией, объект — параметром маршрута.
        $comment->user()->associate($request->user());
        $turtle->comments()->save($comment);

        return redirect()
            ->to(route('turtles.show', $turtle).'#comments')
            ->with('success', 'Комментарий добавлен.');
    }
}
