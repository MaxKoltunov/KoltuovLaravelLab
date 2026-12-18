<section id="comments" class="family-info mt-4 mb-4" aria-labelledby="comments-title">
    <h2 id="comments-title" class="family-title">Комментарии ({{ $turtle->comments->count() }})</h2>

    <div class="card family-content">
        <div class="card-body p-4">
            @forelse ($turtle->comments as $comment)
                @php
                    $isFriend = auth()->check()
                        && (int) $comment->user_id !== (int) auth()->id()
                        && in_array((int) $comment->user_id, $friendIds, true);
                @endphp
                <article id="comment-{{ $comment->id }}"
                         @class([
                             'pb-3 mb-3',
                             'border-bottom' => ! $isFriend,
                             'friend-comment bg-success-subtle border border-success-subtle rounded p-3' => $isFriend,
                         ])>
                    <div class="row g-2 align-items-start">
                        {{-- Левая колонка: имя и текст комментария без лишнего отступа. --}}
                        <div class="col">
                            <div>
                                @auth
                                    <a href="{{ route('users.turtles', $comment->user) }}"
                                       class="fw-semibold text-decoration-none">{{ $comment->user->name }}</a>
                                @else
                                    <span class="fw-semibold">{{ $comment->user->name }}</span>
                                @endauth
                                <span class="small text-muted">{{ '@'.$comment->user->username }}</span>
                                @if ($isFriend)
                                    <span class="badge text-bg-success ms-1">
                                        <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                                        Друг
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 mb-0 text-break" style="white-space: pre-wrap;">{{ $comment->text }}</p>
                        </div>

                        {{-- Правая колонка: дата и компактная кнопка под ней. --}}
                        <div class="col-auto text-end">
                            <time datetime="{{ $comment->created_at->toIso8601String() }}"
                                  class="d-block small text-muted">
                                {{ $comment->created_at->format('d.m.Y H:i') }}
                            </time>
                            @can('comments.update', $comment)
                                <div class="mt-1">
                                    <a href="{{ route('comments.edit', $comment) }}"
                                       class="btn btn-sm btn-outline-primary py-0 px-2 small"
                                       aria-label="Редактировать комментарий">Редактировать</a>
                                </div>
                            @endcan
                            @can('comments.delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                                      data-confirm="Вы уверены?" class="mt-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2 small"
                                            aria-label="Удалить комментарий">
                                        Удалить
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>

                </article>
            @empty
                <p class="text-muted">Комментариев пока нет.</p>
            @endforelse

            @can('comments.create', $turtle)
                <form method="POST" action="{{ route('comments.store', $turtle) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="comment-text" class="form-label fw-semibold">Оставить комментарий</label>
                        <textarea id="comment-text" name="text" rows="3" maxlength="2000" required
                                  class="form-control @error('text') is-invalid @enderror"
                                  placeholder="Напишите комментарий...">{{ old('text') }}</textarea>
                        @error('text')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Не более 2000 символов.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Отправить комментарий</button>
                </form>
            @else
                @if ($turtle->trashed())
                    <p class="text-muted mb-0">К удалённой записи нельзя добавлять комментарии.</p>
                @else
                    <p class="mb-0">
                        <a href="{{ route('login') }}">Войдите</a>, чтобы оставить комментарий.
                    </p>
                @endif
            @endcan
        </div>
    </div>
</section>
