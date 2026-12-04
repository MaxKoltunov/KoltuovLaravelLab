@extends('layouts.app', ['showCatalogActions' => true])

@section('title', ($feedOnly ?? false) ? 'Лента друзей' : (($trashOnly ?? false) ? 'Корзина' : (isset($catalogUser) ? 'Черепахи пользователя ' . $catalogUser->name : 'Семейство черепах')))

@section('content')
    @if ($feedOnly ?? false)
        <section class="family-info">
            <h1 class="family-title">Лента друзей</h1>
            <p class="text-muted">Черепахи, добавленные вашими друзьями, от новых к старым.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('friends.index') }}" class="btn btn-outline-primary">Мои друзья</a>
                <a href="{{ route('users.index') }}" class="btn btn-outline-primary">Найти друзей</a>
            </div>
        </section>
    @elseif ($trashOnly ?? false)
        <section class="family-info">
            <h1 class="family-title">Корзина</h1>
            <p>Мягко удалённые объекты всех пользователей.</p>
            <a href="{{ route('turtles.index') }}" class="btn btn-outline-primary">Общий каталог</a>
        </section>

        <form method="POST" action="{{ route('turtles.trash.bulk') }}"
              data-trash-management class="mb-4">
            @csrf

            @error('ids')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror
            @error('action')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror

            <div class="card family-content mb-3">
                <div class="card-body d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <label class="form-check d-flex align-items-center gap-2 m-0">
                            <input type="checkbox" class="form-check-input m-0"
                                   data-trash-select-all @disabled($turtles->isEmpty())>
                            <span class="form-check-label">Выбрать все</span>
                        </label>
                        <span class="text-muted small" data-trash-selection-count aria-live="polite">
                            Выбрано: 0 из {{ $turtles->count() }}
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" name="action" value="restore_selected"
                                class="btn btn-outline-success" data-requires-selection disabled>
                            Восстановить выбранные
                        </button>
                        <button type="submit" name="action" value="delete_selected" data-confirm="Вы уверены?"
                                class="btn btn-outline-danger" data-requires-selection disabled>
                            Удалить выбранные навсегда
                        </button>
                        <button type="submit" name="action" value="restore_all" data-confirm="Вы уверены?"
                                class="btn btn-success" @disabled($turtles->isEmpty())>
                            Восстановить все
                        </button>
                        <button type="submit" name="action" value="delete_all" data-confirm="Вы уверены?"
                                class="btn btn-danger" @disabled($turtles->isEmpty())>
                            Удалить все навсегда
                        </button>
                    </div>
                    <p class="text-muted small mb-0">
                        Окончательное удаление необратимо. Действия применяются только к записям в корзине.
                    </p>
                </div>
            </div>
    @elseif (isset($catalogUser))
        <section class="family-info">
            <a href="{{ route('users.index') }}" class="d-inline-block mb-3 text-decoration-none">
                &larr; К списку пользователей
            </a>
            <h1 class="family-title">Черепахи пользователя {{ $catalogUser->name }}</h1>
            @can('turtles.view-deleted')
                <p class="text-muted">Полный список, включая мягко удалённые записи.</p>
            @endcan
            <a href="{{ route('turtles.index') }}" class="btn btn-outline-primary">Общий каталог</a>
        </section>
    @else
    <section class="family-info">
        <h1 class="family-title">
            Скрытошейные черепахи
            <span class="latin">(Cryptodira)</span>
        </h1>

        <div class="card family-content">
            <div class="card-body">
                <div class="row align-items-start g-4">

                    <div class="col-12 col-md-6">
                        <div class="family-features">
                            <h2>Описание:</h2>

                            <p>
                                Многообразная группа черепах,
                                включающая пресноводные, морские
                                и наземные виды.

                                Скрытошейные черепахи способны
                                втягивать шею и голову под панцирь,
                                изгибая шею в вертикальной плоскости.

                                В связи с этим шейные позвонки
                                лишены поперечных отростков
                                (или они рудиментарны).

                                <br><br>

                                Распространены по всему жаркому
                                и умеренному поясу земного шара
                                кроме Австралии.
                            </p>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="family-photo-wrapper">
                            <img src="{{ asset('storage/images/Family-image.jpg') }}"
                                alt="Исполинская черепаха"
                                class="family-img img-fluid">

                            <span class="family-img-caption">
                                Исполинская черепаха
                            </span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
    @endif

    <div class="row
                row-cols-1
                row-cols-sm-1
                row-cols-md-2
                row-cols-lg-2
                row-cols-xl-3
                row-cols-xxl-3
                turtle-grid
                g-4">

        @forelse ($turtles as $turtle)
            <div class="col">
                <article class="card h-100">

                    @if ($trashOnly ?? false)
                        <div class="card-body pb-0">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="ids[]"
                                       value="{{ $turtle->id }}" id="trash-item-{{ $turtle->id }}"
                                       data-trash-item>
                                <label class="form-check-label" for="trash-item-{{ $turtle->id }}">
                                    Выбрать: {{ $turtle->name }}
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="card__image-wrapper">
                        <span class="card__badge">{{ $turtle->category }}</span>

                        @if ($turtle->image_path)
                            <img src="{{ asset('storage/' . $turtle->image_path) }}"
                                 alt="{{ $turtle->name }}"
                                 title="{{ $turtle->name }}"
                                 class="card-img-top card__img img-fluid">
                        @endif
                    </div>

                    <div class="card-body card__content">
                        <h3 class="card-title card__title">{{ $turtle->name }}</h3>

                        <p class="card__latin">{{ $turtle->scientific_name }}</p>

                        @if ($turtle->trashed())
                            <p><span class="badge text-bg-danger">Удалена</span></p>
                        @endif

                        @auth
                            <p class="small text-muted">
                                Владелец:
                                @if ($turtle->user)
                                    <a href="{{ route('users.turtles', $turtle->user) }}">{{ $turtle->user->name }}</a>
                                @else
                                    не назначен
                                @endif
                            </p>
                        @endauth

                        @if ($feedOnly ?? false)
                            <p class="small text-muted">
                                Создано:
                                @if ($turtle->created_at)
                                    <time datetime="{{ $turtle->created_at->toIso8601String() }}">
                                        {{ $turtle->created_at->format('d.m.Y H:i') }}
                                    </time>
                                @else
                                    дата неизвестна
                                @endif
                            </p>
                        @endif

                        <p class="card-text card__desc">
                            {{ $turtle->short_description }}
                        </p>

                        <a href="{{ route('turtles.show', $turtle) }}"
                           class="btn btn-primary mt-auto">
                            Подробнее
                        </a>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">
                    @if ($trashOnly ?? false)
                        Корзина пуста.
                    @elseif ($feedOnly ?? false)
                        В ленте пока нет черепах друзей.
                        <a href="{{ route('users.index') }}">Добавьте друзей</a>, чтобы видеть их новые записи.
                    @else
                        В каталоге пока нет черепах.
                    @endif
                </div>
            </div>
        @endforelse

    </div>

    @if ($trashOnly ?? false)
        </form>
    @endif
@endsection
