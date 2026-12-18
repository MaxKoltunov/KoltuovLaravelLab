@extends('layouts.app')

@section('title', 'Редактировать комментарий — Портал для зоологов')

@section('content')
    <section class="family-info">
        <a href="{{ route('turtles.show', $turtle) }}#comment-{{ $comment->id }}"
           class="d-inline-block mb-3 text-decoration-none">&larr; Вернуться к комментарию</a>

        <h1 class="family-title">Редактировать комментарий</h1>

        <div class="card family-content">
            <div class="card-body p-4">
                <p class="text-muted">{{ $turtle->name }} ({{ $turtle->scientific_name }})</p>

                <form method="POST" action="{{ route('comments.update', $comment) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="comment-text" class="form-label fw-semibold">Текст комментария</label>
                        <textarea id="comment-text" name="text" rows="5" maxlength="2000" required
                                  class="form-control @error('text') is-invalid @enderror">{{ old('text', $comment->text) }}</textarea>
                        @error('text')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Не более 2000 символов.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                        <a href="{{ route('turtles.show', $turtle) }}#comment-{{ $comment->id }}"
                           class="btn btn-outline-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
